<?php
declare(strict_types=1);
namespace NroPayments;

/** Shared by Laravel and the authenticated Admin panel; all balance mutations are transactional. */
final class PaymentService {
    public function __construct(public readonly \PDO $db,private array $config,private ?\Closure $clock=null) {
        $db->setAttribute(\PDO::ATTR_ERRMODE,\PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(\PDO::ATTR_EMULATE_PREPARES,false);
        $db->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE,\PDO::FETCH_ASSOC);
        $db->exec("SET time_zone='+07:00'");
        date_default_timezone_set('Asia/Ho_Chi_Minh');
    }
    public function now(): string {return $this->clock?($this->clock)():(new \DateTimeImmutable('now',new \DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d H:i:s');}
    public function rows(string $sql,array $args=[]): array {$s=$this->db->prepare($sql);$s->execute($args);return $s->columnCount()?$s->fetchAll():[];}
    private function one(string $sql,array $args=[]): ?array {return $this->rows($sql,$args)[0]??null;}
    private function json(mixed $v): string {return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);}
    private function tx(\Closure $work): mixed {
        $this->db->beginTransaction();try{
            // Short financial transitions serialize here, before VA/wallet locks. Network
            // requests are ALWAYS outside this transaction; game player rows are untouched.
            $this->rows('SELECT id FROM web_deposit_settings WHERE id=1 FOR UPDATE');
            $r=$work();$this->db->commit();return $r;
        }catch(\Throwable $e){if($this->db->inTransaction())$this->db->rollBack();throw $e;}
    }
    private function enabled(): void {if(!($this->config['enabled']??false))throw new PaymentError('Nạp tiền đang tạm đóng.');}
    public function install(): void {
        foreach(['schema.sql','extensions.sql','svip.sql'] as $file)foreach(explode(';',file_get_contents(__DIR__.'/'.$file)) as $sql)if(trim($sql)!=='')$this->db->exec($sql);
        $this->rows('INSERT IGNORE INTO web_deposit_settings(id,revision,settings,updated_by,updated_at) VALUES(1,1,?,?,?)',[$this->json(Rules::defaults()),'install',$this->now()]);
    }
    public function settings(): array {
        $r=$this->one('SELECT * FROM web_deposit_settings WHERE id=1');if(!$r)throw new PaymentError('Chưa cài module thanh toán.');
        return ['revision'=>(int)$r['revision'],'settings'=>array_replace(['accept_orders'=>true,'exchange_enabled'=>true,'svip'=>Rules::svipDefaults()],json_decode($r['settings'],true,512,JSON_THROW_ON_ERROR))];
    }
    public function saveSettings(array $settings,int $revision,string $admin): array {
        $settings['svip']??=$this->settings()['settings']['svip'];
        $s=Rules::validate($settings);
        return $this->tx(function()use($s,$revision,$admin){
            $old=$this->one('SELECT * FROM web_deposit_settings WHERE id=1 FOR UPDATE');if((int)$old['revision']!==$revision)throw new PaymentError('Cấu hình vừa được sửa. Tải lại trước khi lưu.');
            foreach(['first','normal','vip','exchange'] as $kind)foreach($s[$kind] as $tier)$this->validateCatalog($tier['rewards']);
            $this->validateCatalog($s['svip']['rewards']);
            $this->rows('UPDATE web_deposit_settings SET settings=?,revision=revision+1,updated_by=?,updated_at=? WHERE id=1',[$this->json($s),$admin,$this->now()]);
            $this->audit('settings',$admin,['before'=>json_decode($old['settings'],true),'after'=>$s]);return $this->settings();
        });
    }
    private function validateCatalog(array $rewards): void {
        foreach($rewards as $r) {
            if($r['id']>=0&&!$this->one('SELECT id FROM item_template WHERE id=?',[$r['id']]))throw new PaymentError('Không có vật phẩm ID '.$r['id']);
            foreach($r['options']??[] as [$id,$v])if(!$this->one('SELECT id FROM item_option_template WHERE id=?',[$id]))throw new PaymentError('Không có option ID '.$id);
        }
    }
    private function audit(string $action,string $actor,array $details): void {
        $this->rows("INSERT INTO web_audit_logs(actor_type,action,target_type,details_json,created_at) VALUES('admin',?,'payment',?,?)",['payment.'.$action,$this->json(['admin'=>$actor]+$details),$this->now()]);
    }
    private function wallet(int $account,bool $lock=false): array {
        if(!$this->one('SELECT id FROM account WHERE id=? AND ban=0',[$account]))throw new PaymentError('Tài khoản không khả dụng.');
        $this->rows('INSERT IGNORE INTO web_coin_accounts(account_id) VALUES(?)',[$account]);
        return $this->one('SELECT * FROM web_coin_accounts WHERE account_id=?'.($lock?' FOR UPDATE':''),[$account]);
    }
    private function product(): int {
        $this->rows("INSERT INTO web_products(sku,name,price_vnd,status) VALUES('NRO-COIN','Coin và phần thưởng',1,'hidden') ON DUPLICATE KEY UPDATE sku=sku");
        return (int)$this->one("SELECT id FROM web_products WHERE sku='NRO-COIN'")['id'];
    }
    private function order(int $account,int $amount,string $kind,int $coins,array $policy,string $key,?string $va): array {
        if(!preg_match('/^[a-zA-Z0-9_-]{16,80}$/D',$key))throw new PaymentError('Mã lượt thao tác không hợp lệ.');
        $existing=$this->one('SELECT o.*,f.kind FROM web_orders o JOIN web_order_finance f ON f.order_id=o.id WHERE f.request_key=?',[$key]);
        if($existing) {if((int)$existing['game_account_id']!==$account||$existing['kind']!==$kind)throw new PaymentError('Mã lượt đã được dùng.');return $existing;}
        $code='NRO'.bin2hex(random_bytes(12));$at=$this->now();$expires=date('Y-m-d H:i:s',strtotime($at.' +'.(int)($policy['reservation_seconds']??600).' seconds'));
        $p=$this->one('SELECT id FROM player WHERE account_id=? ORDER BY id LIMIT 1',[$account]);
        $this->rows('INSERT INTO web_orders(order_code,game_account_id,game_player_id,total_vnd,status,expires_at,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?)',[$code,$account,$p['id']??null,$amount,$kind==='exchange'?'pending_delivery':'pending_payment',$expires,$at,$at]);
        $id=(int)$this->db->lastInsertId();
        $this->rows('INSERT INTO web_order_finance(order_id,kind,coins,policy,va_id,request_key) VALUES(?,?,?,?,?,?)',[$id,$kind,$coins,$this->json($policy),$va,$key]);
        $this->rows('INSERT INTO web_order_items(order_id,product_id,sku_snapshot,name_snapshot,unit_price_vnd,quantity,line_total_vnd) VALUES(?,?,?,?,?,1,?)',[$id,$this->product(),'NRO-COIN',$kind==='exchange'?'Đổi Coin':'Nạp Coin',$amount,$amount]);
        return $this->one('SELECT * FROM web_orders WHERE id=?',[$id]);
    }
    public function expire(): void {
        $this->tx(function(){
            $at=$this->now();$s=$this->settings()['settings'];
            // Lock VA first consistently with create/cancel/match. Never release a REVIEW VA.
            foreach($this->rows("SELECT * FROM web_virtual_accounts WHERE state='RESERVED' AND reserved_until<=? FOR UPDATE",[$at]) as $v)$this->release($v,'expired',$s);
            $this->rows("UPDATE web_virtual_accounts SET state='AVAILABLE',order_id=NULL,reserved_until=NULL,cooldown_until=NULL WHERE state='COOLDOWN' AND cooldown_until<=?",[$at]);
            $this->rows("UPDATE web_orders o JOIN web_order_finance f ON f.order_id=o.id SET o.status='completed',o.completed_at=? WHERE o.status='pending_delivery' AND NOT EXISTS(SELECT 1 FROM web_order_items i JOIN web_order_rewards r ON r.order_item_id=i.id JOIN web_reward_deliveries d ON d.order_reward_id=r.id WHERE i.order_id=o.id AND d.status<>'delivered')",[$at]);
        });
    }
    private function release(array $va,string $reason,array $policy): void {
        $at=$this->now();$cool=date('Y-m-d H:i:s',strtotime($at.' +'.(int)$policy['cooldown_seconds'].' seconds'));
        if($reason!=='paid') {
            $this->rows("UPDATE web_orders SET status=?,cancelled_at=?,updated_at=? WHERE id=? AND status='pending_payment'",[$reason,$reason==='cancelled'?$at:null,$at,$va['order_id']]);
            $this->rows("UPDATE web_payment_attempts SET status=? WHERE order_id=? AND status='waiting'",[$reason,$va['order_id']]);
        }
        $this->rows("UPDATE web_virtual_accounts SET state='COOLDOWN',cooldown_until=? WHERE id=?",[$cool,$va['id']]);
        $this->rows('UPDATE web_va_allocations SET released_at=?,cooldown_until=?,reason=? WHERE order_id=? AND released_at IS NULL',[$at,$cool,$reason,$va['order_id']]);
    }
    public function create(int $account,int $amount,string $key): array {
        $this->enabled();$this->expire();
        $id=$this->tx(function()use($account,$amount,$key){
            $wallet=$this->wallet($account,true);$policy=$this->settings()['settings'];
            $old=$this->one("SELECT o.id FROM web_orders o JOIN web_order_finance f ON f.order_id=o.id WHERE o.game_account_id=? AND f.kind='deposit' AND o.status='pending_payment' ORDER BY o.id LIMIT 1",[$account]);if($old)return (int)$old['id'];
            $repeat=$this->one('SELECT order_id FROM web_order_finance WHERE request_key=?',[$key]);if($repeat){$this->getOrder($account,(int)$repeat['order_id']);return (int)$repeat['order_id'];}
            if(!($policy['accept_orders']??true))throw new PaymentError('Quản trị đang tạm ngừng tạo đơn mới. Các đơn đã chuyển vẫn được xử lý.');
            if(!in_array($amount,$policy['packages'],true))throw new PaymentError('Mệnh giá không còn mở.');
            if($wallet['last_order_at']&&strtotime($this->now())-strtotime($wallet['last_order_at'])<$policy['min_order_interval'])throw new PaymentError('Vui lòng đợi trước khi tạo lượt nạp mới.');
            $va=$this->one("SELECT v.* FROM web_virtual_accounts v WHERE v.bank_id=? AND v.state='AVAILABLE' AND v.bank_active=1 AND v.admin_enabled=1 AND NOT EXISTS(SELECT 1 FROM web_va_amount_owners x WHERE x.va_id=v.id AND x.amount=? AND x.account_id<>?) ORDER BY v.last_used,v.id LIMIT 1 FOR UPDATE",[$this->config['bank_id'],$amount,$account]);
            if(!$va)throw new PaymentError('Hệ thống thanh toán đang xử lý nhiều giao dịch. Vui lòng thử lại sau ít phút.');
            $o=$this->order($account,$amount,'deposit',$amount*$policy['coin_per_vnd'],$policy,$key,$va['id']);$id=(int)$o['id'];
            $method=$this->method();
            $qr=rtrim($this->config['qr_base_url'],'?').'?'.http_build_query(['acc'=>$va['va'],'bank'=>$this->config['bank_code'],'amount'=>$amount,'des'=>$this->config['content'],'holder'=>$this->config['account_name'],'template'=>'compact']);
            $this->rows("INSERT INTO web_payment_attempts(order_id,payment_method_id,attempt_code,transfer_content,expected_amount_vnd,bank_code_snapshot,bank_account_number_snapshot,bank_account_name_snapshot,qr_payload,status,expires_at,created_at) VALUES(?,?,?,?,?,?,?,?,?,'waiting',?,?)",[$id,$method,$o['order_code'],$o['order_code'],$amount,$this->config['bank_code'],$va['va'],$this->config['account_name'],$qr,$o['expires_at'],$this->now()]);
            $this->rows("UPDATE web_virtual_accounts SET state='RESERVED',order_id=?,reserved_until=?,last_used=? WHERE id=?",[$id,$o['expires_at'],$this->now(),$va['id']]);
            $this->rows('INSERT INTO web_va_allocations(va_id,order_id,account_id,amount,allocated_at,expires_at) VALUES(?,?,?,?,?,?)',[$va['id'],$id,$account,$amount,$this->now(),$o['expires_at']]);
            $this->rows('INSERT IGNORE INTO web_va_amount_owners(va_id,amount,account_id) VALUES(?,?,?)',[$va['id'],$amount,$account]);
            $this->rows('UPDATE web_coin_accounts SET last_order_at=? WHERE account_id=?',[$this->now(),$account]);return $id;
        });return $this->getOrder($account,$id);
    }
    private function method(): int {
        $this->rows("INSERT INTO web_payment_methods(code,display_name,bank_code,bank_bin,bank_account_number,bank_account_name,verification_mode,provider_code,is_active) VALUES('sepay-mb','SePay MBBank',?,?,?,?,'trusted_provider','sepay',1) ON DUPLICATE KEY UPDATE code=code",[$this->config['bank_code'],$this->config['bank_bin'],$this->config['bank_account'],$this->config['account_name']]);
        return (int)$this->one("SELECT id FROM web_payment_methods WHERE code='sepay-mb'")['id'];
    }
    public function getOrder(int $account,int $id): array {
        $o=$this->one('SELECT o.*,f.kind,f.coins,f.review_reason,a.bank_account_number_snapshot AS va,a.bank_account_name_snapshot AS holder,a.qr_payload FROM web_orders o JOIN web_order_finance f ON f.order_id=o.id LEFT JOIN web_payment_attempts a ON a.order_id=o.id WHERE o.id=? AND o.game_account_id=?',[$id,$account]);
        if(!$o)throw new PaymentError('Không tìm thấy đơn của tài khoản này.');
        $policy=json_decode($this->one('SELECT policy FROM web_order_finance WHERE order_id=?',[$id])['policy'],true,512,JSON_THROW_ON_ERROR);
        if(($policy['type']??'')==='svip')$o['svip']=['days'=>$policy['days'],'expires_on'=>$policy['expires_on']];
        $o['wallet']=$this->one('SELECT balance,total_coin,streak,first_order_id,last_day FROM web_coin_accounts WHERE account_id=?',[$account]);
        if($o['wallet']&&$o['wallet']['last_day']!==null&&$o['wallet']['last_day']<(new \DateTimeImmutable($this->now()))->modify('-1 day')->format('Y-m-d'))$o['wallet']['streak']=0;
        $o['rewards']=$this->rows('SELECT r.reward_code_snapshot,r.game_item_template_id_snapshot,r.quantity_snapshot,t.name reward_name,d.status,d.last_error_code FROM web_order_items i JOIN web_order_rewards r ON r.order_item_id=i.id JOIN web_reward_deliveries d ON d.order_reward_id=r.id LEFT JOIN item_template t ON t.id=r.game_item_template_id_snapshot WHERE i.order_id=?',[$id]);
        if($o['status']!=='pending_payment')$o['qr_payload']=null;$o['server_now']=$this->now();return $o;
    }
    public function cancel(int $account,int $id): array {
        $this->tx(function()use($account,$id){
            $v=$this->one('SELECT v.* FROM web_virtual_accounts v JOIN web_orders o ON o.id=v.order_id WHERE o.id=? AND o.game_account_id=? FOR UPDATE',[$id,$account]);
            $o=$this->one('SELECT * FROM web_orders WHERE id=? AND game_account_id=? FOR UPDATE',[$id,$account]);if(!$o)throw new PaymentError('Không tìm thấy đơn.');
            if($o['status']!=='pending_payment')return;if(!$v||$v['state']!=='RESERVED')throw new PaymentError('Đơn cần đối soát.');$this->release($v,'cancelled',$this->settings()['settings']);
        });return $this->getOrder($account,$id);
    }
    private function enqueue(array $order,array $rewards): void {
        $item=$this->one('SELECT id FROM web_order_items WHERE order_id=? ORDER BY id LIMIT 1',[$order['id']]);
        foreach(Rules::rewards($rewards) as $r) {
            $type=$r['id']>=0?'item':[-1=>'gold',-2=>'gem',-3=>'ruby',-4=>'coupon'][$r['id']];
            $this->rows("INSERT INTO web_order_rewards(order_item_id,reward_code_snapshot,game_item_template_id_snapshot,quantity_snapshot,target_type_snapshot,item_options_snapshot_json) VALUES(?,?,?,?,'player',?)",[$item['id'],$type,$r['id']>=0?$r['id']:null,$r['quantity'],$r['options']===null?null:$this->json($r['options'])]);
            $reward=(int)$this->db->lastInsertId();
            $this->rows("INSERT INTO web_reward_deliveries(order_reward_id,game_account_id,game_player_id,delivery_key,created_at,updated_at) VALUES(?,?,?,?,?,?)",[$reward,$order['game_account_id'],$order['game_player_id'],'web-reward-'.$reward,$this->now(),$this->now()]);
        }
    }
    private function claim(array $order,string $kind,array $tier,string $period): void {
        $key=hash('sha256',$order['game_account_id'].'|'.$kind.'|'.$tier['id'].'|'.$period);
        if($this->one('SELECT claim_key FROM web_deposit_reward_claims WHERE claim_key=?',[$key]))return;
        $this->rows('INSERT INTO web_deposit_reward_claims(claim_key,account_id,order_id,kind,tier_id,period_key,rewards,created_at) VALUES(?,?,?,?,?,?,?,?)',[$key,$order['game_account_id'],$order['id'],$kind,$tier['id'],$period,$this->json($tier['rewards']),$this->now()]);
        $this->enqueue($order,$tier['rewards']);
    }
    private function credit(array $order,array $bank,string $mode,string $admin='',string $reason=''): void {
        $id=(int)$order['id'];$account=(int)$order['game_account_id'];$wallet=$this->wallet($account,true);
        if($this->one('SELECT id FROM web_coin_ledger WHERE entry_key=?',['deposit-'.$id])) {
            if(!$this->one('SELECT id FROM web_payment_matches WHERE order_id=? AND bank_transaction_id=?',[$id,$bank['id']]))throw new PaymentError('Đơn đã nhận một giao dịch khác.');
            return;
        }
        if($this->one('SELECT id FROM web_payment_matches WHERE bank_transaction_id=? OR order_id=?',[$bank['id'],$id]))throw new PaymentError('Giao dịch hoặc đơn đã được ghi nhận.');
        if(!in_array($order['status'],['pending_payment','expired','cancelled'],true))throw new PaymentError('Đơn không còn nhận thanh toán.');
        $meta=$this->one('SELECT * FROM web_order_finance WHERE order_id=?',[$id]);$policy=json_decode($meta['policy'],true,512,JSON_THROW_ON_ERROR);$coins=(int)$meta['coins'];
        $attempt=$this->one('SELECT id FROM web_payment_attempts WHERE order_id=?',[$id]);if(!$attempt)throw new PaymentError('Thiếu lượt thanh toán.');
        // Manual review still requires exact actual bank money. Never manufacture a success.
        if((int)$bank['amount_vnd']!==(int)$order['total_vnd'])throw new PaymentError('Số tiền lệch mốc: giữ đối soát; hoàn/đổi mốc phải xử lý riêng, không cộng tự động.');
        $this->rows("INSERT INTO web_payment_matches(order_id,payment_attempt_id,bank_transaction_id,matched_amount_vnd,match_method,match_status,review_notes) VALUES(?,?,?,?,?,'confirmed',?)",[$id,$attempt['id'],$bank['id'],$bank['amount_vnd'],$mode,$reason]);
        // A successful deposit day is the day credit is durably confirmed, including
        // manual reviews. Bank time is retained independently for VA attribution.
        [$day,$streak,$daily,$eligible]=Rules::progression($wallet,$this->now(),$coins);
        $balance=(int)$wallet['balance']+$coins;$total=(int)$wallet['total_coin']+$coins;
        if($balance>9_000_000_000_000_000||$total>9_000_000_000_000_000)throw new PaymentError('Vượt giới hạn sổ Coin.');
        $this->rows('UPDATE web_coin_accounts SET balance=?,total_coin=?,total_vnd=total_vnd+?,first_order_id=COALESCE(first_order_id,?),last_day=?,streak=?,daily_coin=? WHERE account_id=?',[$balance,$total,$bank['amount_vnd'],$id,$day,$streak,$daily,$account]);
        $this->rows("INSERT INTO web_coin_ledger(account_id,entry_key,order_id,delta,balance_after,kind,created_at) VALUES(?,?,?,?,?,'deposit',?)",[$account,'deposit-'.$id,$id,$coins,$balance,$this->now()]);
        if($wallet['first_order_id']===null) {
            $best=null;foreach($policy['first'] as $t)if($coins>=$t['coin']&&($best===null||$t['coin']>$best['coin']))$best=$t;
            if($best)$this->claim($order,'first',$best,'once');
        }
        foreach($policy['normal'] as $t)if($total>=$t['coin'])$this->claim($order,'normal',$t,'lifetime');
        $vipDay=0;foreach($policy['vip'] as $t)if($t['day']<=$streak)$vipDay=max($vipDay,$t['day']);
        if($eligible&&$streak>=2)foreach($policy['vip'] as $t)if($t['day']===$vipDay&&$daily>=$t['coin'])$this->claim($order,'vip',$t,$day);
        $pending=$this->one('SELECT COUNT(*) n FROM web_order_items i JOIN web_order_rewards r ON r.order_item_id=i.id WHERE i.order_id=?',[$id])['n'];
        $this->rows('UPDATE web_orders SET status=?,paid_at=?,completed_at=?,updated_at=? WHERE id=?',[$pending?'pending_delivery':'completed',$this->now(),$pending?null:$this->now(),$this->now(),$id]);
        $this->rows("UPDATE web_payment_attempts SET status='matched',matched_at=? WHERE id=?",[$this->now(),$attempt['id']]);
        $this->rows("UPDATE web_bank_transactions SET verification_status='verified' WHERE id=?",[$bank['id']]);
        $this->rows('UPDATE web_bank_transaction_details SET review_reason=NULL WHERE transaction_id=?',[$bank['id']]);
        $this->rows('UPDATE web_order_finance SET review_reason=NULL WHERE order_id=?',[$id]);
        $va=$this->one('SELECT * FROM web_virtual_accounts WHERE order_id=?',[$id]);if($va&&$va['state']==='RESERVED')$this->release($va,'paid',$policy);
        if($mode==='manual')$this->audit('match',$admin,['transaction'=>$bank['id'],'order'=>$id,'account'=>$account,'amount'=>$bank['amount_vnd'],'reason'=>$reason,'before'=>$order['status'],'after'=>$pending?'pending_delivery':'completed']);
    }
    public function exchange(int $account,string $sku,string $key,?array $svipQuote=null): array {
        $this->enabled();$id=$this->tx(function()use($account,$sku,$key,$svipQuote){
            $w=$this->wallet($account,true);
            $old=$this->one('SELECT order_id FROM web_order_finance WHERE request_key=?',[$key]);if($old){$o=$this->getOrder($account,(int)$old['order_id']);if($o['kind']!=='exchange')throw new PaymentError('Mã lượt đã dùng.');return (int)$old['order_id'];}
            $settings=$this->settings()['settings'];if(!($settings['exchange_enabled']??true))throw new PaymentError('Đổi Coin đang tạm đóng.');
            if($sku==='svip-30d')return $this->exchangeSvip($account,$w,$settings['svip'],$key,$svipQuote);
            $offer=null;foreach($settings['exchange'] as $v)if($v['id']===$sku)$offer=$v;
            if(!$offer||$offer['rewards']===[])throw new PaymentError('Gói đổi không khả dụng.');
            $this->validateCatalog($offer['rewards']);if((int)$w['balance']<$offer['cost'])throw new PaymentError('Không đủ Coin.');
            $o=$this->order($account,$offer['cost'],'exchange',-$offer['cost'],$offer,$key,null);
            $balance=(int)$w['balance']-$offer['cost'];$this->rows('UPDATE web_coin_accounts SET balance=? WHERE account_id=?',[$balance,$account]);
            $this->rows("INSERT INTO web_coin_ledger(account_id,entry_key,order_id,delta,balance_after,kind,created_at) VALUES(?,?,?,?,?,'exchange',?)",[$account,'exchange-'.$o['id'],$o['id'],-$offer['cost'],$balance,$this->now()]);
            $this->enqueue($o,$offer['rewards']);return (int)$o['id'];
        });return $this->getOrder($account,$id);
    }
    private function exchangeSvip(int $account,array $wallet,array $offer,string $key,?array $quote): int {
        $offer=Rules::svip($offer);
        if($quote!==null&&(Rules::integer($quote['cost']??null,1,1_000_000_000_000)!==$offer['cost']||Rules::integer($quote['days']??null,1,3650)!==$offer['days']))
            throw new PaymentError('Giá hoặc số ngày SVIP vừa thay đổi. Hãy tải lại trang và xác nhận gói mới; chưa trừ Coin.');
        if(!$offer['enabled'])throw new PaymentError('Gói SVIP đang tạm ngừng bán. SVIP đã mua vẫn được điểm danh.');
        if(!$this->svipStatus($account)['available'])throw new PaymentError('Chưa cập nhật dữ liệu SVIP. Hãy chạy launcher server mới trước.');
        if((int)$wallet['balance']<$offer['cost'])throw new PaymentError('Không đủ Coin.');
        $this->validateCatalog($offer['rewards']);
        $at=$this->now();$today=Rules::day($at);
        $this->rows('INSERT IGNORE INTO web_svip_accounts(account_id,expires_on,updated_at) VALUES(?,?,?)',[$account,$today,$at]);
        $current=$this->one('SELECT expires_on FROM web_svip_accounts WHERE account_id=? FOR UPDATE',[$account])['expires_on'];
        $expires=(new \DateTimeImmutable(max($today,$current)))->modify('+'.$offer['days'].' days')->format('Y-m-d');
        if(strlen($expires)!==10||$expires>'9999-12-31')throw new PaymentError('Vượt giới hạn thời hạn SVIP.');
        $policy=['type'=>'svip','previous_expires_on'=>$current,'expires_on'=>$expires]+$offer;
        $o=$this->order($account,$offer['cost'],'exchange',-$offer['cost'],$policy,$key,null);
        $id=(int)$o['id'];$balance=(int)$wallet['balance']-$offer['cost'];
        $this->rows('UPDATE web_coin_accounts SET balance=? WHERE account_id=?',[$balance,$account]);
        $this->rows("INSERT INTO web_coin_ledger(account_id,entry_key,order_id,delta,balance_after,kind,created_at) VALUES(?,?,?,?,?,'exchange',?)",[$account,'exchange-'.$id,$id,-$offer['cost'],$balance,$at]);
        $this->rows('UPDATE web_svip_accounts SET expires_on=?,last_order_id=?,updated_at=? WHERE account_id=?',[$expires,$id,$at,$account]);
        $this->rows("UPDATE web_order_items SET sku_snapshot='SVIP',name_snapshot=? WHERE order_id=?",['SVIP +'.$offer['days'].' ngày',$id]);
        $this->rows("UPDATE web_orders SET status='completed',completed_at=?,updated_at=? WHERE id=?",[$at,$at,$id]);
        return $id;
    }
    public function svipStatus(int $account): array {
        $today=Rules::day($this->now());
        try {
            $row=$this->one('SELECT s.expires_on,EXISTS(SELECT 1 FROM web_svip_daily_claims c WHERE c.account_id=s.account_id AND c.claim_day=?) claimed_today FROM web_svip_accounts s WHERE s.account_id=?',[$today,$account]);
        }catch(\PDOException $e){
            if((int)($e->errorInfo[1]??0)!==1146)throw $e;
            return ['available'=>false,'expires_on'=>null,'remaining_days'=>0,'claimed_today'=>false];
        }
        $end=$row['expires_on']??null;
        return ['available'=>true,'expires_on'=>$end,'remaining_days'=>$end&&$end>$today?(int)(new \DateTimeImmutable($today))->diff(new \DateTimeImmutable($end))->days:0,'claimed_today'=>(bool)($row['claimed_today']??false)];
    }
    public function normalize(array $p,string $source): array {
        $api=$source==='api';$direction=$p[$api?'transfer_type':'transferType']??'';
        if(!in_array($direction,['in','out'],true))throw new PaymentError('Thiếu chiều giao dịch.');
        $bank=(string)($p[$api?'account_number':'accountNumber']??'');
        if($bank!==$this->config['bank_account']||($api&&($p['bank_account_id']??'')!==$this->config['bank_id']))throw new PaymentError('Sai tài khoản ngân hàng.');
        $gateway=strtoupper(preg_replace('/[^a-zA-Z]/','',(string)($p[$api?'bank_brand_name':'gateway']??'')));
        if(!in_array($gateway,['MB','MBBANK'],true))throw new PaymentError('Sai ngân hàng.');
        $id=(string)($p['id']??'');if($id===''||strlen($id)>100)throw new PaymentError('Thiếu ID SePay.');
        $amount=Rules::integer($p[$api?($direction==='in'?'amount_in':'amount_out'):'transferAmount']??null,1,100_000_000_000);
        $raw=$p[$api?'transaction_date':'transactionDate']??null;
        if(!is_string($raw)||!preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/D',$raw))throw new PaymentError('Thời gian ngân hàng không hợp lệ.');
        $date=\DateTimeImmutable::createFromFormat('!Y-m-d H:i:s',$raw,new \DateTimeZone('Asia/Ho_Chi_Minh'));
        if(!$date||$date->format('Y-m-d H:i:s')!==$raw)throw new PaymentError('Thời gian ngân hàng không hợp lệ.');
        $va=(string)($p[$api?'va':'subAccount']??'');if(!preg_match('/^[a-zA-Z0-9]{0,40}$/D',$va))throw new PaymentError('VA không hợp lệ.');
        $ref=trim((string)($p[$api?'reference_number':'referenceCode']??''));if(strlen($ref)>160)throw new PaymentError('Mã ngân hàng quá dài.');
        return ['id'=>$id,'source'=>$source,'direction'=>$direction,'amount'=>$amount,'at'=>$raw,'va'=>$va,'ref'=>$ref,'content'=>mb_substr((string)($p[$api?'transaction_content':'content']??''),0,255)];
    }
    public function ingest(array $payload,string $source): array {
        $this->enabled();$n=$this->normalize($payload,$source);
        return $this->tx(function()use($n){
            // All ingest paths take VA -> bank transaction -> order -> wallet locks.
            $va=$n['va']!==''?$this->one('SELECT * FROM web_virtual_accounts WHERE bank_id=? AND va=? FOR UPDATE',[$this->config['bank_id'],$n['va']]):null;
            $event=$sourceKey=$n['source'].':'.$n['id'];
            $canonical=hash('sha256',$this->config['bank_id'].'|'.$n['direction'].'|'.($n['ref']!==''?'ref:'.$n['ref']:$sourceKey));
            $safe=$this->json($n);
            $this->rows("INSERT IGNORE INTO web_payment_events(provider_code,event_key,event_type,signature_valid,processing_status,safe_payload_json,payload_sha256) VALUES('sepay',?,'bank_transaction',1,'verified',?,?)",[$event,$safe,hash('sha256',$safe)]);
            $this->rows("INSERT IGNORE INTO web_bank_transactions(source_provider,source_transaction_key,bank_reference,direction,amount_vnd,transfer_content,transaction_at) VALUES('sepay',?,?,?,?,?,?)",[$canonical,$n['ref']?:null,$n['direction']==='in'?'credit':'debit',$n['amount'],$n['content'],$n['at']]);
            $bank=$this->one("SELECT * FROM web_bank_transactions WHERE source_provider='sepay' AND source_transaction_key=? FOR UPDATE",[$canonical]);
            $detail=$this->one('SELECT * FROM web_bank_transaction_details WHERE transaction_id=?',[$bank['id']]);
            if(!$detail)$this->rows('INSERT INTO web_bank_transaction_details(transaction_id,bank_id,va,source_id,source_kind) VALUES(?,?,?,?,?)',[$bank['id'],$this->config['bank_id'],$n['va']?:null,$n['id'],$n['source']]);
            if((int)$bank['amount_vnd']!==$n['amount']||($detail&&($detail['va']??'')!==$n['va'])||substr($bank['transaction_at'],0,19)!==$n['at']) {
                $this->review((int)$bank['id'],'conflicting_provider_payload');return ['review'=>true,'id'=>$bank['id']];
            }
            if($bank['verification_status']==='verified')return ['duplicate'=>true,'id'=>$bank['id']];
            $reason=null;$order=null;
            if($n['direction']!=='in')$reason='outgoing';
            elseif($n['ref']==='')$reason='missing_common_reference';
            elseif(!$va)$reason='unknown_or_main_account';
            elseif($n['at']>$this->now())$reason='future_bank_time';
            else {
                $orders=$this->rows("SELECT o.* FROM web_va_allocations a JOIN web_orders o ON o.id=a.order_id WHERE a.va_id=? AND a.amount=? AND a.allocated_at<=? AND a.expires_at>=? AND (a.released_at IS NULL OR a.released_at>=?) FOR UPDATE",[$va['id'],$n['amount'],$n['at'],$n['at'],$n['at']]);
                if(count($orders)!==1)$reason=count($orders)>1?'ambiguous_history':'late_cancelled_or_amount_mismatch';
                else {
                    $order=$orders[0];
                    if(!in_array($order['status'],['pending_payment','expired'],true))$reason='order_already_closed';
                    elseif(!$this->one('SELECT id FROM account WHERE id=? AND ban=0',[$order['game_account_id']]))$reason='account_unavailable';
                }
            }
            if($reason===null)$this->credit($order,$bank,'automatic');
            else {
                $this->review((int)$bank['id'],$reason);
                if($va&&$va['state']==='RESERVED')$this->rows('UPDATE web_order_finance SET review_reason=? WHERE order_id=?',[$reason,$va['order_id']]);
            }
            $this->rows("UPDATE web_payment_events SET processing_status='processed',processed_at=? WHERE provider_code='sepay' AND event_key=?",[$this->now(),$event]);
            return ['id'=>$bank['id'],'review'=>$reason!==null,'reason'=>$reason];
        });
    }
    private function review(int $id,string $reason): void {
        $this->rows('UPDATE web_bank_transaction_details SET review_reason=? WHERE transaction_id=?',[$reason,$id]);
    }
    public function manualMatch(int $transaction,int $orderId,string $reason,string $admin): array {
        if(mb_strlen(trim($reason))<10||mb_strlen($reason)>500)throw new PaymentError('Cần lý do đối soát 10–500 ký tự.');
        return $this->tx(function()use($transaction,$orderId,$reason,$admin){
            $this->rows('SELECT v.id FROM web_virtual_accounts v JOIN web_order_finance f ON f.va_id=v.id WHERE f.order_id=? FOR UPDATE',[$orderId]);
            $b=$this->one("SELECT * FROM web_bank_transactions WHERE id=? AND direction='credit' AND source_provider='sepay' FOR UPDATE",[$transaction]);
            $o=$this->one("SELECT o.* FROM web_orders o JOIN web_order_finance f ON f.order_id=o.id WHERE o.id=? AND f.kind='deposit' FOR UPDATE",[$orderId]);
            if(!$b||!$o)throw new PaymentError('Thiếu giao dịch thực hoặc đơn nạp.');
            $details=$this->one('SELECT bank_id FROM web_bank_transaction_details WHERE transaction_id=?',[$transaction]);
            if(!$details||$details['bank_id']!==$this->config['bank_id']||empty($b['bank_reference']))throw new PaymentError('Cần giao dịch đúng ngân hàng và có mã tham chiếu chung trước khi đối soát.');
            $this->credit($o,$b,'manual',$admin,$reason);return ['message'=>'Đã đối soát và ghi Coin; quà game nằm trong hàng đợi bền vững.'];
        });
    }
    public function syncVas(SepayClient $client): array {
        return $this->syncLock('va',function()use($client){
            $rows=$client->pages('/bank-accounts/'.rawurlencode($this->config['bank_id']).'/va');
            if($rows===[])throw new PaymentError('API trả danh sách rỗng; giữ nguyên kho VA hiện có.');
            $seen=[];foreach($rows as $r) {
                if(($r['bank_account_id']??'')!==$this->config['bank_id']||!preg_match('/^[a-zA-Z0-9-]{1,40}$/D',(string)($r['id']??''))||!preg_match('/^[a-zA-Z0-9]{1,40}$/D',(string)($r['va']??'')))throw new PaymentError('Danh sách VA không nhất quán; giữ kho cũ.');
                if(isset($seen[$r['id']]))throw new PaymentError('Phân trang VA trả trùng ID; giữ kho cũ.');$seen[$r['id']]=true;
            }
            $this->tx(function()use($rows,$seen){
                foreach($rows as $r) {
                    $active=(int)($r['active']??0)===1&&(int)($r['official']??0)===1&&(int)($r['static']??0)===1;
                    $this->rows('INSERT INTO web_virtual_accounts(id,bank_id,va,bank_active,label,synced_at) VALUES(?,?,?,?,?,?) ON DUPLICATE KEY UPDATE bank_active=VALUES(bank_active),label=VALUES(label),synced_at=VALUES(synced_at)',[$r['id'],$r['bank_account_id'],$r['va'],(int)$active,mb_substr((string)($r['label']??''),0,150),$this->now()]);
                }
                foreach($this->rows('SELECT id FROM web_virtual_accounts WHERE bank_id=? FOR UPDATE',[$this->config['bank_id']]) as $v)if(!isset($seen[$v['id']]))$this->rows('UPDATE web_virtual_accounts SET bank_active=0 WHERE id=?',[$v['id']]);
            });return ['message'=>'Đã đồng bộ đầy đủ '.count($rows).' VA.','count'=>count($rows)];
        });
    }
    public function reconcile(SepayClient $client): array {
        return $this->syncLock('transactions',function()use($client){
            $last=$this->one("SELECT cursor_at FROM web_payment_sync WHERE name='transactions'")['cursor_at']??($this->config['start_at']??$this->now());
            $from=date('Y-m-d H:i:s',strtotime($last.' -1 day'));$until=$this->now();
            $rows=$client->pages('/transactions',['bank_account_id'=>$this->config['bank_id'],'transaction_date_from'=>$from,'transaction_date_to'=>$until,'transaction_date_sort'=>'asc']);
            foreach($rows as $r)$this->ingest($r,'api');
            // Advance only after EVERY page and event is durably handled. Overlap absorbs delayed data.
            $this->rows("UPDATE web_payment_sync SET cursor_at=? WHERE name='transactions'",[$until]);return ['message'=>'Đã đối soát '.count($rows).' giao dịch.'];
        });
    }
    private function syncLock(string $name,\Closure $work): array {
        $lock='nro-pay-'.substr(hash('sha256',$this->db->query('SELECT DATABASE()')->fetchColumn().'|'.$name),0,40);
        if((int)$this->db->query('SELECT GET_LOCK('.$this->db->quote($lock).',0)')->fetchColumn()!==1)throw new PaymentError('Tác vụ đồng bộ đang chạy.');
        try {
            $this->rows('INSERT IGNORE INTO web_payment_sync(name) VALUES(?)',[$name]);
            try{$result=$work();$this->rows('UPDATE web_payment_sync SET last_success=?,last_error=NULL,next_run=NULL WHERE name=?',[$this->now(),$name]);return $result;}
            catch(\Throwable $e){$this->rows('UPDATE web_payment_sync SET last_error=?,next_run=? WHERE name=?',[mb_substr($e instanceof PaymentError?$e->getMessage():'Đồng bộ lỗi; kiểm tra log máy chủ.',0,150),date('Y-m-d H:i:s',strtotime($this->now().' +5 minutes')),$name]);throw $e;}
        }finally{$this->db->query('SELECT RELEASE_LOCK('.$this->db->quote($lock).')');}
    }
    public function tick(SepayClient $client,bool $force=false): array {
        $this->expire();$result=[];
        foreach(['va','transactions'] as $kind) {
            $s=$this->one('SELECT * FROM web_payment_sync WHERE name=?',[$kind]);
            if(!$force&&$s&&(($s['next_run']&&$s['next_run']>$this->now())||($s['last_success']&&strtotime($this->now())-strtotime($s['last_success'])<($kind==='va'?3600:300))))continue;
            $result[$kind]=$kind==='va'?$this->syncVas($client):$this->reconcile($client);
        }return $result;
    }
    public function setVa(string $id,bool $enabled,string $admin): array {
        return $this->tx(function()use($id,$enabled,$admin){
            $old=$this->one('SELECT * FROM web_virtual_accounts WHERE id=? FOR UPDATE',[$id]);if(!$old)throw new PaymentError('Không có VA.');
            if($enabled&&!(int)$old['bank_active'])throw new PaymentError('VA không còn hợp lệ phía SePay.');
            $this->rows('UPDATE web_virtual_accounts SET admin_enabled=? WHERE id=?',[(int)$enabled,$id]);$this->audit('va',$admin,['id'=>$id,'before'=>$old['admin_enabled'],'after'=>(int)$enabled]);return ['message'=>'Đã cập nhật quyền cấp mới; không giải phóng đơn đang dùng.'];
        });
    }
    public function retryDelivery(int $id,string $reason,string $admin): array {
        if(mb_strlen(trim($reason))<10)throw new PaymentError('Cần lý do thử cấp lại.');
        return $this->tx(function()use($id,$reason,$admin){
            $d=$this->one('SELECT * FROM web_reward_deliveries WHERE id=? FOR UPDATE',[$id]);if(!$d)throw new PaymentError('Không có lượt cấp.');
            if(!in_array($d['status'],['pending','retry','failed'],true))throw new PaymentError('Không thể cấp lại lượt đã hoàn tất/đang xử lý.');
            $this->rows("UPDATE web_reward_deliveries SET status='pending',next_retry_at=NULL WHERE id=?",[$id]);$this->audit('retry',$admin,['delivery'=>$id,'before'=>$d['status'],'reason'=>$reason]);return ['message'=>'Đã đưa cùng lượt cấp về hàng đợi; không tạo phần thưởng mới.'];
        });
    }
    public function account(int $id,int $historyPage=1): array {
        $historyPage=Rules::integer($historyPage,1,10000);$offset=($historyPage-1)*50;
        $this->expire();$w=$this->wallet($id);$s=$this->settings()['settings'];$today=Rules::day($this->now());
        if($w['last_day']!==$today&&$w['last_day']!==(new \DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d'))$w['streak']=0;
        $wanted=[];foreach(['first','normal','vip','exchange'] as $kind)foreach($s[$kind] as $tier)foreach($tier['rewards'] as $r)if($r['id']>=0)$wanted[$r['id']]=true;
        foreach($s['svip']['rewards'] as $r)if($r['id']>=0)$wanted[$r['id']]=true;
        $names=[];if($wanted)foreach($this->rows('SELECT id,name FROM item_template WHERE id IN('.implode(',',array_fill(0,count($wanted),'?')).')',array_keys($wanted)) as $item)$names[$item['id']]=$item['name'];
        $data=['enabled'=>(bool)$this->config['enabled']&&($s['accept_orders']??true),'exchange_enabled'=>(bool)$this->config['enabled']&&($s['exchange_enabled']??true),'wallet'=>$w,'settings'=>$s,'catalog_names'=>$names,'history_page'=>$historyPage,'pending'=>$this->one("SELECT o.id FROM web_orders o JOIN web_order_finance f ON f.order_id=o.id WHERE o.game_account_id=? AND f.kind='deposit' AND o.status='pending_payment' ORDER BY o.id DESC LIMIT 1",[$id]),
            'orders'=>$this->rows('SELECT o.id,o.order_code,o.total_vnd,o.status,o.created_at,f.kind,f.coins FROM web_orders o JOIN web_order_finance f ON f.order_id=o.id WHERE o.game_account_id=? ORDER BY o.id DESC LIMIT 50 OFFSET '.$offset,[$id]),
            'ledger'=>$this->rows('SELECT order_id,delta,balance_after,kind,created_at FROM web_coin_ledger WHERE account_id=? ORDER BY id DESC LIMIT 50 OFFSET '.$offset,[$id]),
            'claims'=>$this->rows('SELECT kind,tier_id,period_key,rewards,created_at FROM web_deposit_reward_claims WHERE account_id=? ORDER BY created_at DESC,claim_key DESC LIMIT 50 OFFSET '.$offset,[$id])];
        $data['svip']=$this->svipStatus($id);
        $data['has_more']=max(count($data['orders']),count($data['ledger']),count($data['claims']))===50;return $data;
    }
    public function top(): array {
        return $this->rows('SELECT p.name,w.total_vnd FROM web_coin_accounts w JOIN player p ON p.id=(SELECT MIN(p2.id) FROM player p2 WHERE p2.account_id=w.account_id) JOIN account a ON a.id=w.account_id WHERE w.total_vnd>0 AND a.ban=0 ORDER BY w.total_vnd DESC,w.account_id LIMIT 10');
    }
    public function report(array $filters=[]): array {
        $from=(string)($filters['from']??'2000-01-01');$to=(string)($filters['to']??'2099-12-31');
        foreach([$from,$to] as $date){$parsed=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);if(!$parsed||$parsed->format('Y-m-d')!==$date||$date<'2000-01-01'||$date>'2099-12-31')throw new PaymentError('Ngày lọc không hợp lệ.');}
        if($from>$to)throw new PaymentError('Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.');
        $days=(int)(new \DateTimeImmutable($from))->diff(new \DateTimeImmutable($to))->days;
        $bucket=$days<=93?'day':($days<=1096?'month':'year');
        $format=match($bucket){'day'=>'%Y-%m-%d','month'=>'%Y-%m',default=>'%Y'};
        $q=mb_substr((string)($filters['q']??''),0,100);$like='%'.$q.'%';
        $status=(string)($filters['status']??'');if(!in_array($status,['','pending_payment','pending_delivery','completed','expired','cancelled','failed'],true))throw new PaymentError('Trạng thái lọc không hợp lệ.');
        $review=($filters['review']??'')==='1';
        $kind=(string)($filters['kind']??'');if(!in_array($kind,['','deposit','exchange'],true))throw new PaymentError('Loại giao dịch không hợp lệ.');
        $page=Rules::integer($filters['page']??1,1,10000);$offset=($page-1)*200;$smallOffset=($page-1)*100;
        return $this->settings()+['page'=>$page,
            'revenue_chart'=>['from'=>$from,'to'=>$to,'bucket'=>$bucket,'points'=>$this->rows("SELECT DATE_FORMAT(o.paid_at,'$format') period,COUNT(*) orders,SUM(o.total_vnd) revenue FROM web_orders o JOIN web_order_finance f ON f.order_id=o.id WHERE f.kind='deposit' AND o.paid_at>=? AND o.paid_at<DATE_ADD(?,INTERVAL 1 DAY) GROUP BY period ORDER BY period",[$from,$to])],
            'summary'=>$this->one("SELECT COUNT(*) deposits,COALESCE(SUM(CASE WHEN o.paid_at IS NOT NULL THEN o.total_vnd ELSE 0 END),0) revenue,SUM(o.status='pending_payment') waiting,SUM(o.status='expired') expired,SUM(o.status='pending_delivery') delivering FROM web_orders o JOIN web_order_finance f ON f.order_id=o.id WHERE f.kind='deposit' AND o.created_at>=? AND o.created_at<DATE_ADD(?,INTERVAL 1 DAY)",[$from,$to]),
            'va_counts'=>$this->rows('SELECT state,bank_active,admin_enabled,COUNT(*) total FROM web_virtual_accounts GROUP BY state,bank_active,admin_enabled'),
            'confirmed_revenue'=>$this->one("SELECT COALESCE(SUM(o.total_vnd),0) total FROM web_orders o JOIN web_order_finance f ON f.order_id=o.id WHERE f.kind='deposit' AND o.paid_at>=? AND o.paid_at<DATE_ADD(?,INTERVAL 1 DAY)",[$from,$to])['total'],
            'bank_summary'=>$this->one("SELECT COUNT(*) transactions,COALESCE(SUM(CASE WHEN b.direction='credit' THEN b.amount_vnd ELSE 0 END),0) money_in,SUM(b.direction='credit' AND (b.verification_status='manual_pending' OR d.review_reason IS NOT NULL)) review FROM web_bank_transactions b LEFT JOIN web_bank_transaction_details d ON d.transaction_id=b.id WHERE b.source_provider='sepay' AND b.transaction_at>=? AND b.transaction_at<DATE_ADD(?,INTERVAL 1 DAY)",[$from,$to]),
            'sync'=>$this->rows('SELECT * FROM web_payment_sync'),
            'vas'=>$this->rows('SELECT v.*,a.username,o.total_vnd FROM web_virtual_accounts v LEFT JOIN web_orders o ON o.id=v.order_id LEFT JOIN account a ON a.id=o.game_account_id ORDER BY v.va'),
            'orders'=>$this->rows('SELECT o.*,f.kind,f.coins,f.review_reason,a.username,v.va FROM web_orders o JOIN web_order_finance f ON f.order_id=o.id JOIN account a ON a.id=o.game_account_id LEFT JOIN web_virtual_accounts v ON v.id=f.va_id WHERE o.created_at>=? AND o.created_at<DATE_ADD(?,INTERVAL 1 DAY) AND (o.order_code LIKE ? OR a.username LIKE ? OR v.va LIKE ?) AND (?=\'\' OR o.status=?) AND (?=\'\' OR f.kind=?) ORDER BY o.id DESC LIMIT 200 OFFSET '.$offset,[$from,$to,$like,$like,$like,$status,$status,$kind,$kind]),
            'transactions'=>$this->rows('SELECT b.*,d.va,d.review_reason,m.order_id FROM web_bank_transactions b JOIN web_bank_transaction_details d ON d.transaction_id=b.id LEFT JOIN web_payment_matches m ON m.bank_transaction_id=b.id WHERE b.transaction_at>=? AND b.transaction_at<DATE_ADD(?,INTERVAL 1 DAY) AND (COALESCE(b.bank_reference,\'\') LIKE ? OR COALESCE(d.va,\'\') LIKE ?) AND (?=0 OR b.verification_status=\'manual_pending\' OR d.review_reason IS NOT NULL) ORDER BY b.id DESC LIMIT 200 OFFSET '.$offset,[$from,$to,$like,$like,(int)$review]),
            'deliveries'=>$this->rows('SELECT d.*,p.name FROM web_reward_deliveries d LEFT JOIN player p ON p.id=d.game_player_id ORDER BY d.id DESC LIMIT 100 OFFSET '.$smallOffset),
            'allocations'=>$this->rows('SELECT a.*,v.va FROM web_va_allocations a JOIN web_virtual_accounts v ON v.id=a.va_id ORDER BY a.id DESC LIMIT 100 OFFSET '.$smallOffset),
            'audit'=>$this->rows("SELECT action,details_json,created_at FROM web_audit_logs WHERE action LIKE 'payment.%' ORDER BY id DESC LIMIT 100 OFFSET ".$smallOffset)];
    }
}

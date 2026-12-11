<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use NroPayments\{PaymentService,Rules,SepayClient,PaymentError};

$db=new PDO('mysql:host=127.0.0.1;port=23317;dbname=nro_payments_qa;charset=utf8mb4','root','');
if($db->query('SELECT DATABASE()')->fetchColumn()!=='nro_payments_qa'||(int)$db->query('SELECT @@port')->fetchColumn()!==23317)throw new RuntimeException('Disposable payment QA required');
$db->exec("SET SESSION sql_mode=''");$checks=0;
function check(bool $ok,string $label):void {global $checks;$checks++;if(!$ok)throw new RuntimeException('FAIL '.$label);}
function reject(Closure $f,string $label):void {try{$f();}catch(PaymentError){check(true,$label);return;}throw new RuntimeException('Expected rejection: '.$label);}
$at='2026-12-11 10:00:00';$c=['enabled'=>true,'api_base_url'=>'https://userapi.sepay.vn/v2','api_token'=>'','bank_id'=>'qa-bank','bank_account'=>'QA000','bank_code'=>'MB','bank_bin'=>'970422','account_name'=>'QA OWNER','qr_base_url'=>'https://vietqr.app/img','content'=>'NAP GAME','start_at'=>$at];
$s=new PaymentService($db,$c,function()use(&$at){return $at;});$s->install();$s->install();
for($i=1;$i<=70;$i++)$s->rows("INSERT INTO account(id,username,password,email) VALUES(?,?,'qa','')",[$i,'qa'.$i]);
for($i=1;$i<=4;$i++)$s->rows('INSERT INTO player(id,account_id,name,gender,data_inventory,items_bag) VALUES(?,?,?,0,?,?)',[$i,$i,'Player'.$i,'[0,0,0,0,0]','[]']);
foreach([457,1693] as $i)$s->rows("INSERT INTO item_template(id,TYPE,gender,NAME,icon_id,part,is_up_to_up,power_require) VALUES(?,27,3,'QA item',1,-1,1,0)",[$i]);
$s->rows("INSERT INTO item_option_template(id,NAME) VALUES(30,'Không thể giao dịch'),(50,'Sức đánh')");
$settings=Rules::defaults();$settings['first']=[['id'=>'first','name'=>'First','coin'=>20000,'day'=>1,'rewards'=>[['id'=>457,'quantity'=>1,'options'=>[[30,1]]]]]];
$settings['normal']=[['id'=>'normal','name'=>'Normal','coin'=>20000,'day'=>1,'rewards'=>[['id'=>457,'quantity'=>2,'options'=>[]]]]];
$settings['vip']=[['id'=>'vip2','name'=>'VIP2','coin'=>20000,'day'=>2,'rewards'=>[['id'=>457,'quantity'=>3,'options'=>[]]]],['id'=>'vip3','name'=>'VIP3','coin'=>20000,'day'=>3,'rewards'=>[['id'=>457,'quantity'=>4,'options'=>[]]]]];
$s->saveSettings($settings,1,'QA admin');reject(fn()=>$s->saveSettings($settings,1,'stale'),'optimistic settings revision');
function vaClient(array $config,array $rows,int $pageSize=100):SepayClient {
    return new SepayClient($config,function(string $url)use($rows,$pageSize){parse_str(parse_url($url,PHP_URL_QUERY),$q);$page=(int)$q['page'];return [200,json_encode(['status'=>'success','data'=>array_slice($rows,($page-1)*$pageSize,$pageSize),'meta'=>['pagination'=>['current_page'=>$page,'last_page'=>max(1,(int)ceil(count($rows)/$pageSize))]]])];});
}
$vas=[];for($i=1;$i<=55;$i++)$vas[]=['id'=>'qa-va-'.$i,'va'=>'QA'.str_pad((string)$i,5,'0',STR_PAD_LEFT),'active'=>'1','official'=>1,'static'=>1,'bank_account_id'=>'qa-bank','label'=>'QA'];
$s->syncVas(vaClient($c,$vas,30));check(count($s->report()['vas'])===55,'all pages and no 50 VA cap');
reject(fn()=>$s->syncVas(vaClient($c,[])),'empty sync keeps pool');check(count($s->report()['vas'])===55,'empty did not delete');
$bad=new SepayClient($c,fn($url)=>[401,'{}']);reject(fn()=>$s->syncVas($bad),'HTTP auth failure is bounded');
check(count($s->report()['vas'])===55,'failed sync preserves pool');
function keyFor(string $x):string{return 'request-'.str_pad($x,25,'x');}
function event(array $order,string $ref,string $at,int $amount=10000):array {return ['id'=>str_replace('FT','',$ref),'gateway'=>'MBBank','transactionDate'=>$at,'accountNumber'=>'QA000','subAccount'=>$order['va'],'transferType'=>'in','transferAmount'=>$amount,'referenceCode'=>$ref,'content'=>'arbitrary user content'];}
$o=$s->create(1,10000,keyFor('cancel'));$s->cancel(1,(int)$o['id']);check($s->account(1)['wallet']['first_order_id']===null,'cancel does not consume first deposit');
$at='2026-12-11 10:06:00';$s->expire();$o=$s->create(1,10000,keyFor('first'));
$same=$s->create(1,10000,keyFor('another-tab'));check($same['id']===$o['id'],'reload/multiple tabs reuse pending order');
$other=$s->create(2,10000,keyFor('other'));check($other['va']!==$o['va'],'equal amount users have different VA');
reject(fn()=>$s->getOrder(2,(int)$o['id']),'ownership enforced');
$e=event($o,'FT001',$at);$s->ingest($e,'webhook');$w=$s->account(1)['wallet'];check((int)$w['balance']===20000,'confirmed VND credits x2 Coin');check((int)$w['first_order_id']===(int)$o['id'],'only successful bank event consumes first');
$s->ingest($e,'webhook');check((int)$s->account(1)['wallet']['balance']===20000,'duplicate webhook not double credit');
$api=['id'=>'different-api-uuid','bank_brand_name'=>'MBBank','transaction_date'=>$at,'account_number'=>'QA000','bank_account_id'=>'qa-bank','va'=>$o['va'],'transfer_type'=>'in','amount_in'=>10000,'reference_number'=>'FT001','transaction_content'=>'different content'];
$s->ingest($api,'api');check((int)$s->account(1)['wallet']['balance']===20000,'API UUID and webhook integer reconcile by bank reference');
check(count($s->account(1)['claims'])===2,'first and normal independent claims');
check(count($s->getOrder(1,(int)$o['id'])['rewards'])===2,'rewards queued durably without Java');
$ex=$s->exchange(1,'bars-10000',keyFor('exchange'));check((int)$s->account(1)['wallet']['balance']===10000,'exchange debits once');
$s->exchange(1,'bars-10000',keyFor('exchange'));check((int)$s->account(1)['wallet']['balance']===10000,'exchange request replay idempotent');
check((int)$s->account(1)['wallet']['total_coin']===20000,'spending does not reduce normal milestone progress');
reject(fn()=>$s->exchange(1,'bars-50000',keyFor('poor')),'no negative balances');
parse_str(parse_url($o['qr_payload'],PHP_URL_QUERY),$qr);check($qr['acc']===$o['va']&&$qr['acc']!=='QA000','QR encodes VA not main account');
$short=event($other,'FTSHORT',$at,9999);check($s->ingest($short,'webhook')['review'],'underpayment quarantined');
$large=event($other,'FTLARGE',$at,10001);check($s->ingest($large,'webhook')['review'],'overpayment quarantined');
$noRef=event($other,'FTNOREF',$at);unset($noRef['referenceCode']);check($s->ingest($noRef,'webhook')['review'],'missing cross-source dedupe key quarantined');
$main=event($other,'FTMAIN',$at);$main['subAccount']='';check($s->ingest($main,'webhook')['review'],'main account not auto assigned');
$out=event($other,'FTOUT',$at);$out['transferType']='out';check($s->ingest($out,'webhook')['review'],'outgoing never credited');
check((int)$s->account(2)['wallet']['balance']===0,'all uncertain bank events leave balance unchanged');
$lateOrder=$s->create(3,10000,keyFor('late'));$at='2026-12-11 10:17:00';$s->expire();$late=event($lateOrder,'FTLATE',$at);$b=$s->ingest($late,'webhook');check($b['review'],'late transfer is retained for review');
$s->manualMatch((int)$b['id'],(int)$lateOrder['id'],'QA verified sender and recipient','QA admin');check((int)$s->account(3)['wallet']['balance']===20000,'manual review credits actual stored bank payment');
$s->manualMatch((int)$b['id'],(int)$lateOrder['id'],'QA verified duplicate retry','QA admin');check((int)$s->account(3)['wallet']['balance']===20000,'manual retry cannot double credit');
$at='2026-12-12 10:00:00';$s->expire();$d2=$s->create(1,10000,keyFor('day2'));$s->ingest(event($d2,'FTDAY2',$at),'webhook');check((int)$s->account(1)['wallet']['streak']===2,'consecutive day increases VIP');
$claims=$s->account(1)['claims'];check(count(array_filter($claims,fn($r)=>$r['kind']==='vip'))===1,'day2 earns one VIP entitlement');
$at='2026-12-12 10:07:00';$s->expire();$again=$s->create(1,10000,keyFor('day2again'));$s->ingest(event($again,'FTDAY2B',$at),'webhook');check(count(array_filter($s->account(1)['claims'],fn($r)=>$r['kind']==='vip'))===1,'same day cannot repeat VIP reward');
$at='2026-12-13 10:00:00';$s->expire();$d3=$s->create(1,10000,keyFor('day3'));$s->ingest(event($d3,'FTDAY3',$at),'webhook');check((int)$s->account(1)['wallet']['streak']===3,'third consecutive day');
$at='2026-12-15 10:00:00';$s->expire();$d5=$s->create(1,10000,keyFor('skipday'));$s->ingest(event($d5,'FTSKIP',$at),'webhook');check((int)$s->account(1)['wallet']['streak']===1,'missed day resets to day1 normal');
$before=$s->rows('SELECT id,state,order_id FROM web_virtual_accounts ORDER BY id');
$s->syncVas(vaClient($c,$vas));check($s->rows('SELECT id,state,order_id FROM web_virtual_accounts ORDER BY id')===$before,'VA sync does not overwrite active/cooldown order');
$top=$s->top();check($top[0]['name']==='Player1'&&count($top)<=10,'public top uses character names and descending confirmed VND');
$s->rows('UPDATE web_virtual_accounts SET admin_enabled=0');
reject(fn()=>$s->create(4,50000,keyFor('exhausted')),'exhausted/disabled pool fails without unbounded wait');
check($s->account(4)['wallet']['first_order_id']===null,'failed creation preserves first privilege');
$s->rows('UPDATE web_virtual_accounts SET admin_enabled=1');
check((int)$s->rows("SELECT COUNT(*) n FROM web_payment_matches WHERE match_status='confirmed'")[0]['n']===6,'unique bank matches for successful deposits only');
function parallel(array $jobs):array {
    $children=[];foreach($jobs as $args){$pipes=[];$p=proc_open([PHP_BINARY,__DIR__.'/race.php',...$args],[1=>['pipe','w'],2=>['pipe','w']],$pipes);$children[]=[$p,$pipes];}
    $results=[];foreach($children as [$p,$pipes]){$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);if(proc_close($p)!==0)throw new RuntimeException('Race child failed: '.$err.$out);$results[]=json_decode($out,true,512,JSON_THROW_ON_ERROR);}return $results;
}
$jobs=[];for($i=0;$i<8;$i++)$jobs[]=['create','4','same-user-'.$i];
$r=parallel($jobs);check(count(array_unique(array_column($r,'id')))===1,'eight concurrent tabs reserve one order and one VA');
$raceId=(int)$r[0]['id'];$jobs=[];for($i=0;$i<8;$i++)$jobs[]=['ingest',(string)$raceId,'unique-hook-'.$i];parallel($jobs);
check((int)$s->account(4)['wallet']['balance']===20000,'eight concurrent events for same bank reference credit once');
$jobs=[];for($i=5;$i<=16;$i++)$jobs[]=['create',(string)$i,'different-user-'.$i];$r=parallel($jobs);
check(count(array_unique(array_column($r,'va')))===12,'twelve concurrent users never share a reserved VA');
foreach($r as $order)check(!(bool)$s->rows('SELECT a.id FROM web_va_allocations a JOIN web_order_finance f ON f.order_id=? WHERE a.va_id=f.va_id AND a.amount=? AND a.account_id<>?',[$order['id'],$order['total_vnd'],$order['game_account_id']]),'VA/amount never reused across accounts');
$at='2026-12-15 10:12:00';$apiRows=[];
foreach(array_slice($r,0,2) as $i=>$order)$apiRows[]=['id'=>'api-page-'.$i,'bank_brand_name'=>'MBBank','transaction_date'=>'2026-12-15 10:11:00','account_number'=>'QA000','bank_account_id'=>'qa-bank','va'=>$order['va'],'transfer_type'=>'in','amount_in'=>10000,'reference_number'=>'FTPAGED'.$i,'transaction_content'=>'anything'];
$failPage=new SepayClient($c,function($url)use($apiRows){parse_str(parse_url($url,PHP_URL_QUERY),$q);return (int)$q['page']===2?[503,'{}']:[200,json_encode(['status'=>'success','data'=>[$apiRows[0]],'meta'=>['pagination'=>['current_page'=>1,'last_page'=>2]]])];});
reject(fn()=>$s->reconcile($failPage),'partial API failure never advances reconciliation cursor');
check($s->rows("SELECT cursor_at FROM web_payment_sync WHERE name='transactions'")[0]['cursor_at']===null,'cursor unchanged after partial pages');
$s->reconcile(vaClient($c,$apiRows,1));
check($s->rows("SELECT cursor_at FROM web_payment_sync WHERE name='transactions'")[0]['cursor_at']===$at,'all transaction pages durably consumed before cursor');
foreach(array_slice($r,0,2) as $order)check((int)$s->account((int)$order['game_account_id'])['wallet']['balance']===20000,'paginated reconciliation credits correct account');
$wrong=event($r[2],'FTWRONGBANK',$at);$wrong['accountNumber']='WRONG';reject(fn()=>$s->ingest($wrong,'webhook'),'wrong receiving bank account rejected');
$s->rows("CREATE TRIGGER fail_exchange BEFORE INSERT ON web_reward_deliveries FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='QA reject enqueue'");
try {$s->exchange(4,'bars-10000',keyFor('rollback'));throw new RuntimeException('SQL failure not propagated');}catch(PDOException){check((int)$s->account(4)['wallet']['balance']===20000,'failed outbox enqueue rolls Coin debit back');}
$s->rows('DROP TRIGGER fail_exchange');
$paused=$s->settings();$paused['settings']['accept_orders']=false;$s->saveSettings($paused['settings'],$paused['revision'],'QA admin');
reject(fn()=>$s->create(69,10000,keyFor('paused')),'admin can pause new orders without losing existing payments');
check($s->account(4)['exchange_enabled'],'exchange remains available while new deposits paused');
$shortBank=$s->rows("SELECT id FROM web_bank_transactions WHERE bank_reference='FTSHORT'")[0]['id'];
reject(fn()=>$s->manualMatch((int)$shortBank,(int)$other['id'],'QA cannot credit incorrect money','QA admin'),'manual path cannot pretend underpayment is full payment');
$unpause=$s->settings();$unpause['settings']['accept_orders']=true;$s->saveSettings($unpause['settings'],$unpause['revision'],'QA admin');
$banOrder=$s->create(68,10000,keyFor('ban-after-create'));$s->rows('UPDATE account SET ban=1 WHERE id=68');
$held=$s->ingest(event($banOrder,'FTBANNED',$at),'webhook');check($held['review'],'payment for newly banned account is retained for review');
check((int)$s->rows('SELECT balance FROM web_coin_accounts WHERE account_id=68')[0]['balance']===0,'banned account does not silently receive spendable Coin');
check(count($s->rows("SELECT id FROM web_bank_transactions WHERE bank_reference='FTBANNED'"))===1,'bank evidence survives account eligibility failure');
$s->rows('UPDATE account SET ban=0 WHERE id=68');
check($s->account(1,2)['orders']===[],'account history is paginated with account ownership retained');
check($s->report(['page'=>2])['orders']===[],'admin can page through transaction history');
reject(fn()=>$s->report(['page'=>'1 OR 1=1']),'pagination input cannot become SQL');
echo "PASS PaymentService integration: $checks assertions; isolated MariaDB, no actual payment.\n";

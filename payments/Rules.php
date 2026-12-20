<?php
declare(strict_types=1);
namespace NroPayments;

final class PaymentError extends \RuntimeException {}

final class Rules {
    public static function integer(mixed $v,int $min=1,int $max=2_000_000_000): int {
        if ((!is_int($v)&&!is_string($v))||!preg_match('/^\d+$/D',(string)$v)||strlen((string)$v)>16) throw new PaymentError('Số nguyên không hợp lệ.');
        $n=(int)$v;if($n<$min||$n>$max)throw new PaymentError('Giá trị nằm ngoài giới hạn.');return $n;
    }
    public static function defaults(): array {
        $item=fn(int $id,int $quantity)=>['id'=>$id,'quantity'=>$quantity,'options'=>null];
        $tiers=[];foreach(range(1,10) as $i)$tiers[]=['id'=>'normal-'.$i,'name'=>'Mốc '.number_format(200000*$i).' Coin','coin'=>200000*$i,'day'=>1,'rewards'=>[$item(457,500)]];
        $vip=[];foreach(range(2,7) as $d)$vip[]=['id'=>'vip-'.$d,'name'=>'VIP ngày '.$d,'coin'=>20000,'day'=>$d,'rewards'=>[$item(457,100*($d-1))]];
        $exchange=[];foreach([[10000,2000,20000],[50000,11000,110000],[100000,24000,240000],[200000,52000,520000],[500000,140000,1400000],[1000000,300000,3000000]] as [$c,$b,$r]) {
            $exchange[]=['id'=>'bars-'.$c,'name'=>number_format($b).' thỏi vàng','cost'=>$c,'rewards'=>[$item(457,$b)]];
            $exchange[]=['id'=>'ruby-'.$c,'name'=>number_format($r).' hồng ngọc','cost'=>$c,'rewards'=>[$item(-3,$r)]];
        }
        return ['accept_orders'=>true,'exchange_enabled'=>true,'coin_per_vnd'=>2,'reservation_seconds'=>600,'cooldown_seconds'=>300,'min_order_interval'=>30,'packages'=>[10000,50000,100000,250000,500000,1000000],
            'first'=>[['id'=>'first-500k','name'=>'Quà nạp đầu 500.000 Coin','coin'=>500000,'day'=>1,'rewards'=>[$item(457,2000)]],['id'=>'first-1m','name'=>'Quà nạp đầu 1.000.000 Coin','coin'=>1000000,'day'=>1,'rewards'=>[$item(1693,1),$item(457,5000)]]],
            'normal'=>$tiers,'vip'=>$vip,'exchange'=>$exchange,'svip'=>self::svipDefaults()];
    }
    public static function svipDefaults(): array {
        return ['enabled'=>true,'cost'=>100000,'days'=>30,'rewards'=>[['id'=>-3,'quantity'=>50000,'options'=>null]]];
    }
    public static function svip(mixed $v): array {
        if(!is_array($v)||!is_bool($v['enabled']??null))throw new PaymentError('Cấu hình SVIP không hợp lệ.');
        $rewards=self::rewards($v['rewards']??[]);
        if(!$rewards)throw new PaymentError('SVIP cần ít nhất một phần thưởng điểm danh.');
        return ['enabled'=>$v['enabled'],'cost'=>self::integer($v['cost']??null,1,1_000_000_000_000),
            'days'=>self::integer($v['days']??null,1,3650),'rewards'=>$rewards];
    }
    public static function rewards(mixed $input): array {
        if(!is_array($input)||!array_is_list($input)||count($input)>30)throw new PaymentError('Tối đa 30 phần thưởng.');
        $result=[];foreach($input as $r) {
            $id=filter_var($r['id']??null,FILTER_VALIDATE_INT);if($id===false||$id< -4||$id>32767)throw new PaymentError('ID thưởng: -1 vàng, -2 ngọc, -3 hồng ngọc, -4 coupon hoặc ID vật phẩm.');
            $q=self::integer($r['quantity']??null,1,1_000_000_000);$options=$r['options']??null;
            if($options!==null) {
                if(!is_array($options)||!array_is_list($options)||count($options)>20||($id<0&&$options!==[]))throw new PaymentError('Option không hợp lệ.');
                $seen=[];foreach($options as $pair) {
                    if(!is_array($pair)||count($pair)!==2)throw new PaymentError('Option cần [ID, giá trị].');
                    $o=self::integer($pair[0],0,254);self::integer($pair[1],0,32767);if(isset($seen[$o]))throw new PaymentError('Option trùng.');$seen[$o]=true;
                }
            }
            $result[]=['id'=>$id,'quantity'=>$q,'options'=>$options];
        }return $result;
    }
    public static function validate(array $s): array {
        foreach(['accept_orders','exchange_enabled'] as $k){if(!is_bool($s[$k]??null))throw new PaymentError('Cờ mở chức năng cần true/false.');}
        foreach(['coin_per_vnd'=>[1,1000],'reservation_seconds'=>[60,3600],'cooldown_seconds'=>[300,86400],'min_order_interval'=>[10,3600]] as $k=>[$a,$b])$s[$k]=self::integer($s[$k]??null,$a,$b);
        if(!is_array($s['packages']??null)||count($s['packages'])<1||count($s['packages'])>50)throw new PaymentError('Cần 1–50 mệnh giá.');
        $s['packages']=array_values(array_unique(array_map(fn($x)=>self::integer($x,1000,100_000_000),$s['packages'])));
        foreach(['first','normal','vip','exchange'] as $kind) {
            if(!is_array($s[$kind]??null)||count($s[$kind])>100)throw new PaymentError('Tối đa 100 mốc mỗi loại.');
            $seen=[];foreach($s[$kind] as &$t) {
                if(!is_string($t['id']??null)||!preg_match('/^[a-zA-Z0-9_-]{1,60}$/D',$t['id'])||isset($seen[$t['id']]))throw new PaymentError('Mã mốc cần duy nhất và ổn định.');$seen[$t['id']]=true;
                if(!is_string($t['name']??null)||mb_strlen($t['name'])>150||trim($t['name'])==='')throw new PaymentError('Tên mốc không hợp lệ.');
                $key=$kind==='exchange'?'cost':'coin';$t[$key]=self::integer($t[$key]??null,1,1_000_000_000_000);
                $t['day']=self::integer($t['day']??1,1,365);$t['rewards']=self::rewards($t['rewards']??[]);
            }unset($t);
        }
        foreach($s['exchange'] as $tier)if($tier['id']==='svip-30d')throw new PaymentError('Mã svip-30d dành riêng cho gói SVIP.');
        $s['svip']=self::svip($s['svip']??self::svipDefaults());
        return array_intersect_key($s,array_flip(array_keys(self::defaults())));
    }
    public static function day(string $timestamp): string {return (new \DateTimeImmutable($timestamp,new \DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');}
    public static function progression(array $wallet,string $at,int $coins): array {
        $day=self::day($at);$last=$wallet['last_day']??null;
        // Delayed, older bank transactions still credit Coin; never rewind today's streak.
        if($last!==null&&$day<$last)return [$last,(int)$wallet['streak'],(int)$wallet['daily_coin'],false];
        if($last===$day)return [$day,(int)$wallet['streak'],(int)$wallet['daily_coin']+$coins,true];
        $yesterday=(new \DateTimeImmutable($day))->modify('-1 day')->format('Y-m-d');
        return [$day,$last===$yesterday?(int)$wallet['streak']+1:1,$coins,true];
    }
}

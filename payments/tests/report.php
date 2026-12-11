<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use NroPayments\{PaymentService,PaymentError};

// Read/write only the disposable integration fixture, never database b.
$db=new PDO('mysql:host=127.0.0.1;port=23317;dbname=nro_payments_qa;charset=utf8mb4','root','');
if($db->query('SELECT DATABASE()')->fetchColumn()!=='nro_payments_qa'||(int)$db->query('SELECT @@port')->fetchColumn()!==23317)throw new RuntimeException('Disposable payment QA required');
$s=new PaymentService($db,[]);$checks=0;
function verify(bool $ok,string $label): void {global $checks;$checks++;if(!$ok)throw new RuntimeException($label);}
foreach([['from'=>'2026-02-30'],['from'=>'2026-12-15','to'=>'2026-12-01'],['kind'=>'invalid'],['from'=>'1999-01-01']] as $f){try{$s->report($f);throw new RuntimeException('Invalid filter accepted');}catch(PaymentError){$checks++;}}
$db->beginTransaction();
try {
    $s->rows("UPDATE web_orders o JOIN web_order_finance f ON f.order_id=o.id SET o.paid_at='2026-12-10 23:59:59' WHERE f.kind='deposit' AND o.paid_at IS NOT NULL");
    $ids=$s->rows("SELECT o.id FROM web_orders o JOIN web_order_finance f ON f.order_id=o.id WHERE f.kind='deposit' AND o.paid_at IS NOT NULL ORDER BY o.id LIMIT 2");
    verify(count($ids)===2,'Run integration fixture first');
    $s->rows("UPDATE web_orders SET paid_at='2026-12-11 00:00:00' WHERE id=?",[$ids[0]['id']]);
    $s->rows("UPDATE web_orders SET paid_at='2026-12-11 23:59:59' WHERE id=?",[$ids[1]['id']]);
    // Exchange orders must never count toward money revenue, even with paid_at set.
    $s->rows("UPDATE web_orders o JOIN web_order_finance f ON f.order_id=o.id SET o.paid_at='2026-12-11 12:00:00' WHERE f.kind='exchange'");
    $r=$s->report(['from'=>'2026-12-11','to'=>'2026-12-11']);
    $expected=$s->rows('SELECT SUM(total_vnd) n FROM web_orders WHERE id IN (?,?)',[$ids[0]['id'],$ids[1]['id']])[0]['n'];
    verify((int)$r['confirmed_revenue']===(int)$expected,'Revenue uses confirmed day inclusive at both day edges');
    verify(count($r['revenue_chart']['points'])===1&&$r['revenue_chart']['bucket']==='day','Single day bucket');
    verify((int)$r['revenue_chart']['points'][0]['revenue']===(int)$expected,'Chart excludes exchanges and unconfirmed deposits');
    verify((int)$r['revenue_chart']['points'][0]['orders']===2,'Chart counts confirmed deposits');
    verify($s->report(['from'=>'2026-12-20','to'=>'2026-12-20'])['revenue_chart']['points']===[],'Empty period yields empty data, not synthetic revenue');
    verify($s->report(['from'=>'2026-01-01','to'=>'2026-12-31'])['revenue_chart']['bucket']==='month','Long range groups by month');
    verify($s->report([])['revenue_chart']['bucket']==='year','All-time range stays bounded');
    foreach(['deposit','exchange'] as $kind){$filtered=$s->report(['kind'=>$kind]);verify(count(array_filter($filtered['orders'],fn($o)=>$o['kind']!==$kind))===0,'Order type filter '.$kind);}
} finally {$db->rollBack();}
echo "PASS payment report: $checks assertions, private MariaDB only.\n";

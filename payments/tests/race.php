<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
$db=new PDO('mysql:host=127.0.0.1;port=23317;dbname=nro_payments_qa;charset=utf8mb4','root','');
if($db->query('SELECT DATABASE()')->fetchColumn()!=='nro_payments_qa')throw new RuntimeException('QA only');
$c=['enabled'=>true,'api_base_url'=>'https://userapi.sepay.vn/v2','api_token'=>'','bank_id'=>'qa-bank','bank_account'=>'QA000','bank_code'=>'MB','bank_bin'=>'970422','account_name'=>'QA OWNER','qr_base_url'=>'https://vietqr.app/img','content'=>'NAP GAME'];
$s=new NroPayments\PaymentService($db,$c,fn()=>'2026-12-15 10:10:00');
if($argv[1]==='create')$result=$s->create((int)$argv[2],10000,'race-request-'.str_pad($argv[3],20,'x'));
else {
    $order=$s->getOrder(4,(int)$argv[2]);
    $result=$s->ingest(['id'=>$argv[3],'gateway'=>'MBBank','transactionDate'=>'2026-12-15 10:10:00','accountNumber'=>'QA000','subAccount'=>$order['va'],'transferType'=>'in','transferAmount'=>10000,'referenceCode'=>'FTRACE','content'=>'arbitrary'],'webhook');
}
echo json_encode($result,JSON_THROW_ON_ERROR);

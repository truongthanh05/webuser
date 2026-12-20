<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
use NroPayments\{PaymentService,Rules,PaymentError};
$db=new PDO('mysql:host=127.0.0.1;port=23317;dbname=nro_payments_qa;charset=utf8mb4','root','');
if($db->query('SELECT DATABASE()')->fetchColumn()!=='nro_payments_qa'||(int)$db->query('SELECT @@port')->fetchColumn()!==23317
    ||!str_contains(str_replace('\\','/',strtolower((string)$db->query('SELECT @@datadir')->fetchColumn())),'/outputs/svip-qa/mysql/'))throw new RuntimeException('Private SVIP fixture required');
$db->exec("SET SESSION sql_mode=''");$checks=0;$at='2026-12-19 23:59:59';
$s=new PaymentService($db,['enabled'=>true],function()use(&$at){return $at;});
function check(bool $ok,string $label):void{global $checks;$checks++;if(!$ok)throw new RuntimeException('FAIL '.$label);}
function reject(Closure $f,string $label):void{try{$f();}catch(PaymentError){check(true,$label);return;}throw new RuntimeException('Expected rejection: '.$label);}
if(($argv[1]??'')==='buy'){$s->exchange((int)$argv[2],'svip-30d',$argv[3]);exit;}
$s->install();$s->install();
foreach(range(9001,9008) as $id){
    $s->rows("INSERT INTO account(id,username,password,email) VALUES(?,?,'qa','')",[$id,'svip_qa_'.$id]);
    $s->rows('INSERT INTO web_coin_accounts(account_id,balance,total_coin) VALUES(?,1000000,1000000)',[$id]);
}
$s->rows("INSERT INTO player(id,account_id,name,gender,data_inventory,items_bag) VALUES(9001,9001,'SVIP QA',0,'[100,200,300,400,0]','[]')");
$s->rows("INSERT IGNORE INTO item_template(id,TYPE,gender,NAME,icon_id,part,is_up_to_up,power_require) VALUES(457,27,3,'QA bars',1,-1,1,0),(1693,27,3,'QA costume',1,-1,1,0)");
$s->rows("INSERT IGNORE INTO item_option_template(id,NAME) VALUES(30,'Lock'),(50,'Damage')");
$settings=$s->settings();$config=$settings['settings'];$config['svip']=['enabled'=>true,'cost'=>100000,'days'=>30,'rewards'=>[
    ['id'=>-3,'quantity'=>100000,'options'=>null],['id'=>457,'quantity'=>100,'options'=>null],['id'=>1693,'quantity'=>1,'options'=>[[30,1]]]]];
$s->saveSettings($config,$settings['revision'],'QA SVIP');
$o=$s->exchange(9001,'svip-30d','svip-first-purchase-9001');
check($o['status']==='completed'&&$o['svip']['expires_on']==='2027-01-18','30 calendar days including purchase day');
check($s->svipStatus(9001)['remaining_days']===30,'membership activated immediately without online game');
check((int)$o['wallet']['balance']===900000,'exact purchase cost');
check((int)$o['wallet']['total_coin']===1000000,'exchange preserves deposit accumulation');
check(!$o['rewards'],'purchase is entitlement, no immediate daily reward');
$repeat=$s->exchange(9001,'svip-30d','svip-first-purchase-9001');
check($repeat['id']===$o['id']&&$s->svipStatus(9001)['remaining_days']===30,'retry does not debit/extend twice');
$at='2026-12-20 00:00:00';check($s->svipStatus(9001)['remaining_days']===29,'midnight consumes elapsed calendar day');
$s->exchange(9001,'svip-30d','svip-second-purchase-9001');
check($s->svipStatus(9001)['remaining_days']===59,'29 remaining plus 30 gives 59 days');
check($s->getOrder(9001,(int)$o['id'])['svip']['expires_on']==='2027-01-18','previous order keeps purchased policy');
$s->rows('UPDATE web_coin_accounts SET balance=1 WHERE account_id=9002');
reject(fn()=>$s->exchange(9002,'svip-30d','svip-insufficient-9002'),'insufficient funds');
check(!$s->rows('SELECT account_id FROM web_svip_accounts WHERE account_id=9002'),'rejected purchase leaves no entitlement');
$s->rows('UPDATE account SET ban=1 WHERE id=9003');
reject(fn()=>$s->exchange(9003,'svip-30d','svip-banned-account-9003'),'banned account');
$changed=$s->settings();$changed['settings']['svip']['cost']=200000;$changed['settings']['svip']['days']=45;
$s->saveSettings($changed['settings'],$changed['revision'],'QA change');
reject(fn()=>$s->exchange(9004,'svip-30d','svip-stale-quote-9004',['cost'=>100000,'days'=>30]),'changed price/days require fresh confirmation');
check((int)$s->rows('SELECT balance FROM web_coin_accounts WHERE account_id=9004')[0]['balance']===1000000,'stale quote does not debit Coin');
$new=$s->exchange(9004,'svip-30d','svip-new-price-days-9004');
check((int)$new['wallet']['balance']===800000&&$s->svipStatus(9004)['remaining_days']===45,'new cost/days affect new purchase');
check($s->svipStatus(9001)['remaining_days']===59,'admin edit preserves purchased time');
$changed=$s->settings();$changed['settings']['svip']['cost']=100000;$changed['settings']['svip']['days']=30;
$s->saveSettings($changed['settings'],$changed['revision'],'QA restore');
$at='2027-04-01 10:00:00';$s->exchange(9001,'svip-30d','svip-expired-renewal-9001');
check($s->svipStatus(9001)['remaining_days']===30,'expired membership renews from today');
$at='2026-12-19 23:59:59';
function race(PaymentService $s,int $id,array $keys):void {
    $s->rows('UPDATE web_coin_accounts SET balance=200000 WHERE account_id=?',[$id]);$workers=[];
    foreach($keys as $key){$pipes=[];$process=proc_open([PHP_BINARY,__FILE__,'buy',(string)$id,$key],[1=>['pipe','w'],2=>['pipe','w']],$pipes);if(!is_resource($process))throw new RuntimeException('worker start');$workers[]=[$process,$pipes];}
    foreach($workers as [$process,$pipes]){$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);if(proc_close($process)!==0)throw new RuntimeException($out.$err);}
}
race($s,9005,['svip-race-distinct-key-1','svip-race-distinct-key-2']);
check($s->svipStatus(9005)['remaining_days']===60,'concurrent purchases serialize additive renewal');
check((int)$s->rows('SELECT balance FROM web_coin_accounts WHERE account_id=9005')[0]['balance']===0,'both distinct purchases charged once');
race($s,9006,['svip-race-same-key-9006','svip-race-same-key-9006']);
check($s->svipStatus(9006)['remaining_days']===30,'concurrent duplicate purchase extends once');
check((int)$s->rows('SELECT balance FROM web_coin_accounts WHERE account_id=9006')[0]['balance']===100000,'concurrent duplicate debits once');
$before=(int)$s->rows('SELECT balance FROM web_coin_accounts WHERE account_id=9007')[0]['balance'];
$db->exec("CREATE TRIGGER svip_reject BEFORE UPDATE ON web_svip_accounts FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='QA rollback'");
try{$s->exchange(9007,'svip-30d','svip-rollback-purchase-9007');throw new RuntimeException('Expected SQL failure');}catch(PDOException){}
$db->exec('DROP TRIGGER svip_reject');
check((int)$s->rows('SELECT balance FROM web_coin_accounts WHERE account_id=9007')[0]['balance']===$before,'membership failure rolls back Coin debit');
check(!$s->rows('SELECT account_id FROM web_svip_accounts WHERE account_id=9007'),'failed purchase leaves no membership');
$bad=$s->settings();$bad['settings']['svip']['rewards']=[];
reject(fn()=>$s->saveSettings($bad['settings'],$bad['revision'],'QA invalid'),'reject empty daily bundle');
$bad=$s->settings();$bad['settings']['svip']['rewards'][0]['id']=-5;
reject(fn()=>$s->saveSettings($bad['settings'],$bad['revision'],'QA invalid'),'reject unknown resource code');
$old=$s->settings();$legacy=$old['settings'];unset($legacy['svip']);$s->saveSettings($legacy,$old['revision'],'QA old client');
check($s->settings()['settings']['svip']===$old['settings']['svip'],'legacy settings save preserves SVIP');
$s->rows("INSERT INTO web_svip_daily_claims VALUES(9001,'2026-12-19',9001,'[]','2026-12-19 23:59:59')");
$before=$s->rows('SELECT * FROM web_svip_accounts ORDER BY account_id');$wallets=$s->rows('SELECT * FROM web_coin_accounts ORDER BY account_id');
for($i=0;$i<2;$i++)foreach(explode(';',file_get_contents(dirname(__DIR__).'/svip.sql')) as $sql)if(trim($sql)!=='')$db->exec($sql);
check($before===$s->rows('SELECT * FROM web_svip_accounts ORDER BY account_id')&&$wallets===$s->rows('SELECT * FROM web_coin_accounts ORDER BY account_id'),'repeat migration preserves membership and Coin');
check($s->svipStatus(9001)['claimed_today'],'repeat migration preserves daily claim');
$changed=$s->settings();$changed['settings']['svip']['enabled']=false;$s->saveSettings($changed['settings'],$changed['revision'],'QA stop sales');
reject(fn()=>$s->exchange(9008,'svip-30d','svip-disabled-sales-9008'),'disabled sales reject purchase');
check(count($s->settings()['settings']['svip']['rewards'])===3,'mixed currency/items/options kept for paid members');
echo "PASS SVIP web: $checks checks; real MySQL, renewal, races, rollback, migration preservation.\n";

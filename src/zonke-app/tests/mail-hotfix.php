<?php
// Isolated synthetic fixtures. No database, network, real messages or configuration read.
declare(strict_types=1);
namespace Zonke;
const ROOT = __DIR__.'/mail-fixture-temp';
if(PHP_SAPI!=='cli')exit(1);
$cfg=['mail_transport'=>'mail','mail_from'=>'sender@example.invalid','smtp_host'=>'mail.example.invalid','smtp_port'=>587,'smtp_tls'=>'starttls','mail_helo'=>'example.invalid','smtp_user'=>'','smtp_password'=>''];
$queue=[];$updates=[];$sendCount=0;$accept=true;$allow=true;$keyOK=true;$n=0;$csrfOK=true;$rateCalls=[];$_SESSION=[];
function config():array{global $cfg;return $cfg;}
function schemaReady():void{}
function securityKey():string{global $keyOK;if(!$keyOK)throw new \RuntimeException('Synthetic key missing');return 'synthetic';}
function unseal(string $b,string $p):string{if($b==='bad')throw new \RuntimeException('Synthetic unreadable');return 'Synthetic message';}
function tx(callable $f):mixed{return $f();}
function one(string $q,array $p=[]):?array{global $queue;return array_shift($queue);}
function run(string $q,array $p=[]):void{global $updates;$updates[]=[$q,$p];}
function mail(string $to,string $subject,string $body,string $headers):bool{global $sendCount,$accept;$sendCount++;return $accept;}
function permit(string $p):array{global $allow;if(!$allow||$p!=='mail')throw new \RuntimeException('DENIED');return ['id'=>1];}
function rate(string $n,string $id,int $max,int $window):void{global $rateCalls;$rateCalls[]=[$n,$id,$max,$window];}
function checkCsrf():void{global $csrfOK;if(!$csrfOK)throw new \RuntimeException('CSRF');}
function input(string $n,int $max=1000):string{return (string)($_POST[$n]??'');}
function fail(int $status,string $message):never{throw new \RuntimeException('HTTP '.$status);}
function audit(string $e,string $r,?int $id=null):void{}
function flash(string $s):void{}
function go(string $r):never{throw new \RuntimeException('REDIRECT');}
function check(bool $b,string $label):void{global $n;if(!$b)throw new \RuntimeException('FAIL '.$label);echo 'PASS '.$label.PHP_EOL;$n++;}
function fixture(int $id=1,string $body='ok',int $attempts=0):array{return ['id'=>$id,'recipient'=>'recipient@example.invalid','subject'=>'Synthetic test','body_box'=>$body,'created_at'=>'2026-01-01 00:00:00','attempts'=>$attempts];}
require dirname(__DIR__).'/app/mail.php';
check(mailPreflight($cfg)===(function_exists('mail')?'ready':'php_mail_unavailable'),'PHP mail preflight');
check(mailPreflight(array_replace($cfg,['mail_from'=>'']))==='sender_missing_or_invalid','missing sender');
check(mailPreflight(array_replace($cfg,['mail_from'=>"x@example.invalid\r\nBcc:evil@example.invalid"]))==='sender_missing_or_invalid','header injection rejected');
check(mailPreflight(array_replace($cfg,['mail_transport'=>'host.example.invalid']))==='transport_invalid','invalid transport');
$smtp=array_replace($cfg,['mail_transport'=>'smtp']);
check(mailPreflight($smtp)==='ready','SMTP preflight');
check(mailPreflight(array_replace($smtp,['smtp_tls'=>'none']))==='smtp_config_invalid','TLS required');
check(mailPreflight(array_replace($smtp,['smtp_port'=>0]))==='smtp_config_invalid','invalid port');
check(mailPreflight(array_replace($smtp,['smtp_host'=>'https://mail.example.invalid']))==='smtp_config_invalid','host validation');
check(mailPreflight(array_replace($smtp,['smtp_user'=>'fixture']))==='smtp_auth_config_invalid','incomplete SMTP authentication');
check(mailFailureCode(new \RuntimeException('SMTP TLS negotiation failed'))==='smtp_tls_failed','TLS error mapped');
check(mailFailureCode(new \RuntimeException('Synthetic sensitive-looking error'))==='transport_failed','arbitrary error not surfaced');
check(mailFailureCode(new MailTransportError('smtp_reply_535'))==='smtp_reply_535','SMTP numeric reason');
check(str_contains(mailStatusLabel('smtp_reply_535'),'authentication rejected'),'SMTP auth label');
check(str_contains(mailStatusLabel('smtp_reply_421'),'421'),'SMTP temporary error label');
$s=fopen('php://temp','w+');fwrite($s,"535 5.7.8 synthetic rejected\r\n");rewind($s);try{smtpReply($s,[235],microtime(true)+1);check(false,'SMTP rejects');}catch(MailTransportError $e){check(mailFailureCode($e)==='smtp_reply_535','SMTP reply yields numeric-only reason');}fclose($s);
if(!function_exists('mail')){echo "SKIP worker fixtures: global mail() unavailable\n";exit(77);}
if(file_exists(ROOT))throw new \RuntimeException('Fixture directory already exists');mkdir(ROOT.'/storage/logs',0700,true);
try{
 $original=$cfg;$cfg['mail_from']='';$queue=[fixture()];$r=processMailQueue(1);check($r['status']==='sender_missing_or_invalid'&&count($queue)===1&&$sendCount===0,'preflight preserves queued mail');$cfg=$original;
 $keyOK=false;$r=processMailQueue(1);check($r['status']==='key_unavailable'&&count($queue)===1,'key check preserves queued mail');$keyOK=true;
 $queue=[fixture(1),fixture(2)];$r=processMailQueue(1);check($r['accepted']===1&&count($queue)===1&&$sendCount===1,'manual worker processes one only');check(str_contains($updates[count($updates)-1][0],"status='sent'"),'successful message marked accepted');
 $accept=false;$r=processMailQueue(1);check($r['failed']===1&&$r['status']==='php_mail_failed','local transport failure mapped');check($updates[count($updates)-1][1][0]==='php_mail_failed','retry reason persisted');
 $queue=[fixture(3,'bad')];$r=processMailQueue(1);check($r['status']==='decrypt_failed'&&$sendCount===2,'unreadable body never delivered');
 $queue=[fixture(4,'ok',2)];$r=processMailQueue(1);check(str_contains($updates[count($updates)-1][0],"status='failed'")&&$updates[count($updates)-1][1][0]==='php_mail_failed','terminal reason retained');
 $queue=[];$r=processMailQueue(1);check($r['status']==='empty','empty queue status');
 $lock=fopen(ROOT.'/storage/logs/email-worker.lock','c');flock($lock,LOCK_EX);$r=processMailQueue(1);check($r['status']==='busy','worker lock respected');flock($lock,LOCK_UN);fclose($lock);
 $allow=false;$queue=[fixture(5)];try{adminMailProcess();check(false,'unauthorized handler denied');}catch(\RuntimeException $e){check($e->getMessage()==='DENIED'&&count($queue)===1,'owner permission required before processing');}
 $routeSource=file_get_contents(dirname(__DIR__).'/app/routes.php');$parts=explode("'POST'=>[",$routeSource);check(count($parts)===2&&!str_contains($parts[0],"'admin-mail-process'")&&str_contains($parts[1],"'admin-mail-process'=>adminMailProcess(...)"),'manual processing POST only');
 // Browser polling regression cases use an isolated synthetic session and fake transport.
 $allow=true;$accept=true;$_SESSION=[];$queue=[fixture(6),fixture(7)];$before=$sendCount;
 $r=mailPollControl('poll',1);check(!$r['running']&&$r['status']==='expired_window'&&$sendCount===$before,'poll cannot start itself');
 $cfg['mail_from']='';$r=mailPollControl('start',1);check(!$r['running']&&$r['status']==='sender_missing_or_invalid'&&!isset($_SESSION['mail_poll_until']),'invalid sender prevents start');$cfg=$original;
 $keyOK=false;$r=mailPollControl('start',1);check(!$r['running']&&$r['status']==='key_unavailable','missing key prevents start');$keyOK=true;
 $r=mailPollControl('start',1);check($r['running']&&$r['remaining_seconds']<=900&&$r['remaining_seconds']>=899&&$sendCount===$before,'start opens bounded window without delivery');
 $until=$_SESSION['mail_poll_until'];$r=mailPollControl('poll',1);check($r['running']&&$r['accepted']===1&&count($queue)===1&&$sendCount===$before+1,'one message per polling tick');
 check(in_array(['mail-process','1',20,300],$rateCalls,true),'poll shares manual rate bucket');
 $r=mailPollControl('poll',1);check($r['status']==='waiting'&&$r['next_seconds']>0&&$sendCount===$before+1,'rapid polling cannot send twice');
 $next=$_SESSION['mail_poll_next'];$r=mailPollControl('start',1);check($_SESSION['mail_poll_until']===$until&&$_SESSION['mail_poll_next']===$next,'repeated start cannot renew active window or bypass throttle');
 $_SESSION['mail_poll_next']=time()-1;$r=mailPollControl('poll',1);check($r['accepted']===1&&count($queue)===0,'next eligible message delivered');
 $_SESSION['mail_poll_next']=time()-1;$r=mailPollControl('poll',1);check($r['status']==='empty'&&$r['running'],'empty queue continues polling');
 $lock=fopen(ROOT.'/storage/logs/email-worker.lock','c');flock($lock,LOCK_EX);$_SESSION['mail_poll_next']=time()-1;$queue=[fixture(8)];$r=mailPollControl('poll',1);check($r['status']==='busy'&&$r['running']&&count($queue)===1,'poll respects existing worker lock');flock($lock,LOCK_UN);fclose($lock);
 $_SESSION['mail_poll_next']=time()-1;$accept=false;$r=mailPollControl('poll',1);check(!$r['running']&&$r['failed']===1&&$r['status']==='php_mail_failed'&&!isset($_SESSION['mail_poll_until']),'transport failure stops polling');$accept=true;
 mailPollControl('start',1);$_SESSION['mail_poll_until']=time()-1;$queue=[fixture(9)];$before=$sendCount;$r=mailPollControl('poll',1);check(!$r['running']&&$sendCount===$before&&count($queue)===1,'expired window cannot send');
 mailPollControl('start',1);$r=mailPollControl('stop',1);check(!$r['running']&&!isset($_SESSION['mail_poll_until'])&&!isset($_SESSION['mail_poll_next'])&&count($queue)===1,'stop retains queued mail');
 try{mailPollControl('invalid',1);check(false,'invalid action blocked');}catch(\RuntimeException $e){check($e->getMessage()==='HTTP 422','invalid action blocked');}
 $allow=false;try{adminMailPoll();check(false,'poll authorization');}catch(\RuntimeException $e){check($e->getMessage()==='DENIED','poll requires owner mail permission');}$allow=true;
 $csrfOK=false;try{adminMailPoll();check(false,'poll CSRF');}catch(\RuntimeException $e){check($e->getMessage()==='CSRF','poll requires CSRF');}$csrfOK=true;
 check(!str_contains($parts[0],"'admin-mail-poll'")&&str_contains($parts[1],"'admin-mail-poll'=>adminMailPoll(...)"),'poll is POST only');
 check(!str_contains(json_encode($r),'recipient@example.invalid')&&!str_contains(json_encode($r),'Synthetic message'),'poll result contains no recipient or body');
}finally{unlink(ROOT.'/storage/logs/email-worker.lock');rmdir(ROOT.'/storage/logs');rmdir(ROOT.'/storage');rmdir(ROOT);}
echo "$n assertions passed. No real email sent.\n";

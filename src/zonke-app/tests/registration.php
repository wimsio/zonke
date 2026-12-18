<?php
declare(strict_types=1);
namespace Zonke;
// In-memory fixture, no actual DB, no live credentials or mail delivery.
if(PHP_SAPI!=='cli')exit(1);
const ROOT=__DIR__.'/registration-fixture-temp';
final class HttpError extends \RuntimeException {function __construct(public int $status,string $message){parent::__construct($message);}}
final class Redirect extends \RuntimeException {}
$users=[];$tokens=[];$queue=[];$events=[];$policy=null;$failure='';$seq=0;$txCount=0;$n=0;$flash='';$session=[];$sent=[];$allow=true;$stageRate=[];$cfg=['allow_registration'=>true,'mail_transport'=>'mail','mail_from'=>'sender@example.invalid'];
function check(bool $ok,string $label):void{global $n;if(!$ok)throw new \RuntimeException('FAIL '.$label);echo 'PASS '.$label.PHP_EOL;$n++;}
function dberr(int $number=1452,string $state='23000'): \PDOException {$e=new \PDOException('Synthetic private SQL error not to be logged');$e->errorInfo=[$state,$number,'Synthetic private SQL error'];return $e;}
function config():array{global $cfg;return $cfg;}
function tx(callable $f):mixed{global $users,$tokens,$queue,$events,$txCount;$txCount++;$before=[$users,$tokens,$queue,$events];try{return $f();}catch(\Throwable $e){[$users,$tokens,$queue,$events]=$before;throw $e;}}
function insert(string $sql,array $p=[]):int{global $users,$queue,$seq,$failure;if(str_starts_with($sql,'INSERT INTO users')){if($failure==='user_fk')throw dberr();foreach($users as $u)if($u['email']===$p[1]||$u['username']===$p[2])throw dberr(1062);$id=++$seq;$users[$id]=['id'=>$id,'role'=>$p[0],'email'=>$p[1],'username'=>$p[2],'status'=>'active','email_verified_at'=>null,'session_version'=>1];return $id;}if(str_starts_with($sql,'INSERT INTO secure_mail_queue')){if($failure==='queue')throw dberr(1048);$id=++$seq;$queue[$id]=['id'=>$id,'recipient'=>$p[0],'subject'=>$p[1],'body_box'=>$p[2],'status'=>'pending','attempts'=>0,'created_at'=>'2026-01-01 00:00:00','expired'=>0];return $id;}throw new \RuntimeException('Unknown synthetic insert');}
function run(string $sql,array $p=[]):void{global $tokens,$queue,$failure,$users,$events;
 if(str_starts_with($sql,'UPDATE auth_tokens SET used_at')){foreach($tokens as &$t)if($t['user_id']===$p[0]&&$t['purpose']===$p[1])$t['used']=true;unset($t);return;}
 if(str_starts_with($sql,'INSERT INTO auth_tokens')){if($failure==='token')throw dberr(1452);$tokens[]=['user_id'=>$p[0],'purpose'=>$p[1],'hash'=>$p[2],'used'=>false];return;}
 if(str_contains($sql,"result_code='superseded'")){foreach($queue as &$m)if($m['recipient']===$p[0]&&$m['subject']===$p[1]&&$m['status']==='pending'){$m['status']='failed';$m['body_box']=null;$m['result_code']='superseded';}unset($m);return;}
 if(str_contains($sql,"SET status='sending',attempts=")){$queue[$p[1]]['status']='sending';$queue[$p[1]]['lease_id']=$p[0];$queue[$p[1]]['attempts']++;return;}
 if(str_contains($sql,"SET status='sent'")){$queue[$p[0]]['status']='sent';$queue[$p[0]]['body_box']=null;return;}
 if(str_starts_with($sql,'UPDATE secure_mail_queue SET status='))return;
 throw new \RuntimeException('Unknown synthetic query');
}
function one(string $sql,array $p=[]):?array{global $users,$queue,$policy;
 if(str_contains($sql,'FROM site_settings'))return $policy===null?null:['setting_value'=>$policy];
 if(str_contains($sql,'FROM users WHERE id=? FOR UPDATE'))return $users[$p[0]]??null;
 if(str_starts_with($sql,'SELECT * FROM secure_mail_queue')){foreach($queue as $m)if($m['status']==='pending'&&(!$p||($m['id']===$p[0]&&$m['recipient']===$p[1]&&$m['subject']===$p[2])))return $m;return null;}
 if(str_starts_with($sql,'SELECT id,status,attempts,result_code')){foreach(array_reverse($queue,true)as $m)if($m['recipient']===$p[0]&&$m['subject']===$p[1])return $m;return null;}
 throw new \RuntimeException('Unknown synthetic select');
}
function seal(string $value,string $purpose):string{return 'fixture-ciphertext';}
function unseal(string $value,string $purpose):string{return 'Synthetic verification message';}
function securityKey():string{return 'synthetic-test-key';}
function schemaReady():void{}
function mail(string $to,string $subject,string $body,string $headers):bool{global $sent;$sent[]=['to'=>$to,'subject'=>$subject];return true;}
function issueToken(array $u,string $purpose):int{return registrationIssueToken($u,$purpose);}
function rate(string $name,string $who,int $limit,int $window):void{global $stageRate;$stageRate[]=[$name,$limit,$window];}
function current():?array{return null;}
function input(string $name,int $max=1000,bool $required=true):string{return (string)($_POST[$name]??'');}
function emailValue(string $email):string{return strtolower($email);}
function enum(string $v,array $opts):string{if(!in_array($v,$opts,true))fail(422,'Invalid selection');return $v;}
function passwordValue():string{return 'fixture-only-value';}
function fail(int $status,string $message):never{throw new HttpError($status,$message);}
function ip():string{return 'fixture';}
function startSession(array $u):void{global $session;$session=$u;}
function flash(string $msg):void{global $flash;$flash=$msg;}
function go(string $r):never{throw new Redirect($r);}
function permit(string $p):array{global $allow;if(!$allow)fail(403,'Denied');return ['id'=>1];}
require dirname(__DIR__).'/app/registration.php';require dirname(__DIR__).'/app/mail.php';require dirname(__DIR__).'/app/auth.php';
if(file_exists(ROOT))throw new \RuntimeException('Fixture directory exists');mkdir(ROOT.'/storage/logs',0700,true);
try{
 $p=registrationPolicyDecode(null,true);check(registrationOpen($p)&&$p['delivery']==='owner','Existing configuration retained and owner queue default');check(!registrationOpen(registrationPolicyDecode(null,false)),'Closed configuration respected');check(!registrationOpen(registrationPolicyDecode('{"open":true}',true)),'Invalid policy fails closed');check(!registrationOpen(registrationPolicyDecode('invalid',true)),'Malformed JSON fails closed');
 $p=['open'=>true,'buyer'=>false,'freelancer'=>true,'delivery'=>'request'];check(registrationRoleAllowed($p,'freelancer')&&!registrationRoleAllowed($p,'buyer')&&!registrationRoleAllowed($p,'admin'),'Role controls cannot create admin');check(!registrationOpen(array_replace($p,['freelancer'=>false])),'No roles means closed');check(registrationPolicyDecode(json_encode($p),false)===$p,'Saved policy overrides configuration');
 $failure='user_fk';try{registrationCreate('buyer','synthetic1@example.invalid','fixture1','Fixture','fixture-hash');check(false,'FK failure');}catch(RegistrationStageError $e){$d=registrationFailureDetails('account_commit',$e);check($d['number']===1452&&$d['stage']==='account_insert'&&count($users)===0,'Nonduplicate constraint correctly classified');}
 $failure='';$uid=registrationCreate('buyer','synthetic1@example.invalid','fixture1','Fixture','fixture-hash');check(isset($users[$uid])&&$users[$uid]['email_verified_at']===null,'Account committed unverified');
 try{registrationCreate('buyer','synthetic1@example.invalid','fixture2','Fixture','fixture-hash');check(false,'duplicate');}catch(RegistrationStageError $e){$d=registrationFailureDetails('account_commit',$e);check($d['number']===1062&&$d['stage']==='account_insert','Duplicate insert identified correctly');}
 $failure='token';$r=registrationRequestVerification($uid,false);check(str_starts_with($r,'unavailable:')&&isset($users[$uid])&&count($tokens)===0&&count($queue)===0,'Token FK failure preserves account');check(registrationDiagnostics()[0]['stage']==='token_write','Token stage logged');
 $failure='queue';$r=registrationRequestVerification($uid,false);check(str_starts_with($r,'unavailable:')&&isset($users[$uid])&&count($tokens)===0&&count($queue)===0,'Queue failure rolls back token not account');check(registrationDiagnostics()[0]['stage']==='queue_write'&&registrationDiagnostics()[0]['number']===1048,'Queue stage and numeric code logged');
 $failure='';$first=registrationIssueFor($uid,'verify');check(count($tokens)===1&&strlen($tokens[0]['hash'])===32&&isset($queue[$first['id']]),'Hash and encrypted message queued atomically');
 $failure='queue';try{registrationIssueFor($uid,'verify');check(false,'resend rollback');}catch(RegistrationStageError){check(!$tokens[0]['used']&&$queue[$first['id']]['status']==='pending','Failed resend retains old valid token and message');}
 $failure='';$next=registrationIssueFor($uid,'verify');check($tokens[0]['used']&&!$tokens[1]['used']&&$queue[$first['id']]['status']==='failed'&&$queue[$first['id']]['body_box']===null,'New code supersedes old pending code and message');
 $second=registrationCreate('freelancer','synthetic2@example.invalid','fixture2','Fixture','fixture-hash');$other=registrationIssueFor($second,'verify');$reset=registrationIssueFor($uid,'reset');check($queue[$next['id']]['status']==='pending','Reset does not cancel verification message');
 check(registrationTryDelivery($other,registrationDefaults(true))==='queued'&&count($sent)===0,'Owner mode never sends from public request');
 if(function_exists('mail')){check(registrationTryDelivery($other,$p)==='accepted'&&count($sent)===1&&$sent[0]['to']==='synthetic2@example.invalid','Direct attempt selects exact new account message');check($queue[$next['id']]['status']==='pending'&&$queue[$reset['id']]['status']==='pending','Direct attempt cannot drain another user or reset queue');check(registrationTryDelivery($other,$p)==='queued'&&count($sent)===1,'Already accepted message not sent again');check(in_array(['registration-inline-mail',12,60],$stageRate,true),'Shared global delivery throttle');}else echo 'SKIP direct mail fixture: mail function unavailable'.PHP_EOL;
 check(registrationTryDelivery($reset,$p)==='queued','Password reset stays owner processed');check(str_contains(registrationMailSummary(null),'No verification message'),'Missing email status');check(str_contains(registrationMailSummary(['expired'=>1,'status'=>'sent']),'expired'),'Expired even if sent');check(str_contains(registrationMailSummary(['status'=>'pending','attempts'=>1]),'unsuccessful'),'Retry status');check(str_contains(registrationMailSummary(['status'=>'sent']),'accepted'),'Accepted does not claim inbox delivery');
 $users[$uid]['email_verified_at']='fixture';check(registrationIssueFor($uid,'verify')===null,'Verified user cannot request new verification');$users[$uid]['email_verified_at']=null;$users[$uid]['status']='suspended';check(registrationIssueFor($uid,'verify')===null,'Suspended account denied');$users[$uid]['status']='active';check(registrationIssueFor(99999,'verify')===null,'Nonexistent account denied');
 $failure='queue';$_POST=['display_name'=>'Fixture','email'=>'synthetic3@example.invalid','username'=>'fixture3','role'=>'buyer'];try{registerPost();check(false,'redirect');}catch(Redirect $e){check($e->getMessage()==='verify'&&isset($users[$session['id']])&&$users[$session['id']]['email_verified_at']===null&&str_contains($flash,'account is saved'),'Actual registration handler redirects to verification even on queue error');}
 $log=file_get_contents(ROOT.'/storage/logs/registration.log');check(!str_contains($log,'Synthetic private SQL error')&&!str_contains($log,'@example.invalid')&&!str_contains($log,'fixture-hash'),'No raw SQL errors or personal values in logs');
 $allow=false;try{registrationAdminSave();check(false,'owner settings deny');}catch(HttpError $e){check($e->status===403,'Non-owner policy change rejected');}try{registrationAdminResend();check(false,'owner resend deny');}catch(HttpError $e){check($e->status===403,'Non-owner resend rejected');}
 $src=file_get_contents(dirname(__DIR__).'/app/routes.php');$parts=explode("'POST'=>[",$src);foreach(['admin-registration-save','admin-unverified-resend']as $route)check(!str_contains($parts[0],"'".$route."'")&&str_contains($parts[1],"'".$route."'"),'POST-only '.$route);
}finally{foreach(glob(ROOT.'/storage/logs/*')as $f)unlink($f);rmdir(ROOT.'/storage/logs');rmdir(ROOT.'/storage');rmdir(ROOT);}
echo "$n registration assertions passed (synthetic transactions, no live email).".PHP_EOL;

<?php
declare(strict_types=1);
namespace Zonke;
require_once __DIR__.'/recovery069.php';

// Retain compatibility with existing registration settings. Delivery is automatic.
const REG_POLICY_KEY='registration_policy_v1';
const REG_VERIFY_SUBJECT='Verify your Zonke email';
const REG_RESET_SUBJECT='Zonke password reset';
function registrationDefaults(bool $open): array {return ['open'=>$open,'buyer'=>true,'freelancer'=>true,'delivery'=>'request'];}
function registrationPolicyDecode(?string $value,bool $fallback): array {
    if($value===null)return registrationDefaults($fallback);
    $p=json_decode($value,true);
    if(!is_array($p)||!is_bool($p['open']??null)||!is_bool($p['buyer']??null)||!is_bool($p['freelancer']??null)||!in_array($p['delivery']??null,['owner','request'],true))return registrationDefaults(false);
    return ['open'=>$p['open'],'buyer'=>$p['buyer'],'freelancer'=>$p['freelancer'],'delivery'=>'request'];
}
function registrationPolicy(): array {static $p;return $p??=registrationPolicyDecode(one('SELECT setting_value FROM site_settings WHERE setting_key=?',[REG_POLICY_KEY])['setting_value']??null,(bool)config()['allow_registration']);}
function registrationRoles(array $p): array {return array_filter(['freelancer'=>$p['freelancer']?'Find work — Freelancer':'','buyer'=>$p['buyer']?'Hire talent — Buyer':'']);}
function registrationOpen(?array $p=null): bool {$p??=registrationPolicy();return $p['open']&&registrationRoles($p)!==[];}
function registrationRoleAllowed(array $p,string $role): bool {return registrationOpen($p)&&isset(registrationRoles($p)[$role]);}

// Error reports contain only fixed stage names, a generated reference, and SQL codes.
final class RegistrationStageError extends \RuntimeException {
    public function __construct(public string $stage,\Throwable $cause){parent::__construct('Registration operation failed',0,$cause);}
}
function registrationFailureDetails(string $stage,\Throwable $error): array {
    if($error instanceof RegistrationStageError&&$error->getPrevious()){$stage=$error->stage;$error=$error->getPrevious();}
    if(!in_array($stage,['account_insert','account_commit','verification_lock','token_write','queue_write','verification','delivery','recovery'],true))$stage='verification';
    $sqlstate='none';$number=0;
    if($error instanceof \PDOException){$state=$error->errorInfo[0]??$error->getCode();if(is_string($state)&&preg_match('/^[A-Z0-9]{5}$/D',$state))$sqlstate=$state;$v=$error->errorInfo[1]??null;if(is_numeric($v)&&(int)$v>=0&&(int)$v<=99999)$number=(int)$v;}
    return ['stage'=>$stage,'sqlstate'=>$sqlstate,'number'=>$number];
}
function registrationFailureReason(array $d): string {return match($d['number']){1062=>$d['stage']==='account_insert'?'Account uniqueness constraint rejected the insert.':'Duplicate key in token or queue operation; not necessarily an existing account.',1048,1364=>'Required database field is missing or has no default.',1451,1452=>'Database relationship constraint rejected the operation.',1406=>'Value exceeds a database column limit.',1265,1366=>'Database value or encoding incompatible.',1142,1044,1227=>'Database write permission denied.',1054,1146=>'Expected database column or table is missing.',1213,1205=>'Database concurrency conflict; retry.',3819,4025=>'Database check constraint rejected the operation.',default=>'Operation failed; inspect the named stage and database schema.'};}
function registrationFailure(string $stage,\Throwable $error): string {
    $d=registrationFailureDetails($stage,$error);mailEvent66('queue',$d['stage'].'_error');$ref=bin2hex(random_bytes(8));
    // No exception messages, SQL statements, email addresses, tokens or account credentials.
    @error_log(gmdate('c').' '.$ref.' '.$d['stage'].' '.$d['sqlstate'].' '.$d['number'].PHP_EOL,3,ROOT.'/storage/logs/registration.log');
    return $ref;
}
function registrationDiagnostics(): array {
    $path=ROOT.'/storage/logs/registration.log';if(!is_file($path)||is_link($path))return [];
    $h=@fopen($path,'rb');if(!$h)return [];
    try{$size=fstat($h)['size']??0;if($size>16384){fseek($h,-16384,SEEK_END);fgets($h);}$raw=stream_get_contents($h,16384);if(!is_string($raw))return [];}
    finally{fclose($h);}
    $out=[];foreach(array_reverse(explode("\n",trim($raw)))as $line){if(preg_match('/^(\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00) ([a-f0-9]{16}) (account_insert|account_commit|verification_lock|token_write|queue_write|verification|delivery|recovery) (none|[A-Z0-9]{5}) ([0-9]{1,5})$/D',$line,$m)){$out[]=['time'=>$m[1],'ref'=>$m[2],'stage'=>$m[3],'sqlstate'=>$m[4],'number'=>(int)$m[5]];if(count($out)>=15)break;}}
    return $out;
}
// Queue the first verification before committing. Transport starts after commit.
function registrationCreate(string $role,string $email,string $username,string $name,string $hash):array {
    if(!in_array($role,['buyer','freelancer'],true))fail(403,'This account type is unavailable for registration.');
    try{return tx(function()use($role,$email,$username,$name,$hash){
        try{$uid=insert('INSERT INTO users(role,email,username,password_hash,display_name) VALUES (?,?,?,?,?)',[$role,$email,$username,$hash,$name]);}
        catch(\Throwable $e){throw new RegistrationStageError('account_insert',$e);}
        $user=one('SELECT id,email,role,session_version FROM users WHERE id=? FOR UPDATE',[$uid]);
        if(!$user)throw new \RuntimeException('Account unavailable');
        $message=['id'=>issueToken($user,'verify'),'recipient'=>$user['email'],'subject'=>REG_VERIFY_SUBJECT];
        return [$user,$message];
    });}
    catch(RegistrationStageError $e){throw $e;}catch(\Throwable $e){throw new RegistrationStageError('account_commit',$e);}
}
function verificationBody68(string $token,string $expiry):string {
    $base=rtrim((string)(config()['base_url']??''),'/');
    $intro="Please confirm your email address to open your Zonke workspace.\n";
    if(str_starts_with($base,'https://')&&!strpbrk($base,"?#\r\n")&&!parse_url($base,PHP_URL_USER)){
        $intro.="\nOpen this link and choose Verify email. If asked, sign in to the account you registered.\n".$base."/?r=verify#verify=".$token."\n";
    }
    return $intro."\nYou can also paste this code into the verification page.\n".$token."\n\nThis link and code expire at $expiry UTC. If you did not register, ignore this email.";
}
// Caller holds a locked users row inside a transaction. New token + queued email are atomic.
function registrationIssueToken(array $u,string $purpose,bool $codeOnly=false): int {
    if(!in_array($purpose,['verify','reset'],true))throw new \InvalidArgumentException('Unsupported token purpose');
    $subject=$purpose==='verify'?REG_VERIFY_SUBJECT:REG_RESET_SUBJECT;
    $token=bin2hex(random_bytes(24));$hash=hash('sha256',$token,true);$expire=gmdate('Y-m-d H:i:s',time()+3600);
    try{
        if($purpose==='verify'){[$token,$expire]=prepareVerification69($u);}else{
        run('UPDATE auth_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND purpose=? AND used_at IS NULL',[$u['id'],$purpose]);
        run('INSERT INTO auth_tokens(user_id,purpose,token_hash,expires_at) VALUES (?,?,?,?)',[$u['id'],$purpose,$hash,$expire]);
        }
    }catch(\Throwable $e){throw new RegistrationStageError('token_write',$e);}
    try{
        // Supersede only unclaimed old messages of this purpose; an in-flight old code is invalid.
        run("UPDATE secure_mail_queue SET status='failed',body_box=NULL,result_code='superseded' WHERE recipient=? AND subject=? AND status='pending'",[$u['email'],$subject]);
        return queueMail($u['email'],$subject,$purpose==='verify'?($codeOnly?"Paste this code on the Zonke verification page.\n\n".$token."\n\nIt expires at ".$expire." UTC. If you did not request it, ignore this email.":verificationBody68($token,$expire)):"Enter this one-time code in your Zonke account page: $token\nIt expires in one hour. If you did not request this, ignore it.\n",max(60,strtotime($expire." UTC")-time()));
    }catch(\Throwable $e){throw new RegistrationStageError('queue_write',$e);}
}
function registrationIssueFor(int $id,string $purpose): ?array {
    return tx(function()use($id,$purpose){
        try{$u=one('SELECT id,email,role,status,email_verified_at FROM users WHERE id=? FOR UPDATE',[$id]);}catch(\Throwable $e){throw new RegistrationStageError('verification_lock',$e);}
        if(!$u||$u['status']!=='active'||(!in_array($u['role'],['buyer','freelancer'],true)&&$purpose!=='verify')||($purpose==='verify'&&$u['email_verified_at']))return null;
        return ['id'=>issueToken($u,$purpose),'recipient'=>$u['email'],'subject'=>$purpose==='verify'?REG_VERIFY_SUBJECT:REG_RESET_SUBJECT];
    });
}
function registrationDeliveryText(string $state): string {return match($state){'accepted'=>'The outgoing mail service accepted your message. Check your inbox and spam folder.','deferred'=>'Your account is saved. We could not confirm submission. Check the delivery status below before retrying.','queued'=>'Your verification email is queued. Website activity will retry delivery.','unavailable'=>'Your account is saved, but a verification message could not be prepared. Use Send verification email or contact support.',default=>'Sign in to continue verification.'};}
function registrationRequestVerification(int $id,bool $attempt=true,string $source='register'): string {
    try{$m=registrationIssueFor($id,'verify');if(!$m)return 'unavailable';return $attempt?mailNow66($m,$source):'queued';}
    catch(\Throwable $e){$ref=registrationFailure('verification',$e);return 'unavailable:'.$ref;}
}
function registrationResultMessage(string $result): string {if(str_starts_with($result,'unavailable:'))return registrationDeliveryText('unavailable').' Reference: '.substr($result,12);return registrationDeliveryText($result);}
function registrationMailState(string $email): ?array {return one("SELECT id,status,attempts,result_code,created_at,available_at,expires_at,(expires_at<=UTC_TIMESTAMP()) expired FROM secure_mail_queue WHERE recipient=? AND subject=? ORDER BY id DESC LIMIT 1",[$email,REG_VERIFY_SUBJECT]);}
function registrationVerificationStatus(array $u): string {
    try{
        $m=registrationMailState($u['email']);$active=activeVerification69((int)$u['id']);
        $ref=$m?' Message #'.$m['id'].'.':'';
        if(!$active)return 'There is no active verification link. Request a new email now. You do not need to register again.'.$ref;
        $when=' Your link expires at '.$active['expires_at'].' UTC.';
        if(!$m)return 'No email is recorded. Select Send verification email below.';
        $msg=match($m['status']){
            'sent'=>'The outgoing mail service accepted your email. Inbox delivery is unconfirmed. Check Spam and All Mail for “Verify your Zonke email”. If it is missing, resend or contact support.',
            'sending'=>'The mail server is processing your email. Refresh the status in a minute.',
            'pending'=>deliveryHelp69((string)$m['result_code']),
            default=>'This delivery stopped. Request another email or contact support.'
        };
        return $msg.$ref.$when;
    }catch(\Throwable $e){return 'We could not check delivery. Contact support with reference '.registrationFailure('verification',$e).'.';}
}
function registrationAdminPage(): never {
    permit('access');$p=registrationPolicy();$h=title('Registration & account recovery','Manage sign-ups, email processing and safe failure diagnostics. Email verification always remains required.');
    $yesNo=['1'=>'Enabled','0'=>'Disabled'];
    $h.=box('<h2>Registration settings</h2>'.form('admin-registration-save',selectField('registration_open','Public registration',$yesNo,$p['open']?'1':'0').selectField('registration_buyer','Buyer registration',$yesNo,$p['buyer']?'1':'0').selectField('registration_freelancer','Freelancer registration',$yesNo,$p['freelancer']?'1':'0').'<p>Verification and recovery messages are sent automatically. Website activity retries failed deliveries.</p>'.field('current_password','Current owner password','','password').field('code','Fresh authenticator code'),'Save registration settings'));
    $h.=box('<h2>Account recovery</h2>'.linkTo('admin-users','All accounts',[],'secondary').' '.linkTo('admin-unverified','Manage unverified accounts',[],'primary').' '.linkTo('admin-mail','Email delivery',[],'secondary'));
    $d=registrationDiagnostics();$h.=box('<h2>Recent registration failures</h2><p>Only safe stage labels, error numbers and generated references appear here. No account details or raw SQL errors.</p>'.($d?'':'<p>No diagnostic failures recorded yet. Retry registration after installing this patch.</p>'));
    foreach($d as $r)$h.=box('<p><strong>'.e($r['stage']).'</strong> '.badge($r['time']).'</p><p>Reference: '.e($r['ref']).' &middot; SQLSTATE: '.e($r['sqlstate']).' &middot; Database error: '.e($r['number']).'</p>'.text(registrationFailureReason($r)));
    render('Registration settings',$h);
}
function registrationAdminSave(): never {
    $u=permit('access');$uid=(int)$u['id'];rate('registration-policy',(string)$uid,8,900);
    $p=['open'=>enum(input('registration_open',1),['0','1'])==='1','buyer'=>enum(input('registration_buyer',1),['0','1'])==='1','freelancer'=>enum(input('registration_freelancer',1),['0','1'])==='1','delivery'=>'request'];
    if($p['open']&&!registrationRoles($p))fail(422,'Select at least one account type or close registration.');$code=input('code',6);
    tx(function()use($p,$uid,$code){if(!passwordMatches($uid)||!consumeFactor($uid,$code,false))fail(403,'Reauthentication failed.');$a=one('SELECT access_role FROM admin_access WHERE user_id=? FOR UPDATE',[$uid]);if(($a['access_role']??'')!=='owner')fail(403,'Owner permission required.');run('INSERT INTO site_settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[REG_POLICY_KEY,json_encode($p,JSON_THROW_ON_ERROR)]);audit('registration_policy_updated','settings',null,$uid);});
    flash('Registration settings saved. Email verification remains mandatory.');go('admin-registration');
}
function registrationUnverifiedPage(): never {
    permit('access');$count=one("SELECT COUNT(*) n FROM users WHERE role IN ('buyer','freelancer') AND email_verified_at IS NULL")['n'];
    $list=all("SELECT id,role,status,created_at,email FROM users WHERE role IN ('buyer','freelancer') AND email_verified_at IS NULL ORDER BY id DESC LIMIT 21 OFFSET ".offset());
    $h=title('Unverified accounts','Pending accounts: '.$count.'. Verification cannot be bypassed from this screen.').linkTo('admin-registration','Registration settings',[],'secondary').' '.linkTo('admin-mail','Email delivery',[],'secondary');
    $h.=rows('admin-unverified',[],$list,function($r){$s='<h3>Account #'.e($r['id']).'</h3>'.badge($r['role']).badge($r['status']).text('Created: '.$r['created_at'].' UTC').text(registrationVerificationStatus($r));if($r['status']==='active')$s.=form('admin-unverified-resend','','Send verification email',['id'=>$r['id']]);return box($s);});
    render('Unverified accounts',$h);
}
function registrationAdminResend(): never {
    $u=permit('access');$target=id();rate('registration-admin-resend',(string)$u['id'],15,3600);if(!one("SELECT id FROM users WHERE id=? AND role IN ('buyer','freelancer')",[$target]))fail(409,'Account not eligible.');
    $message=resendResult69($target,'owner');audit('registration_owner_resend','user',$target,(int)$u['id']);flash($message);go('admin-unverified');
}

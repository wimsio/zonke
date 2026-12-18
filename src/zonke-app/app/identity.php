<?php
declare(strict_types=1);
namespace Zonke;
// RFC 4226 / RFC 6238: HMAC-SHA1, six digits, 30-second steps, +/- one step.
function base32Encode(string $bytes): string { $alphabet='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';$out='';$buffer=0;$bits=0;foreach(unpack('C*',$bytes)?:[] as $b){$buffer=($buffer<<8)|$b;$bits+=8;while($bits>=5){$bits-=5;$out.=$alphabet[($buffer>>$bits)&31];}$buffer&=(1<<$bits)-1;}if($bits)$out.=$alphabet[($buffer<<(5-$bits))&31];return $out; }
function totp(string $secret,int $step,int $digits=6): string { if($step<0||!in_array($digits,[6,8],true))throw new \InvalidArgumentException('Invalid TOTP parameters');$mac=hash_hmac('sha1',pack('N2',intdiv($step,4294967296),$step%4294967296),$secret,true);$offset=ord($mac[19])&15;$n=unpack('N',substr($mac,$offset,4))[1]&0x7fffffff;return str_pad((string)($n%(10**$digits)),$digits,'0',STR_PAD_LEFT); }
function matchingStep(string $secret,string $code,int $now,int $last=-1): ?int { if(!preg_match('/^[0-9]{6}$/D',$code))return null;$step=intdiv($now,30);foreach([$step,$step-1,$step+1]as $s)if($s>=0&&$s>$last&&hash_equals(totp($secret,$s),$code))return $s;return null; }
function recoveryHash(string $code): ?string { $clean=strtolower(str_replace('-','',trim($code)));return preg_match('/^[a-f0-9]{32}$/D',$clean)?hash('sha256',$clean,true):null; }
function generateRecoveryCodes(int $uid): array { run('DELETE FROM mfa_recovery_codes WHERE user_id=?',[$uid]);$codes=[];for($i=0;$i<8;$i++){$code=bin2hex(random_bytes(16));run('INSERT INTO mfa_recovery_codes(user_id,code_hash) VALUES (?,?)',[$uid,recoveryHash($code)]);$codes[]=implode('-',str_split($code,8));}return $codes; }
function mfaRequired(array $u): bool { return $u['role']==='admin'||(bool)config()['require_marketplace_mfa']; }
function startSession(array $u): void { session_regenerate_id(true);$_SESSION=['role762'=>$u['source_role']??$u['role'],'uid'=>(int)$u['id'],'version'=>(int)$u['session_version'],'csrf'=>bin2hex(random_bytes(32)),'last'=>time(),'started'=>time()]; }
function pendingMfa(array $u): void { session_regenerate_id(true);$_SESSION=['mfa_pending'=>['uid'=>(int)$u['id'],'version'=>(int)$u['session_version'],'expires'=>time()+300],'csrf'=>bin2hex(random_bytes(32)),'last'=>time(),'started'=>time()]; }
function mfaRow(int $uid,bool $lock=false): ?array { return one('SELECT secret_box,last_step FROM user_mfa WHERE user_id=?'.($lock?' FOR UPDATE':''),[$uid]); }
// Caller must hold users row lock in a transaction; serializes login, disable and recovery.
function consumeFactor(int $uid,string $code,bool $allowRecovery=true): bool {
    $r=mfaRow($uid,true);if(!$r)return false;
    $secret=unseal($r['secret_box'],'mfa:'.$uid);try{$step=matchingStep($secret,$code,time(),(int)$r['last_step']);}finally{sodium_memzero($secret);}
    if($step!==null){run('UPDATE user_mfa SET last_step=? WHERE user_id=?',[$step,$uid]);return true;}
    $hash=$allowRecovery?recoveryHash($code):null;
    return $hash!==null&&run('UPDATE mfa_recovery_codes SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND code_hash=? AND used_at IS NULL',[$uid,$hash])->rowCount()===1;
}
function mfaChallenge(): never { $p=$_SESSION['mfa_pending']??null;if(!is_array($p)||$p['expires']<time())go('login');render('Two-factor authentication',box(title('Verify your sign-in','Enter a fresh six-digit authenticator code or one unused recovery code.').form('mfa-challenge',attemptField762().field('code','Authenticator or recovery code'),'Verify').form('logout','','Cancel sign-in'),'narrow'),true); }
function mfaChallengePost(): never {
    $p=$_SESSION['mfa_pending']??null;if(!is_array($p)||$p['expires']<time()){unset($_SESSION['mfa_pending']);go('login');}
    $uid=(int)$p['uid'];$code=input('code',48);consumeForm762();
    try{$u=check762(true,(string)$uid,function()use($p,$uid,$code){$u=one('SELECT id,role,status,session_version,email_verified_at FROM users WHERE id=? FOR UPDATE',[$uid]);if(!$u||$u['status']!=='active'||(int)$u['session_version']!==(int)$p['version']||!consumeFactor($uid,$code))fail(401,'Invalid, expired or already-used verification code.');$u['access_role']=assignment75($u);$u=principal762($u);
    if(($p['account75']??null)!==$u['source_role']||($p['assignment75']??null)!==$u['access_role']||!accepts75($u,'login'))fail(403,'Your access changed. Sign in again.');
    audit('mfa_login','user',$uid,$uid);return $u;});}
    catch(HttpError $e){if($e->status!==401)throw $e;flash('This code was invalid, expired or already used. Enter a fresh code.');go('mfa-challenge');}
    $u['mfa_enabled']=true;completeLogin68($u,$p['email_proof']??null);
}
function enforceEnrollment(string $route): void {
    if(empty($_SESSION['uid']))return;
    $u=current();if(!$u)return;
    if(!$u['email_verified_at'])return;
    if(mfaRequired($u)&&!$u['mfa_enabled']&&!in_array($route,['security','mfa-begin','mfa-enable','security-revoke','logout'],true))go('security');
}
function passwordMatches(int $uid): bool { $p=$_POST['current_password']??null;if(!is_string($p)||strlen($p)>72)return false;$r=one('SELECT password_hash,status,session_version FROM users WHERE id=? FOR UPDATE',[$uid]);return $r&&$r['status']==='active'&&(int)$r['session_version']===(int)($_SESSION['version']??0)&&password_verify($p,$r['password_hash']); }
function securityPage(): never {
    $u=user();$enabled=(bool)$u['mfa_enabled'];$h=title('Security & identity','Protect your account with an authenticator app.');
    if(!$enabled){
        $pending=$_SESSION['mfa_setup']??null;
        if(is_array($pending)&&($pending['expires']??0)>=time()&&($pending['uid']??0)===(int)$u['id']){
            require_once __DIR__.'/qr0752.php';
            $key=base32Encode(unseal($pending['box'],'setup:'.$u['id']));
            $h.=setupPanel752($u,$key);
        }else{
            unset($_SESSION['mfa_setup']);
            $notice=$pending?'Your previous setup expired. Start again to get a new QR code.':
                (mfaRequired($u)?'Required for your account.':'Optional but recommended.');
            $h.=box('<h2>Two-factor authentication</h2><p>'.$notice.'</p>'
                .'<p>Confirm your password to display a private QR code for your authenticator app.</p>'
                .form('mfa-begin',field('current_password','Current password','','password'),'Start setup'));
        }
    }
    else {$count=one('SELECT COUNT(*) n FROM mfa_recovery_codes WHERE user_id=? AND used_at IS NULL',[$u['id']])['n'];$h.=box('<h2>Two-factor authentication enabled</h2><p>'.e($count).' unused recovery codes remain.</p>'.form('mfa-recovery',field('current_password','Current password','','password').field('code','Fresh authenticator code'),'Replace recovery codes').(!mfaRequired($u)?'<hr>'.form('mfa-disable',field('current_password','Current password','','password').field('code','Fresh authenticator code'),'Disable two-factor authentication'):'<p>Two-factor authentication is mandatory. Contact the platform owner for identity-verified recovery.</p>'));}
    $h.=box('<h2>Sessions</h2>'.form('security-revoke',field('current_password','Current password','','password').($enabled?field('code','Fresh authenticator or recovery code'):''),'Sign out all sessions'));
    render('Security & identity',$h);
}
function mfaBegin(): never { $u=user();$uid=(int)$u['id'];rate('mfa-setup',(string)$uid,6,900);tx(function()use($uid){if(!passwordMatches($uid)||mfaRow($uid,true))fail(403,'Setup not available or password incorrect.');});$_SESSION['mfa_setup']=['uid'=>$uid,'expires'=>time()+600,'box'=>seal(random_bytes(20),'setup:'.$uid)];go('security'); }
function recoveryPage(array $codes): never { $s='';foreach($codes as $c)$s.='<li><code>'.e($c).'</code></li>';render('Recovery codes',box(title('Save your recovery codes','Shown only once. Keep them in a secure offline location; each code works once.').'<ul class="recovery-list">'.$s.'</ul>'.linkTo('security','I have saved them',[],'primary'),'narrow')); }
function mfaEnable(): never {
    $u=user();$uid=(int)$u['id'];$p=$_SESSION['mfa_setup']??null;rate('mfa-enable',(string)$uid,10,600);if(!is_array($p)||$p['uid']!==$uid||$p['expires']<time())fail(409,'Setup expired. Start again.');$code=input('code',6);$secret=unseal($p['box'],'setup:'.$uid);
    try{$codes=tx(function()use($uid,$secret,$code){if(!passwordMatches($uid)||mfaRow($uid,true))fail(403,'Setup not available or password incorrect.');$step=matchingStep($secret,$code,time());if($step===null)fail(422,'Invalid authenticator code.');run('INSERT INTO user_mfa(user_id,secret_box,last_step) VALUES (?,?,?)',[$uid,seal($secret,'mfa:'.$uid),$step]);$codes=generateRecoveryCodes($uid);run('UPDATE users SET session_version=session_version+1 WHERE id=?',[$uid]);audit('mfa_enabled','user',$uid,$uid);return $codes;});}finally{sodium_memzero($secret);}
    if($u['role']==='admin')$_SESSION['factor75']=true;
    unset($_SESSION['mfa_setup']);$_SESSION['version']++;$_SESSION['csrf']=bin2hex(random_bytes(32));session_regenerate_id(true);recoveryPage($codes);
}
function mfaRecovery(): never { $u=user();$uid=(int)$u['id'];rate('mfa-change',(string)$uid,5,900);$code=input('code',6);$codes=tx(function()use($uid,$code){if(!passwordMatches($uid)||!consumeFactor($uid,$code,false))fail(403,'Password or fresh authenticator code incorrect.');$codes=generateRecoveryCodes($uid);run('UPDATE users SET session_version=session_version+1 WHERE id=?',[$uid]);audit('mfa_recovery_replaced','user',$uid,$uid);return $codes;});$_SESSION['version']++;$_SESSION['csrf']=bin2hex(random_bytes(32));session_regenerate_id(true);recoveryPage($codes); }
function mfaDisable(): never { $u=user();if(mfaRequired($u))fail(403,'Two-factor authentication is required.');$uid=(int)$u['id'];rate('mfa-change',(string)$uid,5,900);$code=input('code',6);tx(function()use($uid,$code){if(!passwordMatches($uid)||!consumeFactor($uid,$code,false))fail(403,'Password or fresh authenticator code incorrect.');run('DELETE FROM mfa_recovery_codes WHERE user_id=?',[$uid]);run('DELETE FROM user_mfa WHERE user_id=?',[$uid]);run('UPDATE users SET session_version=session_version+1 WHERE id=?',[$uid]);audit('mfa_disabled','user',$uid,$uid);});$_SESSION=[];session_regenerate_id(true);flash('Two-factor authentication disabled. Sign in again.');go('login'); }
function securityRevoke(): never { $u=user();$uid=(int)$u['id'];rate('session-revoke',(string)$uid,5,900);tx(function()use($uid){if(!passwordMatches($uid))fail(403,'Password incorrect.');if(mfaRow($uid,true)&&!consumeFactor($uid,input('code',48)))fail(403,'Invalid verification code.');run('UPDATE users SET session_version=session_version+1 WHERE id=?',[$uid]);audit('sessions_revoked','user',$uid,$uid);});$_SESSION=[];session_regenerate_id(true);go('login'); }

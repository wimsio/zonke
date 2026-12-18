<?php
declare(strict_types=1);
namespace Zonke;
function destination68(array $u):string {
    if(empty($u['email_verified_at']))return 'verify';
    if(mfaRequired($u)&&empty($u['mfa_enabled']))return 'security';
    return $u['role']==='admin'?'admin':'dashboard';
}
function completeLogin68(array $u,?string $proof=null):never {
    if(!accepts75($u,'login'))fail(403,'This account needs an active role. Contact the platform owner.');
    startSession($u);
    if($u['role']==='admin'){
        $_SESSION['staff75']=$u['access_role'];
        $_SESSION['factor75']=!empty($u['mfa_enabled']);
    }
    if(!$u['email_verified_at']){
        if($proof!==null)$_SESSION['email_proof']=$proof;
        mailLogin66($u);
    }
    go(destination68($u));
}
function loginPage(string $notice='',bool $viaEmail=false):never {
    if($u=current())go(destination68($u));
    $fields=field('email','Email','','email').field('password','Password','','password');
    if($viaEmail)$fields.=hidden('email_link','');
    $h=title('Sign in',$notice?:'Use your email address to continue to your workspace.');
    $h.=form('login',attemptField762().$fields,'Sign in').'<p>'.linkTo('forgot','Forgot password?').(registrationOpen()?' · '.linkTo('register','Create account'):'').'</p>';
    $h.='<script src="assets/verify069.js" defer></script>';
    $h.='<p>'.linkTo('admin-login','Administrator sign in').' · '.linkTo('owner-login','Owner sign in').'</p>';
    render('Sign in',box($h,'narrow'));
}
function loginPost(bool $resume=false,string $portal='login'):never {
 $reason='credential_mismatch';
 if($portal!=='login'&&current())staffPage75($portal);
 if($active=current())go(destination68($active));
 try{
 $email=emailValue(input('email',254));$p=$_POST['password']??'';if(!is_string($p)||strlen($p)>72||str_contains($p,"\0"))fail(422,'Invalid credentials.');if(!$resume)consumeForm762();
 $u=check762(false,$email,function()use($email,$p,$portal,$resume,&$reason){$u=one('SELECT id,role,password_hash,status,session_version,email_verified_at FROM users WHERE email=? FOR UPDATE',[$email]);$dummy='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';$ok=password_verify($p,$u['password_hash']??$dummy);
 if($u&&$ok&&$u['status']==='active'){$u['access_role']=assignment75($u);$u=principal762($u);}
 $reason=reason751($u,$ok,$portal);
 if($reason!==''||($resume&&$u['role']==='admin'))fail(401,'Invalid credentials.');
 if(password_needs_rehash($u['password_hash'],PASSWORD_DEFAULT))run('UPDATE users SET password_hash=? WHERE id=?',[password_hash($p,PASSWORD_DEFAULT),$u['id']]);$u['mfa_enabled']=mfaRow((int)$u['id'])!==null;if(!$u['mfa_enabled'])audit('login','user',(int)$u['id'],(int)$u['id']);return $u;},$reason);
 }catch(HttpError $e){
     if($e->status!==401)throw $e;
     if($portal!=='login')staffPage75($portal,denial751($portal,$reason));
     if(!$resume&&in_array($reason,['inactive','owner_conflict','no_assignment'],true))loginPage(denial751($portal,$reason));
     if($resume)loginPage('If you registered earlier, sign in with your original details or reset your password. For a new account, try another username.');
     loginPage('Check your email address and password, or use Forgot password to recover your account.');
 }
 $proof=null;
 if(!$resume&&!$u['email_verified_at']&&isset($_POST['email_link'])&&is_string($_POST['email_link'])&&preg_match('/^[0-9a-f]{48}$/D',$_POST['email_link']))$proof=validToken($_POST['email_link']);
 if($u['mfa_enabled']){
     pendingMfa($u);
     $_SESSION['mfa_pending']['account75']=$u['source_role'];
     $_SESSION['mfa_pending']['assignment75']=$u['access_role'];
     if($proof!==null)$_SESSION['mfa_pending']['email_proof']=$proof;
     go('mfa-challenge');
 }
 completeLogin68($u,$proof);
}
function registrationLinks(): string {return '<p>'.linkTo('login','Sign in / resume registration').' &middot; '.linkTo('forgot','Recover account').'</p>';}
function registrationForm(string $message='',int $status=200): never {
    $p=registrationPolicy();if($status!==200)http_response_code($status);
    $h=title('Join Zonke','Create your account, or sign in to resume an incomplete registration.');
    if($message!=='')$h.='<div role="alert" class="notice">'.e($message).'</div>';
    if(registrationOpen($p))$h.=form('register',field('display_name','Full name').field('username','Username').field('email','Email','','email').field('password','Password (12–72 bytes)','','password').selectField('role','Account type',registrationRoles($p)),'Create account');
    else $h.=text('New registration is currently closed. Existing users may still sign in or recover their account.');
    render('Join Zonke',box($h.registrationLinks().'<script src="assets/verify069.js" defer></script>','narrow'));
}
function registerPage(): never {if($u=current())go(destination68($u));registrationForm('',registrationOpen()?200:403);}
function registerPost(): never {
    if($u=current())go(destination68($u));$policy=registrationPolicy();if(!registrationOpen($policy))registrationForm('New registration is currently closed.',403);
    accountRate69('register',ip(),8,3600);
    try{$email=emailValue(input('email',254));$name=input('display_name',120);$username=strtolower(input('username',40));if(!preg_match('/^[a-z0-9_]{3,40}$/D',$username))fail(422,'Username: 3–40 letters, digits or underscores.');$role=enum(input('role',20),['buyer','freelancer']);if(!registrationRoleAllowed($policy,$role))fail(422,'This account type is not accepting registrations.');$p=passwordValue();if(str_contains($p,"\0"))fail(422,'Invalid password characters.');$hash=password_hash($p,PASSWORD_DEFAULT);unset($p);}
    catch(HttpError $e){registrationForm($e->getMessage(),$e->status);}
    try{[$account,$message]=registrationCreate($role,$email,$username,$name,$hash);}
    catch(\Throwable $e){
        $d=registrationFailureDetails('account_commit',$e);
        if($d['stage']==='account_insert'&&$d['number']===1062){
            // Use normal password, status, rate and MFA checks. Never bind by username.
            loginPost(true);
        }
        $ref=registrationFailure('account_commit',$e);
        registrationForm('We could not complete registration. Try signing in first. If this continues, give support reference '.$ref,503);
    }
    startSession($account);
    flash(registrationResultMessage(mailNow66($message,'register')));go('verify');
}
function logoutPost(): never { $_SESSION=[]; session_regenerate_id(true); session_destroy(); go('home'); }
function verifyPage():never {
    $u=current();
    if(!$u)loginPage('Sign in with the email address you registered. You can then confirm your email.',true);
    if($u['email_verified_at'])go(destination68($u));
    $h=title('Verify your email','Confirm '.$u['email'].' using the email link or paste your code below.');
    $h.='<div class="notice" role="status">'.e(registrationVerificationStatus($u)).'</div>';
    $fromLink=isset($_SESSION['email_proof']);
    if($fromLink)$h.=form('verify',hidden('confirm_link','yes'),'Verify email').'<details><summary>Enter a code instead</summary>';
    $h.='<div id="verify-account">'.form('verify','<label>Verification code<input type="text" name="code" autocomplete="one-time-code" required maxlength="48" autocapitalize="none" spellcheck="false"></label>','Verify email').'</div>';
    if($fromLink)$h.='</details>';
    $wait=0;
    try{if(activeVerification69((int)$u['id']))$wait=wait69(registrationMailState($u['email']));}catch(\Throwable){}
    $h.='<p>Resending keeps your current link valid. If it is near expiry, we also issue a fresh link.</p>'.form('resend','<label><input type="checkbox" name="code_only" value="yes"> Send just the code without a link</label><small data-resend-wait="'.$wait.'"></small>','Send verification email');
    $h.='<p>'.linkTo('contact','Contact support').'</p>';
    $h.='<p>'.linkTo('verify','Refresh delivery status').' · '.linkTo('forgot','Recover account').'</p>'.form('logout','','Use another account');
    render('Verify email',box($h.'<script src="assets/verify069.js" defer></script>','narrow'));
}
function verifyPost():never {
    $u=user(null,false);if($u['email_verified_at'])go(destination68($u));accountRate69('verify',(string)$u['id'],10,900);
    $proof=$_SESSION['email_proof']??null;unset($_SESSION['email_proof']);
    try{
        $hash=(($_POST['confirm_link']??'')==='yes'&&is_string($proof)&&strlen($proof)===32)?$proof:validToken(strtolower(input('code',48)));
        tx(function()use($u,$hash){$locked=one('SELECT id,status,email_verified_at,session_version FROM users WHERE id=? FOR UPDATE',[$u['id']]);if(!$locked||$locked['status']!=='active'||(int)$locked['session_version']!==(int)($_SESSION['version']??0))fail(403,'Your session is no longer valid. Sign in again.');if($locked['email_verified_at'])return;$r=one("SELECT id FROM auth_tokens WHERE user_id=? AND purpose='verify' AND token_hash=? AND used_at IS NULL AND expires_at>UTC_TIMESTAMP() FOR UPDATE",[$u['id'],$hash]);if(!$r)fail(422,'Invalid or expired code.');run("UPDATE auth_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND purpose='verify' AND used_at IS NULL",[$u['id']]);run('UPDATE users SET email_verified_at=UTC_TIMESTAMP() WHERE id=?',[$u['id']]);});}
    catch(HttpError $e){if($e->status!==422)throw $e;$problem='This code does not match the signed-in account. Check the email address and paste the full code.';
        try{if(!activeVerification69((int)$u['id']))$problem='Your verification link expired or was cancelled. Select Send verification email for a new one.';}catch(\Throwable){}
        flash($problem);go('verify');}
    catch(\Throwable $e){$ref=registrationFailure('verification',$e);flash('Verification could not complete. Try again or contact support with reference: '.$ref);go('verify');}
    session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));$u['email_verified_at']=true;flash('Email verified.');go(destination68($u));
}
function resendPost():never {
    $u=user(null,false);
    if($u['email_verified_at'])go(destination68($u));
    flash(resendResult69((int)$u['id'],'resend',($_POST['code_only']??'')==='yes'));go('verify');
}
function forgotPage(): never { render('Reset password',box(title('Recover account').form('forgot',field('email','Email','','email'),'Send code').'<hr>'.form('reset',field('email','Email','','email').field('code','One-time code').field('password','New password','','password'),'Reset password'),'narrow')); }
function forgotPost(): never { accountRate69('forgot-ip',ip(),10,3600);$email=emailValue(input('email',254));accountRate69('forgot-account',$email,3,3600);try{$u=one("SELECT id FROM users WHERE email=? AND status='active' AND role IN ('buyer','freelancer')",[$email]);if($u){$GLOBALS['zonkeReset66']=registrationIssueFor((int)$u['id'],'reset');}}catch(\Throwable $e){registrationFailure('recovery',$e);}flash('If this account is eligible, check your inbox and spam folder for a reset code. If nothing arrives, contact support with the time of your request.');go('forgot'); }
function resetPost(): never { accountRate69('reset-ip',ip(),12,900); $email=emailValue(input('email',254)); $hash=validToken(input('code',48)); $p=passwordValue(); tx(function()use($email,$hash,$p){$u=one('SELECT id FROM users WHERE email=? AND role IN (\'buyer\',\'freelancer\') AND status=\'active\' FOR UPDATE',[$email]); if(!$u) fail(422,'Invalid or expired code.'); $r=one('SELECT id FROM auth_tokens WHERE user_id=? AND purpose=\'reset\' AND token_hash=? AND used_at IS NULL AND expires_at>UTC_TIMESTAMP() FOR UPDATE',[$u['id'],$hash]); if(!$r) fail(422,'Invalid or expired code.'); run('UPDATE auth_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND purpose=\'reset\' AND used_at IS NULL',[$u['id']]); run('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?',[password_hash($p,PASSWORD_DEFAULT),$u['id']]);}); flash('Password updated. Sign in again.'); go('login'); }
function passwordPost(): never { $u=user(); accountRate69('password',(string)$u['id'],5,900); $old=$_POST['old_password']??''; $p=passwordValue(); tx(function()use($u,$old,$p){$r=one('SELECT password_hash FROM users WHERE id=? FOR UPDATE',[$u['id']]); if(!is_string($old)||strlen($old)>72||!password_verify($old,$r['password_hash'])) fail(403,'Current password is incorrect.'); if(mfaRow((int)$u['id'],true)&&!consumeFactor((int)$u['id'],input('code',48))) fail(403,'Invalid verification code.'); run('UPDATE users SET password_hash=?,session_version=session_version+1 WHERE id=?',[password_hash($p,PASSWORD_DEFAULT),$u['id']]); run('UPDATE auth_tokens SET used_at=UTC_TIMESTAMP() WHERE user_id=? AND purpose=\'reset\' AND used_at IS NULL',[$u['id']]);}); $_SESSION=[]; session_regenerate_id(true); flash('Password updated. Sign in again.'); go('login'); }

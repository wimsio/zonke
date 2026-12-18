<?php
declare(strict_types=1);
namespace Zonke;
require_once __DIR__.'/signin0762.php';

// A portal selects a sign-in flow. It never supplies an account type or permission.
function assigned75(array $u):bool {
    $role=$u['access_role']??'none';
    return ($u['role']??null)==='admin' && !empty(rolePermissions()[$role]);
}
function accepts75(array $u,string $portal):bool {
    return match($portal){
        'owner-login'=>assigned75($u)&&$u['access_role']==='owner',
        'admin-login'=>assigned75($u),
        'login'=>in_array($u['role'],['buyer','freelancer'],true)||assigned75($u),
        default=>false
    };
}
function assignment75(array $u):string {
    if(!in_array($u['role'],['admin','owner'],true))return 'none';
    return one('SELECT access_role FROM admin_access WHERE user_id=? FOR UPDATE',[$u['id']])['access_role']??'none';
}
function staffSession75(array $u,array $session):bool {
    if(($session['role762']??null)!==($u['source_role']??$u['role']))return false;
    if($u['role']!=='admin')return in_array($u['role'],['buyer','freelancer'],true)&&!isset($session['staff75']);
    return assigned75($u)&&($session['staff75']??null)===$u['access_role']
        &&(!empty($u['mfa_enabled'])===!empty($session['factor75']));
}
function staffPage75(string $portal,string $message=''):never {
    $owner=$portal==='owner-login';
    $heading=$owner?'Owner sign in':'Administrator sign in';
    if($u=current()){
        if(accepts75($u,$portal))go(destination68($u));
        $h=title($heading,'Your current account cannot open this workspace. Sign out to use a different account.')
            .form('staff-switch',hidden('portal',$portal),'Sign out and switch accounts')
            .linkTo(destination68($u),'Return to my workspace');
    }else{
        $h=title($heading,$owner?'Use the platform owner account.':'Use an account with an assigned staff role.');
        if($message!=='')$h.='<p role="alert">'.e($message).'</p>';
        $fields=str_replace('autocomplete="email"','autocomplete="username"',field('email','Email','','email'))
            .str_replace('autocomplete="off"','autocomplete="current-password"',field('password','Password','','password'));
        $h.=form($portal,attemptField762().$fields,'Sign in')
          .text('You will need a verified email and two-factor authentication.')
          .linkTo($owner?'admin-login':'owner-login',$owner?'Administrator sign in':'Owner sign in')
          .' · '.linkTo('login','Buyer or freelancer sign in');
    }
    render($heading,box($h,'narrow'),true);
}
function switch75():never {
    $portal=enum(input('portal',20),['owner-login','admin-login','login']);
    $_SESSION=[];session_regenerate_id(true);session_destroy();go($portal);
}

// Every route needs an explicit policy. Shared handlers also check record ownership.
function policies75():array {
    return [
        'edit-market'=>'admin-job-state admin-user-edit admin-job-edit admin-category-edit',
        'public'=>'slot-image home login register forgot reset verify resend logout mfa-challenge owner-login admin-login staff-switch jobs job talents talent avatar clip ad-media ad-event studio-media page article blog faq contact contact-send support advertise',
        'account'=>'security security-revoke mfa-begin mfa-enable mfa-disable mfa-recovery dashboard workspace-lock workspace-report profile password avatar-save avatar-delete notifications notifications-read alerts alert-read kyc kyc-basic kyc-submit kyc-withdraw x402-log',
        'market'=>'card-return card-start card-check invitations projects project milestone-history messages chat chat-send chat-block chat-read message-upload message-download download trials trial trial-report upload dispute review my-ads ad-submit clips clip-save ticket-new',
        'buyer'=>'finance-grant job-edit my-jobs job-bids job-save job-close bid-shortlist hire trial-new trial-create trial-changes trial-complete trial-cancel invitation-new invitation-revoke plan-edit plan-propose plan-withdraw milestone-accept milestone-changes chat-start finance-opt-in finance-fund escrow-reserve escrow-return',
        'freelancer'=>'my-bids bid-new bid-edit bid-withdraw saved-jobs saved-toggle profile-market portfolio-edit portfolio-save portfolio-new portfolio-toggle skills-save education-new education-delete invitation-accept invitation-decline trial-accept trial-decline trial-withdraw trial-submit plan-accept plan-decline milestone-submit job-alert-settings',
        'staff'=>'admin',
        'access'=>'admin-repair-tables admin-access admin-access-save admin-registration admin-registration-save admin-unverified admin-unverified-resend kyc-reviews kyc-review kyc-file kyc-decide',
        'mail'=>'admin-mail admin-smtp admin-mail-test admin-mail-process sender-check',
        'market/finance-read'=>'payments',
        'finance-read'=>'admin-finance admin-finance-journal admin-finance-reconcile',
        'finance-admin'=>'finance-install finance-policy',
        'wallet-admin'=>'admin-wallet wallet-lab-provider wallet-lab-install wallet-lab-settings wallet-lab-invoice wallet-lab-cancel',
        'market/wallet-admin'=>'wallet wallet-invoice wallet-lab-challenge wallet-lab-proof wallet-lab-unlink wallet-lab-check escrow escrow-check x402 x402-api',
        'market/support'=>'ticket ticket-reply ticket-close tickets',
        'market/content'=>'ad-decision',
        'market/jobs'=>'clip-change',
        'jobs'=>'admin-jobs admin-job-approve admin-job-reject review-clips',
        'users'=>'admin-users admin-user-toggle',
        'disputes'=>'admin-disputes admin-dispute-resolve admin-trials admin-trial-detail admin-trial-resolve',
        'support'=>'enquiries enquiry-update',
        'audit'=>'admin-audit admin-market-reports',
        'health'=>'admin-health',
        'taxonomy'=>'admin-taxonomy admin-category-new admin-skill-new admin-category-toggle admin-skill-toggle',
        'content'=>'ads text-ads ad-save ad-package admin-content studio-preview studio-entry-preview studio-layout studio-brand studio-media-upload studio-media-remove studio-entry studio-entry-remove studio-faq studio-faq-remove studio-advert studio-publish studio-rollback'
    ];
}
function policyMap75():array {
    $map=[];
    foreach(policies75() as $policy=>$names)foreach(explode(' ',$names) as $name){
        if(isset($map[$name]))throw new \LogicException('Duplicate route policy');
        $map[$name]=$policy;
    }
    return $map;
}
function authorized75(array $u,string $policy):bool {
    if(!in_array($u['role'],['buyer','freelancer','admin'],true)||$u['status']!=='active')return false;
    if($policy==='account')return $u['role']!=='admin'||assigned75($u);
    if(empty($u['email_verified_at']))return false;
    if($u['role']!=='admin')return $policy===$u['role']||$policy==='market'||str_starts_with($policy,'market/');
    if(!assigned75($u)||empty($u['mfa_enabled']))return false;
    if($policy==='staff')return true;
    if(in_array($policy,['market','buyer','freelancer'],true)||!isset(policies75()[$policy]))return false;
    return canAdmin($u,str_replace('market/','',$policy));
}
function guard75(string $name,string $method,?string $policy):void {
    if($policy===null)fail(403,'This page has no access policy.');
    if($policy==='public')return;
    $staff=!in_array($policy,['account','market','buyer','freelancer'],true)&&!str_starts_with($policy,'market/');
    $u=current();
    if(!$u)go($staff?'admin-login':'login');
    if($staff&&$u['role']!=='admin'&&$method==='GET')go('admin-login');
    if(empty($u['email_verified_at']))go('verify');
    if($u['role']==='admin'&&empty($u['mfa_enabled'])&&!in_array($name,['security','mfa-begin','mfa-enable','security-revoke'],true))go('security');
    if(!authorized75($u,$policy))fail(403,'Your account does not have permission for this action. Contact the platform owner if you need access.');
}
function protect75(array $routes):array {
    $map=policyMap75();
    foreach($routes as $method=>$handlers)foreach($handlers as $name=>$handler){
        $policy=$map[$name]??null;
        $routes[$method][$name]=static function()use($handler,$method,$name,$policy){
            if($method==='POST')checkCsrf();
            guard75($name,$method,$policy);
            return $handler();
        };
    }
    return $routes;
}

// Distinguish a verified first factor from a missing assignment. Never trust a posted role.
function reason751(?array $u,bool $matches,string $portal):string {
    if(!$u)return 'account_not_found';
    if(!$matches)return 'credential_mismatch';
    if($u['status']!=='active')return 'inactive';
    if(accepts75($u,$portal))return '';
    if($u['role']==='owner')return 'owner_conflict';
    if($u['role']!=='admin')return 'wrong_account_type';
    if(!assigned75($u))return 'no_assignment';
    return 'different_staff_role';
}
function denial751(string $portal,string $reason):string {
    $ref=bin2hex(random_bytes(8));
    $line=gmdate('c').' '.$ref.' staff_signin '.$portal.' '.$reason;
    if(!@error_log($line.PHP_EOL,3,ROOT.'/storage/logs/application.log'))error_log($line);
    $message=match($reason){
        'owner_conflict'=>'The owner account is missing a matching owner assignment. Ask the site operator to check both role columns.',
        'inactive'=>'This account is inactive. Contact the site administrator.',
        'wrong_account_type'=>'This is a marketplace account. Use the buyer or freelancer sign-in page.',
        'no_assignment'=>'Your administrator account has no active staff assignment. Ask the owner to assign access under Administrator permissions.',
        'different_staff_role'=>'This staff account does not have owner access. Use Administrator sign in.',
        default=>'Check the email and password for this account.'
    };
    return 'Sign-in failed. '.$message.' Reference '.$ref;
}

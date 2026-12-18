<?php
declare(strict_types=1);
namespace Zonke;

function activeVerification69(int $uid):?array {
    return one("SELECT id,expires_at,token_hash FROM auth_tokens WHERE user_id=? AND purpose='verify' AND used_at IS NULL AND expires_at>UTC_TIMESTAMP() ORDER BY id DESC LIMIT 1",[$uid]);
}
// A keyed digest allows repeat delivery without retaining the original email body.
// The database still stores the same SHA-256 verifier as previous releases.
function verificationCode69(array $u,int $id,string $expiry):string {
    return substr(hash_hmac('sha256',implode('|',['zonke/verification/69',$u['id'],$id,$expiry,$u['email']]),securityKey()),0,48);
}
function prepareVerification69(array $u):array {
    $active=activeVerification69((int)$u['id']);
    if($active){
        $code=verificationCode69($u,(int)$active['id'],$active['expires_at']);
        if(strtotime($active['expires_at'].' UTC')>time()+120&&hash_equals($active['token_hash'],hash('sha256',$code,true)))return [$code,$active['expires_at']];
    }
    // Existing legacy links remain usable until their expiry or the first confirmation.
    $expiry=gmdate('Y-m-d H:i:s',time()+3600);
    $id=insert("INSERT INTO auth_tokens(user_id,purpose,token_hash,expires_at) VALUES (?,'verify',?,?)",[$u['id'],random_bytes(32),$expiry]);
    $code=verificationCode69($u,$id,$expiry);
    run('UPDATE auth_tokens SET token_hash=? WHERE id=?',[hash('sha256',$code,true),$id]);
    return [$code,$expiry];
}
function wait69(?array $last):int {
    return !$last?0:max(0,min(60,60+strtotime($last['created_at'].' UTC')-time()));
}
function resend69(int $uid,bool $codeOnly=false):?array {
    return tx(function()use($uid,$codeOnly){
        $u=one('SELECT id,email,role,status,email_verified_at FROM users WHERE id=? FOR UPDATE',[$uid]);
        if(!$u||$u['status']!=='active'||$u['email_verified_at'])return null;
        $last=registrationMailState($u['email']);
        if(activeVerification69($uid)&&($wait=wait69($last)))return ['wait'=>$wait];
        rate('resend',(string)$uid,3,3600);
        return ['id'=>registrationIssueToken($u,'verify',$codeOnly),'recipient'=>$u['email'],'subject'=>REG_VERIFY_SUBJECT];
    });
}
function resendResult69(int $uid,string $source,bool $codeOnly=false):string {
    try{
        $m=resend69($uid,$codeOnly);
        if(!$m)return 'This account no longer needs verification or is unavailable. Sign in again to check.';
        if(isset($m['wait']))return 'Please wait '.$m['wait'].' seconds before sending again. Your current link still works.';
        $state=mailNow66($m,$source);
        return registrationDeliveryText($state).' Message #'.$m['id'].'.';
    }catch(HttpError $e){
        if($e->status!==429)throw $e;
        return 'The hourly resend limit was reached. You can still use an active link. Try again after '.gmdate('H:i',(intdiv(time(),3600)+1)*3600).' UTC or contact support.';
    }catch(\Throwable $e){
        return 'We could not prepare the email. Your account is saved. Contact support with reference '.registrationFailure('verification',$e).'.';
    }
}
function accountRate69(string $key,string $who,int $max,int $period):void {
    try{rate($key,$who,$max,$period);}
    catch(HttpError $e){
        if($e->status!==429)throw $e;
        $action=match(true){
            $key==='register'=>'registration',str_starts_with($key,'login')=>'sign-in',
            $key==='verify'=>'verification',str_starts_with($key,'forgot')=>'account recovery',
            default=>'reset'
        };
        $seconds=$period-time()%$period;
        fail(429,'Too many '.$action.' attempts. Try again in '.ceil($seconds/60).' min. '.($key==='register'?'If you already registered, use Sign in.':'You do not need to create another account.'));
    }
}
function deliveryHelp69(string $reason):string {
    return match(true){
        str_starts_with($reason,'sender_')=>'The receiving service could not validate the Zonke sender. Contact support with the message number. You do not need to register again.',
        in_array($reason,['smtp_reply_550','smtp_reply_551','smtp_reply_553','smtp_reply_554'],true)=>'The mail service rejected this message. Check the address shown above. If it is correct, contact support with the message number.',
        str_starts_with($reason,'smtp_reply_4')||in_array($reason,['smtp_timeout','smtp_connect_failed'],true)=>'The mail server is temporarily unavailable or delayed. Zonke will retry automatically while the link is valid.',
        in_array($reason,['smtp_reply_535','smtp_reply_534','smtp_settings_unavailable','smtp_tls_failed','smtp_dns_failed','key_unavailable','decrypt_failed','sender_missing_or_invalid','smtp_auth_config_invalid','smtp_config_invalid','php_mail_failed'],true)=>'Zonke could not send this message. Please contact support with the message number. Your account is saved.',
        default=>'Your email is queued. Refresh the delivery status in a minute. If the delay continues, contact support with the message number.'
    };
}
function queueProof69(array $m):bool {
    if(!in_array($m['subject'],[REG_VERIFY_SUBJECT,REG_RESET_SUBJECT],true))return true;
    if(!preg_match('/(?<![0-9a-f])[a-f0-9]{48}(?![0-9a-f])/D',$m['body'],$match))return false;
    $purpose=$m['subject']===REG_VERIFY_SUBJECT?'verify':'reset';
    return (bool)one("SELECT t.id FROM auth_tokens t JOIN users u ON u.id=t.user_id WHERE u.email=? AND u.status='active' AND t.purpose=? AND t.token_hash=? AND t.used_at IS NULL AND t.expires_at>UTC_TIMESTAMP() LIMIT 1",[$m['recipient'],$purpose,hash('sha256',$match[0],true)]);
}
function receipt69(array $lines):string {
    foreach($lines as $line){
        if(preg_match('/\b(?:id=|queued as )([a-zA-Z0-9-]{6,64})(?=\s|$)/i',trim($line),$m))return $m[1];
    }
    return '';
}

function senderPanel69(array $config):string {
    $from=$config['mail_from']??'';
    if(!filter_var($from,FILTER_VALIDATE_EMAIL))return box(text('Configure a valid sender before running sender checks.'));
    $domain=substr(strrchr($from,'@'),1);
    $h='<h2>Gmail delivery checks</h2>'.text('Active sender domain · '.$domain);
    if(($config['mail_transport']??'')!=='smtp')$h.=text('PHP mail is active. Use authenticated SMTP for a traceable relay response.');
    elseif(strcasecmp($config['smtp_user']??'',$from)!==0)$h.=text('The sender and mailbox login differ. Confirm that the provider allows this sender or use the mailbox address.');
    $h.=form('sender-check',field('selector','DKIM selector','default'),'Check sender DNS');
    $h.=text('This checks public DNS records only. Confirm the signing selector with your mail provider. A published record cannot prove that a message passed authentication.');
    $h.=text('For a missing message, match its UTC time and relay ID, if shown, in cPanel Track Delivery or your SMTP provider’s activity report. Check the sender mailbox for bounce notices. An accepted message may still be delayed or rejected downstream.');
    $h.='<p><a href="https://support.google.com/a/answer/81126" rel="noreferrer">Gmail sender requirements</a></p>';
    return box($h);
}
function dnsHint69(string $name,string $kind):string {
    if(!function_exists('dns_get_record'))return 'lookup unavailable';
    $data=@dns_get_record($name,DNS_TXT);
    if(!is_array($data))return 'lookup failed';
    $matches=0;
    foreach($data as $r){
        $t=trim($r['txt']??'');
        if($kind==='DKIM'?preg_match('/(?:^|;)\s*p\s*=\s*[a-zA-Z0-9+\/]/i',$t):
            preg_match($kind==='SPF'?'/^v=spf1(?:\s|$)/i':'/^v=DMARC1\s*;/i',$t))$matches++;
    }
    return match($matches){0=>'not found at this name',1=>'record found',default=>'multiple records found, review with the provider'};
}
function checkSender69():never {
    $u=permit('mail');rate('sender-dns',(string)$u['id'],6,300);
    $selector=input('selector',63);
    if(!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]{0,62}$/D',$selector))fail(422,'Enter a single DKIM selector such as default.');
    $domain=strtolower(substr((string)strrchr(smtpConfig67()['mail_from']??'','@'),1));
    if(!smtpHost67($domain))fail(422,'Check the saved sender domain first.');
    $out=[];
    foreach(['SPF'=>$domain,'DKIM'=>$selector.'._domainkey.'.$domain,'DMARC'=>'_dmarc.'.$domain] as $kind=>$name){
        try{$out[]=$kind.' ('.$name.') · '.dnsHint69($name,$kind);}
        catch(\Throwable){$out[]=$kind.' lookup unavailable';}
    }
    flash(implode('. ',$out).'. Review missing records in cPanel Email Deliverability or with your mail provider.');go('admin-mail');
}

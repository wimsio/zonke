<?php
declare(strict_types=1);
namespace Zonke;

const SMTP_KEY67='mail_transport_v067';
const SMTP_FIELDS67=['smtp_host','smtp_port','smtp_tls','mail_helo','mail_from','smtp_user','smtp_password'];

function smtpTls67($socket):void {
    if(@stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT|STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)!==true)
        throw new \RuntimeException('SMTP TLS negotiation failed');
}
function smtpResolve67(string $host):string {
    // Connect to the checked address, keeping the original host for SNI and certificate verification.
    $ips=function_exists('gethostbynamel')?(@gethostbynamel($host)?:[]):[];
    if(!$ips&&function_exists('dns_get_record'))$ips=array_column(@dns_get_record($host,DNS_AAAA)?:[],'ipv6');
    foreach($ips as $ip){
        if(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_GLOBAL_RANGE))return str_contains($ip,':')?'['.$ip.']':$ip;
    }
    throw new \RuntimeException('SMTP DNS failed');
}
function smtpHost67(string $name):bool {
    return strlen($name)<=253&&str_contains($name,'.')&&preg_match('/[a-z]$/iD',$name)
        &&filter_var($name,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)!==false;
}
function smtpConfig67():array {
    $base=config();
    try{
        $row=one('SELECT setting_value FROM site_settings WHERE setting_key=?',[SMTP_KEY67]);
        if(!$row)return $base;
        $blob=base64_decode($row['setting_value'],true);
        if($blob===false)throw new \RuntimeException();
        $saved=json_decode(unseal($blob,SMTP_KEY67),true,8,JSON_THROW_ON_ERROR);
        if(!is_array($saved)||array_diff(SMTP_FIELDS67,array_keys($saved))||!smtpHost67($saved['smtp_host'])
            ||!in_array($saved['smtp_port'],[465,587],true))throw new \RuntimeException();
        return ['mail_transport'=>'smtp','smtp_admin67'=>true]+array_intersect_key($saved,array_flip(SMTP_FIELDS67));
    }catch(\Throwable){
        return ['mail_transport'=>'unavailable','smtp_error67'=>true];
    }
}
function smtpCandidate67(array $active,array $fields,string $replacement):array {
    $c=['mail_transport'=>'smtp','smtp_admin67'=>true]+array_intersect_key($fields,array_flip(SMTP_FIELDS67));
    if(!smtpHost67($c['smtp_host'])||!smtpHost67($c['mail_helo']))throw new \InvalidArgumentException('Enter full domain names for the SMTP server and HELO.');
    if(!in_array([$c['smtp_port'],$c['smtp_tls']],[[587,'starttls'],[465,'implicit']],true))
        throw new \InvalidArgumentException('Choose port 587 with STARTTLS or 465 with implicit TLS.');
    if($c['smtp_user']===''||preg_match('/[\x00-\x1f\x7f]/',$c['smtp_user']))throw new \InvalidArgumentException('Enter the mailbox username.');
    if($replacement===''){
        foreach(['smtp_host','smtp_user','smtp_tls','smtp_port'] as $key){
            if(($active[$key]??null)!==$c[$key])throw new \InvalidArgumentException('Enter the mailbox password when changing the server, port, TLS mode or username.');
        }
        $replacement=$active['smtp_password']??'';
    }
    if($replacement===''||strlen($replacement)>1024||str_contains($replacement,"\0"))throw new \InvalidArgumentException('Enter the mailbox password.');
    $c['smtp_password']=$replacement;
    $ready=mailPreflight($c);
    if($ready!=='ready')throw new \InvalidArgumentException(mailStatusLabel($ready));
    return $c;
}
function smtpEncode67(array $c):string {
    return base64_encode(seal(json_encode(array_intersect_key($c,array_flip(SMTP_FIELDS67)),JSON_THROW_ON_ERROR),SMTP_KEY67));
}
function smtpWrite67(int $uid,?array $profile,string $code):void {
    tx(function()use($uid,$profile,$code){
        $owner=one("SELECT id FROM users WHERE id=? AND status='active' AND role IN ('admin','owner') FOR UPDATE",[$uid]);
        $access=one('SELECT access_role FROM admin_access WHERE user_id=? FOR UPDATE',[$uid]);
        if(!$owner||($access['access_role']??'')!=='owner'||!consumeFactor($uid,$code,false))fail(403,'Use a fresh owner authenticator code.');
        if($profile===null)run('DELETE FROM site_settings WHERE setting_key=?',[SMTP_KEY67]);
        else run('INSERT INTO site_settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)',[SMTP_KEY67,smtpEncode67($profile)]);
        audit($profile===null?'smtp_restored':'smtp_saved','settings',null,$uid);
    });
}
function smtpStage67(string $stage):string {
    return match($stage){
        'configuration'=>'Settings check','dns'=>'DNS lookup','connect'=>'TCP connection','tls'=>'TLS certificate and handshake',
        'greeting'=>'Server greeting','ehlo'=>'Server capabilities','starttls'=>'STARTTLS upgrade','secure_ehlo'=>'Encrypted server capabilities',
        'authentication'=>'Mailbox authentication','noop'=>'Authenticated connection check','connected'=>'Connection successful',
        default=>'Connection test'
    };
}
function adminSmtp67():never {
    $u=permit('mail');$uid=(int)$u['id'];
    rate('smtp-admin',(string)$uid,10,300);
    $action=enum(input('smtp_action',12),['test','save','restore']);
    $code=$action==='test'?'':input('code',6);
    if($action!=='test')rate('smtp-write',(string)$uid,6,300);
    if($action==='restore'){
        smtpWrite67($uid,null,$code);
        flash('Zonke will use the original installation settings again.');go('admin-mail');
    }
    $fields=['smtp_host'=>strtolower(input('smtp_host',253)),'mail_helo'=>strtolower(input('mail_helo',253)),
        'smtp_port'=>(int)enum(input('smtp_port',3),['465','587']),'smtp_tls'=>enum(input('smtp_tls',8),['starttls','implicit']),
        'mail_from'=>input('mail_from',254),'smtp_user'=>input('smtp_user',254)];
    $replacement=$_POST['smtp_password']??'';
    unset($_POST['smtp_password']);
    if(!is_string($replacement))fail(422,'Invalid mailbox input.');
    try{$candidate=smtpCandidate67(smtpConfig67(),$fields,$replacement);}
    catch(\InvalidArgumentException $e){adminMailPage($fields,$e->getMessage());}
    $stage='configuration';$start=hrtime(true);
    try{smtpSession67($candidate,null,$stage);}
    catch(\Throwable $e){
        $reason=mailFailureCode($e);
        mailEvent66('owner','smtp_stage_'.$stage);mailEvent66('owner',$reason);
        adminMailPage($fields,smtpStage67($stage).' failed ('.$reason.'). '.mailStatusLabel($reason).' Active settings are unchanged.');
    }
    mailEvent66('owner','smtp_connected');
    $result='Connected in '.round((hrtime(true)-$start)/1e6).' ms. DNS, TCP, TLS, server greeting, authentication and NOOP passed.';
    if($action==='test')adminMailPage($fields,$result.' No email was sent by this test. Settings remain unchanged. Re-enter any new mailbox password when saving.');
    try{smtpWrite67($uid,$candidate,$code);}
    catch(HttpError $e){throw $e;}
    catch(\Throwable){mailEvent66('owner','smtp_save_error');adminMailPage($fields,'Connection passed. Saving failed. Check the application encryption configuration and database access.');}
    flash($result.' SMTP settings saved. Send a test email to check delivery.');go('admin-mail');
}
function smtpPanel67(array $c,?array $draft=null,string $notice=''):string {
    $v=$draft??$c;
    $host=$v['smtp_host']??'';$helo=$v['mail_helo']??'';
    $from=$v['mail_from']??'';
    $source=!empty($c['smtp_error67'])?'Saved profile unavailable':(!empty($c['smtp_admin67'])?'Saved SMTP profile':'Installation settings');
    $h='<h2>SMTP settings</h2>'.badge($source);
    if($notice!=='')$h.='<p role="status" class="notice">'.e($notice).'</p>';
    $h.='<p>Test the connection before switching delivery. Saving tests the server again and activates SMTP for all queued and new messages.</p>';
    $h.='<form method="post" action="'.e(url('admin-smtp')).'" autocomplete="off">'.hidden('_csrf',csrf())
        .'<div class="grid two">'.field('smtp_host','SMTP server',$host?:'mail.zonke.me')
        .field('mail_helo','HELO domain',(!$helo||$helo==='localhost')?'zonke.me':$helo)
        .selectField('smtp_port','Port',['587'=>'587','465'=>'465'],(string)($v['smtp_port']??587))
        .selectField('smtp_tls','Encryption',['starttls'=>'STARTTLS (587)','implicit'=>'Implicit TLS (465)'],$v['smtp_tls']??'starttls')
        .field('mail_from','Sender email',$from,'email')
        .field('smtp_user','Mailbox username',($v['smtp_user']??'')?:$from).'</div>'
        .'<label>Mailbox password<input name="smtp_password" type="password" maxlength="1024" autocomplete="new-password"></label>'
        .'<small>Leave blank to keep the active password for the same server, port, encryption and username. New settings are encrypted when saved.</small>'
        .'<p><button type="submit" class="secondary" name="smtp_action" value="test">Test Connection</button></p>'
        .'<hr><label>Fresh authenticator code for saving<input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6"></label>'
        .'<button class="primary" type="submit" name="smtp_action" value="save">Save SMTP settings</button></form>';
    if(!empty($c['smtp_admin67'])||!empty($c['smtp_error67']))$h.='<details><summary>Restore installation settings</summary><p>This removes the saved SMTP profile and restores the original transport.</p>'
        .form('admin-smtp',hidden('smtp_action','restore').field('code','Fresh authenticator code'),'Restore installation settings').'</details>';
    return box($h);
}

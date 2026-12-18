<?php
declare(strict_types=1);
namespace Zonke;
require_once __DIR__.'/alerts074.php';
require_once __DIR__.'/delivery066.php';
require_once __DIR__.'/recovery069.php';
require_once __DIR__.'/smtp067.php';
function queueMail(string $to,string $subject,string $body,int $ttl=3600): int {
    if(!filter_var($to,FILTER_VALIDATE_EMAIL)||strlen($to)>254||!preg_match('/^[ -~]{1,180}$/D',$subject)||strlen($body)>65536||$ttl<60||$ttl>86400)throw new \InvalidArgumentException('Invalid email envelope');
    // Bind authenticated encryption to the envelope so ciphertext cannot be swapped between recipients/subjects.
    $box=seal($body,'mail:'.$to.'|'.$subject);
    return insert('INSERT INTO secure_mail_queue(recipient,subject,body_box,expires_at) VALUES (?,?,?,?)',[$to,$subject,$box,gmdate('Y-m-d H:i:s',time()+$ttl)]);
}
function mailEnvelope(array $m,array $c): array {
    $from=$c['mail_from'];$to=$m['recipient'];$subject=$m['subject'];
    if(!is_string($from)||!filter_var($from,FILTER_VALIDATE_EMAIL)||!filter_var($to,FILTER_VALIDATE_EMAIL)||!preg_match('/^[ -~]{1,180}$/D',$subject)||preg_match('/[\r\n]/',$from.$to))throw new \RuntimeException('Invalid email envelope');
    $domain=substr(strrchr($from,'@'),1);$id='<zonke-'.(int)$m['id'].'-'.substr(hash('sha256',$to.'|'.$m['created_at']),0,16).'@'.$domain.'>';
    $headers=['From: Zonke <'.$from.'>','Reply-To: '.$from,'MIME-Version: 1.0','Content-Type: text/plain; charset=UTF-8','Content-Transfer-Encoding: base64','Message-ID: '.$id,'Date: '.gmdate('D, d M Y H:i:s').' +0000'];
    return [$from,$to,$subject,implode("\r\n",$headers),rtrim(chunk_split(base64_encode($m['body']),76,"\r\n"),"\r\n")];
}
function smtpReply($socket,array $expected,float $deadline): array {
    $lines=[];$code=null;for($i=0;$i<100;$i++){
        if(microtime(true)>$deadline)throw new \RuntimeException('SMTP timeout');$line=fgets($socket,2049);if($line===false&&!empty(stream_get_meta_data($socket)['timed_out']))throw new \RuntimeException('SMTP timeout');if($line===false||!preg_match('/^(\d{3})([ -])(.*)\r?\n$/D',$line,$m))throw new \RuntimeException('Invalid SMTP reply');
        if($code!==null&&$code!==(int)$m[1])throw new \RuntimeException('Invalid SMTP multiline response');$code=(int)$m[1];$lines[]=$m[3];if($m[2]===' '){if(!in_array($code,$expected,true)){
            if($code===550&&preg_match('/^5\.7\.(25|26|27|30)\b/',trim($m[3]),$why)){
                throw new MailTransportError(match($why[1]){'25'=>'sender_ptr','27'=>'sender_spf','30'=>'sender_dkim',default=>'sender_authentication'});
            }
            throw new MailTransportError('smtp_reply_'.$code);
        }return $lines;}
    }throw new \RuntimeException('SMTP response too long');
}
function socketWrite($socket,string $data,float $deadline): void { $offset=0;$length=strlen($data);while($offset<$length){if(microtime(true)>$deadline)throw new \RuntimeException('Socket timeout');$n=fwrite($socket,substr($data,$offset,16384));if(!$n)throw new \RuntimeException('Socket write failed');$offset+=$n;} }
function smtpCommand($s,string $cmd,array $expect,float $deadline): array { if(preg_match('/[\r\n]/',$cmd))throw new \RuntimeException('Invalid SMTP command');socketWrite($s,$cmd."\r\n",$deadline);return smtpReply($s,$expect,$deadline); }
function smtpDeliver(array $m,array $c):bool {
    return smtpSession67($c,$m);
}
function smtpSession67(array $c,?array $m,?string &$stage=null):bool {
    $stage='configuration';
    if($m!==null)[$from,$to,$subject,$headers,$body]=mailEnvelope($m,$c);
    $host=$c['smtp_host'];$helo=$c['mail_helo'];$port=(int)$c['smtp_port'];$tls=$c['smtp_tls'];
    if(mailPreflight($c)!=='ready')throw new \RuntimeException('Invalid SMTP configuration');
    $endpoint=$host;
    if(!empty($c['smtp_admin67'])){
        $stage='dns';$endpoint=smtpResolve67($host);
    }
    $stage='connect';
    $ctx=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'allow_self_signed'=>false,'peer_name'=>$host,'SNI_enabled'=>true,'crypto_method'=>STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT|STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT]]);
    $deadline=microtime(true)+20;
    $socket=@stream_socket_client('tcp://'.$endpoint.':'.$port,$errno,$error,5,STREAM_CLIENT_CONNECT,$ctx);
    if(!$socket)throw new \RuntimeException('SMTP connection unavailable');
    stream_set_timeout($socket,5);
    try {
        if($tls==='implicit'){$stage='tls';smtpTls67($socket);}
        $stage='greeting';smtpReply($socket,[220],$deadline);
        $stage='ehlo';$caps=smtpCommand($socket,'EHLO '.$helo,[250],$deadline);
        if($tls==='starttls'){
            $stage='starttls';
            if(!preg_match('/^STARTTLS\b/im',implode("\n",$caps)))throw new \RuntimeException('STARTTLS unavailable');
            smtpCommand($socket,'STARTTLS',[220],$deadline);
            $stage='tls';smtpTls67($socket);
            $stage='secure_ehlo';$caps=smtpCommand($socket,'EHLO '.$helo,[250],$deadline);
        }
        $stage='authentication';$auth=(string)$c['smtp_user'];$pass=(string)$c['smtp_password'];if($auth!==''){
            if($pass===''||strlen($auth)>254||strlen($pass)>1024||str_contains($auth,"\0")||str_contains($pass,"\0"))throw new \RuntimeException('Invalid SMTP authentication configuration');
            $cap=implode("\n",$caps);if(preg_match('/^AUTH[ =].*\bPLAIN\b/im',$cap))smtpCommand($socket,'AUTH PLAIN '.base64_encode("\0".$auth."\0".$pass),[235],$deadline);
            elseif(preg_match('/^AUTH[ =].*\bLOGIN\b/im',$cap)){smtpCommand($socket,'AUTH LOGIN',[334],$deadline);smtpCommand($socket,base64_encode($auth),[334],$deadline);smtpCommand($socket,base64_encode($pass),[235],$deadline);}else throw new \RuntimeException('Supported SMTP authentication unavailable');
        }
        if($m===null){
            $stage='noop';smtpCommand($socket,'NOOP',[250],$deadline);
            try{smtpCommand($socket,'QUIT',[221],$deadline);}catch(\Throwable){}
            $stage='connected';return true;
        }
        $stage='sender';smtpCommand($socket,'MAIL FROM:<'.$from.'>',[250],$deadline);$stage='recipient';smtpCommand($socket,'RCPT TO:<'.$to.'>',[250,251],$deadline);$stage='data';smtpCommand($socket,'DATA',[354],$deadline);
        // Base64 body is ASCII and cannot contain lines beginning with a dot.
        $stage='acceptance';socketWrite($socket,'To: '.$to."\r\nSubject: ".$subject."\r\n".$headers."\r\n\r\n".$body."\r\n.\r\n",$deadline);$reply=smtpReply($socket,[250],$deadline);
        if($relay=receipt69($reply))mailEvent66('queue','relay_accepted',(int)$m['id'],(int)($m['attempts']??0),0,$relay);
        // Message already accepted; QUIT failure must not trigger duplicate delivery.
        try{smtpCommand($socket,'QUIT',[221],$deadline);}catch(\Throwable){}return true;
    }catch(\Throwable $e){
        if($m!==null)mailEvent66('queue','smtp_stage_'.$stage,(int)$m['id'],(int)($m['attempts']??0));throw $e;
    }finally{fclose($socket);}
}
function deliverMail(array $m,array $c): bool { if($c['mail_transport']==='smtp')return smtpDeliver($m,$c);if($c['mail_transport']!=='mail')throw new \RuntimeException('Invalid mail transport');[$from,$to,$subject,$headers,$body]=mailEnvelope($m,$c);return @mail($to,$subject,$body,$headers); }
function claimMail(?array $target=null): ?array {
    return tx(function()use($target){
        $sql="SELECT * FROM secure_mail_queue WHERE status='pending' AND available_at<=UTC_TIMESTAMP() AND expires_at>UTC_TIMESTAMP()";$params=[];
        if($target!==null){$sql.=' AND id=? AND recipient=? AND subject=?';$params=[(int)$target['id'],$target['recipient'],$target['subject']];}
        if(!$target){$sql.=' ORDER BY CASE WHEN subject=? THEN 1 ELSE 0 END,id';$params[]=JOB_SUBJECT74;}
        $r=one($sql.' LIMIT 1 FOR UPDATE',$params);if(!$r)return null;$lease=bin2hex(random_bytes(16));run("UPDATE secure_mail_queue SET status='sending',attempts=LEAST(attempts+1,250),lease_id=?,leased_until=UTC_TIMESTAMP()+INTERVAL 5 MINUTE WHERE id=?",[$lease,$r['id']]);$r['lease_id']=$lease;$r['attempts']=(int)$r['attempts']+1;return $r;
    });
}
function recoverMailLeases(): void {
    $expired=run("UPDATE secure_mail_queue SET status='failed',body_box=NULL,lease_id=NULL,leased_until=NULL,result_code='expired' WHERE (status='pending' OR (status='sending' AND leased_until<UTC_TIMESTAMP())) AND expires_at<=UTC_TIMESTAMP()");
    if($expired->rowCount())mailEvent66('queue','expired');
    $leases=run("UPDATE secure_mail_queue SET status='pending',lease_id=NULL,leased_until=NULL,result_code='lease_recovered' WHERE status='sending' AND leased_until<UTC_TIMESTAMP()");
    if($leases->rowCount())mailEvent66('queue','lease_recovered');
}
// The status column contains only controlled, non-sensitive reason codes.
final class MailTransportError extends \RuntimeException {}
function mailFailureCode(\Throwable $e): string {
    $m=$e->getMessage();
    if($e instanceof MailTransportError&&in_array($m,['sender_ptr','sender_spf','sender_dkim','sender_authentication'],true))return $m;
    if($e instanceof MailTransportError && preg_match('/^smtp_reply_[245][0-9]{2}$/D',$m))return $m;
    return match($m){
        'SMTP DNS failed'=>'smtp_dns_failed',
        'Invalid email envelope'=>'invalid_envelope',
        'Invalid SMTP configuration'=>'smtp_config_invalid',
        'Invalid SMTP authentication configuration'=>'smtp_auth_config_invalid',
        'SMTP connection unavailable'=>'smtp_connect_failed',
        'STARTTLS unavailable','SMTP TLS negotiation failed'=>'smtp_tls_failed',
        'Supported SMTP authentication unavailable'=>'smtp_auth_unsupported',
        'SMTP timeout','Socket timeout'=>'smtp_timeout',
        'Invalid SMTP reply','Invalid SMTP multiline response','SMTP response too long'=>'smtp_protocol_failed',
        'Socket write failed'=>'smtp_socket_failed',
        'Invalid mail transport'=>'transport_invalid',
        default=>'transport_failed',
    };
}
function mailPreflight(array $c): string {
    if(!empty($c['smtp_error67']))return 'smtp_settings_unavailable';
    if(!in_array($c['mail_transport']??null,['mail','smtp'],true))return 'transport_invalid';
    if(!is_string($c['mail_from']??null)||!filter_var($c['mail_from'],FILTER_VALIDATE_EMAIL)||preg_match('/[\r\n]/',$c['mail_from']))return 'sender_missing_or_invalid';
    if($c['mail_transport']==='mail')return function_exists('mail')?'ready':'php_mail_unavailable';
    if(!extension_loaded('openssl')||!function_exists('stream_socket_client')||!function_exists('stream_socket_enable_crypto'))return 'smtp_runtime_unavailable';
    if(!is_string($c['smtp_host']??null)||!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.-]{0,252}$/D',$c['smtp_host'])||!is_string($c['mail_helo']??null)||!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9.-]{0,252}$/D',$c['mail_helo'])||!is_int($c['smtp_port']??null)||$c['smtp_port']<1||$c['smtp_port']>65535||!in_array($c['smtp_tls']??null,['starttls','implicit'],true))return 'smtp_config_invalid';
    if(!is_string($c['smtp_user']??null)||!is_string($c['smtp_password']??null)||($c['smtp_user']!==''&&($c['smtp_password']===''||strlen($c['smtp_user'])>254||strlen($c['smtp_password'])>1024||str_contains($c['smtp_user'],"\0")||str_contains($c['smtp_password'],"\0")))||($c['smtp_user']===''&&$c['smtp_password']!==''))return 'smtp_auth_config_invalid';
    return 'ready';
}
function mailStatusLabel(string $code): string {
    if(preg_match('/^smtp_reply_[245][0-9]{2}$/D',$code))return match($code){
        'smtp_reply_535','smtp_reply_534'=>'SMTP authentication rejected. Check mailbox settings privately.',
        'smtp_reply_530'=>'SMTP requires authentication or encrypted transport.',
        'smtp_reply_550','smtp_reply_553','smtp_reply_554'=>'SMTP policy, sender or recipient rejected. Check hosting mail logs.',
        default=>'SMTP server returned status '.substr($code,11).'. Check mail service logs.',
    };
    return match($code){
        'worker_error'=>'The worker stopped unexpectedly. Check the private delivery journal and database access.',
        'sender_ptr'=>'The receiving server rejected reverse DNS. Ask your host to check the sending IP and PTR.',
        'sender_spf'=>'The receiving server rejected SPF. Confirm that the outgoing provider is authorised.',
        'sender_dkim'=>'The receiving server rejected DKIM. Check outbound signing with your provider.',
        'sender_authentication'=>'The receiving server rejected sender authentication. Check SPF, DKIM and DMARC alignment.',
        'smtp_settings_unavailable'=>'The saved profile cannot be opened. Check the original encryption configuration or restore installation settings.',
        'smtp_dns_failed'=>'The server name did not resolve to a public address. Check the mail hostname and DNS.',
        'ready'=>'Configuration checks passed (not a live SMTP test).',
        'sender_missing_or_invalid'=>'Set mail_from to a valid authorized sender address in private config.',
        'transport_invalid'=>'Set mail_transport to mail or smtp.',
        'php_mail_unavailable'=>'PHP mail() is unavailable in this runtime.',
        'smtp_runtime_unavailable'=>'SMTP requires OpenSSL and socket functions.',
        'smtp_config_invalid'=>'Check SMTP host, port, TLS mode and HELO privately.',
        'smtp_auth_config_invalid'=>'Check SMTP authentication configuration privately.',
        'smtp_auth_unsupported'=>'Mail server does not advertise supported SMTP authentication.',
        'smtp_connect_failed'=>'Cannot connect to mail server. Check host, port and hosting restrictions.',
        'smtp_tls_failed'=>'TLS negotiation failed. Check hostname, port and certificate; do not disable verification.',
        'smtp_timeout','smtp_socket_failed','smtp_protocol_failed'=>'SMTP connection timed out or failed during the protocol.',
        'invalid_envelope'=>'Sender or email envelope is invalid.',
        'decrypt_failed'=>'Encrypted queued message could not be opened. Preserve the application key.',
        'key_unavailable'=>'Application encryption key is unavailable. Restore the original key; do not replace it.',
        'php_mail_failed'=>'PHP mail() returned failure. Check hosting mail service.',
        'transport_failed'=>'Delivery failed. Check the hosting mail service privately.',
        'accepted'=>'Mail transport accepted the message (not proof of inbox delivery).',
        'expired'=>'Message expired. Request a new verification code.',
        'superseded'=>'The code is no longer active or a newer message replaced it.',
        'retry_limit'=>'Retry limit reached.',
        'lease_recovered'=>'Interrupted delivery returned to queue.',
        'busy'=>'Another mail worker is running.',
        'empty'=>'No eligible messages. Retries may be scheduled for later.',
        default=>'No delivery result recorded.',
    };
}
function finishMail(array $m,bool $accepted,string $reason='transport_failed',string $source='queue'):void {
    $id=(int)$m['id'];$attempt=(int)$m['attempts'];$delay=0;
    if($accepted){
        $reason='accepted';
        $update=run("UPDATE secure_mail_queue SET status='sent',body_box=NULL,lease_id=NULL,leased_until=NULL,result_code='accepted' WHERE id=? AND status='sending' AND lease_id=?",[$id,$m['lease_id']]);
    }else{
        $delay=match($attempt){1=>60,2=>120,3=>300,default=>600};
        $update=run("UPDATE secure_mail_queue SET status='pending',available_at=UTC_TIMESTAMP()+INTERVAL $delay SECOND,lease_id=NULL,leased_until=NULL,result_code=? WHERE id=? AND status='sending' AND lease_id=?",[$reason,$id,$m['lease_id']]);
    }
    if($update->rowCount()!==1)throw new \RuntimeException('Lease changed');
    mailEvent66($source,$reason,$id,$attempt,$delay);
}
function processMailQueue(int $limit=1,?array $target=null,string $source='manual'):array {
    if(PHP_SAPI==='cli'&&$source==='manual')$source='cli';
    $result=['accepted'=>0,'failed'=>0,'status'=>'empty'];
    $id=(int)($target['id']??0);$attempt=0;
    try{
        if(PHP_SAPI==='cli')schemaReady();
        if(!$target){
            recoverMailLeases();
            if($source!=='traffic' && function_exists(__NAMESPACE__.'\\publicJobCondition'))try{stageAlerts74();}catch(\Throwable){mailEvent66('queue','job_stage_failed');}
        }
        $c=smtpConfig67();$pre=mailPreflight($c);
        if($pre==='ready')try{securityKey();}catch(\Throwable){$pre='key_unavailable';}
        if($pre!=='ready'){
            if($target)run("UPDATE secure_mail_queue SET result_code=?,available_at=UTC_TIMESTAMP()+INTERVAL 60 SECOND WHERE id=? AND status='pending'",[$pre,$id]);
            mailEvent66($source,$pre,$id);
            $result['status']=$pre;return $result;
        }
        $start=microtime(true);
        // Row locks and lease IDs protect the same queue across PHP processes.
        // No filesystem lock is needed for immediate delivery to another recipient.
        for($i=0;$i<($target?1:max(1,min(10,$limit)))&&microtime(true)-$start<50;$i++){
            $m=claimMail($target);
            if(!$m){if($target)mailEvent66($source,'already_claimed_or_ineligible',$id);break;}
            $id=(int)$m['id'];$attempt=(int)$m['attempts'];$ok=false;$reason='transport_failed';
            if(in_array($m['subject'],[REG_VERIFY_SUBJECT,REG_RESET_SUBJECT],true)){
                $purpose=$m['subject']===REG_VERIFY_SUBJECT?'verify':'reset';
                $active=one("SELECT t.id FROM auth_tokens t JOIN users u ON u.id=t.user_id WHERE u.email=? AND u.status='active' AND t.purpose=? AND t.used_at IS NULL AND t.expires_at>UTC_TIMESTAMP() LIMIT 1",[$m['recipient'],$purpose]);
                $newer=one('SELECT id FROM secure_mail_queue WHERE recipient=? AND subject=? AND id>? LIMIT 1',[$m['recipient'],$m['subject'],$id]);
                if(!$active||$newer){
                    run("UPDATE secure_mail_queue SET status='failed',body_box=NULL,lease_id=NULL,leased_until=NULL,result_code='superseded' WHERE id=? AND lease_id=?",[$id,$m['lease_id']]);
                    mailEvent66($source,'superseded',$id,$attempt);continue;
                }
            }
            if($m['subject']===JOB_SUBJECT74 && !canSendJob74($m)){
                run("UPDATE secure_mail_queue SET status='failed',body_box=NULL,lease_id=NULL,leased_until=NULL,result_code='superseded' WHERE id=? AND lease_id=?",[$id,$m['lease_id']]);
                mailEvent66($source,'superseded',$id,$attempt);continue;
            }
            mailEvent66($source,'sending',$id,$attempt);
            try{$m['body']=unseal($m['body_box'],'mail:'.$m['recipient'].'|'.$m['subject']);}
            catch(\Throwable){$reason='decrypt_failed';}
            if(isset($m['body'])&&!queueProof69($m)){
                run("UPDATE secure_mail_queue SET status='failed',body_box=NULL,lease_id=NULL,leased_until=NULL,result_code='superseded' WHERE id=? AND lease_id=?",[$id,$m['lease_id']]);
                mailEvent66($source,'inactive_code',$id,$attempt);$result['status']='superseded';continue;
            }
            if(isset($m['body'])){
                try{$ok=deliverMail($m,$c);if(!$ok&&$c['mail_transport']==='mail')$reason='php_mail_failed';}
                catch(\Throwable $e){$reason=mailFailureCode($e);}
            }
            unset($m['body'],$m['body_box']);
            finishMail($m,$ok,$reason,$source);
            $result[$ok?'accepted':'failed']++;
            $result['status']=$ok?'accepted':$reason;
        }
    }catch(\Throwable){
        mailEvent66($source,'worker_error',$id,$attempt);$result['status']='worker_error';
    }
    return $result;
}
function adminMailProcess(): never {
    $u=permit('mail');rate('mail-process',(string)$u['id'],20,300);
    // Global dispatcher requires POST + CSRF; mail permission is owner-only and MFA-gated.
    $r=processMailQueue(1);audit('mail_queue_processed','user',(int)$u['id']);
    flash('Accepted: '.$r['accepted'].'; failed attempts: '.$r['failed'].'. '.mailStatusLabel($r['status']));go('admin-mail');
}
function adminMailPage(?array $draft=null,string $notice=''): never {
    $u=permit('mail');$h=title('Email delivery','Queue status only. No recipients, message contents, codes or transport credentials are displayed.').'<div class="grid stats">';
    foreach(all('SELECT status,COUNT(*) n FROM secure_mail_queue GROUP BY status')as $r)$h.=box('<small>'.e($r['status']).'</small><h2>'.e($r['n']).'</h2>');
    $h.='</div>'; $c=smtpConfig67();$preflight=mailPreflight($c);if($preflight==='ready')try{securityKey();}catch(\Throwable){$preflight='key_unavailable';}
    $eligible=(int)(one("SELECT COUNT(*) n FROM secure_mail_queue WHERE status='pending' AND available_at<=UTC_TIMESTAMP() AND expires_at>UTC_TIMESTAMP()")['n']??0);
    $h.=box(linkTo('admin-registration','Registration settings',[],'secondary').' '.linkTo('admin-unverified','Unverified accounts',[],'secondary'));$h.=smtpPanel67($c,$draft,$notice);$h.=senderPanel69($c);$h.=mailPanel66();
    $h.=box('<h2>Delivery diagnostics</h2><p>Transport: '.e(in_array($c['mail_transport'],['mail','smtp'],true)?$c['mail_transport']:'invalid').'</p>'.text(mailStatusLabel($preflight)).'<p>Eligible messages: '.e($eligible).'</p><p>The server processes due messages automatically. A transport acceptance is not proof of inbox delivery. Refresh this page to update the full queue history.</p>'.form('admin-mail-process','','Process next queued email').'<hr>'.form('admin-mail-test','','Send a test email to my verified address'));
    $h.=rows('admin-mail',[],all('SELECT id,status,attempts,result_code,created_at,available_at,expires_at FROM secure_mail_queue ORDER BY id DESC LIMIT 21 OFFSET '.offset()),fn($r)=>box('<strong>Message #'.e($r['id']).'</strong> '.badge($r['status']==='sent'?'Submitted to mail service':$r['status']).text('Attempts: '.$r['attempts'].' · '.$r['result_code'].' · '.mailStatusLabel((string)$r['result_code'])).'<small>Created: '.e($r['created_at']).' UTC · Available: '.e($r['available_at']).' UTC · Expires: '.e($r['expires_at']).' UTC</small>'));
    render('Email delivery',$h);
}
function adminMailTest():never {
    $u=permit('mail');rate('mail-test',(string)$u['id'],3,3600);
    $subject='Zonke delivery test';
    try{$id=tx(function()use($u,$subject){
        $id=queueMail($u['email'],$subject,'This test confirms that Zonke can send messages to your inbox.');
        audit('mail_test_queued','user',(int)$u['id']);return $id;
    });}catch(\Throwable){
        mailEvent66('test','queue_write_error');
        flash('The test could not enter the queue. Check database access and the original encryption configuration.');go('admin-mail');
    }
    $state=mailNow66(['id'=>$id,'recipient'=>$u['email'],'subject'=>$subject],'test');
    flash('Test #'.$id.($state==='accepted'?' was accepted by the mail service. Check your inbox.':' is pending. Check the delivery events below.'));go('admin-mail');
}

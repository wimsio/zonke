<?php
declare(strict_types=1);
namespace Zonke;

// The private journal deliberately has no free-form text fields.
function mailEvent66(string $source,string $event,int $id=0,int $attempt=0,int $delay=0,string $receipt=''):void {
    try {
        $source=in_array($source,['register','resend','login','reset','owner','test','manual','traffic','cli','queue'],true)?$source:'queue';
        if(!preg_match('/^[a-z_]{2,40}$|^smtp_reply_[245][0-9]{2}$/D',$event))$event='worker_error';
        $line=json_encode([gmdate('Y-m-d H:i:s'),$source,$event,$id,$attempt,$delay,preg_match('/^[a-zA-Z0-9-]{6,64}$/D',$receipt)?$receipt:''])."\n";
        $path=ROOT.'/storage/logs/mail-delivery.jsonl';
        $guard=@fopen($path.'.lock','c');
        if(!$guard){@error_log('Zonke mail '.$line);return;}
        try{
            if(!@flock($guard,LOCK_EX)){@error_log('Zonke mail '.$line);return;}
            clearstatcache(true,$path);
            if(@filesize($path)>1048576)@rename($path,$path.'.1');
            if(@file_put_contents($path,$line,FILE_APPEND|LOCK_EX)!==strlen($line))@error_log('Zonke mail '.$line);
        }finally{fclose($guard);}
    }catch(\Throwable){@error_log('Zonke mail log unavailable');}
}
function mailPanel66():string {
    $path=ROOT.'/storage/logs/mail-delivery.jsonl';
    $h='<h2>Automatic email delivery</h2><p>Registration, sign-in verification and recovery run on the server. Website visits retry pending messages. Browser polling is disabled.</p>';
    $last=@filemtime(ROOT.'/storage/logs/mail-traffic.tick');
    $h.=text('Last traffic check (UTC) '.($last?gmdate('Y-m-d H:i:s',$last):'No timestamp recorded yet.'));
    if(!is_writable(dirname($path))||(file_exists($path)&&!is_writable($path))||(file_exists($path.'.lock')&&!is_writable($path.'.lock')))
        $h.=text('The private journal is not writable. Check the PHP error log and the permissions of storage/logs.');
    $h.='<h3>Recent delivery events (UTC)</h3>';
    $file=@fopen($path,'rb');
    if(!$file)return box($h.text('No journal entries available. Send a test message to check delivery.'));
    fseek($file,max(0,(int)@filesize($path)-16384));
    $lines=explode("\n",trim((string)fread($file,16384)));
    fclose($file);
    foreach(array_slice(array_reverse($lines),0,30) as $line){
        $r=json_decode($line,true);
        if(!is_array($r)||!in_array(count($r),[6,7],true)||!array_is_list($r))continue;
        [$at,$source,$event,$id,$attempt,$delay]=$r;
        $h.=text($at.' · '.$source.($id?' · #'.$id:'').($attempt?' · attempt '.$attempt:'').' · '.$event.(!empty($r[6])?' · Relay ID '.$r[6]:'').($delay?' · retry in '.$delay.' seconds':''));
    }
    return box($h);
}
function mailNow66(array $message,string $source):string {
    $id=(int)$message['id'];
    mailEvent66($source,'requested',$id);
    try{
        $result=processMailQueue(1,$message,$source);
        return match($result['status']){'accepted'=>'accepted','busy','empty'=>'queued',default=>'deferred'};
    }catch(\Throwable){mailEvent66($source,'worker_error',$id);return 'deferred';}
}
// Authenticate first, including MFA. An existing valid queued code is reused.
function mailLogin66(array $user):void {
    if(!empty($user['email_verified_at']))return;
    try{
        $m=tx(function()use($user){
            $uid=(int)$user['id'];
            $u=one('SELECT id,email,role,status,email_verified_at FROM users WHERE id=? FOR UPDATE',[$user['id']]);
            if(!$u||$u['status']!=='active'||$u['email_verified_at'])return null;
            $last=registrationMailState($u['email']);
            if($last&&!$last['expired']&&activeVerification69($uid)){
                if($last['status']==='sending')return null;
                // A sign-in must never invalidate a link the member is about to use.
                if($last['status']==='sent')return null;
                if($last['status']==='pending'){
                    $id=(int)$last['id'];
                    run("UPDATE secure_mail_queue SET available_at=UTC_TIMESTAMP() WHERE id=? AND status='pending'",[$id]);
                    return ['id'=>$id,'recipient'=>$u['email'],'subject'=>REG_VERIFY_SUBJECT];
                }
            }
            return ['id'=>issueToken($u,'verify'),'recipient'=>$u['email'],'subject'=>REG_VERIFY_SUBJECT];
        });
        if($m)flash(registrationDeliveryText(mailNow66($m,'login')));
    }catch(\Throwable $e){flash('Your account is saved. Verification could not start. Contact support with reference '.registrationFailure('verification',$e).'.');mailEvent66('login','queue_error');}
}
// Reset requests are sent during this same request, after the generic response on FPM.
function mailShutdown66():void {
    global $zonkeReset66;
    if(http_response_code()>=400||($_GET['r']??'')==='admin-smtp')return;
    try {
        ignore_user_abort(true);
        if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
        if(function_exists('fastcgi_finish_request'))@fastcgi_finish_request();
        elseif(function_exists('litespeed_finish_request'))@litespeed_finish_request();
        if(db()->inTransaction())return;
        if(isset($zonkeReset66)){mailNow66($zonkeReset66,'reset');return;}
        mailTraffic66();
    }catch(\Throwable){mailEvent66('traffic','worker_error');}
}
function mailTraffic66():void {
    $stamp=ROOT.'/storage/logs/mail-traffic.tick';
    $f=@fopen($stamp,'c+');
    try{
        if($f){
            $wouldBlock=0;
            if(!@flock($f,LOCK_EX|LOCK_NB,$wouldBlock)){
                if($wouldBlock)return;
                fclose($f);$f=false;
            }
        }
        if($f){
            $at=(int)fread($f,32);
            if($at<=time()&&$at>time()-15&&($_GET['r']??'')!=='admin-job-approve')return;
            rewind($f);ftruncate($f,0);fwrite($f,(string)time());fflush($f);
        }
        if(function_exists(__NAMESPACE__.'\\publicJobCondition')){
            try{stageAlerts74();}catch(\Throwable){mailEvent66('traffic','job_stage_failed');}
        }
        $due=one("SELECT id FROM secure_mail_queue WHERE status='pending' AND available_at<=UTC_TIMESTAMP() LIMIT 1")
            ??one("SELECT id FROM secure_mail_queue WHERE status='sending' AND leased_until<UTC_TIMESTAMP() LIMIT 1")
            ??one("SELECT id FROM secure_mail_queue WHERE status='pending' AND expires_at<=UTC_TIMESTAMP() LIMIT 1");
        if($due){
            $background=function_exists('fastcgi_finish_request')||function_exists('litespeed_finish_request');
            processMailQueue($background?4:1,null,'traffic');
        }
    }finally{if($f)fclose($f);}
}

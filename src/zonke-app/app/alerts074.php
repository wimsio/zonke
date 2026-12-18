<?php
declare(strict_types=1);
namespace Zonke;
const JOB_SUBJECT74='New job matching your Zonke categories';

function alertControls74(array $u):string {
    if($u['role']!=='freelancer')return '';
    $pref=one('SELECT email_on,dashboard_on FROM zk_alert_preferences74 WHERE user_id=?',[$u['id']])??['email_on'=>1,'dashboard_on'=>1];
    $fields=hidden('settings74','1');
    foreach(['email_on'=>'Email me matching jobs','dashboard_on'=>'Show matching jobs in my dashboard'] as $name=>$label)
        $fields.='<label class="check"><input type="checkbox" name="'.$name.'" value="1"'.($pref[$name]?' checked':'').'>'.$label.'</label>';
    return box('<h2 id="job-alerts">New job alerts</h2><p>Choose your '.linkTo('profile','work categories').' in My profile. A general category includes all its specialities. A speciality includes jobs posted directly to its parent. Each approved job generates at most one alert per channel.</p>'.
        form('job-alert-settings',$fields,'Save job alerts').'<p>These switches only affect new job matches. They do not change account or project notices.</p>');
}
function alertSettings74():never {
    $uid=(int)user('freelancer')['id'];
    if(($_POST['settings74']??'')!=='1')fail(422,'Reload the notification settings and try again.');
    $email=(int)(($_POST['email_on']??'')==='1');
    $dash=(int)(($_POST['dashboard_on']??'')==='1');
    tx(function()use($uid,$email,$dash){
        one('SELECT id FROM users WHERE id=? FOR UPDATE',[$uid]);
        run('INSERT INTO zk_alert_preferences74(user_id,email_on,dashboard_on) VALUES (?,?,?) ON DUPLICATE KEY UPDATE email_on=VALUES(email_on),dashboard_on=VALUES(dashboard_on)',[$uid,$email,$dash]);
        if(!$email){
            run("UPDATE zk_job_alerts74 SET mail_state='off' WHERE user_id=? AND mail_state IN ('waiting','queued')",[$uid]);
            run("UPDATE secure_mail_queue SET status='failed',result_code='superseded',body_box=NULL
              WHERE subject=? AND status='pending' AND id IN (SELECT mail_id FROM zk_job_alerts74 WHERE user_id=? AND mail_id IS NOT NULL)",[JOB_SUBJECT74,$uid]);
        }
    });
    flash('Job alerts saved. Email is '.($email?'on':'off').' and dashboard alerts are '.($dash?'on.':'off.'));
    go('notifications');
}
function jobMatch74():string {
    return "EXISTS (SELECT 1 FROM zk_talent_categories73 z JOIN categories selected_cat ON selected_cat.id=z.category_id
        WHERE z.user_id=f.id AND selected_cat.active=1 AND
        (selected_cat.id=c.id OR selected_cat.id=c.parent_id OR selected_cat.parent_id=c.id))";
}
// Called under the approval transaction with the job row locked. No network or SMTP calls here.
function approveAlerts74(array $j):void {
    $jid=(int)$j['id'];
    $sql="INSERT INTO zk_job_alerts74(job_id,user_id,dashboard_due,mail_state)
        SELECT j.id,f.id,COALESCE(pref.dashboard_on,1),
        CASE WHEN COALESCE(pref.email_on,1)=1 AND LOWER(f.email) NOT LIKE '%.invalid' THEN 'waiting' ELSE 'off' END
        FROM jobs j JOIN categories c ON c.id=j.category_id
        JOIN users f ON f.role='freelancer' AND f.status='active' AND f.email_verified_at IS NOT NULL
        LEFT JOIN zk_alert_preferences74 pref ON pref.user_id=f.id
        LEFT JOIN zk_job_alerts74 existing ON existing.user_id=f.id AND existing.job_id=j.id
        WHERE j.id=? AND j.status='open' AND existing.user_id IS NULL AND f.id<>j.buyer_id
        AND (COALESCE(pref.dashboard_on,1)=1 OR COALESCE(pref.email_on,1)=1) AND ".jobMatch74();
    run($sql,[$jid]);
    $message='New job #'.$jid.' · '.$j['title'].' · '.$j['category'].' · '.money($j['budget_minor'],$j['currency']);
    run('INSERT INTO notifications(user_id,body) SELECT user_id,? FROM zk_job_alerts74 WHERE job_id=? AND dashboard_due=1',[$message,$jid]);
    run('UPDATE zk_job_alerts74 SET dashboard_due=0 WHERE job_id=? AND dashboard_due=1',[$jid]);
}
function jobLink74(string $body):string {
    if(!preg_match('/^New job #([1-9][0-9]*) · /u',$body,$m))return '';
    return ' '.linkTo('job','View job',['id'=>(int)$m[1]],'secondary');
}
function alertRecipient74(int $jid,int $uid):?array {
    return one("SELECT f.email,j.title,j.currency,j.budget_minor,c.name category
        FROM jobs j JOIN categories c ON c.id=j.category_id JOIN users u ON u.id=j.buyer_id
        LEFT JOIN market_job_details d ON d.job_id=j.id JOIN users f ON f.id=?
        LEFT JOIN zk_alert_preferences74 pref ON pref.user_id=f.id
        WHERE j.id=? AND f.status='active' AND f.role='freelancer' AND f.email_verified_at IS NOT NULL
        AND COALESCE(pref.email_on,1)=1 AND ".publicJobCondition().' AND '.jobMatch74(),[$uid,$jid]);
}
function canSendJob74(array $mail):bool {
    $a=one("SELECT job_id,user_id FROM zk_job_alerts74 WHERE mail_id=? AND mail_state='queued'",[$mail['id']]);
    if(!$a)return false;
    $recipient=alertRecipient74((int)$a['job_id'],(int)$a['user_id']);
    return $recipient && $recipient['email']===$mail['recipient'];
}
function stageAlerts74(int $limit=8):void {
    for($i=0;$i<$limit;$i++){
        $more=tx(function(){
            $a=one("SELECT job_id,user_id FROM zk_job_alerts74 WHERE mail_state='waiting' ORDER BY created_at,job_id,user_id LIMIT 1 FOR UPDATE");
            if(!$a)return false;
            $jid=(int)$a['job_id'];$uid=(int)$a['user_id'];
            $r=alertRecipient74($jid,$uid);
            if(!$r||!filter_var($r['email'],FILTER_VALIDATE_EMAIL)||strlen($r['email'])>254||preg_match('/\.invalid$/i',$r['email'])){
                run("UPDATE zk_job_alerts74 SET mail_state='skipped' WHERE job_id=? AND user_id=?",[$jid,$uid]);
                return true;
            }
            $base=rtrim((string)config()['base_url'],'/').'/';
            $title=str_replace(["\r","\n"],' ',$r['title']);
            $message="A new job matches your work categories on Zonke.\n\n".$title."\n".$r['category']." · ".money($r['budget_minor'],$r['currency']).
                "\n\nView the job\n".$base.url('job',['id'=>$jid])."\n\nManage or turn off job alerts\n".$base.url('notifications').'#job-alerts';
            $mail=queueMail($r['email'],JOB_SUBJECT74,$message,86400);
            run("UPDATE zk_job_alerts74 SET mail_state='queued',mail_id=? WHERE job_id=? AND user_id=?",[$mail,$jid,$uid]);
            return true;
        });
        if(!$more)break;
    }
}

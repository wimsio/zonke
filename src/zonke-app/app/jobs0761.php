<?php
declare(strict_types=1);
namespace Zonke;

// Check capabilities separately. A partial install must not stop public browsing.
function ready761(string $part):bool {
    static $ready=[];
    $probe=match($part){
        'images'=>'SELECT slot,asset FROM z76_slot_images WHERE 1=0',
        'cards'=>'SELECT ref,uid,purpose,target,amount,provider,remote_id,state,created,settled FROM z76_card_orders WHERE 1=0',
        'jobs'=>'SELECT job_id,mode_name,previous_status,actor_id,changed_at FROM z761_job_holds WHERE 1=0'
    };
    if(!isset($ready[$part])){
        try{all($probe);$ready[$part]=true;}
        catch(\PDOException $e){$ready[$part]=false;}
    }
    return $ready[$part];
}
function setupNotice761():string {
    $missing=array_filter(['jobs','images','cards'],fn($k)=>!ready761($k));
    if(!$missing)return '';
    $h='<h3>Finish the database upgrade</h3>'.text('Unavailable modules include '.implode(', ',$missing).'. Existing records will be kept.');
    if(canAdmin(current(),'access'))$h.=form('admin-repair-tables','<label class="check"><input type="checkbox" name="backup" value="yes" required> I have backed up this database.</label>','Create missing tables');
    else $h.=text('Ask the owner to complete the upgrade from Jobs.');
    return box($h.text('Alternatively, import upgrade-v0761.sql in phpMyAdmin. If the tables exist, check their structure and database permissions.'));
}
function repair761():never {
    $u=permit('access');
    if(input('backup',3)!=='yes')fail(422,'Please confirm your backup.');
    try{
        foreach(schema761() as $name=>$sql)if(!ready761($name))db()->exec($sql);
    }catch(\PDOException $e){
        $ref=logFailure($e);
        fail(503,'Could not create the missing tables. Import upgrade-v0761.sql in phpMyAdmin. Reference '.$ref);
    }
    audit('tables_checked','upgrade',null,(int)$u['id']);
    flash('Database setup ran. Check for any remaining warnings.');go('admin-jobs');
}
function hold761(int $id,bool $lock=false):?array {
    if(!ready761('jobs'))return null;
    return one('SELECT * FROM z761_job_holds WHERE job_id=?'.($lock?' FOR UPDATE':''),[$id]);
}
function jobActions761(array $r,bool $edit=true):string {
    $id=(int)$r['id'];$state=$r['status'];$mode=$r['mode_name']??'';
    $s='';
    if(in_array($state,['hired','completed'],true))return text('This job is linked to project history and is read-only.');
    if($edit&&$mode!=='deleted'&&($state!=='cancelled'||$mode==='suspended'))$s.=linkTo('admin-job-edit','Edit job',['id'=>$id],'secondary');
    if(!ready761('jobs'))return $s;
    $fields=hidden('expected',$mode?:$state);
    $change=fn($op,$label,$extra='')=>form('admin-job-state',hidden('operation',$op).$fields.$extra,$label,['id'=>$id],false,'inline');
    if($mode==='deleted')return $change('restore','Restore from trash');
    if($mode==='suspended')$s.=$change('resume','Resume job');
    elseif($state!=='cancelled')$s.=$change('suspend','Suspend job');
    $s.='<details class="trash761"><summary>Delete job</summary><p>This removes the listing and keeps its history. You can restore it from Trash.</p>'
        .$change('delete','Move to trash','<label class="check"><input type="checkbox" name="confirm" value="yes" required> Delete job #'.$id.'</label>').'</details>';
    return '<div class="actions job761">'.$s.'</div>';
}
function changeJob761():never {
    $actor=permit('edit-market');$id=id();
    if(!ready761('jobs'))fail(503,'Complete the Jobs database upgrade first.');
    $op=enum(input('operation',10),['suspend','delete','resume','restore']);
    $expected=input('expected',20);
    if($op==='delete'&&input('confirm',3)!=='yes')fail(422,'Confirm the move to trash.');
    $result=tx(function()use($id,$op,$actor,$expected){
        $j=jobRecord($id,true);$hold=hold761($id,true);
        $mode=$hold['mode_name']??'';$prior=$hold['previous_status']??$j['status'];
        if(($mode?:$j['status'])!==$expected||($hold&&$j['status']!=='cancelled'))fail(409,'This job changed. Refresh the list before continuing.');
        if(!in_array($prior,['draft','pending','rejected','open','cancelled'],true)||one('SELECT id FROM projects WHERE job_id=? LIMIT 1 FOR UPDATE',[$id]))fail(409,'Project history is protected. Manage the linked project instead.');
        if($op==='suspend'||$op==='delete'){
            if($mode==='deleted'||($op==='suspend'&&($mode!==''||$prior==='cancelled')))fail(409,'This job cannot be changed from its current status.');
            if(one("SELECT t.id FROM trial_tasks t JOIN bids b ON b.id=t.bid_id WHERE b.job_id=? AND t.status IN ('offered','accepted','submitted','disputed') LIMIT 1 FOR UPDATE",[$id]))fail(409,'Resolve the outstanding trial before changing this listing.');
            $result=$op==='delete'?'deleted':'suspended';
            if($hold)run('UPDATE z761_job_holds SET mode_name=?,actor_id=?,changed_at=? WHERE job_id=?',[$result,$actor['id'],time(),$id]);
            else run('INSERT INTO z761_job_holds(job_id,mode_name,previous_status,actor_id,changed_at) VALUES(?,?,?,?,?)',[$id,$result,$prior,$actor['id'],time()]);
            // All existing bidding, invitation, alert and hiring paths require an open job.
            run("UPDATE jobs SET status='cancelled' WHERE id=?",[$id]);
        }else{
            if($mode!==($op==='restore'?'deleted':'suspended'))fail(409,'Refresh and select the correct action.');
            // Trash restoration never publishes an advert without an explicit second step.
            if($op==='restore'&&$prior!=='cancelled'){
                run("UPDATE z761_job_holds SET mode_name='suspended',actor_id=?,changed_at=? WHERE job_id=?",[$actor['id'],time(),$id]);
                $result='suspended';
            }else{
                if($prior==='open'&&!openForProposals(['status'=>'open']+$j))fail(409,'The buyer, category or proposal deadline prevents reopening. Correct the job first.');
                run('UPDATE jobs SET status=? WHERE id=?',[$prior,$id]);
                run('DELETE FROM z761_job_holds WHERE job_id=?',[$id]);$result=$prior;
            }
        }
        audit('job_'.$op,'job',$id,(int)$actor['id']);
        notify((int)$j['buyer_id'],"Job #$id is now $result. Contact support if you need help.");
        return $result;
    });
    flash("Job #$id is now $result.".($op==='restore'&&$result==='suspended'?' Select Resume job when ready.':''));
    go('admin-jobs',['q'=>'#'.$id,'state'=>$result]);
}

function schema761():array {
    return [
        'images'=> <<<'SQL'
CREATE TABLE IF NOT EXISTS z76_slot_images (
 slot TINYINT UNSIGNED PRIMARY KEY, asset CHAR(32) CHARACTER SET ascii NOT NULL UNIQUE
) ENGINE=InnoDB
SQL,
        'cards'=> <<<'SQL'
CREATE TABLE IF NOT EXISTS z76_card_orders (
 ref CHAR(32) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 uid BIGINT UNSIGNED NOT NULL, purpose ENUM('ad','milestone') NOT NULL,
 target BIGINT UNSIGNED NOT NULL, amount BIGINT UNSIGNED NOT NULL,
 provider ENUM('stripe','paystack') NOT NULL, remote_id VARCHAR(180) CHARACTER SET ascii COLLATE ascii_bin NULL,
 state ENUM('created','pending','paid','failed','review') NOT NULL DEFAULT 'created',
 created BIGINT UNSIGNED NOT NULL, settled BIGINT UNSIGNED NULL,
 UNIQUE KEY remote_ref(provider,remote_id), INDEX(uid,created), INDEX(purpose,target,state,created)
) ENGINE=InnoDB
SQL,
        'jobs'=> <<<'SQL'
CREATE TABLE IF NOT EXISTS z761_job_holds (
 job_id BIGINT UNSIGNED PRIMARY KEY,
 mode_name ENUM('suspended','deleted') NOT NULL,
 previous_status VARCHAR(20) NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 changed_at BIGINT UNSIGNED NOT NULL,
 INDEX(mode_name,job_id)
) ENGINE=InnoDB
SQL,
    ];
}

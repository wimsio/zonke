<?php
declare(strict_types=1);
namespace Zonke;
function categories(): array {return categoryOptions();}
function skills(): array { return array_column(all('SELECT id,name FROM skills WHERE active=1 ORDER BY name LIMIT 200'),'name','id'); }
require_once __DIR__.'/browse061.php';
function demoJobCover(array $j): string {
    $tiles = [
        'AI & data' => 0,
        'Blockchain & Web3' => 1,
        'Business services' => 2,
        'Data Analytics' => 3,
        'Design & creative' => 4,
        'Digital Marketing' => 5,
        'Marketing' => 6,
        'Mobile Development' => 7,
        'Software development' => 8,
        'Video & audio' => 9,
        'Video and Animation' => 10,
        'Web Development' => 11,
        'Writing & translation' => 12,
        'Writing and Translation' => 13,
    ];
    $tile = $tiles[$j['category'] ?? ''] ?? null;
    $tile ??= 2;
    $variant = crc32((string)$j['title']) & 3;
    if ($tile === 9 && $variant >= 2) $tile = 15;
    if ($tile === 10 && $variant >= 2) $tile = 14;
    return '<span aria-hidden="true" class="zk-cover zk-t'.$tile.' zk-set'.($variant & 1).'"></span>';
}
function jobRecord(int $id,bool $lock=false): array { return findOrFail(one('SELECT j.*,u.display_name buyer_name,u.status buyer_status,c.name category,(c.active=1 AND (c.parent_id IS NULL OR EXISTS(SELECT 1 FROM categories cp WHERE cp.id=c.parent_id AND cp.active=1))) category_active,d.work_mode,d.experience,d.location,d.proposal_deadline FROM jobs j JOIN users u ON u.id=j.buyer_id JOIN categories c ON c.id=j.category_id LEFT JOIN market_job_details d ON d.job_id=j.id WHERE j.id=?'.($lock?' FOR UPDATE':''),[$id])); }
function jobEdit(): never { $u=user('buyer'); $j=[]; if(isset($_GET['id'])) { $j=jobRecord(id()); if($j['buyer_id']!=$u['id']||!in_array($j['status'],['draft','pending','rejected'],true)) fail(403,'This job cannot be edited.'); } render('Post a job',box(title($j?'Edit job':'Post a job','New jobs require administrator approval.').form('job-save',jobFields($j),'Save job',$j?['id'=>$j['id']]:[]),'narrow')); }
function myJobs(): never { $u=user('buyer'); $items=all(ready761('jobs')
    ?"SELECT j.*,c.name category,jh.mode_name FROM jobs j JOIN categories c ON c.id=j.category_id LEFT JOIN z761_job_holds jh ON jh.job_id=j.id WHERE j.buyer_id=? AND (jh.job_id IS NULL OR jh.mode_name='suspended') ORDER BY j.id DESC LIMIT 21 OFFSET ".offset()
    :'SELECT j.*,c.name category FROM jobs j JOIN categories c ON c.id=j.category_id WHERE buyer_id=? ORDER BY j.id DESC LIMIT 21 OFFSET '.offset(),[$u['id']]); render('My jobs',title('My jobs').linkTo('job-edit','Post a job',[],'primary').rows('my-jobs',[],$items,fn($j)=>jobCard(['category'=>isset($j['mode_name'])?'Suspended · '.$j['category']:$j['category']]+$j))); }
function bidNew(): never { $u=user('freelancer'); rate('bid',(string)$u['id'],30,3600); $proposal=input('proposal',8000); $amount=minor(input('amount',20));$days=integer($_POST['days']??null,1,3650); $jid=id(); try{tx(function()use($u,$jid,$proposal,$amount,$days){$j=jobRecord($jid,true); if(!openForProposals($j))fail(409,'Job is not accepting bids.');insert('INSERT INTO bids(job_id,freelancer_id,proposal,amount_minor,days) VALUES (?,?,?,?,?)',[$jid,$u['id'],$proposal,$amount,$days]);notify((int)$j['buyer_id'],'A new proposal has been submitted.');});}catch(\PDOException $e){if($e->getCode()==='23000')fail(409,'You already have a proposal for this job.');throw $e;}flash('Proposal submitted.');go('my-bids'); }
function myBids(): never { $u=user('freelancer'); $items=all('SELECT b.*,j.title,j.currency,j.status job_status FROM bids b JOIN jobs j ON j.id=b.job_id WHERE b.freelancer_id=? ORDER BY b.id DESC LIMIT 21 OFFSET '.offset(),[$u['id']]); render('My proposals',title('My proposals').rows('my-bids',[],$items,fn($b)=>box('<h3>'.($b['job_status']==='open'?linkTo('job',$b['title'],['id'=>$b['job_id']]):e($b['title'])).'</h3>'.badge($b['status']).'<p>'.e(money($b['amount_minor'],$b['currency'])).'</p>'.($b['status']==='pending'?action('bid-withdraw','Withdraw',(int)$b['id']):'')))); }
function bidWithdraw(): never { $u=user('freelancer'); $bid=id(); tx(function()use($u,$bid){$b=findOrFail(one('SELECT job_id FROM bids WHERE id=? AND freelancer_id=?',[$bid,$u['id']])); jobRecord((int)$b['job_id'],true);if(one("SELECT id FROM trial_tasks WHERE bid_id=? AND status IN ('offered','accepted','submitted','disputed') LIMIT 1",[$bid]))fail(409,'Resolve your open trial before withdrawing.'); $s=run("UPDATE bids SET status='withdrawn' WHERE id=? AND freelancer_id=? AND status='pending'",[$bid,$u['id']]); if($s->rowCount()!==1) fail(409,'Proposal cannot be withdrawn.');});go('my-bids'); }
function jobBids(): never { $u=user('buyer'); $j=jobRecord(id()); if($j['buyer_id']!=$u['id'])fail(404,'Job not found.'); $items=all('SELECT b.*,u.display_name,u.username,u.status user_status FROM bids b JOIN users u ON u.id=b.freelancer_id WHERE b.job_id=? ORDER BY b.shortlisted DESC,b.id DESC LIMIT 21 OFFSET '.offset(),[$j['id']]); $html=title('Proposals',$j['title']); $html.=rows('job-bids',['id'=>$j['id']],$items,function($b)use($j){$s='<h3>'.linkTo('talent',$b['display_name'],['id'=>$b['freelancer_id']]).'</h3>'.badge71((int)$b['freelancer_id']).badge($b['status']).($b['shortlisted']?badge('shortlisted'):'').text($b['proposal']).'<p>'.e(money($b['amount_minor'],$j['currency'])).' · '.e($b['days']).' days</p>';if($j['status']==='open'&&$b['status']==='pending'&&$b['user_status']==='active')$s.='<div class="actions">'.action('bid-shortlist',$b['shortlisted']?'Remove shortlist':'Shortlist',(int)$b['id']).action('hire','Hire (sandbox)',(int)$b['id']).linkTo('trial-new','Offer trial task',['id'=>$b['id']],'secondary').form('chat-start',hidden('freelancer_id',$b['freelancer_id']),'Message',[],false,'inline').'</div>';return box($s);});render('Proposals',$html); }
function ownedBid(int $bid,int $buyer): array { return findOrFail(one('SELECT b.*,j.buyer_id,j.status job_status,j.currency FROM bids b JOIN jobs j ON j.id=b.job_id WHERE b.id=? AND j.buyer_id=?',[$bid,$buyer])); }
function bidShortlist(): never { $u=user('buyer'); $b=ownedBid(id(),(int)$u['id']);tx(function()use($u,$b){$j=jobRecord((int)$b['job_id'],true);if($j['buyer_id']!=$u['id']||$j['status']!=='open')fail(409,'Job closed.');run("UPDATE bids SET shortlisted=NOT shortlisted WHERE id=? AND status='pending'",[$b['id']]);});go('job-bids',['id'=>$b['job_id']]); }
function hirePost(): never { $u=user('buyer'); if(!config()['sandbox_projects']) fail(403,'Hiring disabled until payment integration is ready.'); $bid=id(); $b=ownedBid($bid,(int)$u['id']); $pid=tx(function()use($u,$b,$bid){$j=jobRecord((int)$b['job_id'],true); if($j['buyer_id']!=$u['id']||$j['status']!=='open'||$j['buyer_status']!=='active')fail(409,'Job no longer available.');if(one("SELECT t.id FROM trial_tasks t JOIN bids b ON b.id=t.bid_id WHERE b.job_id=? AND t.status IN ('offered','accepted','submitted','disputed') LIMIT 1",[$j['id']]))fail(409,'Resolve all open trial tasks before hiring.'); $b=findOrFail(one('SELECT b.*,u.status user_status,u.email_verified_at freelancer_verified FROM bids b JOIN users u ON u.id=b.freelancer_id WHERE b.id=? AND b.job_id=? FOR UPDATE',[$bid,$j['id']]));if($b['status']!=='pending'||$b['user_status']!=='active'||!$b['freelancer_verified'])fail(409,'Proposal no longer available.');$pid=insert("INSERT INTO projects(job_id,bid_id,buyer_id,freelancer_id,amount_minor,currency,status,payment_mode) VALUES (?,?,?,?,?,?,'active','sandbox')",[$j['id'],$b['id'],$u['id'],$b['freelancer_id'],$b['amount_minor'],$j['currency']]);run("UPDATE jobs SET status='hired' WHERE id=?",[$j['id']]);run("UPDATE bids SET status=IF(id=?,'accepted','rejected') WHERE job_id=? AND status='pending'",[$bid,$j['id']]);run("UPDATE job_invitations SET status='revoked',responded_at=UTC_TIMESTAMP() WHERE job_id=? AND status='pending'",[$j['id']]);insert('INSERT INTO milestones(project_id,title,amount_minor,deadline) VALUES (?,?,?,?)',[$pid,'Final delivery',$b['amount_minor'],$j['deadline']]);audit('hire_sandbox','project',$pid);notify((int)$b['freelancer_id'],'Your proposal has been accepted in a sandbox project.');return $pid;});flash('Sandbox project created. No money was collected.');go('project',['id'=>$pid]); }
require_once __DIR__.'/profile0721.php';
function profilePage(string $error=''): never {
    $u=user();
    $h=editProfile721($u,$error);
    if($u['role']==='freelancer'){
        $h.=box('<h2>Portfolio</h2>'.form('portfolio-new',field('title','Title').area('description','Description').field('link','HTTPS portfolio URL','','url',false),'Add portfolio item'));foreach(all('SELECT id,title,active FROM portfolios WHERE user_id=? ORDER BY id DESC LIMIT 20',[$u['id']])as $r)$h.=box('<strong>'.e($r['title']).'</strong>'.linkTo('portfolio-edit','Edit',['id'=>$r['id']],'secondary').action('portfolio-toggle',$r['active']?'Hide':'Show',(int)$r['id']));$h.=box('<h2>Education</h2>'.form('education-new',field('institution','Institution').field('qualification','Qualification').field('period','Period'),'Add education'));foreach(all('SELECT id,institution,qualification,period FROM education WHERE user_id=? ORDER BY id DESC LIMIT 20',[$u['id']])as $r)$h.=box(text($r['qualification'].' · '.$r['institution'].' · '.$r['period']).action('education-delete','Remove',(int)$r['id']));}$h.=box('<h2>Change password</h2>'.form('password',field('old_password','Current password','','password').field('password','New password','','password').($u['mfa_enabled']?field('code','Fresh authenticator or recovery code'):''),'Change password'));render('Profile',$h); }
function profileSave(): never {
    $u=user();
    if(($_POST['account74']??null)!==(string)$u['id'])fail(409,'This form belongs to another session or an older version. Reopen My profile from the signed-in account before saving.');
    try{saveEditor721($u);}
    catch(HttpError $e){
        if(!in_array($e->status,[422,409],true))throw $e;
        http_response_code($e->status);
        profilePage($e->getMessage());
    }
    catch(\PDOException $e){
        $ref=bin2hex(random_bytes(8));
        error_log('Zonke profile save '.$ref.' SQLSTATE '.$e->getCode().' line '.$e->getLine());
        http_response_code(500);
        profilePage('Database error. Retry or contact support with reference '.$ref.'.');
    }
    flash($u['role']==='freelancer'?'Profile saved. View public profile #'.$u['id'].' to confirm your changes.':'Profile saved.');
    go('profile');
}
function skillsSave(): never { $u=user('freelancer');$a=$_POST['skill_ids']??[];if(!is_array($a)||count($a)>50)fail(422,'Select up to 50 skills.');$ids=array_unique(array_map(fn($v)=>integer($v),$a));$active=skills();foreach($ids as $id)if(!isset($active[$id]))fail(422,'Invalid skill.');tx(function()use($u,$ids){one('SELECT id FROM users WHERE id=? FOR UPDATE',[$u['id']]);run('DELETE FROM user_skills WHERE user_id=?',[$u['id']]);foreach($ids as $id)run('INSERT INTO user_skills(user_id,skill_id) VALUES (?,?)',[$u['id'],$id]);});go('profile'); }
function portfolioNew(): never { $u=user('freelancer');rate('portfolio',(string)$u['id'],15,3600);$link=validPortfolioLink(input('link',512,false));run('INSERT INTO portfolios(user_id,title,description,link) VALUES (?,?,?,?)',[$u['id'],input('title',160),input('description',5000),$link?:null]);go('profile'); }
function portfolioToggle(): never { $u=user('freelancer');run('UPDATE portfolios SET active=NOT active WHERE id=? AND user_id=?',[id(),$u['id']]);go('profile'); }
function educationNew(): never { $u=user('freelancer');rate('education',(string)$u['id'],15,3600);run('INSERT INTO education(user_id,institution,qualification,period) VALUES (?,?,?,?)',[$u['id'],input('institution',160),input('qualification',160),input('period',80)]);go('profile'); }
function educationDelete(): never { $u=user('freelancer');run('DELETE FROM education WHERE id=? AND user_id=?',[id(),$u['id']]);go('profile'); }

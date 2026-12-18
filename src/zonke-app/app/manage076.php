<?php
declare(strict_types=1);
namespace Zonke;

function listing76(bool $jobs):never {
    $actor=permit($jobs?'jobs':'users');
    $route=$jobs?'admin-jobs':'admin-users';
    $holds=$jobs&&ready761('jobs');
    $query=queryText('q',120);
    $params=['q'=>$query];$bind=[];
    $where=[$jobs?'1=1':"u.role IN ('buyer','freelancer')"];
    $filters=$jobs?[
      'state'=>['j.status','Status',[''=>'All statuses']+array_combine($states=['draft','pending','open','rejected','hired','completed','cancelled','suspended','deleted'],array_map('ucfirst',$states))],
      'cat'=>['j.category_id','Category',[''=>'All categories']+array_column(all('SELECT id,name FROM categories ORDER BY name'),'name','id')]
    ]:[
      'kind'=>['u.role','Account type',[''=>'All accounts','buyer'=>'Buyer','freelancer'=>'Freelancer']],
      'state'=>['u.status','Status',[''=>'All statuses','active'=>'Active','suspended'=>'Suspended']],
      'confirmed'=>['(u.email_verified_at IS NOT NULL)','Email',[''=>'All emails','1'=>'Confirmed','0'=>'Unconfirmed']]
    ];
    $controls=field('q',$jobs?'Title, description, buyer or #ID':'Name, headline, country or #ID',$query,'search',false);
    foreach($filters as $key=>[$column,$label,$options]){
        $value=queryText($key,32);
        if(!array_key_exists($value,$options))fail(422,'Choose a valid filter.');
        $controls.=selectField($key,$label,$options,$value);
        if($jobs&&$key==='state'){
            if($value!=='')$params[$key]=$value;
            if(in_array($value,['suspended','deleted'],true)){
                if($holds){$where[]='jh.mode_name=?';$bind[]=$value;}
                else $where[]='1=0';
            }elseif($value===''){
                if($holds)$where[]="(jh.mode_name IS NULL OR jh.mode_name<>'deleted')";
            }else{
                $where[]='j.status=?'.($holds?' AND jh.job_id IS NULL':'');$bind[]=$value;
            }
            continue;
        }
        if($value!==''){$params[$key]=$value;$where[]=$column.'=?';$bind[]=$key==='confirmed'?(int)$value:$value;}
    }
    if(preg_match('/^#([1-9][0-9]{0,17})$/D',$query,$m)){
        $where[]=($jobs?'j':'u').'.id=?';$bind[]=$m[1];
    }elseif($query!==''){
        $match=[];
        foreach($jobs?['j.title','j.description','u.display_name']:['u.display_name','u.headline','u.country'] as $col){
            $match[]=$col." LIKE ? ESCAPE '='";$bind[]=likePattern($query);
        }
        $where[]='('.implode(' OR ',$match).')';
    }
    $select=$jobs?'j.id,j.title,j.description,j.budget_minor,j.currency,j.status,u.display_name,c.name category':
        "u.id,u.role,u.display_name,u.headline,u.country,u.status,u.email_verified_at,
        (u.email=CONCAT(u.username,'@example.invalid') AND (u.username LIKE 'ztalent060%' OR u.username LIKE 'zkfixture60%' OR u.username LIKE 'zonke_demo%')) AS sample_profile";
    $from=$jobs?'jobs j JOIN users u ON u.id=j.buyer_id JOIN categories c ON c.id=j.category_id':'users u';
    if($holds){$from.=' LEFT JOIN z761_job_holds jh ON jh.job_id=j.id';$select.=',jh.mode_name';}
    $order=$jobs?'j.id DESC':'u.display_name,u.id';
    $items=all("SELECT $select FROM $from WHERE ".implode(' AND ',$where)." ORDER BY $order LIMIT 21 OFFSET ".offset(),$bind);
    $canEdit=canAdmin($actor,'edit-market');
    $results=rows($route,$params,$items,function($r)use($jobs,$canEdit){
        $id=(int)$r['id'];
        $edit=$canEdit?linkTo($jobs?'admin-job-edit':'admin-user-edit',$jobs?'Edit job':'Edit user',['id'=>$id],'secondary'):'';
        if($jobs){
            $s='<h3>'.linkTo('job',$r['title'],['id'=>$id]).' · #'.$id.'</h3>'.badge($r['mode_name']??$r['status']).badge($r['category']).text($r['display_name'].' · '.money($r['budget_minor'],$r['currency']))
              .'<details><summary>Job description</summary>'.text($r['description']).'</details>';
            if($canEdit)$s.=jobActions761($r);
            if($r['status']==='pending')$s.=action('admin-job-approve','Approve',$id).action('admin-job-reject','Reject',$id);
            return box($s);
        }
        $s='<h3>'.e($r['display_name']).' · #'.$id.'</h3>'.badge($r['role']).badge($r['status']).badge71($id).badge($r['email_verified_at']?'Email confirmed':'Email unconfirmed');
        if($r['sample_profile'])$s.=badge('Sample profile');
        $s.=text(implode(' · ',array_filter([$r['headline'],$r['country']])));
        if($r['role']==='freelancer'&&$r['status']==='active'&&$r['email_verified_at']){
            $s.=linkTo('talent','View profile #'.$id,['id'=>$id,'v'=>time()],'secondary');
            if(!one('SELECT user_id FROM zk_identity71 WHERE user_id=?',[$id]))$s.=text('Missing Level 0 details. This profile is outside talent search.');
        }
        return box($s.$edit.action('admin-user-toggle',$r['status']==='active'?'Suspend':'Restore',$id));
    });
    if(($_SERVER['HTTP_X_ZONKE_LIST']??'')==='1'){
        header('Cache-Control: private, no-store');header('Content-Type: text/html; charset=UTF-8');header('X-Zonke-List: 1');
        echo $results;exit;
    }
    $heading=$jobs?'Manage jobs':'Manage marketplace accounts';
    $h=title($heading);
    if($jobs){
        $h.=setupNotice761();
        if(!$canEdit)$h.=text('Only owners and administrators can edit, suspend or delete jobs.');
        if($holds)$h.='<div class="actions job761">'.linkTo($route,'All jobs').' '.linkTo($route,'Suspended',['state'=>'suspended']).' '.linkTo($route,'Trash',['state'=>'deleted']).'</div>';
    }
    if(!$jobs&&canAdmin($actor,'access'))$h.=box(linkTo('admin-registration','Registration settings',[],'secondary').' '.linkTo('admin-unverified','Unconfirmed emails',[],'secondary'));
    $h.=box('<form id="filter76" method="get">'.hidden('r',$route).$controls.button('Search').linkTo($route,'Reset').'</form><small id="status76" role="status"></small>');
    render($heading,$h.'<section id="results76">'.$results.'</section><link rel="stylesheet" href="assets/manage076.css?v=761"><script src="assets/manage076.js" defer></script>');
}
function editable76(string $kind,int $id,bool $lock):array {
    $sql=match($kind){
      'user'=>"SELECT id,display_name,headline,country,bio FROM users WHERE role IN ('buyer','freelancer') AND id=?",
      'job'=>"SELECT id,buyer_id,title,description,budget_minor,currency,status,category_id FROM jobs WHERE status IN ('draft','pending','open','rejected','cancelled') AND id=?",
      'category'=>'SELECT id,name,slug,parent_id FROM categories WHERE id=?'
    };
    $r=findOrFail(one($sql.($lock?' FOR UPDATE':''),[$id]));
    if($kind==='job'&&$r['status']==='cancelled'){
        $hold=hold761($id,$lock);
        if(($hold['mode_name']??'')!=='suspended')fail(409,'This job cannot be edited. Check the job status first.');
        $r['mode_name']='suspended';$r['status']=$hold['previous_status'];
    }
    return $r;
}
function edit76(string $kind,bool $save):never {
    permit('edit-market');$id=id();$route='admin-'.$kind.'-edit';
    $back=$kind==='category'?'admin-taxonomy':'admin-'.$kind.'s';
    $version=fn($r)=>hash('sha256',json_encode($r,JSON_THROW_ON_ERROR));
    if(!$save){
        $r=editable76($kind,$id,false);
        $fields=hidden('revision',$version($r));
        if($kind==='user'){
            $fields.=text('Only basic profiles allow name or country edits. Other identity changes must go through the account holder.')
              .field('display_name','Display name',$r['display_name']).field('headline','Headline',$r['headline']??'','text',false)
              .field('country','Country',$r['country']??'','text',false).area('bio','About',$r['bio']??'',false);
        }elseif($kind==='job'){
            $fields.=field('title','Job title',$r['title']).area('description','Scope and deliverables',$r['description']);
            if($r['status']!=='open')$fields.=selectField('category','Category',categoryOptions()+[$r['category_id']=>'Current category (inactive)'],(string)$r['category_id']).field('budget','Budget in USD',amountText($r['budget_minor']));
            else $fields.=text('Published jobs keep the original budget and category.');
        }else{
            $parents=[''=>'Top level']+array_column(all('SELECT id,name FROM categories WHERE parent_id IS NULL AND active=1 AND id<>? ORDER BY name',[$id]),'name','id');
            if($r['parent_id'])$parents+=[$r['parent_id']=>'Current parent (hidden)'];
            $fields.=field('name','Name',$r['name']).field('slug','Slug',$r['slug']).selectField('parent','Parent',$parents,(string)$r['parent_id']);
        }
        $heading='Edit '.$kind.' #'.$id;
        render($heading,title($heading).box(form($route,$fields,'Save changes',['id'=>$id]).linkTo($back,'Cancel')));
    }
    try{tx(function()use($id,$kind,$version){
        $r=editable76($kind,$id,true);
        if(!hash_equals($version($r),input('revision',64)))fail(409,'This record changed. Reopen it before editing.');
        if($kind==='user'){
            $name=profileText721('display_name',120,true);$country=profileText721('country',100);
            if($name!==$r['display_name']||$country!==($r['country']??'')){
                $identity=identity71($id,true);
                if(in_array($identity['stage'],['pending','approved'],true))fail(409,'The name and country are locked during and after identity review.');
                if(isset($identity['user_id'])&&$identity['stage']!=='basic')fail(409,'Only the account holder can change these identity details.');
            }
            run('UPDATE users SET display_name=?,country=?,headline=?,bio=? WHERE id=?',[$name,$country,profileText721('headline',160),profileText721('bio',5000),$id]);
            notify($id,'An administrator updated your public profile. Please review your profile.');
        }elseif($kind==='job'){
            $cat=(int)$r['category_id'];$amount=(int)$r['budget_minor'];
            if($r['status']!=='open'){
                $cat=integer($_POST['category']??null);$amount=minor(input('budget',20));
                if(!isset(categoryOptions()[$cat]))fail(422,'Select an active category.');
            }
            run('UPDATE jobs SET title=?,description=?,category_id=?,budget_minor=? WHERE id=?',[input('title',180),input('description',12000),$cat,$amount,$id]);
            notify((int)$r['buyer_id'],"An administrator updated job #$id. Please review the listing.");
        }else{
            $parent=input('parent',18,false);$parent=$parent===''?null:integer($parent);
            if($parent!==null&&$parent!==(int)$r['parent_id']){
                if($parent===$id||!one('SELECT id FROM categories WHERE id=? AND parent_id IS NULL AND active=1 FOR UPDATE',[$parent])||one('SELECT id FROM categories WHERE parent_id=? LIMIT 1 FOR UPDATE',[$id]))fail(422,'Choose an active parent. A category with children must stay at the top level.');
            }
            run('UPDATE categories SET name=?,slug=?,parent_id=? WHERE id=?',[input('name',100),slugValue(input('slug',120)),$parent,$id]);
        }
        audit('admin_edit_'.$kind,$kind,$id);
    });}catch(\PDOException $e){if(($e->errorInfo[1]??0)==1062)fail(409,'That name or slug is already in use.');throw $e;}
    flash('Changes saved.');go($back);
}

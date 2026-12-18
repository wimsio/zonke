<?php
declare(strict_types=1);
namespace Zonke;
function talentSelect(int $category=0): string {
    $tag=categoryTag73($category);
    return "SELECT u.id,u.display_name,COALESCE((SELECT k.stage FROM zk_identity71 k WHERE k.user_id=u.id), 'basic') AS trust_stage,
    (u.email=CONCAT(u.username,'@example.invalid') AND (u.username LIKE 'ztalent060%' OR u.username LIKE 'zkfixture60%' OR u.username LIKE 'zonke_demo%')) AS sample_profile,
    (SELECT GROUP_CONCAT(st.name ORDER BY st.name SEPARATOR ' · ') FROM user_skills ust JOIN skills st ON st.id=ust.skill_id AND st.active=1 WHERE ust.user_id=u.id) AS skills_text,
    $tag AS category_name,
    u.headline,u.bio,u.country,p.hourly_minor,COALESCE(p.availability,'available') availability,p.experience_years,a.updated_at AS avatar_stamp,(a.user_id IS NOT NULL) has_avatar,(SELECT COUNT(*) FROM reviews r JOIN projects rp ON rp.id=r.project_id WHERE r.subject_id=u.id AND rp.payment_mode='sandbox') review_count,(SELECT AVG(r.rating) FROM reviews r JOIN projects rp ON rp.id=r.project_id WHERE r.subject_id=u.id AND rp.payment_mode='sandbox') avg_rating,(SELECT COUNT(*) FROM projects pj WHERE pj.freelancer_id=u.id AND pj.status='completed' AND pj.payment_mode='sandbox') completed_count FROM users u LEFT JOIN market_profiles p ON p.user_id=u.id LEFT JOIN profile_avatars a ON a.user_id=u.id";
}
function talentCondition(): string {return "u.role='freelancer' AND u.status='active' AND u.email_verified_at IS NOT NULL";}
function talentBadges(array $t): array {
    $r=empty($t['sample_profile'])?['Email verified']:[];$completed=(int)($t['completed_count']??0);$reviews=(int)($t['review_count']??0);$avg=(float)($t['avg_rating']??0);
    if($completed>=5)$r[]='5+ sandbox projects';elseif($completed>=1)$r[]='Sandbox project completed';else $r[]='New talent';
    if($reviews>=3&&$avg>=4.5)$r[]='Highly rated in sandbox';return $r;
}
function talentAvatar(array $t): string {return !empty($t['has_avatar'])?'<img class="avatar photo" src="'.e(url('avatar',['id'=>$t['id'],'v'=>$t['avatar_stamp']??time()])).'" alt="" width="64" height="64" loading="lazy">':'<div class="avatar" aria-hidden="true">'.e(preg_match('/^./u',$t['display_name'],$m)?strtoupper($m[0]):'Z').'</div>';}
function talentsPage(): never {
    $q=queryText('q',100);$country=queryText('country',100);$skill=optionalId('skill');$av=enum(queryText('availability',20),array_merge([''],array_keys(availabilityOptions())));$min=queryText('min',20);$max=queryText('max',20);$lo=optionalAmount($min);$hi=optionalAmount($max);if($lo!==null&&$hi!==null&&$lo>$hi)fail(422,'Minimum rate cannot exceed maximum.');$sort=queryText('sort',20)?:'newest';enum($sort,['newest','rating','completed','rate']);$rating=queryText('rating',1);if($rating!=='')integer($rating,1,5);
    $category=optionalId('category');
    $w=searchable71();$p=[];
    $w.=talentCategoryFilter73($category,$p);
    if(preg_match('/^#([1-9][0-9]{0,17})$/D',$q,$exact)){
        $w.=' AND u.id=?';$p[]=$exact[1];
    }elseif($q!==''){
        $w.=" AND (u.display_name LIKE ? ESCAPE '=' OR u.headline LIKE ? ESCAPE '=' OR ".categoryKeyword73().")";
        array_push($p,...array_fill(0,4,likePattern($q)));
    }
    if($country!==''){$w.=" AND u.country LIKE ? ESCAPE '='";$p[]=likePattern($country);}if($skill){$w.=' AND EXISTS(SELECT 1 FROM user_skills us JOIN skills sk ON sk.id=us.skill_id WHERE us.user_id=u.id AND us.skill_id=? AND sk.active=1)';$p[]=$skill;}if($av!==''){$w.=" AND COALESCE(p.availability,'available')=?";$p[]=$av;}if($lo!==null){$w.=' AND p.hourly_minor>=?';$p[]=$lo;}if($hi!==null){$w.=' AND p.hourly_minor<=?';$p[]=$hi;}if($rating!==''){$w.=" AND (SELECT AVG(r.rating) FROM reviews r JOIN projects rp ON rp.id=r.project_id WHERE r.subject_id=u.id AND rp.payment_mode='sandbox')>=?";$p[]=(int)$rating;}
    $order=['newest'=>'u.id DESC','rating'=>'avg_rating DESC,review_count DESC,u.id DESC','completed'=>'completed_count DESC,u.id DESC','rate'=>'p.hourly_minor IS NULL,p.hourly_minor ASC,u.id DESC'][$sort];$a=all(talentSelect($category).' WHERE '.$w.' ORDER BY '.$order.' LIMIT 21 OFFSET '.offset(),$p);
    $filters=selectField('category','Category',[''=>'All categories']+categoryLabels73(),$category?(string)$category:'').field('q','Name, expertise or #ID',$q,'search',false).field('country','Country',$country,'text',false).selectField('skill','Skill',[''=>'All skills']+skills(),$skill?(string)$skill:'').selectField('availability','Availability',[''=>'Any']+availabilityOptions(),$av).field('min','Minimum USD / hour',$min,'text',false).field('max','Maximum USD / hour',$max,'text',false).selectField('rating','Minimum rating',[''=>'Any',3=>'3+',4=>'4+',5=>'5'],$rating).selectField('sort','Sort by',['newest'=>'Newest','rating'=>'Highest rating','completed'=>'Completed projects','rate'=>'Lowest rate'],$sort);
    $h=title('Find exceptional talent','Find freelancers by category, skills, rates and availability.').'<form method="get" class="advanced-filter card">'.hidden('r','talents').$filters.button('Apply filters').linkTo('talents','Clear filters',[],'secondary').'</form><div class="grid listings">';foreach(array_slice($a,0,20)as $t)$h.=talentCard($t);$params=['category'=>$category?:'','q'=>$q,'country'=>$country,'skill'=>$skill?:'','availability'=>$av,'min'=>$min,'max'=>$max,'rating'=>$rating,'sort'=>$sort];render('Find talent',$h.($a?'':emptyState('No matching freelancers.')).'</div>'.pager('talents',$params,$a));
}
function validPortfolioLink(string $link): string {if($link!==''&&(!filter_var($link,FILTER_VALIDATE_URL)||parse_url($link,PHP_URL_SCHEME)!=='https'||parse_url($link,PHP_URL_USER)!==null||parse_url($link,PHP_URL_PASS)!==null))fail(422,'Use a public HTTPS link without embedded credentials.');return $link;}
function talentPage(): never {
    header('Cache-Control: private, no-store, max-age=0, must-revalidate');
    $t=findOrFail(one(talentSelect().' WHERE '.talentCondition().' AND u.id=?',[id()]));$viewer=current();
    $edit=$viewer&&(int)$viewer['id']===(int)$t['id']?linkTo('profile','Edit my profile',[],'secondary'):'';
    if($viewer && $viewer['role']==='freelancer' && (int)$viewer['id']!==(int)$t['id'] && strcasecmp(trim($viewer['display_name']),trim($t['display_name']))===0){
        $edit=box('This is a different account with the same name. You are viewing #'.(int)$t['id'].'. '.linkTo('talent','Open my profile #'.$viewer['id'],['id'=>$viewer['id'],'v'=>time()],'secondary'));
    }
    $h='<script defer src="assets/profile0721.js"></script>'.title($t['display_name'],$t['headline']??'').$edit.talentCard($t).box('<p>Verified means a reviewer checked identity documents. For Unverified profiles, check references before hiring.</p>'. text($t['bio']??'').'<p>Experience: '.e($t['experience_years']===null?'Not specified':$t['experience_years'].' years').'</p>');
    $h.=publicCategories73((int)$t['id']);
    $sk=all('SELECT s.name FROM user_skills us JOIN skills s ON s.id=us.skill_id WHERE us.user_id=? AND s.active=1 ORDER BY s.name LIMIT 100',[$t['id']]);$h.='<h2>Skills</h2><div class="actions">';foreach($sk as $r)$h.=badge($r['name']);$h.='</div><h2>Portfolio</h2>';foreach(all('SELECT title,description,link FROM portfolios WHERE user_id=? AND active=1 ORDER BY id DESC LIMIT 20',[$t['id']])as $r){$link=$r['link'];$safe=is_string($link)&&filter_var($link,FILTER_VALIDATE_URL)&&parse_url($link,PHP_URL_SCHEME)==='https'&&parse_url($link,PHP_URL_USER)===null&&parse_url($link,PHP_URL_PASS)===null;$h.=box('<h3>'.e($r['title']).'</h3>'.text($r['description']).($safe?'<a rel="noopener noreferrer" target="_blank" href="'.e($link).'">Visit portfolio</a>':''));}$h.='<h2>Education</h2>';foreach(all('SELECT institution,qualification,period FROM education WHERE user_id=? ORDER BY id DESC LIMIT 20',[$t['id']])as $r)$h.=box('<strong>'.e($r['qualification']).'</strong>'.text($r['institution'].' · '.$r['period']));$h.='<h2>Reviews from completed sandbox projects</h2>';foreach(all('SELECT r.rating,r.comment FROM reviews r JOIN projects rp ON rp.id=r.project_id WHERE r.subject_id=? AND rp.payment_mode=\'sandbox\' ORDER BY r.id DESC LIMIT 20',[$t['id']])as $r)$h.=box(badge($r['rating'].'/5').text($r['comment']));
    $u=current();if(empty($t['sample_profile'])&&$u&&$u['role']==='buyer'&&$u['email_verified_at']){$h.=box(form('chat-start',hidden('freelancer_id',$t['id']),'Contact freelancer'));$jobs=array_column(all("SELECT j.id,j.title FROM jobs j JOIN categories c ON c.id=j.category_id JOIN users u ON u.id=j.buyer_id LEFT JOIN market_job_details d ON d.job_id=j.id WHERE j.buyer_id=? AND ".publicJobCondition().' ORDER BY j.id DESC LIMIT 100',[$u['id']]),'title','id');if($jobs)$h.=box('<h2>Invite to a project</h2>'.form('invitation-new',hidden('freelancer_id',$t['id']).selectField('job_id','Your open project',$jobs).area('message','Invitation message'),'Send invitation'));}render($t['display_name'].' - Freelancer',$h,false,['public'=>true,'id'=>(int)$t['id'],'description'=>trim(($t['headline']??'').' '.($t['bio']??''))]);
}
// Keep the old professional-details POST endpoint for open tabs from earlier releases.
function profileMarketSave(): never {
    $u=user('freelancer');
    saveProfessional721((int)$u['id'],professional721());
    flash('Professional details saved.');
    go('profile');
}
function avatarSave(): never {
    $u=user();rate('avatar',(string)$u['id'],6,3600);if(!function_exists('imagejpeg')||!class_exists('finfo'))fail(503,'Image uploads require PHP GD and Fileinfo. Contact support.');$f=$_FILES['file']??null;if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_string($f['name']??null)||!is_uploaded_file($f['tmp_name']))fail(422,'Image upload failed.');$p=$f['tmp_name'];$meta=inspectAttachment($p,$f['name'],2*1024*1024);if(!in_array($meta['mime'],['image/jpeg','image/png'],true))fail(422,'Choose JPEG or PNG.');$size=getimagesize($p);if(!$size||$size[0]*$size[1]>4000000||$size[0]>4000||$size[1]>4000)fail(422,'Use an image up to four megapixels.');scanAttachment($p);
    $im=$meta['mime']==='image/jpeg'?@imagecreatefromjpeg($p):@imagecreatefrompng($p);if(!$im)fail(422,'Cannot decode this image.');$dst=imagecreatetruecolor(384,384);if(!$dst){imagedestroy($im);fail(500,'Image processing unavailable.');}$side=min($size[0],$size[1]);imagefill($dst,0,0,imagecolorallocate($dst,255,255,255));imagecopyresampled($dst,$im,0,0,(int)(($size[0]-$side)/2),(int)(($size[1]-$side)/2),384,384,$side,$side);ob_start();try{$ok=imagejpeg($dst,null,85);$jpeg=ob_get_contents();}finally{ob_end_clean();imagedestroy($dst);imagedestroy($im);}if(!$ok||!is_string($jpeg)||strlen($jpeg)>200000)fail(422,'Image cannot be saved.');run('INSERT INTO profile_avatars(user_id,jpeg) VALUES (?,?) ON DUPLICATE KEY UPDATE jpeg=VALUES(jpeg)',[$u['id'],$jpeg]);flash('Public profile photo updated.');go('profile');
}
function avatarDelete(): never {$u=user();run('DELETE FROM profile_avatars WHERE user_id=?',[$u['id']]);go('profile');}
function avatarView(): never {$r=findOrFail(one('SELECT a.jpeg FROM profile_avatars a JOIN users u ON u.id=a.user_id WHERE u.status=\'active\' AND u.email_verified_at IS NOT NULL AND u.id=?',[id()]));session_write_close();header('Content-Type: image/jpeg');header('Content-Length: '.strlen($r['jpeg']));echo $r['jpeg'];exit;}
function portfolioEdit(): never {$u=user('freelancer');$p=findOrFail(one('SELECT * FROM portfolios WHERE id=? AND user_id=?',[id(),$u['id']]));render('Edit portfolio',box(title('Edit portfolio item').form('portfolio-save',field('title','Title',$p['title']).area('description','Description',$p['description']).field('link','Public HTTPS URL',$p['link']??'','url',false),'Save',['id'=>$p['id']])));}
function portfolioSave(): never {$u=user('freelancer');$id=id();findOrFail(one('SELECT id FROM portfolios WHERE id=? AND user_id=?',[$id,$u['id']]));run('UPDATE portfolios SET title=?,description=?,link=? WHERE id=? AND user_id=?',[input('title',160),input('description',5000),validPortfolioLink(input('link',512,false))?:null,$id,$u['id']]);go('profile');}

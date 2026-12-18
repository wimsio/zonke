<?php
declare(strict_types=1);
namespace Zonke;

const FILES71=['identity'=>'Government-issued photo ID','selfie'=>'Recent selfie','residence'=>'Proof of address'];
const REASONS71=['id'=>'Provide a clear, valid photo ID.','face'=>'Provide a clear selfie matching the ID.','address'=>'Provide a recent document showing your name and matching address.','details'=>'Correct the profile details to match your documents.'];

function searchable71():string {
    return talentCondition().' AND EXISTS (SELECT 1 FROM zk_identity71 k WHERE k.user_id=u.id)';
}
function identity71(int $uid,bool $lock=false):array {
    return one('SELECT * FROM zk_identity71 WHERE user_id=?'.($lock?' FOR UPDATE':''),[$uid])
        ?? ['stage'=>'basic','revision'=>0,'contact_box'=>null];
}
function badge71(int $uid,string $prefix='',?string $stage=null):string {
    $stage??=one('SELECT stage FROM zk_identity71 WHERE user_id=?',[$uid])['stage']??'basic';
    $ok=$stage==='approved';
    $label=$ok?browseLabel('Verified','Identité vérifiée'):browseLabel('Unverified','Identité non vérifiée');
    $tip=$ok?'An owner reviewed identity and address documents. This does not guarantee performance.':'Identity has not been approved. Check references before committing to work.';
    return '<span class="trust71 '.($ok?'yes71':'no71').'" title="'.e($tip).'">'.e($prefix).($ok?'✓ ':'○ ').$label.'</span>';
}
function profilePhoto71(array $u,bool $mini=false):string {
    $has=(bool)one('SELECT user_id FROM profile_avatars WHERE user_id=?',[$u['id']]);
    if($mini)return $has?'<img class="mini71" alt="" src="'.e(url('avatar',['id'=>$u['id']])).'">':'';
    return '<div class="photo71">'.talentAvatar($u+['has_avatar'=>$has]).'<div><b>Public profile photo</b><p>Choose a JPG or PNG up to 2 MB and 4 megapixels. Anyone can see this photo. Keep identity documents private.</p>'
        .form('avatar-save','<input aria-label="Public profile photo" type="file" name="file" accept="image/jpeg,image/png" required>','Upload photo',[],true)
        .($has?form('avatar-delete','','Remove photo'):'').'</div></div>';
}
function contact71(int $uid,array $row):array {
    if(!$row['contact_box'])return ['',''];
    return json_decode(unseal($row['contact_box'],"contact71/$uid"),true,8,JSON_THROW_ON_ERROR);
}
function kyc71():never {
    $u=user();$uid=(int)$u['id'];$r=identity71($uid);$stage=$r['stage'];
    [$phone,$address]=contact71($uid,$r);
    header('Cache-Control: private, no-store');
    $h=title('Identity verification','Only your Verified or Unverified status appears publicly alongside your profile.')
        .box(badge71($uid,'',$stage).' '.e($u['display_name']).' · '.linkTo('profile','Edit profile')
        .'<p>Level 0 uses your confirmed email and the phone and address you provide. We do not independently check your phone. Level 1 requires document review. Neither level guarantees the quality of work or payment.</p>');
    $rev=hidden('revision',$r['revision']);
    $basic='<h2>Level 0 · Contact details</h2><p>Email confirmed · '.e($u['email']).'</p>';
    if($u['role']==='freelancer')$basic.='<p>'.(isset($r['user_id'])?'Your profile is eligible for talent search.':'Save your contact details to appear in talent search.').' Your email, phone and street address stay private.</p>';
    if($stage==='pending')$basic.='<p>Withdraw the review before editing your details.</p>';
    else $basic.=form('kyc-basic',$rev.field('phone','Phone with country code',$phone,'tel').area('address','Residential address including city and country',$address)
        .($stage==='approved'?'<p>Changing these details returns you to Unverified until another review.</p>':''),'Save contact details');
    $level='<h2>Level 1 · Identity review</h2>';
    if($stage==='pending'||$stage==='approved'){
        $pending=$stage==='pending';
        $level.=$pending?'<p>Your documents are awaiting review. You remain Unverified until approved.</p>':'<p>Your identity was approved on '.e($r['reviewed_at']).' UTC. Your review images have been removed.</p>';
        $level.=form('kyc-withdraw',$rev,$pending?'Withdraw and delete review images':'Return to Level 0 and remove Verified status');
    }else{
        if(!empty($r['feedback']))$level.='<p role="alert">Please resubmit. '.e($r['feedback']).'</p>';
        if(!$phone)$level.='<p>Complete Level 0 first.</p>';
        else{
            $fields=$rev;
            foreach(FILES71 as $kind=>$label)$fields.='<label>'.$label.'<input required type="file" name="'.$kind.'" accept="image/jpeg,image/png"></label>';
            $level.='<p>Use three different, upright JPG or PNG images, each up to 4 MB and 12 megapixels. A utility bill is one example of proof of address. Check that your display name matches your ID.</p><p>An authorised site owner can view your contact details and encrypted images to review your identity. Images are deleted from the active database after a decision or withdrawal. Backups may retain copies. Contact details remain on your account.</p>'
                .form('kyc-submit',$fields.'<label class="check"><input type="checkbox" name="consent" value="yes" required>I agree to this identity review.</label>','Submit for review',[],true);
        }
    }
    render('Identity verification',$h.box($basic).box($level).linkTo($u['role']==='admin'?'admin':'dashboard','Return to dashboard'));
}
function lock71(int $uid):array {
    $u=findOrFail(one('SELECT id,display_name,country,email_verified_at,status FROM users WHERE id=? FOR UPDATE',[$uid]));
    if(!$u['email_verified_at']||$u['status']!=='active')fail(403,'This account needs an active, confirmed email.');
    return $u;
}
function version71(array $r):void {
    if(input('revision',12)!==(string)$r['revision'])fail(409,'These details changed. Reopen identity verification and try again.');
}
function reset71(int $uid):void {
    run("UPDATE zk_identity71 SET stage='basic',feedback=NULL,reviewed_at=NULL,submitted_at=NULL,revision=revision+1 WHERE user_id=?",[$uid]);
    run('DELETE FROM zk_evidence71 WHERE user_id=?',[$uid]);
    audit('identity.reset','user',$uid);
}
function saveProfile71(int $uid):void {
    $name=input('display_name',120);$country=input('country',100,false);
    tx(function()use($uid,$name,$country){
        $u=lock71($uid);
        if($name!==$u['display_name']||$country!==($u['country']??'')){
            $r=identity71($uid,true);
            if($r['stage']==='pending')fail(409,'Withdraw the pending review before changing your name or country.');
            if(isset($r['user_id']))reset71($uid);
        }
        run('UPDATE users SET display_name=?,headline=?,bio=?,country=? WHERE id=?',[$name,input('headline',160,false),input('bio',5000,false),$country,$uid]);
    });
}
function basic71():never {
    $uid=(int)user()['id'];$phone=preg_replace('/[ ().-]/','',input('phone',32));$address=input('address',500);
    if(!preg_match('/^\+[1-9][0-9]{6,14}$/D',$phone))fail(422,'Enter + followed by the country code and phone number, using 7 to 15 digits.');
    if(strlen($address)<8||!preg_match('/\p{L}/u',$address))fail(422,'Provide your full address including city and country.');
    tx(function()use($uid,$phone,$address){
        lock71($uid);$r=identity71($uid,true);version71($r);
        if($r['stage']==='pending')fail(409,'Withdraw the pending review before editing contact details.');
        if(contact71($uid,$r)===[$phone,$address])return;
        $box=seal(json_encode([$phone,$address],JSON_THROW_ON_ERROR),"contact71/$uid");
        if(isset($r['user_id'])){
            reset71($uid);
            run('UPDATE zk_identity71 SET contact_box=? WHERE user_id=?',[$box,$uid]);
        }else run('INSERT INTO zk_identity71(user_id,contact_box,revision) VALUES(?,?,1)',[$uid,$box]);
        audit('identity.basic','user',$uid);
    });
    flash('Contact details saved.');go('kyc');
}
function image71(string $kind):string {
    $f=$_FILES[$kind]??[];
    if(!is_array($f)||($f['error']??null)!==UPLOAD_ERR_OK||!is_string($f['tmp_name']??null)||!is_uploaded_file($f['tmp_name']))fail(422,'Upload '.FILES71[$kind].' as a JPG or PNG up to 4 MB.');
    $path=$f['tmp_name'];$size=@getimagesize($path);
    if(!$size||!in_array($size[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG],true)||$size[0]*$size[1]>12000000)fail(422,'Use a JPG or PNG up to 12 megapixels.');
    inspectAttachment($path,$size[2]===IMAGETYPE_JPEG?'review.jpg':'review.png',4194304);
    scanAttachment($path);
    $im=$size[2]===IMAGETYPE_JPEG?@imagecreatefromjpeg($path):@imagecreatefrompng($path);
    if(!$im)fail(422,'Cannot read this image. Export a new copy.');
    $scale=min(1,2000/max($size[0],$size[1]));
    $w=max(1,(int)($size[0]*$scale));$h=max(1,(int)($size[1]*$scale));
    $out=imagecreatetruecolor($w,$h);
    imagefill($out,0,0,imagecolorallocate($out,255,255,255));
    if(!imagecopyresampled($out,$im,0,0,0,0,$w,$h,$size[0],$size[1]))fail(422,'Unable to resize this image.');
    ob_start();
    try{$ok=imagejpeg($out,null,88);$bytes=ob_get_contents();}finally{ob_end_clean();}
    if(!$ok||!$bytes||strlen($bytes)>3500000)fail(422,'Use a smaller image.');
    return $bytes;
}
function submit71():never {
    $uid=(int)user()['id'];rate('identity71',(string)$uid,6,3600);
    if(input('consent',3)!=='yes')fail(422,'Please confirm consent to the review.');
    if(!function_exists('imagejpeg')||!class_exists('finfo'))fail(503,'Image uploads require PHP GD and Fileinfo. Contact support.');
    $images=[];
    foreach(FILES71 as $key=>$label)$images[$key]=image71($key);
    if(count(array_unique($images))!==3)fail(422,'Use separate images for each requirement.');
    tx(function()use($uid,$images){
        lock71($uid);$r=identity71($uid,true);version71($r);
        if(!$r['contact_box']||!in_array($r['stage'],['basic','changes'],true))fail(409,'Complete Level 0 and check your current review status.');
        $rev=$r['revision']+1;
        foreach($images as $kind=>$image)run('INSERT INTO zk_evidence71(user_id,kind,payload) VALUES(?,?,?)',[$uid,$kind,seal($image,"review71/$uid/$rev/$kind")]);
        run("UPDATE zk_identity71 SET revision=?,stage='pending',submitted_at=UTC_TIMESTAMP(),reviewed_at=NULL,feedback=NULL WHERE user_id=?",[$rev,$uid]);
        audit('identity.submitted','user',$uid);
    });
    flash('Your documents are awaiting review.');go('kyc');
}
function withdraw71():never {
    $uid=(int)user()['id'];
    tx(function()use($uid){
        lock71($uid);$r=identity71($uid,true);version71($r);
        if(!in_array($r['stage'],['pending','approved'],true))fail(409,'There is no active review or approval.');
        reset71($uid);
    });
    flash('Your account is now at Level 0.');go('kyc');
}
function reviewTarget71():int {
    $owner=permit('access');$uid=id();
    if((int)$owner['id']===$uid)fail(403,'Another site owner must review your identity.');
    return $uid;
}
function reviews71():never {
    $owner=permit('access');header('Cache-Control: private, no-store');
    $stage=enum(queryText('stage',12)?:'pending',['pending','approved']);
    $list=all("SELECT u.id,u.display_name,u.role,k.submitted_at FROM zk_identity71 k JOIN users u ON u.id=k.user_id WHERE k.stage=? AND u.id<>? AND u.status='active' AND u.email_verified_at IS NOT NULL ORDER BY k.submitted_at,u.id LIMIT 21 OFFSET ".offset(),[$stage,$owner['id']]);
    render('Identity reviews',title('Identity reviews','Only another owner can process your own submission.').linkTo('kyc-reviews','Pending',[],'secondary').' '.linkTo('kyc-reviews','Approved',['stage'=>'approved'],'secondary')
        .rows('kyc-reviews',['stage'=>$stage],$list,fn($r)=>box('<h3>'.e($r['display_name']).'</h3>'.e($r['role'].' · '.$r['submitted_at'].' UTC').' '.linkTo('kyc-review','Review account',['id'=>$r['id']],'secondary'))));
}
function review71():never {
    $uid=reviewTarget71();header('Cache-Control: private, no-store');
    $r=findOrFail(one("SELECT k.*,u.display_name,u.country,u.email FROM zk_identity71 k JOIN users u ON u.id=k.user_id WHERE u.id=? AND u.status='active' AND u.email_verified_at IS NOT NULL AND k.stage IN ('pending','approved')",[$uid]));
    audit('identity.open','user',$uid);
    $rev=hidden('revision',$r['revision']);$p=['id'=>$uid];
    $h=title('Review identity', $r['display_name'].' · '.$r['country']).badge71($uid,'',$r['stage']);
    if($r['stage']==='pending'){
        [$phone,$address]=contact71($uid,$r);
        $h.=box(text($r['email']."\n".$phone."\n".$address).'<p>Check the ID against the name and selfie. Confirm the address matches recent evidence. Close each image after review.</p>');
        $checks='';
        foreach(FILES71 as $kind=>$label){
            $h.='<form target="_blank" rel="noopener" method="post" action="'.e(url('kyc-file',$p)).'">'.hidden('_csrf',csrf()).$rev.hidden('kind',$kind).button('Open '.$label).'</form>';
            $checks.='<label class="check"><input type="checkbox" name="'.$kind.'" value="yes" required>Checked '.$label.'</label>';
        }
        $h.=box(form('kyc-decide',$rev.hidden('action','approve').$checks,'Approve Level 1',$p));
    }
    $h.=box(form('kyc-decide',$rev.hidden('action','changes').selectField('reason','Reason for a new review',REASONS71),$r['stage']==='pending'?'Request corrections':'Revoke verification',$p));
    render('Review identity',$h.linkTo('kyc-reviews','Back to reviews'));
}
function evidence71(int $uid,string $kind,int $rev):string {
    $row=findOrFail(one("SELECT d.payload FROM zk_evidence71 d JOIN zk_identity71 k ON k.user_id=d.user_id JOIN users u ON u.id=k.user_id WHERE d.user_id=? AND d.kind=? AND k.stage='pending' AND k.revision=? AND u.status='active' AND u.email_verified_at IS NOT NULL",[$uid,$kind,$rev]));
    return unseal($row['payload'],"review71/$uid/$rev/$kind");
}
function file71():never {
    $uid=reviewTarget71();$kind=enum(input('kind',16),array_keys(FILES71));
    $image=evidence71($uid,$kind,(int)input('revision',12));
    audit('identity.view.'.$kind,'user',$uid);
    header('Cache-Control: private, no-store');header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: sandbox; default-src 'none'; frame-ancestors 'none'");
    header('Content-Type: image/jpeg');echo $image;exit;
}
function decide71():never {
    $uid=reviewTarget71();$approve=enum(input('action',12),['approve','changes'])==='approve';
    tx(function()use($uid,$approve){
        lock71($uid);$r=identity71($uid,true);version71($r);
        if($r['stage']!=='pending'&&($approve||$r['stage']!=='approved'))fail(409,'This review has already closed.');
        $reason=null;
        if($approve){
            foreach(FILES71 as $kind=>$label){
                if(input($kind,3)!=='yes')fail(422,'Check all three documents before approval.');
                evidence71($uid,$kind,(int)$r['revision']);
            }
        }else $reason=REASONS71[enum(input('reason',12),array_keys(REASONS71))];
        $stage=$approve?'approved':'changes';
        run('UPDATE zk_identity71 SET stage=?,feedback=?,reviewed_at=UTC_TIMESTAMP(),revision=revision+1 WHERE user_id=?',[$stage,$reason,$uid]);
        run('DELETE FROM zk_evidence71 WHERE user_id=?',[$uid]);
        audit('identity.'.$stage,'user',$uid);
        notify($uid,$approve?'Your Level 1 identity review was approved. Your badge now reads Verified.':'Your identity is Unverified. Open Identity verification to see the next step.');
    });
    flash('Review saved. The member has been notified.');go('kyc-reviews');
}

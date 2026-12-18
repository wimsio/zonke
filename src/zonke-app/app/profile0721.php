<?php
declare(strict_types=1);
namespace Zonke;

function profileText721(string $key,int $max,bool $required=false):string {
    $s=input($key,4*$max,$required);
    if(preg_match_all('/./us',$s)>$max)fail(422,'Please shorten '.str_replace('_',' ',$key).' to '.$max.' characters.');
    return $s;
}
function profileSkills721(int $uid):array {
    return array_map('intval',array_column(all('SELECT us.skill_id FROM user_skills us JOIN skills s ON s.id=us.skill_id WHERE us.user_id=? AND s.active=1 ORDER BY us.skill_id',[$uid]),'skill_id'));
}
function skillOptions721(int $uid):array {
    // Include existing selections even if the main skill catalogue grows past its display limit.
    return skills()+array_column(all('SELECT s.id,s.name FROM skills s JOIN user_skills us ON us.skill_id=s.id WHERE us.user_id=? AND s.active=1',[$uid]),'name','id');
}
function editProfile721(array $u,string $error):string {
    $uid=(int)$u['id'];$talent=$u['role']==='freelancer';
    $value=static function(string $k,mixed $v)use($error):string {
        return $error!==''&&is_string($_POST[$k]??null)?$_POST[$k]:(string)$v;
    };
    $h=title('Profile settings','Account #'.$uid.' · '.ucfirst($u['role'])).'<script defer src="assets/profile0721.js"></script>';
    if($error!=='')$h.=box('<div data-profile-error role="alert"><strong>Changes were not saved.</strong>'.text($error).'</div>');
    $h.=box(badge71($uid).' '.linkTo('kyc','Identity verification',[],'secondary').' '.
        ($talent?linkTo('talent','View public profile #'.$uid,['id'=>$uid,'v'=>time()],'secondary').' '.linkTo('notifications','Job alerts',[],'secondary'):'').profilePhoto71($u));
    $fields='<p>Changing your display name or country requires a new identity review if you are Verified.</p>'.
        field('display_name','Display name',$value('display_name',$u['display_name'])).
        field('headline','Headline',$value('headline',$u['headline']),'text',false).
        field('country','Country',$value('country',$u['country']),'text',false).
        area('bio','About you',$value('bio',$u['bio']??''),false);
    if($talent){
        $p=one('SELECT hourly_minor,availability,experience_years FROM market_profiles WHERE user_id=?',[$uid]);
        $fields.='<h2>Professional details</h2>'.
            field('hourly','Hourly rate in USD (optional)',$value('hourly',amountText($p['hourly_minor']??null)),'text',false).
            selectField('availability','Availability',availabilityOptions(),$value('availability',$p['availability']??'available')).
            field('years','Years of experience (optional)',$value('years',$p['experience_years']??''),'number',false);
        $fields.=categoryInputs73($uid,$error!=='');
        $selected=profileSkills721($uid);
        if($error!==''&&isset($_POST['complete721'])&&is_array($_POST['skill_ids']??[]))$selected=$_POST['skill_ids']??[];
        $fields.='<details><summary>Skills · select up to 50</summary><div class="check-grid">';
        foreach(skillOptions721($uid) as $id=>$label){
            $fields.='<label class="check"><input type="checkbox" name="skill_ids[]" value="'.(int)$id.'"'.(in_array($id,$selected)?' checked':'').'>'.e($label).'</label>';
        }
        $fields.='</div></details>'.hidden('complete721',1);
    }
    $h.=box(form('profile',hidden('editor721',1).hidden('account74',$uid).$fields,'Save profile',[],false,'profile721'));
    return $h;
}

function professional721():array {
    $hourly=input('hourly',20,false);
    if($hourly!==''&&!preg_match('/^(0|[1-9][0-9]{0,8})([.,][0-9]{1,2})?$/D',$hourly))
        fail(422,'Enter the hourly rate as a number such as 25.50, or leave it blank.');
    $rate=optionalAmount(str_replace(',','.',$hourly));
    $av=enum(input('availability',20),array_keys(availabilityOptions()));
    $raw=input('years',3,false);
    if($raw!==''&&(!preg_match('/^[0-9]+$/D',$raw)||(int)$raw>80))fail(422,'Years of experience must be a whole number from 0 to 80.');
    return [$rate,$av,$raw===''?null:(int)$raw];
}
function saveProfessional721(int $uid,array $details):void {
    run('INSERT INTO market_profiles(user_id,hourly_minor,availability,experience_years) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE hourly_minor=VALUES(hourly_minor),availability=VALUES(availability),experience_years=VALUES(experience_years)',[$uid,...$details]);
}
function saveEditor721(array $u):void {
    $uid=(int)$u['id'];
    $details=null;$ids=[];
    if($u['role']==='freelancer'&&isset($_POST['editor721'])){
        if(($_POST['complete721']??'')!=='1')fail(422,'The form arrived incomplete. Reload the editor before saving.');
        $details=professional721();
        $raw=$_POST['skill_ids']??[];
        if(!is_array($raw)||count($raw)>50)fail(422,'Select up to 50 skills.');
        $ids=array_values(array_unique(array_map(fn($v)=>integer($v),$raw)));
        sort($ids,SORT_NUMERIC);
    }
    $name=profileText721('display_name',120,true);
    $country=profileText721('country',100);
    $headline=profileText721('headline',160);
    $bio=profileText721('bio',5000);
    tx(function()use($uid,$u,$name,$country,$headline,$bio,$details,$ids){
        $old=lock71($uid);
        if($name!==$old['display_name']||$country!==($old['country']??'')){
            $r=identity71($uid,true);
            if($r['stage']==='pending')fail(409,'Withdraw the pending identity review before changing your name or country.');
            if(isset($r['user_id']))reset71($uid);
        }
        run('UPDATE users SET display_name=?,headline=?,bio=?,country=? WHERE id=?',[$name,$headline,$bio,$country,$uid]);
        if($details!==null){
            saveProfessional721($uid,$details);
            saveCategories73($uid);
            $options=skillOptions721($uid);
            $prior=profileSkills721($uid);
            foreach(array_diff($prior,$ids) as $id)run('DELETE FROM user_skills WHERE user_id=? AND skill_id=?',[$uid,$id]);
            foreach(array_diff($ids,$prior) as $id){
                if(!isset($options[$id]))fail(422,'A selected skill is no longer available. Please check your choices.');
                run('INSERT INTO user_skills(user_id,skill_id) VALUES (?,?)',[$uid,$id]);
            }
        }
        $row=$u['role']==='freelancer'
            ?one(talentSelect().' WHERE '.talentCondition().' AND u.id=?',[$uid])
            :one('SELECT display_name,headline,bio,country FROM users WHERE id=?',[$uid]);
        $ok=$row && [$row['display_name'],$row['headline'],$row['bio'],$row['country']]===[$name,$headline,$bio,$country];
        if($ok&&$details!==null){
            $number=static fn($v)=>$v===null?null:(int)$v;
            $ok=[$number($row['hourly_minor']),$row['availability'],$number($row['experience_years'])]===$details && profileSkills721($uid)===$ids;
        }
        if(!$ok)fail(409,'The saved values could not be confirmed. Please reload your profile and try again.');
    });
}

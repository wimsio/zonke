<?php
declare(strict_types=1);
namespace Zonke;

// The taxonomy has one level of children. A disabled parent hides every child.
function activeCategory73():string {
    return "c73.active=1 AND (c73.parent_id IS NULL OR (p73.active=1 AND p73.parent_id IS NULL))";
}
function categoryTree73():string {
    return 'categories c73 LEFT JOIN categories p73 ON p73.id=c73.parent_id';
}
function categoryRows73(?int $uid=null):array {
    $join=$uid===null?'':' JOIN zk_talent_categories73 t73 ON t73.category_id=c73.id AND t73.user_id=?';
    return all('SELECT c73.id,c73.name,c73.parent_id,p73.name AS parent_name FROM '.categoryTree73().$join.
        ' WHERE '.activeCategory73().' ORDER BY COALESCE(p73.name,c73.name),COALESCE(c73.parent_id,c73.id),c73.parent_id IS NOT NULL,c73.name,c73.id',
        $uid===null?[]:[$uid]);
}
function categoryLabels73(?int $uid=null):array {
    $labels=[];
    foreach(categoryRows73($uid) as $r)$labels[(int)$r['id']]=($r['parent_id']===null?'':$r['parent_name'].' / ').$r['name'];
    return $labels;
}
function categoryInputs73(int $uid,bool $retry):string {
    $selected=array_keys(categoryLabels73($uid));
    if($retry&&isset($_POST['category_form73'])&&is_array($_POST['categories73']??[])){
        $selected=array_filter($_POST['categories73']??[],'is_string');
    }
    $chosen=array_fill_keys($selected,true);
    $groups=[];
    foreach(categoryRows73() as $r){
        $id=(int)$r['id'];$parent=(int)($r['parent_id']??$id);
        $groups[$parent][$id]=$r['name'];
    }
    $html='<fieldset><legend>Work categories</legend><p>Choose where clients should find you. A subcategory also lists you under its parent. Choosing only a parent does not select every subcategory.</p>';
    if(!one('SELECT user_id FROM zk_identity71 WHERE user_id=?',[$uid])){
        $html.='<p>Save your profile first, then complete '.linkTo('kyc','Level 0 contact details').' to appear in talent search.</p>';
    }
    if(!$groups)return $html.'<p>No active categories are available yet.</p></fieldset>';
    $check=static fn(int $id,string $label)=>'<label class="check"><input type="checkbox" name="categories73[]" value="'.$id.'"'.(isset($chosen[$id])?' checked':'').'>'.e($label).'</label>';
    $flat='';
    foreach($groups as $parent=>$entries){
        $name=$entries[$parent];unset($entries[$parent]);
        if(!$entries){$flat.=$check($parent,$name);continue;}
        $count=count(array_intersect_key($entries,$chosen))+(int)isset($chosen[$parent]);
        $html.='<details'.($count?' open':'').'><summary>'.e($name).'</summary>'.
            $check($parent,$name.' (general)').'<div class="check-grid">';
        foreach($entries as $id=>$label)$html.=$check($id,$label);
        $html.='</div></details>';
    }
    if($flat!=='')$html.='<div class="check-grid">'.$flat.'</div>';
    return $html.hidden('category_form73','1').'</fieldset>';
}
function saveCategories73(int $uid):void {
    // Older open tabs have no category controls. Preserve their existing assignments.
    if(($_POST['category_form73']??'')!=='1')return;
    $raw=$_POST['categories73']??[];
    if(!is_array($raw))fail(422,'Please select categories from the list.');
    $wanted=[];
    foreach($raw as $v)$wanted[integer($v)]=true;
    $active=categoryLabels73();
    if(array_diff_key($wanted,$active))fail(422,'A selected category is no longer available. Check your selections and save again.');
    $prior=categoryLabels73($uid);
    foreach(array_diff_key($prior,$wanted) as $id=>$_)
        run('DELETE FROM zk_talent_categories73 WHERE user_id=? AND category_id=?',[$uid,$id]);
    foreach(array_diff_key($wanted,$prior) as $id=>$_)
        run('INSERT INTO zk_talent_categories73(user_id,category_id) VALUES(?,?)',[$uid,$id]);
    $saved=categoryLabels73($uid);
    if(array_diff_key($wanted,$saved)||array_diff_key($saved,$wanted))
        fail(409,'Your category choices could not be confirmed. Reload your profile and try again.');
}
function talentCategoryFilter73(int $id,array &$params):string {
    if(!$id)return '';
    array_push($params,$id,$id,$id,$id);
    $condition=activeCategory73().' AND (c73.id=? OR c73.parent_id=?)';
    $tree=categoryTree73();
    return " AND (EXISTS(SELECT 1 FROM $tree JOIN zk_talent_categories73 t73 ON t73.category_id=c73.id
        WHERE t73.user_id=u.id AND $condition)
        OR EXISTS(SELECT 1 FROM $tree JOIN jobs j73 ON j73.category_id=c73.id JOIN projects w73 ON w73.job_id=j73.id
        WHERE w73.freelancer_id=u.id AND w73.status='completed' AND w73.payment_mode='sandbox' AND $condition))";
}
function categoryKeyword73():string {
    return "EXISTS(SELECT 1 FROM ".categoryTree73()." JOIN zk_talent_categories73 t73 ON t73.category_id=c73.id
        WHERE t73.user_id=u.id AND ".activeCategory73()." AND (c73.name LIKE ? ESCAPE '=' OR p73.name LIKE ? ESCAPE '='))";
}
function categoryTag73(int $filter):string {
    // The filter is a validated integer. Prefer the selected speciality matching the current search.
    $tree=categoryTree73();$active=activeCategory73();
    $match=$filter>0?" AND (c73.id=$filter OR c73.parent_id=$filter)":'';
    return "COALESCE((SELECT c73.name FROM $tree JOIN zk_talent_categories73 t73 ON t73.category_id=c73.id
        WHERE t73.user_id=u.id AND $active $match ORDER BY c73.parent_id IS NULL,c73.name,c73.id LIMIT 1),
        (SELECT c73.name FROM $tree JOIN jobs j73 ON j73.category_id=c73.id JOIN projects w73 ON w73.job_id=j73.id
        WHERE w73.freelancer_id=u.id AND w73.status='completed' AND w73.payment_mode='sandbox' AND $active $match ORDER BY w73.id DESC LIMIT 1))";
}
function publicCategories73(int $uid):string {
    $links='';
    foreach(categoryLabels73($uid) as $id=>$label)$links.=linkTo('talents',$label,['category'=>$id],'secondary');
    return $links===''?'':'<h2>Work categories</h2><div class="actions">'.$links.'</div>';
}

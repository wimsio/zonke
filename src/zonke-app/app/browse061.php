<?php
declare(strict_types=1);
namespace Zonke;
require_once __DIR__.'/categories073.php';

function browseLabel(string $en,string $fr): string {
    return studioLang()==='fr'?$fr:$en;
}

function browseCard(string $route,int $id,string $image,string $title,string $body,string $price,array $tags,string $trust): string {
    $zoom=browseLabel('Enlarge image','Agrandir');
    $media='<button class="zb-image" type="button" aria-label="'.e($zoom.' · '.$title).'">'.$image.'</button>';
    $media='<!--clip-'.$route.'-'.$id.'-->'.$media.'<!--endclip-->';
    $tags=array_unique(array_filter($tags));
    $html='<div class="zb-top">'.$media.'<div class="zb-text"><h3>'.linkTo($route,$title,['id'=>$id]).'</h3>'.$trust
        .'<strong>'.e($price).'</strong><p class="zb-summary">'.e($body).'</p>'
        .'<button type="button" hidden class="zb-more" aria-expanded="false">'.browseLabel('…more','…suite').'</button></div></div>'
        .'<div class="zb-tags">'.implode('',array_map(fn($v)=>badge($v),array_slice($tags,0,4))).'</div>';
    return box($html,'zb-card');
}

function jobCard(array $j): string {
    return browseCard('job',(int)$j['id'],demoJobCover($j),$j['title'],$j['description'],
        money($j['budget_minor'],$j['currency']),[$j['category']??$j['status']??'',workModes()[$j['work_mode']??'flexible']??'Flexible',
        experienceLevels()[$j['experience']??'']??''],badge71((int)$j['buyer_id'],browseLabel('Buyer · ','Client · '),$j['trust_stage']??null));
}

function talentCard(array $t): string {
    $name=$t['display_name'].(!empty($t['country'])?' – '.$t['country']:'');
    $price=$t['hourly_minor']===null?'Rate negotiable':money($t['hourly_minor']).'/hr';
    if(!empty($t['review_count']))$price.=' · ★ '.number_format((float)$t['avg_rating'],1).' ('.(int)$t['review_count'].')';
    $tags=[$t['category_name']??'',availabilityOptions()[$t['availability']]??'Available',...explode(' · ',$t['skills_text']??'')];
    return browseCard('talent',(int)$t['id'],talentAvatar($t),$name,implode(' · ',array_filter([$t['headline']??'',$t['bio']??''])),$price,$tags,badge71((int)$t['id'],'',$t['trust_stage']??null).'<small> #'.(int)$t['id'].(!empty($t['sample_profile'])?' · Sample':'').'</small>');
}

function browseData(bool $talent,int $cat,string $q,int $page): array {
    $args=[];
    if($talent){
        $sql=talentSelect($cat).' WHERE '.searchable71();
        $sql.=talentCategoryFilter73($cat,$args);
        $fields=['u.display_name','u.headline','u.bio','u.country'];
        $skills='user_skills x JOIN skills sk ON sk.id=x.skill_id WHERE x.user_id=u.id';
        $order='u.id DESC';
    }else{
        $sql='SELECT j.id,j.buyer_id,COALESCE((SELECT k.stage FROM zk_identity71 k WHERE k.user_id=u.id), \'basic\') AS trust_stage,j.title,j.description,j.budget_minor,j.currency,c.name category,d.work_mode,d.experience
            FROM jobs j JOIN categories c ON c.id=j.category_id JOIN users u ON u.id=j.buyer_id
            LEFT JOIN market_job_details d ON d.job_id=j.id WHERE '.publicJobCondition();
        if($cat){$sql.=' AND (c.id=? OR c.parent_id=?)';$args=[$cat,$cat];}
        $fields=['j.title','j.description','c.name'];
        $skills='job_skills x JOIN skills sk ON sk.id=x.skill_id WHERE x.job_id=j.id';
        $order='j.id DESC';
    }
    if($talent&&preg_match('/^#([1-9][0-9]{0,17})$/D',$q,$exact)){
        $sql.=' AND u.id=?';$args[]=$exact[1];
    }elseif($q!==''){
        $parts=array_map(fn($field)=>"$field LIKE ? ESCAPE '='",$fields);
        $parts[]="EXISTS (SELECT 1 FROM $skills AND sk.active=1 AND sk.name LIKE ? ESCAPE '=')";
        if($talent)$parts[]=categoryKeyword73();
        $sql.=' AND ('.implode(' OR ',$parts).')';
        array_push($args,...array_fill(0,count($parts)+($talent?1:0),likePattern($q)));
    }
    return all($sql." ORDER BY $order LIMIT 11 OFFSET ".(($page-1)*10),$args);
}

function browseResults(array $params,int $n): string {
    $talent=$params['kind']==='talent';
    $rows=browseData($talent,$params['category'],$params['q'],$n);
    $heading=$talent?browseLabel('Latest talent','Derniers talents'):browseLabel('Latest jobs','Dernières missions');
    $s='<h1 tabindex="-1">'.e($heading).'</h1><div class="zb-grid">';
    foreach(array_slice($rows,0,10) as $r)$s.=$talent?talentCard($r):jobCard($r);
    if(!$rows)$s.=emptyState(browseLabel('No matches. Try another search or category.','Aucun résultat. Modifiez la recherche ou la catégorie.'));
    $s.='</div><nav class="pager" aria-label="Pagination">';
    if($n>1)$s.=linkTo('home',browseLabel('Previous','Précédent'),['page'=>$n-1,'category'=>$params['category']?:'']+$params,'secondary');
    $s.='<span>Page '.$n.'</span>';
    if(count($rows)>10&&$n<1000)$s.=linkTo('home',browseLabel('Next','Suivant'),['page'=>$n+1,'category'=>$params['category']?:'']+$params,'secondary');
    return $s.'</nav>';
}

function browseCategories(array $params): string {
    $cats=all('SELECT id,name,parent_id FROM categories WHERE active=1 ORDER BY name');
    $groups=[];
    foreach($cats as $row)$groups[(int)$row['parent_id']][(int)$row['id']]=$row['name'];
    $item=function(int $id,string $label)use($params):string{
        $url=url('home',['category'=>$id?:'']+$params);
        return '<a href="'.e($url).'" data-cat="'.$id.'"'.($params['category']===$id?' aria-current="true"':'').'>'.e($label).'</a>';
    };
    $s='<details open class="zb-cats"><summary>'.browseLabel('Categories','Catégories').'</summary>'.$item(0,browseLabel('All categories','Toutes les catégories'));
    foreach($groups[0]??[] as $id=>$name){
        $kids=$groups[$id]??[];
        if(!$kids){$s.=$item($id,$name);continue;}
        $s.='<details'.(isset($kids[$params['category']])?' open':'').'><summary>'.e($name).'</summary>'.$item($id,browseLabel('All','Tout').' · '.$name);
        foreach($kids as $key=>$value)$s.=$item($key,$value);
        $s.='</details>';
    }
    return $s.'</details>';
}

function home(): never {
    $lang=studioLang();
    $kind=queryText('kind',10)==='talent'?'talent':'work';
    $q=queryText('q',480);
    $category=optionalId('category');
    $params=compact('kind','q','category','lang');
    $results=browseResults($params,page());
    if(($_SERVER['HTTP_X_ZONKE_RESULTS']??'')==='1'){
        header('Cache-Control: private, no-store');
        header('X-Zonke-Results: 1');
        echo videos62($results);exit;
    }
    $placeholder=browseLabel('Search job or talent','Rechercher une mission ou un talent');
    $form='<form class="zb-search" role="search" method="get">'.hidden('r','home').hidden('lang',$lang).hidden('category',$category?:'');
    foreach(['work'=>browseLabel('Work','Missions'),'talent'=>'Talent'] as $value=>$label)
        $form.='<label><input type="radio" name="kind" value="'.$value.'"'.($kind===$value?' checked':'').'>'.$label.'</label>';
    $form.='<input type="search" name="q" maxlength="120" value="'.e($q).'" placeholder="'.$placeholder.'" aria-label="'.$placeholder.'"><noscript>'.button(browseLabel('Search','Rechercher')).'</noscript></form>';
    $html='<div class="zb-layout">'.browseCategories($params).'<div>'.$form.'<div id="zb-results" aria-live="polite">'.$results.'</div></div></div>';
    $d=studioLive();$t=$d['text'][$lang];
    $d['sections']=array_diff($d['sections'],['hero','jobs','categories']);
    $html.=studioHomeMarkup($d,$lang,[],[]);
    render(browseLabel('Home','Accueil'),$html,false,['bilingual'=>true,'locale'=>$lang,'seo_title'=>$t['seo_title'],'description'=>$t['seo_description']?:$t['subtitle'],'studio'=>$d]);
}

<?php
declare(strict_types=1);
namespace Zonke;
function linkTo(string $r,string $label,array $p=[],string $class=''): string { return '<a class="'.e($class).'" href="'.e(url($r,$p)).'">'.e($label).'</a>'; }
function button(string $label,string $class='primary'): string { return '<button class="'.e($class).'" type="submit">'.e($label).'</button>'; }
function field(string $name,string $label,string $value='',string $type='text',bool $required=true): string { return '<label>'.e($label).'<input name="'.e($name).'" type="'.e($type).'" value="'.e($value).'"'.($required?' required':'').' autocomplete="'.($type==='password'?'off':($type==='email'?'email':'off')).'"></label>'; }
function area(string $name,string $label,string $value='',bool $required=true): string { return '<label>'.e($label).'<textarea name="'.e($name).'" rows="5"'.($required?' required':'').'>'.e($value).'</textarea></label>'; }
function selectField(string $name,string $label,array $options,string $selected=''): string { $s='<label>'.e($label).'<select'.(array_key_exists('', $options)?'':' required').' name="'.e($name).'">'; foreach($options as $v=>$t) $s.='<option value="'.e($v).'"'.((string)$v===$selected?' selected':'').'>'.e($t).'</option>'; return $s.'</select></label>'; }
function hidden(string $name,mixed $value): string { return '<input type="hidden" name="'.e($name).'" value="'.e($value).'">'; }
function form(string $r,string $content,string $label,array $params=[],bool $upload=false,string $class=''): string { return '<form class="'.e($class).'" method="post" action="'.e(url($r,$params)).'"'.($upload?' enctype="multipart/form-data"':'').'>'.hidden('_csrf',csrf()).$content.button($label).'</form>'; }
function action(string $r,string $label,int $id): string { return form($r,'',$label,['id'=>$id],false,'inline'); }
function badge(string $s): string { return '<span class="badge">'.e(str_replace('_',' ',$s)).'</span>'; }
function title(string $t,string $sub=''): string { return '<header class="page-title"><h1>'.e($t).'</h1>'.($sub!==''?'<p>'.e($sub).'</p>':'').'</header>'; }
function box(string $body,string $class=''): string { return '<section class="card '.e($class).'">'.$body.'</section>'; }
function text(string $s): string { return '<p class="prose">'.nl2br(e($s)).'</p>'; }
function emptyState(string $s='Nothing here yet.'): string { return '<div class="empty">'.e($s).'</div>'; }
function pager(string $r,array $p,array $rows): string { $n=page(); $s='<nav class="pager" aria-label="Pagination">'; if($n>1) $s.=linkTo($r,'Previous',['page'=>$n-1]+$p,'secondary'); if(count($rows)>20&&$n<1000) $s.=linkTo($r,'Next',['page'=>$n+1]+$p,'secondary'); return $s.'</nav>'; }
function rows(string $r,array $p,array $items,callable $render): string { $s=''; foreach(array_slice($items,0,20) as $row) $s.=$render($row); return ($s?:emptyState()).pager($r,$p,$items); }
function siteSettings(): array { static $s; return $s??=array_column(all('SELECT setting_key,setting_value FROM site_settings WHERE LEFT(setting_key,10)<>? AND setting_key<>?',[STUDIO_PREFIX,'mail_transport_v067']),'setting_value','setting_key'); }
// SEO for public pages only. Never put authenticated/private workspace data into social previews.
function metaSummary(string $value,string $fallback='Discover freelance work and hire professional talent on Zonke.'): string {
    $value=trim((string)preg_replace('/[\p{C}\s]+/u',' ',strip_tags($value)));
    if($value==='')$value=$fallback;
    if(preg_match('/^(.{1,157})(?=.)/us',$value,$m)&&preg_match('/^.{161}/us',$value)){
        $short=preg_replace('/\s+\S*$/u','',$m[1]);$value=($short&&strlen($short)>60?$short:$m[1]).'...';
    }
    return $value;
}
function publicSiteUrl(string $base,string $route,array $params=[]): string {
    $base=rtrim($base,'/').'/';
    return $route==='home'?($params?$base.'?'.http_build_query($params,'','&',PHP_QUERY_RFC3986):$base):$base.'?'.http_build_query(['r'=>$route]+$params,'','&',PHP_QUERY_RFC3986);
}
function seoMetadata(string $base,string $route,array $query,string $pageTitle,string $brand,bool $signedIn,array $extra=[]): array {
    $site=metaSummary($brand,'Zonke');
    $title=$pageTitle.' | '.$site;
    $desc='Find freelance work and hire professional talent in software, AI, blockchain, design, marketing and more on '.$site.'.';
    $index=false;$params=[];$canonical=null;
    if(!$signedIn){
        switch($route){
            case 'home': $index=true;$title=$site.(($extra['locale']??'')==='fr'?' | Trouver des missions et recruter':' | Find freelance work and hire talent');$desc=(string)($extra['description']??$desc);break;
            case 'jobs':case 'talents':
                $title=($route==='jobs'?'Find freelance jobs':'Hire freelance talent').' | '.$site;
                $desc=$route==='jobs'?'Explore open freelance projects, remote work and fixed-price opportunities. Search by skills, category, budget and experience.':'Find available professional freelancers by skill, experience, location, rate and rating. Browse public profiles on '.$site.'.';
                $index=true;
                foreach($query as $k=>$v){
                    if($k==='r'||(is_string($k)&&str_starts_with($k,'utm_'))||in_array($k,['gclid','fbclid'],true))continue;
                    if($v!==''&&$v!==null&&!(($k==='page'&&$v==='1')||($k==='sort'&&$v==='newest'))){$index=false;break;}
                }
                break;
            case 'job':case 'talent':
                if(!empty($extra['public'])&&isset($extra['id'])&&is_int($extra['id'])&&$extra['id']>0){
                    $index=true;$params=['id'=>$extra['id']];$desc=(string)($extra['description']??$desc);
                }break;
            case 'blog':case 'faq':
                $index=empty($extra['empty']);$desc=(string)($extra['description']??$desc);break;
            case 'article':case 'page':
                if(!empty($extra['public'])&&isset($extra['slug'])&&is_string($extra['slug'])&&preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$extra['slug'])){
                    $index=true;$params=['slug'=>$extra['slug']];$desc=(string)($extra['description']??$desc);
                }break;
        }
        if($index){if(!empty($extra['seo_title']))$title=(string)$extra['seo_title'].' | '.$site;if(!empty($extra['bilingual'])&&($extra['locale']??'')==='fr')$params['lang']='fr';$canonical=publicSiteUrl($base,$route,$params);}
    }
    // Private pages have only a generic description, no social preview or canonical URL.
    return ['alternates'=>$index&&!empty($extra['bilingual'])?['en'=>publicSiteUrl($base,$route,array_diff_key($params,['lang'=>true])),'fr'=>publicSiteUrl($base,$route,array_diff_key($params,['lang'=>true])+['lang'=>'fr'])]:[],'title'=>$title,'description'=>metaSummary($desc),'canonical'=>$canonical,'index'=>$index,'robots'=>$index?'index,follow':(in_array($route,['jobs','talents'],true)&&!$signedIn?'noindex,follow':'noindex,nofollow'),'image'=>rtrim($base,'/').'/assets/branding/social-zonke.jpg'];
}
function seoHead(array $seo,string $brand): string {
    $h='<title>'.e($seo['title']).'</title><meta name="description" content="'.e($seo['description']).'"><meta name="robots" content="'.e($seo['robots']).'">';
    if($seo['index']&&$seo['canonical']!==null){
        foreach($seo['alternates']??[]as $lang=>$href)$h.='<link rel="alternate" hreflang="'.e($lang).'" href="'.e($href).'">';
        $h.='<link rel="canonical" href="'.e($seo['canonical']).'"><meta property="og:type" content="website"><meta property="og:site_name" content="'.e($brand).'"><meta property="og:title" content="'.e($seo['title']).'"><meta property="og:description" content="'.e($seo['description']).'"><meta property="og:url" content="'.e($seo['canonical']).'"><meta property="og:image" content="'.e($seo['image']).'"><meta property="og:image:width" content="'.e($seo['image_width']??1200).'"><meta property="og:image:height" content="'.e($seo['image_height']??630).'"><meta property="og:image:alt" content="Zonke logo"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="'.e($seo['title']).'"><meta name="twitter:description" content="'.e($seo['description']).'"><meta name="twitter:image" content="'.e($seo['image']).'">';
    }
    return $h;
}
function brandLogo(string $brand,string $class='brand',array $studio=[]): string {
    $classes='brand-logo';$imgs='';foreach(array_diff_key(studioThemes(),['blue'=>1]) as $theme=>$label){$id=$studio['logos'][$theme]??'';if(str_starts_with($id,'bundled:')&&in_array(substr($id,8),studioBundledLogos(),true)){$classes.=' has-logo-'.$theme;$imgs.='<img class="theme-brand-image theme-brand-'.e($theme).'" src="assets/branding/zonke-'.e(substr($id,8)).'.webp" alt="" decoding="async">';}elseif($id!==''&&studioAsset($studio,$id)){$classes.=' has-logo-'.$theme;$imgs.=studioImage($studio,$id,'theme-brand-image theme-brand-'.$theme,false);}}
    return '<a class="'.e($class).'" href="'.e(url('home')).'" aria-label="'.e($brand).' home"><span class="'.e($classes).'" role="img" aria-label="'.e($brand).' logo">'.$imgs.'</span></a>';
}
function themeControl(string $default='gradient'): string {
    $s='<label class="theme-control" for="theme-picker"><span>Theme</span><select id="theme-picker" aria-label="Colour theme" disabled>';foreach(array_diff_key(studioThemes(),['blue'=>1]) as $id=>$label)$s.='<option value="'.e($id).'"'.($id===$default?' selected':'').'>'.e($label).'</option>';return $s.'</select></label>';
}
function render(string $pageTitle,string $content,bool $guest=false,array $extraSeo=[]): never {
    $u=$guest?null:current();$studio=$extraSeo['studio']??studioLive();$brand=$studio['brand'];$theme=array_key_exists($studio['theme'],studioThemes())?$studio['theme']:'gradient';$lang=($extraSeo['locale']??'')==='fr'?'fr':'en';$tr=fn($en,$fr)=>studioLabel($en,$fr,$lang);
    if($theme==='blue')$theme='gradient';
    $route=is_string($_GET['r']??null)?$_GET['r']:'home';
    if(function_exists(__NAMESPACE__.'\\inside711') && inside711($route,$u)){
        workspace70($u['role']==='admin',decorate62($content,$route,$u),$pageTitle,$lang);
    }
    $flash=$_SESSION['flash']??'';unset($_SESSION['flash']);
    if($u&&($_GET["r"]??"")==="home"&&($_GET["signout"]??"")==="retry")$flash="Your sign-out form expired. You are still signed in. Select Sign out again on this page.";
    $nav=linkTo('home',$tr('Home','Accueil'),['lang'=>$lang]).linkTo('jobs',$tr('Find work','Trouver des missions')).linkTo('talents',$tr('Find talent','Recruter')).studioLink('page',$tr('How it works','Fonctionnement'),['slug'=>'how-it-works'],'',$lang).studioLink('blog','Blog',[],'',$lang).studioLink('faq','FAQ',[],'',$lang);
    if($u&&!$u['email_verified_at']){$nav.=linkTo('verify','Verify email').form('logout','','Sign out',[],false,'inline');}
    elseif($u){
        $nav.=linkTo('dashboard','Workspace').alertLink62($u).linkTo('security','Security');
        if($u['role']!=='admin'||canAdmin($u,'wallet-admin'))$nav.=linkTo('wallet','Wallet test');
        if($u['role']!=='admin')$nav.=linkTo('messages','Messages'.(($unread=inboxUnread($u))?' ('.min($unread,99).($unread>99?'+':'').')':'')).linkTo('invitations','Invitations');
        if($u['role']==='admin')$nav.=linkTo('admin','Admin');
        $nav.=form('logout','','Sign out',[],false,'inline');
    }else{$nav.=linkTo('login',$tr('Sign in','Connexion')).(registrationOpen()?linkTo('register',$tr('Join now','Inscription'),[],'primary'):'');}
    $route=$_GET['r']??'home';if(!is_string($route))$route='';
    $content=decorate62($content,$route,$u);
    $seo=seoMetadata(config()['base_url'],$route,$_GET,$pageTitle,$brand,$u!==null||!empty($_SESSION['uid'])||!empty($_SESSION['mfa_pending']),$extraSeo);
    if (in_array($route,['home','jobs','job','talents','talent'],true)) {
        $seo['index']=false;
        $seo['robots']='noindex,nofollow';
    }
    if(!$seo['index'])header('X-Robots-Tag: '.$seo['robots']);
    if($m=studioAsset($studio,$studio['social']??'')){$seo['image']=publicSiteUrl(config()['base_url'],'studio-media',['asset'=>$studio['social']]);$seo['image_width']=$m['width'];$seo['image_height']=$m['height'];}
    $favicon=studioAsset($studio,$studio['favicon']??'')?'<link rel="icon" type="image/webp" href="'.e(studioMediaUrl($studio['favicon'])).'">':'<link rel="icon" type="image/png" sizes="32x32" href="assets/branding/favicon-32.png"><link rel="icon" type="image/png" sizes="128x128" href="assets/branding/favicon.png"><link rel="apple-touch-icon" href="assets/branding/favicon.png">';
    echo '<!doctype html><html lang="'.e($lang).'" data-theme="'.e($theme).'" data-default-theme="'.e($theme).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#131932">'.seoHead($seo,$brand).$favicon.'<script src="assets/theme062.js"></script><link rel="stylesheet" href="assets/ui-v040.css"><link rel="stylesheet" href="assets/zk-cover.css"><link rel="stylesheet" href="assets/browse061.css"><link rel="stylesheet" href="assets/identity071.css"><link rel="stylesheet" href="assets/community062.css"><link rel="stylesheet" href="assets/advertising063.css"><script defer src="assets/advertising063.js"></script><script defer src="assets/community062.js"></script><script defer src="assets/browse062.js"></script><script src="assets/vendor/pace.min.js" defer></script><script src="assets/ui062.js" defer></script></head><body><div class="page-progress" id="page-progress" hidden><div class="page-progress-panel"><div class="page-progress-label"><span>Loading Zonke</span><span id="page-progress-percent" aria-hidden="true">0%</span></div><progress id="page-progress-bar" aria-label="Page loading progress" max="100" value="0"></progress></div></div><a class="skip" href="#main">Skip to content</a><header class="top">'.brandLogo($brand,'brand',$studio).'<div class="top-tools">'.studioLanguageControl($route,$extraSeo).themeControl($theme).'<button class="menu" type="button" aria-expanded="false" aria-controls="navigation">Menu</button></div><nav id="navigation" aria-label="Main navigation">'.$nav.'</nav></header><main id="main" class="wrap">'.($flash?'<div role="status" class="notice">'.e($flash).'</div>':'').$content.'</main><footer><div class="footer-brand">'.brandLogo($brand,'brand',$studio).'<p>'.e($tr('Global talent and work.','Talents et missions du monde entier.')).'</p></div><nav aria-label="Footer navigation">'.studioLink('page',$tr('About','À propos'),['slug'=>'about'],'',$lang).linkTo('jobs',$tr('Find work','Trouver des missions')).linkTo('talents',$tr('Find talent','Recruter')).footer62($lang).studioLink('blog','Blog',[],'',$lang).studioLink('faq','FAQ',[],'',$lang).studioLink('page',$tr('How it works','Fonctionnement'),['slug'=>'how-it-works'],'',$lang).studioFooterPages($studio,$lang).'</nav><small>Native v0.7.4</small></footer></body></html>';exit;
}
function errorPage(int $code,string $message): never {
    http_response_code($code);header('X-Robots-Tag: noindex, nofollow');
    // Recoverable form errors stay inside the workspace. Always retain the simple error fallback.
    if(in_array($code,[409,422],true) && ($_SERVER['REQUEST_METHOD']??'')==='POST'
        && function_exists(__NAMESPACE__.'\\inside711') && is_string($_GET['r']??null)){
        $depth=ob_get_level();
        try{
            $u=current();
            if(inside711($_GET['r'],$u)){
                ob_start();
                $heading=$code===409?'Please check the latest changes':'Please check your entry';
                $links=array_column(array_merge(...array_values(nav70($u))),1,0);
                $back=active711($_GET['r'],$links);
                $action=isset($links[$back])?linkTo($back,$links[$back],[],'secondary'):'';
                workspace70($u['role']==='admin',box(title($heading).text($message).$action),$heading);
            }
        }catch(\Throwable $ignored){
            while(ob_get_level()>$depth)ob_end_clean();
        }
    }
    echo '<!doctype html><html lang="en" data-theme="gradient"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>'.e($code).' | Zonke</title><script src="assets/theme062.js"></script><link rel="stylesheet" href="assets/ui-v040.css"></head><body><main class="wrap"><h1>'.e($code).'</h1>'.text($message).linkTo('home','Return home',[],'primary').'</main></body></html>';exit;
}

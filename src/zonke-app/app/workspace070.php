<?php
declare(strict_types=1);
namespace Zonke;
require_once __DIR__.'/records072.php';
function ico70(string $name):string {
    static $paths=[
    'grid'=>'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
    'bars'=>'M3 3v18h18M8 16v-5m5 5V4m5 12V8',
    'trend'=>'M2 17l7-7 4 4 9-10m-7 0h7v7',
    'work'=>'M4 7h16q2 0 2 2v10q0 2-2 2H4q-2 0-2-2V9q0-2 2-2ZM8 7V4q0-1 1-1h6q1 0 1 1v3M2 12q10 5 20 0M12 13v3',
    'users'=>'M14 8a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM2 21v-2a5 5 0 0 1 5-5h6a5 5 0 0 1 5 5v2M17 4q6 4 0 8m3 3q3 1 2 6',
    'profile'=>'M16 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0ZM4 21q0-7 8-7t8 7',
    'file'=>'M6 2h8l5 5v15H5V2zm7 0v6h6M9 12h6m-6 4h5',
    'folder'=>'M2 5q0-2 2-2h6l3 4h7q2 0 2 2v10q0 2-2 2H4q-2 0-2-2zM2 10h20',
    'chat'=>'M5 4h14q3 0 3 3v9q0 3-3 3H9l-6 3V7q0-3 2-3ZM8 10h9m-9 4h5',
    'mail'=>'M2 5h20v14H2zM2 5l10 8L22 5',
    'wallet'=>'M20 7V3L3 6v14h18V7H3m18 4h-6v5h6',
    'ad'=>'M3 10h5l12-6v16L8 14H3zM6 14l2 7h4l-2-6M22 10v4',
    'support'=>'M3 15v-3a9 9 0 0 1 18 0v6q0 4-7 4M3 12h4v7H4q-1 0-1-1zm18 0h-4v7h4',
    'shield'=>'M12 2l9 4v5q0 7-9 11-9-4-9-11V6zM8 12l3 3 5-6',
    'bell'=>'M3 18q3-2 3-9a6 6 0 0 1 12 0q0 7 3 9ZM10 21q2 2 4 0',
    'panel'=>'M4 3h16q2 0 2 2v14q0 2-2 2H4q-2 0-2-2V5q0-2 2-2ZM9 3v18m7-12-3 3 3 3',
    'search'=>'M17 10a7 7 0 1 1-14 0 7 7 0 1 1 14 0Zm-2 5 6 6',
    'sun'=>'M16 12a4 4 0 1 1-8 0 4 4 0 1 1 8 0ZM12 1v3m0 16v3M1 12h3m16 0h3M4 4l2 2m12 12 2 2M4 20l2-2M18 6l2-2',
    'expand'=>'M14 3h7v7m0-7-7 7m-4 4-7 7m0-7v7h7',
    'home'=>'M2 11l10-9 10 9M5 9v12h14V9M10 21v-7h4v7',
    'down'=>'M6 9l6 6 6-6','exit'=>'M10 3H3v18h7m-1-9h13m-5-5 5 5-5 5',
    'check'=>'M4 12l5 5L20 6','plus'=>'M12 4v16M4 12h16',
    'lock'=>'M5 10h14v11H5zM8 10V7a4 4 0 1 1 8 0v3',
    'settings'=>'M4 6h16M4 12h16M4 18h16M9 4v4m6 2v4m-6 2v4',
    'video'=>'M3 5h13v14H3zM16 10l6-4v12l-6-4',
    'star'=>'M12 2l3 7 7 1-5 5 1 7-6-4-6 4 1-7-5-5 7-1z',
    'globe'=>'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM2 12h20M12 2q-9 10 0 20 9-10 0-20',
    'download'=>'M12 3v12m-5-5 5 5 5-5M3 16v5h18v-5'];
    return '<svg class="ic" aria-hidden="true" viewBox="0 0 24 24"><path d="'.($paths[$name]??$paths['grid']).'"/></svg>';
}
function nav70(array $u):array {
    $admin=$u['role']==='admin';$buyer=$u['role']==='buyer';
    $groups=['Dashboard'=>[[$admin?'admin':'dashboard','Overview','grid','Dashboard'],['#reports','Reports','bars','Activity by month']]];
    if($admin){
        $items=[
        'Marketplace'=>[
        ['admin-market-reports','Analytics','bars','Marketplace reports','audit'],['admin-users','Users','users','Manage accounts','users'],
        ['admin-jobs','Jobs','work','Review listings','jobs'],['admin-disputes','Disputes','shield','Resolve cases','disputes'],
        ['admin-trials','Trial disputes','file','Review trials','disputes'],['review-clips','Videos','video','Review uploads','jobs']],
        'Publishing'=>[
        ['ads','Advertising','ad','Manage campaigns','content'],['admin-content','Content studio','grid','Pages and themes','content'],
        ['admin-taxonomy','Categories','folder','Skills and categories','taxonomy'],['text-ads','Owner adverts','file','Manage placements','content']],
        'Support'=>[['tickets','Support desk','support','Manage tickets','support'],['enquiries','Enquiries','mail','Contact requests','support']],
        'Finance'=>[['admin-finance','Finance','wallet','Sandbox ledger','finance-read'],['admin-wallet','Coxy Wallet','shield','Wallet tests','wallet-admin']],
        'Administration'=>[['admin-mail','Email delivery','mail','SMTP and delivery','mail'],['admin-registration','Registration','settings','Account recovery','access'],
        ['admin-unverified','Unverified users','users','Verification status','access'],['admin-access','Permissions','lock','Staff access','access'],
        ['admin-audit','Audit log','file','Review actions','audit'],['admin-health','System health','trend','System checks','health']]];
        foreach($items as $name=>$list)foreach($list as $item)if(canAdmin($u,$item[4]))$groups[$name][]=$item;
    }else{
        $groups[$buyer?'Hiring':'Find work']=$buyer?[
        ['job-edit','Post a job','plus','New listing'],['my-jobs','My jobs','work','Jobs and bids'],['talents','Find talent','users','Browse profiles']]:
        [['jobs','Find work','search','Browse jobs'],['my-bids','My proposals','file','Track submissions'],['saved-jobs','Saved jobs','star','Your shortlist']];
        $groups['Workspace']=[['projects','Projects','folder','Manage work'],['messages','Messages','chat','Open inbox'],['invitations','Invitations','mail','Job invitations'],['trials','Trials','check','Trial tasks'],['clips','My videos','video','Manage clips']];
        $groups['Business']=[['my-ads','My advertising','ad','Campaigns'],['advertise','Advertise','plus','Choose a package'],['payments','Payments','wallet','Sandbox account'],['wallet','Coxy Wallet','shield','Test network'],['tickets','Support desk','support','My tickets']];
    }
    $groups['Account']=[['profile','My profile','profile','Edit profile'],['kyc','Identity verification','shield','Review status'],['security','Account settings','settings','Security and MFA'],['notifications','Notifications','bell','Updates'],['x402-log','Test payments','wallet','Payment history'],['home','Home','home','Marketplace'],['faq','Help centre','support','Common questions']];
    if(canAdmin($u,'access'))$groups['Account'][]=['kyc-reviews','Identity reviews','shield','Review documents'];
    return $groups;
}
// Each series is a fixed server-defined query. A client cannot supply a role, column or account ID.
function sources70(array $u):array {
    $id=(int)$u['id'];$a=$u['role']==='admin';$b=$u['role']==='buyer';
    $items=[];
    if($a){
        if(canAdmin($u,'audit'))$items=[
            ['Registered users','users','users','1=1'],['Jobs posted','work','jobs','1=1'],['Proposals','file','bids','1=1'],['Projects','folder','projects','1=1']];
        else{
            if(canAdmin($u,'users'))$items[]=['Marketplace users','users','users',"role IN ('buyer','freelancer')"];
            if(canAdmin($u,'jobs'))$items[]=['Jobs posted','work','jobs','1=1'];
            if(canAdmin($u,'content'))$items[]=['Campaigns','ad','z63_campaigns','1=1',[],true];
            if(canAdmin($u,'support'))foreach(['open','closed'] as $state)$items[]=[ucfirst($state).' tickets','support','support_tickets',"status='$state'"];
        }
    }else{
        $col=$b?'buyer_id':'freelancer_id';
        if($b)$items[]=['Jobs posted','work','jobs','buyer_id=?',[$id]];
        $items[]=[$b?'Proposals received':'Proposals sent','file','bids',$b?'job_id IN (SELECT id FROM jobs WHERE buyer_id=?)':'freelancer_id=?',[$id]];
        $items[]=['Projects','folder','projects',"$col=?",[$id]];
        $items[]=[$b?'Invitations sent':'Invitations received','mail','job_invitations',$b?'job_id IN (SELECT id FROM jobs WHERE buyer_id=?)':'freelancer_id=?',[$id]];
        if(!$b)$items[]=['Saved jobs','star','saved_jobs','user_id=?',[$id]];
    }
    foreach([['Notifications','bell','notifications','user_id=?',[$id]],['Unread alerts','mail','notifications','user_id=? AND read_at IS NULL',[$id]],['Read alerts','check','notifications','user_id=? AND read_at IS NOT NULL',[$id]],['My tickets','support','support_tickets','user_id=?',[$id]]] as $row)if(count($items)<4)$items[]=$row;
    return array_slice($items,0,4);
}
function stats70(array $u):array {
    $now=new \DateTimeImmutable('now',new \DateTimeZone('UTC'));
    $first=$now->modify('first day of this month');
    $months=$days=[];
    for($n=7;$n>=0;$n--)$months[]=$first->modify("-$n months")->format('Y-m');
    for($n=6;$n>=0;$n--)$days[]=$now->modify("-$n days")->format('Y-m-d');
    $series=[];
    foreach(sources70($u) as $spec){
        [$name,$icon,$table,$where]=$spec;$args=$spec[4]??[];
        $total=(int)one("SELECT COUNT(*) AS n FROM $table WHERE $where",$args)['n'];
        $m=array_fill_keys($months,0);$d=array_fill_keys($days,0);
        $unix=$spec[5]??false;
        $column=$unix?'submitted':'created_at';
        $stamp=$unix?'DATE(FROM_UNIXTIME(submitted))':'SUBSTR(created_at,1,10)';
        $begin=$months[0].'-01 00:00:00';
        $q="SELECT $stamp AS stamp, COUNT(*) AS n FROM $table WHERE ($where) AND $column>=? GROUP BY $stamp";
        foreach(all($q,[...$args,$unix?strtotime($begin.' UTC'):$begin]) as $row){
            $day=$row['stamp'];$month=substr($day,0,7);
            if(isset($m[$month]))$m[$month]+=(int)$row['n'];
            if(isset($d[$day]))$d[$day]=(int)$row['n'];
        }
        $series[]=compact('name','icon','total','m','d');
    }
    return $series;
}
function report70():never {
    $series=stats70(user());
    header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename="zonke-activity-'.gmdate('Y-m-d').'.csv"');
    $file=fopen('php://output','w');
    fputcsv($file,['Period','UTC',...array_column($series,'name')],',','"','');
    foreach(['m'=>'Month','d'=>'Day'] as $k=>$label)foreach(array_keys($series[0][$k]) as $date){
        $row=[$label,$date];foreach($series as $metric)$row[]=$metric[$k][$date];
        fputcsv($file,$row,',','"','');
    }
    fclose($file);exit;
}
function dest70(string $path):string{if($path==='#reports'){
        $home=current()['role']==='admin'?'admin':'dashboard';
        return ($_GET['r']??'')===$home?'#reports':e(url($home).'#reports');
    }
    return e(url($path));}
function queueCounts70(array $u):array {
    if($u['role']!=='admin'){
        $test=$u['role']==='buyer'?'j.buyer_id=?':'i.freelancer_id=?';
        return ['messages'=>inboxUnread($u),'invitations'=>(int)one("SELECT COUNT(*) AS n FROM job_invitations i JOIN jobs j ON j.id=i.job_id WHERE $test AND i.status='pending'",[$u['id']])['n']];
    }
    $counts=[];
    if(canAdmin($u,'access'))$counts['kyc-reviews']=(int)one("SELECT COUNT(*) n FROM zk_identity71 k JOIN users u ON u.id=k.user_id WHERE k.stage='pending' AND u.id<>? AND u.status='active' AND u.email_verified_at IS NOT NULL",[$u['id']])['n'];
    foreach([
        ['support','enquiries','SELECT COUNT(*) AS n FROM z62_contacts WHERE closed=0'],
        ['jobs','review-clips',"SELECT COUNT(*) AS n FROM z62_clips WHERE state='pending'"],
        ['content','ads',"SELECT COUNT(*) AS n FROM z63_campaigns WHERE state='pending'"],
        ['jobs','admin-jobs',"SELECT COUNT(*) AS n FROM jobs WHERE status='pending'"],
        ['support','tickets',"SELECT COUNT(*) AS n FROM support_tickets WHERE status='open'"]
    ] as [$perm,$path,$sql])if(canAdmin($u,$perm))$counts[$path]=(int)one($sql)['n'];
    return $counts;
}
function item70(array $item,bool $quick=false,int $badge=0,string $active=''):string {
    [$path,$label,$icon,$sub]=$item;
    $state=$active===$path?' class="active" aria-current="page"':'';
    return '<a'.$state.' data-route="'.e($path).'" href="'.dest70($path).'" title="'.e($label).'">'.ico70($icon).'<span>'.e($label).'</span>' .($quick?'<small>'.e($sub).'</small>':'').($badge?'<em>'.($badge>99?'99+':$badge).'</em>':'').'</a>';
}
function lock70():never {
    user();
    $_SESSION=[];session_regenerate_id(true);session_destroy();go('login');
}
function advertising70(array $u):string {
    $admin=$u['role']==='admin';
    if($admin&&!canAdmin($u,'content'))return '';
    $where=$admin?'':' WHERE advertiser=?';
    $r=one("SELECT COUNT(*) AS campaigns,COALESCE(SUM(impressions),0) AS views_count,COALESCE(SUM(clicks),0) AS clicks,
        COALESCE(SUM(CASE WHEN receipt IS NOT NULL AND refunded_at IS NULL THEN price_minor ELSE 0 END),0) AS paid
        FROM z63_campaigns".$where,$admin?[]:[$u['id']]);
    $ctr=$r['views_count']?number_format(100*$r['clicks']/$r['views_count'],2).'%':'—';
    $html='<section class="panel"><div class="heading">'.ico70('ad').'<h2>Advertising performance</h2><a href="'.dest70($admin?'ads':'my-ads').'">Campaigns ↗</a></div><p>All time · '.number_format((int)$r['campaigns']).' campaigns. Confirmed payments exclude refunds and test transactions.</p><dl class="adstats">';
    $keys=['views','clicks','ctr','paid'];
    foreach(['Impressions'=>number_format((int)$r['views_count']),'Clicks'=>number_format((int)$r['clicks']),'Click rate'=>$ctr,($admin?'Net ad revenue':'Ad spend')=>money((int)$r['paid'])] as $label=>$value){
        $key=array_shift($keys);
        $href=e(url($admin?'admin':'dashboard',['metric'=>$key])).'#ads72';
        $html.='<div><dt><a data-record="'.$key.'" aria-controls="ads72" aria-expanded="'.(($_GET['metric']??'')===$key?'true':'false').'" href="'.$href.'">'.e($label).'</a></dt><dd>'.e($value).'</dd></div>';
    }
    return $html.'</dl></section>';
}
// Only the renderer changes. Each existing controller still authorises its own data and actions.
function inside711(string $route,?array $u):bool {
    return $u && !empty($u['email_verified_at']) && !in_array($route,[
        '', 'home','login','admin-login','owner-login','staff-switch','register','forgot','reset','verify','mfa-challenge','logout',
        'studio-preview','studio-entry-preview','blog','article','page','contact'
    ],true);
}
function active711(string $route,array $map):string {
    if(isset($map[$route]))return $route;
    $parent=[
        'admin-user-edit'=>'admin-users','admin-job-edit'=>'admin-jobs','admin-category-edit'=>'admin-taxonomy','card-return'=>'payments',
        'job-save'=>'job-edit','job-close'=>'my-jobs','avatar-save'=>'profile','avatar-delete'=>'profile',
        'profile-market'=>'profile','kyc-basic'=>'kyc','kyc-submit'=>'kyc','kyc-withdraw'=>'kyc','kyc-decide'=>'kyc-reviews',
        'job-edit'=>'my-jobs','job-bids'=>'my-jobs','bid-edit'=>'my-bids','job'=>isset($map['my-jobs'])?'my-jobs':'jobs',
        'talent'=>'talents','portfolio-edit'=>'profile','project'=>'projects','plan-edit'=>'projects',
        'milestone-history'=>'projects','escrow'=>'projects','trial'=>'trials','trial-new'=>'trials',
        'chat'=>'messages','ticket'=>'tickets','kyc-review'=>'kyc-reviews','wallet-invoice'=>'wallet',
        'admin-finance-journal'=>'admin-finance','admin-finance-reconcile'=>'admin-finance',
        'admin-trial-detail'=>'admin-trials','alerts'=>'notifications','x402'=>'x402-log'
    ];
    return $parent[$route]??$route;
}
function workspace70(bool $admin,?string $content=null,string $heading='Dashboard',string $lang='en'):never {
    $overview=$content===null;
    $u=user($admin?'admin':null);
    if(!$admin&&$u['role']==='admin')go('admin');
    $metric=$overview?queryText('metric',8):'';
    $panel=$metric!==''?records72($u,$metric):'';
    if($overview && $metric!=='' && ($_SERVER['HTTP_X_ZONKE_RECORDS']??'')==='1'){
        header('Cache-Control: private, no-store');
        header('Vary: X-Zonke-Records');
        header('X-Zonke-Records: 1');
        echo $panel;exit;
    }
    $studio=studioLive();$theme=$studio['theme']??'gradient';
    if(!in_array($theme,['gradient','white','dark','green','purple'],true))$theme='gradient';
    $brand=e($studio['brand']??'Zonke');
    $role=$admin?ucfirst($u['access_role']):($u['role']==='buyer'?'Buyer':'Freelancer');
    $name=e($u['display_name']);$initials='';
    $words=preg_split('/\s+/u',trim($u['display_name']))?:[];
    foreach(array_slice($words,0,2) as $word)if(preg_match('/^./u',$word,$char))$initials.=strtoupper($char[0]);
    $initials=e($initials?:'Z');
    $count=unread62($u);$badges=queueCounts70($u)+['notifications'=>$count];$nav=nav70($u);$stats=$overview?stats70($u):[];
    $flat=array_merge(...array_values($nav));$map=array_column($flat,null,0);
    $route=$overview?($admin?'admin':'dashboard'):(string)($_GET['r']??'');
    $active=active711($route,$map);
    header('Cache-Control: private, no-store');
    $priority=$admin?['admin-market-reports','admin-users','admin-jobs','ads','admin-finance','tickets']:($u['role']==='buyer'?['job-edit','my-jobs','talents','projects','messages','my-ads']:['jobs','my-bids','saved-jobs','projects','messages','invitations']);
    $available=array_slice($map,2,null,true);$quick=array_slice(array_filter(array_replace(array_fill_keys($priority,null),$available)),0,6);
    $flash=$_SESSION['flash']??'';unset($_SESSION['flash']);
    $scope=$admin?($u['access_role']==='owner'?'Platform overview':$role.' workspace'):$role.' workspace';
    $json=e(json_encode($stats,JSON_THROW_ON_ERROR));
    ?><!doctype html>
<html lang="<?=e($lang)?>" data-default-theme="<?=e($theme)?>" data-theme="<?=e($theme)?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<link rel="icon" href="assets/branding/favicon-32.png"><meta name="theme-color" content="#151923"><title><?=e($heading)?> · <?=$brand?></title>
<script src="assets/theme062.js"></script><link rel="stylesheet" href="assets/workspace072.css"><link rel="stylesheet" href="assets/identity071.css?v=0711">
<?php if(!$overview):?>
<link rel="stylesheet" href="assets/inside0711.css">
<link rel="stylesheet" href="assets/zk-cover.css"><link rel="stylesheet" href="assets/browse061.css">
<link rel="stylesheet" href="assets/community062.css"><link rel="stylesheet" href="assets/advertising063.css">
<script defer src="assets/advertising063.js"></script><script defer src="assets/community062.js"></script>
<script defer src="assets/browse062.js"></script><script defer src="assets/ui062.js"></script>
<?php endif;?>
<script src="assets/workspace072.js" defer></script></head>
<body class="desk" data-active="<?=e($active)?>"><a href="#main" class="skip">Skip to dashboard</a>
<aside id="sidebar" aria-label="Workspace navigation">
<a class="logo" href="<?=dest70('home')?>"><svg viewBox="0 0 40 40" aria-hidden="true"><path fill="currentColor" d="M2 4h34l-6 9H8zM33 13 17 36H5l16-23zM21 36l6-9h7l5 9z"/></svg><span><?=$brand?><small><?=e($role)?></small></span></a>
<nav><?php foreach($nav as $section=>$links): ?>
<details open><summary><?=e($section)?><?=ico70('down')?></summary><?php foreach($links as $link)echo item70($link,false,$badges[$link[0]]??0,$active);?></details>
<?php endforeach;?></nav><footer>Native v0.7.6.2</footer></aside>
<button id="shade" type="button" aria-label="Close menu"></button>
<header class="bar">
<button id="toggle" type="button" title="Toggle navigation" aria-controls="sidebar" aria-label="Toggle navigation" aria-expanded="true"><?=ico70('panel')?></button>
<div class="search"><?=ico70('search')?><input id="find" type="search" placeholder="Search dashboard, tools, reports…" aria-label="Search navigation" autocomplete="off"><kbd>Ctrl K</kbd><div id="matches" hidden></div></div>
<div class="tools">
<button type="button" id="full" aria-label="Full screen" title="Full screen"><?=ico70('expand')?></button>
<details id="themes"><summary aria-label="Choose theme" title="Choose theme"><?=ico70('sun')?></summary><div class="pop"><b>Colour theme</b><?php foreach(['gradient'=>'Gradient','white'=>'White','dark'=>'Dark','purple'=>'Purple','green'=>'Green'] as $key=>$label):?><button type="button" data-palette="<?=$key?>"><i></i><?=$label?><?=ico70('check')?></button><?php endforeach;?></div></details>
<a class="alerts" href="<?=dest70('notifications')?>" aria-label="Notifications, <?=$count?> unread" title="<?=$count?> unread notifications"><?=ico70('bell')?><?php if($count):?><i></i><?php endif;?></a>
<details id="account"><summary aria-label="Account menu"><strong><?=profilePhoto71($u,true)?:$initials?></strong><span><?=$name?><small><?=ico70('shield')?><?=e($role)?></small></span><?=ico70('down')?></summary>
<div class="pop"><div class="identity"><b><?=$name?></b><small><?=e($u['email'])?></small></div>
<?=item70($map['profile']).item70($map['kyc']).item70($map['security'])?>
<form class="lock" method="post" action="<?=dest70('workspace-lock')?>"><?=hidden('_csrf',csrf())?><button type="submit" title="Ends this session and requires sign-in"><?=ico70('lock')?>Lock screen</button></form>
<form class="lock" method="post" action="<?=dest70('staff-switch')?>"><?=hidden('_csrf',csrf()).hidden('portal','login')?><button type="submit"><?=ico70('users')?>Switch account</button></form>
<form method="post" action="<?=dest70('logout')?>"><?=hidden('_csrf',csrf())?><button type="submit"><?=ico70('exit')?>Sign out</button></form></div></details>
</div></header>
<main id="main"><div class="crumb"><a href="<?=dest70('home')?>" aria-label="Home"><?=ico70('home')?></a> › <?php if($overview):?><span>Dashboard</span><?php else:?><a href="<?=dest70($admin?'admin':'dashboard')?>">Dashboard</a> › <span><?=e($heading)?></span><?php endif;?></div>
<?php if(!$overview):?>
<div class="inside711">
<?php if($flash!==''):?><p class="notice" role="status"><?=e($flash)?></p><?php endif;?>
<?=$content?>
</div>
<?php else:?>
<h1>Dashboard</h1><p class="intro">Welcome back, <?=$name?>. <?=e($scope)?> · <?=gmdate('j M Y')?></p>
<?php if($flash!==''):?><p class="flash" role="status"><?=e($flash)?></p><?php endif;?>
<div class="bar71"><a href="<?=dest70('profile')?>">My profile #<?=(int)$u['id']?></a><?php if($u['role']==='freelancer'):?><a href="<?=dest70('notifications')?>#job-alerts">Job alerts</a><?php endif;?><a href="<?=dest70('kyc')?>"><?=badge71((int)$u['id'])?> Identity verification ›</a><details><summary>Change profile photo</summary><?=profilePhoto71($u)?></details></div>
<section class="metrics" aria-label="Lifetime totals">
<?php foreach($stats as $idx=>$s):$v=array_values($s['m']);?>
<a class="metric" href="<?=e(url($route,['metric'=>$idx]))?>#records72" data-index="<?=$idx?>" data-record="<?=$idx?>" aria-controls="records72" aria-expanded="<?=$metric===(string)$idx?'true':'false'?>" title="View records for <?=e($s['name'])?>"><span><?=e($s['name'])?><i><?=ico70($s['icon'])?></i></span><b><?=number_format($s['total'])?></b><small><span><strong><?=number_format($v[7])?></strong> this month</span><span><?=number_format($v[6])?> last month</span></small></a>
<?php endforeach;?></section>
<section class="panel records72" id="records72" aria-label="Dashboard records" tabindex="-1" <?=is_numeric($metric)?'':'hidden'?>><?=is_numeric($metric)?$panel:''?></section>
<section class="shortcuts" aria-label="Quick links"><?php foreach($quick as $link)echo item70($link,true);?></section>
<section class="charts" data-series="<?=$json?>"><?php foreach(['m'=>'Monthly trend','d'=>'Last 7 days'] as $key=>$caption):?>
<article class="panel" id="chart-<?=$key?>"><div class="heading"><?=ico70($key==='m'?'bars':'globe')?><label><?=$caption?><select aria-label="<?=$caption?> metric"><?php foreach($stats as $i=>$s):?><option value="<?=$i?>" <?=$i===(is_numeric($metric)?(int)$metric:($key==='m'?0:1))?'selected':''?>><?=e($s['name'])?></option><?php endforeach;?></select></label><a href="#reports">Details ↗</a></div>
<div class="graph"><noscript>See the activity report below for these figures.</noscript></div></article>
<?php endforeach;?></section>
<section id="reports" class="panel"><div class="heading"><?=ico70('file')?><h2>Activity report</h2><a href="<?=dest70('workspace-report')?>"><?=ico70('download')?>Export CSV</a></div>
<p>Counts by creation date in UTC. The current day and month are in progress.</p>
<div class="switch"><button type="button" aria-pressed="true" data-period="m">Monthly</button><button type="button" aria-pressed="false" data-period="d">Daily</button><button type="button" id="print">Print</button></div>
<?php foreach(['m'=>'Month','d'=>'Date'] as $key=>$label):?><div class="table" id="table-<?=$key?>" tabindex="0"><table><thead><tr><th><?=$label?></th><?php foreach($stats as $s)echo '<th>'.e($s['name']).'</th>';?></tr></thead><tbody>
<?php foreach(array_reverse(array_keys($stats[0][$key])) as $date):?><tr><td><?=e($date)?></td><?php foreach($stats as $s)echo '<td>'.number_format($s[$key][$date]).'</td>';?></tr><?php endforeach;?></tbody></table></div><?php endforeach;?></section>
<?=advertising70($u)?>
<section class="panel records72" id="ads72" aria-label="Campaign records" tabindex="-1" <?=$metric!==''&&!is_numeric($metric)?'':'hidden'?>><?=!is_numeric($metric)?$panel:''?></section>
<?php if(!$admin):
$column=$u['role']==='buyer'?'buyer_id':'freelancer_id';
$recent=all("SELECT p.id,p.status,p.amount_minor,p.currency,j.title FROM projects p JOIN jobs j ON j.id=p.job_id WHERE p.$column=? ORDER BY p.id DESC LIMIT 5",[$u['id']]);?>
<section class="panel"><div class="heading"><?=ico70('folder')?><h2>Recent projects</h2><a href="<?=dest70('projects')?>">All projects ↗</a></div><?php if(!$recent)echo '<p>Your projects will appear here.</p>';foreach($recent as $row):?>
<a class="row" href="<?=e(url('project',['id'=>$row['id']]))?>"><?=e($row['title'])?><small><?=e(str_replace('_',' ',$row['status']))?> · <?=e(money($row['amount_minor'],$row['currency']))?> · Sandbox</small></a><?php endforeach;?></section>
<?php endif;?>
<section class="panel"><div class="heading"><?=ico70('bell')?><h2>Notifications</h2><a href="<?=dest70('notifications')?>">View all ↗</a></div>
<?php $notes=all('SELECT body FROM notifications WHERE user_id=? AND read_at IS NULL ORDER BY id DESC LIMIT 5',[$u['id']]);if(!$notes)echo '<p>No unread notifications.</p>';foreach($notes as $row)echo '<p class="row">'.e($row['body']).jobLink74($row['body']).'</p>';?></section>
<?php endif;?>
</main></body></html><?php exit;
}

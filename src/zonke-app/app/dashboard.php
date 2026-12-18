<?php
declare(strict_types=1);
namespace Zonke;
function iconSvg(string $name): string {
    $paths=[
        'code'=>'<path d="m8 6-6 6 6 6m8-12 6 6-6 6M14 3l-4 18"/>',
        'design'=>'<path d="M12 3a9 9 0 1 0 0 18h1.5a2.5 2.5 0 0 0 0-5H13a1 1 0 0 1 0-2h4a4 4 0 0 0 4-4c0-4-4-7-9-7Z"/><path d="M7 10h.01M10 6h.01M15 7h.01M6 14h.01"/>',
        'blocks'=>'<path d="m12 2 8 5-8 5-8-5 8-5Zm-8 5v10l8 5 8-5V7M12 12v10"/>',
        'data'=>'<rect x="3" y="3" width="18" height="18" rx="3"/><path d="M8 15v2m4-7v7m4-11v11"/>',
        'write'=>'<path d="M4 20h4L20 8l-4-4L4 16v4ZM14 6l4 4M3 23h18"/>',
        'marketing'=>'<path d="m3 10 17-6v16L3 14v-4Zm5 6 2 5H6l-2-6"/>',
        'video'=>'<rect x="3" y="4" width="18" height="16" rx="3"/><path d="m10 8 6 4-6 4V8Z"/>',
        'briefcase'=>'<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V4h8v3M3 13h18m-12 0v2h6v-2"/>',
        'users'=>'<circle cx="9" cy="8" r="4"/><path d="M2 21v-2c0-4 3-6 7-6s7 2 7 6v2m0-17a4 4 0 0 1 0 8m2 3c3 1 4 3 4 6"/>',
        'mail'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'check'=>'<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 6-7"/>',
        'bookmark'=>'<path d="M6 3h12v18l-6-4-6 4V3Z"/>',
        'search'=>'<circle cx="10" cy="10" r="6"/><path d="m15 15 6 6"/>',
        'wallet'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M16 10h5v4h-5a2 2 0 0 1 0-4Z"/>',
        'shield'=>'<path d="m12 2 8 4v6c0 5-4 8-8 10-4-2-8-5-8-10V6l8-4Z"/><path d="m8 12 3 3 5-6"/>',
        'folder'=>'<path d="M3 6h6l2 2h10v12H3V6Z"/>',
        'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
        'help'=>'<circle cx="12" cy="12" r="9"/><path d="M9 9a3 3 0 1 1 5 2c-2 1-2 2-2 3m0 3h.01"/>',
    ];return '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.($paths[$name]??$paths['briefcase']).'</svg>';
}
function categoryIcon(string $name): string {$n=strtolower($name);foreach(['blockchain'=>'blocks','software'=>'code','development'=>'code','design'=>'design','creative'=>'design','data'=>'data','ai'=>'data','writing'=>'write','translation'=>'write','marketing'=>'marketing','video'=>'video','audio'=>'video']as $word=>$icon)if(str_contains($n,$word))return iconSvg($icon);return iconSvg('briefcase');}
function dashboard(): never {
    $u=user();if($u['role']==='admin')go('admin');$buyer=$u['role']==='buyer';$uid=$u['id'];$pcol=$buyer?'buyer_id':'freelancer_id';$p=one('SELECT COUNT(*) total,COALESCE(SUM(status=\'completed\'),0) done,COALESCE(SUM(status IN (\'active\',\'submitted\',\'changes_requested\')),0) active FROM projects WHERE '.$pcol.'=?',[$uid]);$inbox=inboxUnread($u);$invites=(int)one('SELECT COUNT(*) n FROM job_invitations i JOIN jobs j ON j.id=i.job_id WHERE '.($buyer?'j.buyer_id=?':'i.freelancer_id=?')." AND i.status='pending'",[$uid])['n'];$items=$buyer?['my-jobs'=>['My jobs','Manage listings and proposals','briefcase'],'job-edit'=>['Post a job','Create a new opportunity','write'],'talents'=>['Find talent','Find and invite freelancers','users']]:['jobs'=>['Find work','Discover projects','search'],'my-bids'=>['My proposals','Track and update bids','write'],'saved-jobs'=>['Saved jobs','Return to opportunities','bookmark']];$items+=['invitations'=>['Invitations','Manage project invitations','mail'],'projects'=>['Projects','Milestones and delivery','folder'],'trials'=>['Trial tasks','Offers, submissions and review','check'],'messages'=>['Messages','Your private inbox','mail'],'profile'=>['Profile','Professional details','user'],'security'=>['Security','Account protection','shield'],'support'=>['Support','Get help with your account','help'],'payments'=>['Sandbox account','Test credits, milestone funding and history','wallet']];
    $h='<section class="workspace-banner"><span class="eyebrow">'.e(strtoupper($u['role'])).' WORKSPACE</span><h1>Welcome, '.e($u['display_name']).'</h1><p>Manage your opportunities, collaborations and delivery.</p>'.linkTo($buyer?'job-edit':'jobs',$buyer?'Post a new job':'Explore opportunities',[],'primary').'</section><div class="grid stats">';foreach(['Active projects'=>$p['active'],'Completed projects'=>$p['done'],'Unread messages'=>$inbox,'Pending invitations'=>$invites]as $k=>$v)$h.=box('<small>'.e($k).'</small><h2>'.e($v).'</h2>');$h.='</div><h2>Workspace</h2><div class="grid workspace-grid">';foreach($items as $route=>$t)$h.=box('<span class="category-icon">'.iconSvg($t[2]).'</span><h3>'.linkTo($route,$t[0]).'</h3><p class="small">'.e($t[1]).'</p>','workspace-tile');$h.='</div><h2>Recent projects</h2>';$a=all('SELECT p.id,p.status,p.amount_minor,p.currency,j.title FROM projects p JOIN jobs j ON j.id=p.job_id WHERE p.'.$pcol.'=? ORDER BY p.id DESC LIMIT 5',[$uid]);foreach($a as $r)$h.=box('<h3>'.linkTo('project',$r['title'],['id'=>$r['id']]).'</h3>'.badge($r['status']).'<p>'.e(money($r['amount_minor'],$r['currency'])).' · Sandbox</p>');if(!$a)$h.=emptyState('Your projects will appear here.');render('Workspace',$h);
}
function adminMarketReports(): never {
    permit('audit');$h=title('Marketplace reports','Read-only operational counts. All project values are sandbox only.');
    foreach(['users'=>['Accounts','role'],'jobs'=>['Jobs','status'],'projects'=>['Projects','status'],'trial_tasks'=>['Trial tasks','status'],'job_invitations'=>['Invitations','status']]as $table=>[$label,$column]){$h.='<h2>'.e($label).'</h2><div class="grid stats">';foreach(all('SELECT '.$column.' label,COUNT(*) n FROM '.$table.' GROUP BY '.$column.' ORDER BY '.$column)as $r)$h.=box('<small>'.e($r['label']).'</small><h2>'.e($r['n']).'</h2>');$h.='</div>';}
    render('Marketplace reports',$h);
}

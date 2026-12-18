<?php
declare(strict_types=1);
namespace Zonke;

function recordSpec72(array $u,string $metric):array {
    // Keep the same source predicate and bound account ID as the total.
    if(in_array($metric,['0','1','2','3'],true))return sources70($u)[(int)$metric];
    $admin=$u['role']==='admin';
    $ads=['views'=>'Impressions','clicks'=>'Clicks','ctr'=>'Click rate','paid'=>$admin?'Net ad revenue':'Ad spend'];
    if(!isset($ads[$metric])||($admin&&!canAdmin($u,'content')))fail(403,'This report is unavailable.');
    $where=match($metric){
        'views','ctr'=>'impressions>0','clicks'=>'clicks>0',
        'paid'=>'receipt IS NOT NULL AND refunded_at IS NULL'
    };
    return [$ads[$metric],'ad','z63_campaigns',$where.($admin?'':' AND advertiser=?'),$admin?[]:[(int)$u['id']],true];
}

// Fixed column projections prevent private account fields from entering the result.
function recordColumns72(string $table):array {
    $people=' LEFT JOIN users b ON b.id=j.buyer_id LEFT JOIN users f ON f.id=x.freelancer_id';
    $job=' LEFT JOIN jobs j ON j.id=x.job_id';
    $jobPeople=['Job'=>'j.title','Buyer'=>'b.display_name','Freelancer'=>'f.display_name'];
    $now=time();$hold=$now-172800;
    return match($table){
        'users'=>['id,display_name,role,status,email_verified_at,created_at',
            ' LEFT JOIN zk_identity71 k ON k.user_id=x.id',
            ['Name'=>'x.display_name','Role'=>'x.role','Email confirmation'=>"CASE WHEN x.email_verified_at IS NULL THEN 'Unconfirmed' ELSE 'Confirmed' END",
            'Identity'=>"CASE WHEN k.stage='approved' THEN 'Verified' ELSE 'Unverified' END"],
            'x.status','active suspended'],
        'jobs'=>['id,title,buyer_id,status,budget_minor,currency,created_at',
            ' LEFT JOIN users b ON b.id=x.buyer_id',['Job'=>'x.title','Buyer'=>'b.display_name','Budget'=>'x.budget_minor','currency'=>'x.currency'],
            'x.status','draft pending open rejected hired completed cancelled'],
        'bids'=>['id,job_id,freelancer_id,amount_minor,days,status,created_at',$job.$people,
            $jobPeople+['Amount'=>'x.amount_minor','currency'=>'j.currency','Days'=>'x.days','job_id'=>'x.job_id'],'x.status','pending withdrawn accepted rejected'],
        'projects'=>['id,job_id,buyer_id,freelancer_id,amount_minor,currency,status,created_at',
            $job.' LEFT JOIN users b ON b.id=x.buyer_id LEFT JOIN users f ON f.id=x.freelancer_id',
            $jobPeople+['Amount'=>'x.amount_minor','currency'=>'x.currency'],'x.status','unfunded active submitted changes_requested completed disputed cancelled'],
        'job_invitations'=>['id,job_id,freelancer_id,status,created_at',$job.$people,$jobPeople,'x.status','pending accepted declined revoked'],
        'saved_jobs'=>['job_id AS id,created_at',' LEFT JOIN jobs j ON j.id=x.id LEFT JOIN categories c ON c.id=j.category_id LEFT JOIN users u ON u.id=j.buyer_id LEFT JOIN market_job_details d ON d.job_id=j.id',
            ['Saved job'=>"CASE WHEN ".publicJobCondition()." THEN j.title ELSE 'Opportunity no longer available' END"],
            "CASE WHEN ".publicJobCondition()." THEN 'open' ELSE 'unavailable' END",'open unavailable'],
        'support_tickets'=>['id,subject,user_id,status,created_at',' LEFT JOIN users m ON m.id=x.user_id',
            ['Subject'=>'x.subject','Opened by'=>'m.display_name'],'x.status','open closed'],
        'notifications'=>['id,body,read_at,created_at','',['Notification'=>'x.body'],
            "CASE WHEN x.read_at IS NULL THEN 'unread' ELSE 'read' END",'read unread'],
        'z63_campaigns'=>['id,headline,sponsor,impressions,clicks,price_minor,state,ends,reviewed_at,submitted AS created_at,CASE WHEN receipt IS NOT NULL AND refunded_at IS NULL THEN price_minor ELSE 0 END AS net',
            '',['Campaign'=>'x.headline','Sponsor'=>'x.sponsor','Impressions'=>'x.impressions','Clicks'=>'x.clicks','CTR'=>'x.impressions','Paid'=>'x.net'],
            "CASE WHEN x.state='live' AND x.ends<=$now THEN 'completed' WHEN x.state='approved' AND x.reviewed_at<=$hold THEN 'lapsed' ELSE x.state END",
            'pending approved live completed lapsed refunded stopped withdrawn rejected']
    };
}
function recordLink72(string $table,array $r,array $u):string {
    $id=(int)$r['record_id'];$admin=$u['role']==='admin';
    $dest=match($table){
        'jobs'=>!$admin||canAdmin($u,'jobs')?['job',$id]:null,
        'saved_jobs'=>$r['record_status']==='open'?['job',$id]:null,
        'bids'=>$u['role']==='buyer'?['job-bids',(int)$r['job_id']]:null,
        'projects'=>!$admin?['project',$id]:null,
        'support_tickets'=>!$admin||canAdmin($u,'support')?['ticket',$id]:null,
        default=>null
    };
    return $dest?linkTo($dest[0],"#$id",['id'=>$dest[1]]):"#$id";
}
function records72(array $u,string $metric):string {
    $spec=recordSpec72($u,$metric);
    [$heading,,$table,$scope]=$spec;
    $args=$spec[4]??[];$unix=$spec[5]??false;
    [$fields,$joins,$columns,$state,$statuses]=recordColumns72($table);
    if($table==='jobs'&&ready761('jobs')){
        $joins.=' LEFT JOIN z761_job_holds jh ON jh.job_id=x.id';
        $state='COALESCE(CAST(jh.mode_name AS BINARY),CAST(x.status AS BINARY))';
        $statuses.=' suspended deleted';
    }
    $route=$u['role']==='admin'?'admin':'dashboard';
    $q=queryText('q');$status=queryText('state',32);$period=queryText('period',12);
    $limit=(int)queryText('size',3);if(!in_array($limit,[10,25,50],true))$limit=10;
    $page=max(1,(int)queryText('pg',10));
    $periods=[''=>'All dates','today'=>'Today','week'=>'Last 7 days','month'=>'This month','previous'=>'Last month','year'=>'This year'];
    $filters=[''=>'All statuses'];
    foreach(explode(' ',$statuses) as $key)$filters[$key]=ucfirst(str_replace('_',' ',$key));
    if($table==='users')$filters+=['verified'=>'Identity verified','unverified'=>'Identity unverified','confirmed'=>'Email confirmed','unconfirmed'=>'Email unconfirmed'];
    if(!isset($filters[$status]))$status='';
    if(!isset($periods[$period]))$period='';
    $select=['x.id AS record_id','x.created_at AS stamp',"$state AS record_status"];
    $search=['CAST(x.id AS CHAR)'];$conditions=[];
    foreach($columns as $label=>$expr){
        $select[]=$expr.' AS `'.$label.'`';
        if(!in_array($label,['currency','job_id','Budget','Amount','Paid','Days','Impressions','Clicks','CTR'],true))$search[]=$expr;
    }
    $roles=[''=>'All roles','buyer'=>'Buyer','freelancer'=>'Freelancer','admin'=>'Admin'];
    $member=$table==='users'?queryText('member',12):'';
    if(!isset($roles[$member]))$member='';
    if($member!==''){$conditions[]='x.role=?';$args[]=$member;}
    if($q!==''){
        $conditions[]='('.implode(' OR ',array_map(fn($expr)=>"($expr) LIKE ? ESCAPE '='",$search)).')';
        foreach($search as $_)$args[]=likePattern($q);
    }
    if($status!==''){
        $expr=match($status){'verified','unverified'=>$columns['Identity'],'confirmed','unconfirmed'=>$columns['Email confirmation'],default=>$state};
        $conditions[]="($expr)=?";$args[]=in_array($status,['verified','unverified','confirmed','unconfirmed'],true)?ucfirst($status):$status;
    }
    if($period!==''){
        $today=new \DateTimeImmutable('today',new \DateTimeZone('UTC'));
        $first=$today->modify('first day of this month');
        $from=match($period){'today'=>$today,'week'=>$today->modify('-6 days'),'month'=>$first,'previous'=>$first->modify('-1 month'),'year'=>$today->modify('first day of January')};
        $until=$period==='previous'?$first:$today->modify('+1 day');
        $conditions[]='x.created_at>=? AND x.created_at<?';
        foreach([$from,$until] as $date)$args[]=$unix?$date->getTimestamp():$date->format('Y-m-d H:i:s');
    }
    $sql=" FROM (SELECT $fields FROM $table WHERE ($scope)) x".$joins.($conditions?' WHERE '.implode(' AND ',$conditions):'');
    $total=(int)one('SELECT COUNT(*) n'.$sql,$args)['n'];
    $pages=max(1,(int)ceil($total/$limit));$page=min($page,$pages);$start=($page-1)*$limit;
    $rows=all('SELECT '.implode(',',$select).$sql." ORDER BY x.created_at DESC,x.id DESC LIMIT $limit OFFSET $start",$args);
    unset($columns['currency'],$columns['job_id']);
    $params=['metric'=>$metric,'q'=>$q,'state'=>$status,'period'=>$period,'size'=>$limit];
    if($member!=='')$params['member']=$member;
    $anchor=is_numeric($metric)?'#records72':'#ads72';
    $link=fn($p)=>e(url($route,$p)).$anchor;
    $html='<div class="r72head"><h2 id="title72">'.e($heading).'</h2><a data-close href="'.e(url($route)).'">Close ×</a></div>';
    if($unix)$html.='<p>Campaign totals cover the full campaign. Dates refer to submission. CTR is clicks divided by impressions.</p>';
    $html.='<form method="get" action="'.$anchor.'" class="filters72">'.hidden('r',$route).hidden('metric',$metric).
        '<label>Search<input type="search" name="q" maxlength="120" placeholder="Search records or ID" value="'.e($q).'"></label>'.
        selectField('state','Status',$filters,$status).($table==='users'?selectField('member','Role',$roles,$member):'').selectField('period','Date (UTC)',$periods,$period).
        selectField('size','Rows',[10=>'10',25=>'25',50=>'50'],(string)$limit).
        '<button type="submit">Apply</button><a data-page href="'.$link(['metric'=>$metric]).'">Reset</a></form>';
    $html.='<div class="results72"><p role="status">'.($total?number_format($start+1).'–'.number_format($start+count($rows)).' of '.number_format($total).' records':($q!==''||$status!==''||$period!==''?'No matches. Try a different search or reset the filters.':'No records yet.')).'</p>';
    if($rows){
        $html.='<div class="table" tabindex="0" role="region" aria-labelledby="title72"><table><thead><tr>';
        foreach(['ID',...array_keys($columns),'Status','Created (UTC)'] as $label)$html.='<th scope="col">'.e($label).'</th>';
        $html.='</tr></thead><tbody>';
        foreach($rows as $row){
            $html.='<tr><td>'.recordLink72($table,$row,$u).'</td>';
            foreach($columns as $label=>$_){
                $v=$row[$label]??'—';
                $value=match($label){
                    'Amount','Budget','Paid'=>money($v,$row['currency']??'USD'),
                    'CTR'=>$v?number_format(100*$row['Clicks']/$v,2).'%':'—',
                    'Clicks','Impressions'=>number_format((int)$v),default=>$v
                };
                $html.='<td>'.e($value).'</td>';
            }
            $stamp=$unix?gmdate('Y-m-d H:i',(int)$row['stamp']):substr((string)$row['stamp'],0,16);
            $html.='<td><span>'.e(ucfirst(str_replace('_',' ',$row['record_status']))).'</span></td><td>'.e($stamp).'</td></tr>';
        }
        $html.='</tbody></table></div>';
    }
    if($pages>1){
        $html.='<div class="pages72" role="navigation" aria-label="Record pages">';
        foreach([['First',1],['Previous',$page-1],['Page '.$page.' of '.$pages,$page],['Next',$page+1],['Last',$pages]] as [$label,$n]){
            $html.=$n<1||$n>$pages||$n===$page?'<span>'.e($label).'</span>':'<a data-page href="'.$link($params+['pg'=>$n]).'">'.e($label).'</a>';
        }
        $html.='</div>';
    }
    return $html.'</div>';
}

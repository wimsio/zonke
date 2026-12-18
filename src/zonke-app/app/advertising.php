<?php
declare(strict_types=1);
namespace Zonke;
function folder63():string {return dirname(__DIR__).'/advert-media';}
function slot63(int $n):string {return ($n<=4?browseLabel('Left','Gauche'):browseLabel('Right','Droite')).' '.(($n-1)%4+1);}
function lock63(int $slot):void {
    findOrFail(one('SELECT slot FROM z63_slots WHERE slot=? FOR UPDATE',[$slot]));
}
function busy63(int $slot,bool $legacy=true):bool {
    return (bool)one("SELECT id FROM z63_campaigns WHERE slot=? AND ((state='live' AND ends>?) OR (state='approved' AND reviewed_at>?)) LIMIT 1 FOR UPDATE",[$slot,time(),time()-172800])
        || ($legacy && one('SELECT slot FROM z62_ads WHERE slot=? AND expires>=UTC_DATE() FOR UPDATE',[$slot]));
}
function state63(array $r):string {
    if($r['state']==='live' && $r['ends']<=time())return 'completed';
    if($r['state']==='approved' && $r['reviewed_at']<=time()-172800)return 'lapsed';
    return $r['state'];
}
function advertise63():never {
    $fr=studioLang()==='fr';
    $u=current();
    $h=title(browseLabel('Advertise on Zonke','Faites connaître votre activité'),browseLabel('Choose one of eight positions on Home, Find work and Find talent. Each package includes a still image or a short video and a performance report.','Choisissez un des huit emplacements sur les pages d’accueil, de missions et de talents. Chaque formule inclut une image ou une courte vidéo et un rapport.'));
    $options=[];$h.='<div class="a63-plans">';
    foreach(all('SELECT * FROM z63_packages WHERE enabled=1 ORDER BY price_minor,id') as $p){
        $name=$p['label'];$term=$p['days_count'].browseLabel(' days',' jours');$cost=money($p['price_minor']);
        $options[$p['id'].'-'.$p['revision']]="$name · $term · $cost";
        $h.='<label><small>'.e($name).'</small><strong>'.e($cost).'</strong>'.e($term).'</label>';
    }
    $h.='</div>';
    $taken=array_column(all("SELECT slot FROM z63_campaigns WHERE (state='live' AND ends>?) OR (state='approved' AND reviewed_at>?) UNION SELECT slot FROM z62_ads WHERE expires>=UTC_DATE()",[time(),time()-172800]),'slot');
    $slots=[];
    for($i=1;$i<=8;$i++)if(!in_array($i,$taken))$slots[$i]=slot63($i);
    $h.=box(text(browseLabel('A request does not reserve a position. Approval holds it for 48 hours. Contact the advertising team with your campaign number to arrange payment. Testnet checkout activates the advert after chain verification. For offline payments the owner confirms receipt. On small screens the adverts appear below the results.','Une demande ne réserve pas la place. Après validation, elle est réservée pendant 48 heures. Contactez notre équipe avec le numéro de campagne pour organiser le paiement. La diffusion commence dès confirmation du règlement. Sur mobile, les annonces suivent les résultats.')).linkTo('contact',browseLabel('Contact advertising','Contacter notre équipe'),['topic'=>'advert','lang'=>studioLang()],'secondary'));
    if(!$u||!$u['email_verified_at']){
        $h.=linkTo($u?'verify':'login',browseLabel('Sign in and verify your email to advertise','Connectez-vous et confirmez votre adresse pour publier'),[],'primary');
    }elseif($u['role']==='admin'){
        if(canAdmin($u,'content'))$h.=linkTo('ads','Manage advertising',[],'primary');
    }else{
        $h.=linkTo('my-ads',browseLabel('My campaigns','Mes campagnes'),[],'secondary');
        if(!$slots||!$options)$h.=emptyState(browseLabel('No placements are available right now.','Aucun emplacement disponible actuellement.'));
        else {
            $fields=selectField('plan',browseLabel('Package','Formule'),$options).selectField('slot',browseLabel('Available position','Emplacement disponible'),$slots,queryText('slot',2))
                .field('sponsor',browseLabel('Sponsor name','Nom de l’annonceur')).field('headline',browseLabel('Short message','Message court'))
                .field('destination',browseLabel('Destination website (HTTPS)','Site de destination (HTTPS)'),'','url')
                .'<label>'.browseLabel('JPEG, PNG or WebP up to 3 MiB, or MP4 up to 12 MiB and 30 seconds.','JPEG, PNG ou WebP de 3 Mio maximum, ou MP4 de 12 Mio et 30 secondes maximum.').'<input type="file" name="creative" accept="image/jpeg,image/png,image/webp,video/mp4" required></label>'
                .'<label class="check"><input type="checkbox" name="rights" value="yes" required>'.browseLabel('I have the rights to publish this advert and accept the displayed package price.','Je détiens les droits de diffusion et j’accepte le prix indiqué.').'</label>';
            $h.=box(form('ad-submit',$fields,browseLabel('Submit for approval','Envoyer pour validation'),[],true,'a63-upload'));
        }
    }
    render('Advertising','<div class="a63-wrap">'.$h.'</div>',false,['bilingual'=>true,'locale'=>studioLang()]);
}
function package63():never {
    permit('content');
    $n=integer(input('package_id'),0,999999);
    $args=[input('label',48),integer(input('days'),1,365),minor(input('price',12)),integer(input('enabled'),0,1)];
    if($n)run('UPDATE z63_packages SET label=?,days_count=?,price_minor=?,enabled=?,revision=revision+1 WHERE id=?',[...$args,$n]);
    else run('INSERT INTO z63_packages(label,days_count,price_minor,enabled) VALUES(?,?,?,?)',$args);
    flash('Package saved. Existing campaign quotes are unchanged.');go('ads');
}
function store63():array {
    $f=$_FILES['creative']??[];
    if(($f['error']??1)!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name'])||$f['size']>12582912)fail(422,'Upload a supported file up to 12 MiB.');
    $dir=folder63();
    if(!is_dir($dir)&&!mkdir($dir,0700)&&!is_dir($dir))fail(500,'Storage is not available.');
    $name=bin2hex(random_bytes(16));$path=$dir.'/'.$name;$tmp=$f['tmp_name'];
    $type=(new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if($type==='video/mp4'){
        $seconds=duration62(file_get_contents($tmp));
        if(file_get_contents($tmp,false,null,4,4)!=='ftyp'||$seconds<=0||$seconds>30)fail(422,'Export a standard MP4 of up to 30 seconds.');
        if(!move_uploaded_file($tmp,$path))fail(500,'Could not save the video.');
        return [$name,'video'];
    }
    if(!in_array($type,['image/jpeg','image/png','image/webp'],true)||$f['size']>3145728)fail(422,'Choose a JPEG, PNG or WebP file up to 3 MiB.');
    $info=@getimagesize($tmp);
    if(!$info||$info[0]*$info[1]>12000000||max($info[0],$info[1])>6000)fail(422,'Please resize your image to at most 12 megapixels and 6000 pixels per side.');
    if(!function_exists('imagecreatefromstring'))fail(503,'Please ask the site owner to enable PHP GD.');
    $src=@imagecreatefromstring(file_get_contents($tmp));
    if(!$src)fail(422,'Cannot decode this image.');
    $scale=min(1,720/max($info[0],$info[1]));
    $w=max(1,(int)round($info[0]*$scale));$h=max(1,(int)round($info[1]*$scale));
    $out=imagecreatetruecolor($w,$h);imagefill($out,0,0,imagecolorallocate($out,255,255,255));
    imagecopyresampled($out,$src,0,0,0,0,$w,$h,$info[0],$info[1]);
    if(!imagejpeg($out,$path,84))fail(500,'Could not save the image.');
    return [$name,'image'];
}
function submit63():never {
    $u=user();$uid=(int)$u['id'];
    if($u['role']==='admin')fail(403,'Use an advertiser account.');
    rate('advert-submit',(string)$uid,8,3600);
    $sponsor=input('sponsor',60);$headline=input('headline',100);$url=input('destination',512);
    if(input('rights')!=='yes'||!filter_var($url,FILTER_VALIDATE_URL)||parse_url($url,PHP_URL_SCHEME)!=='https'||parse_url($url,PHP_URL_USER)!==null)fail(422,'Confirm rights and use an HTTPS destination.');
    $slot=integer(input('slot'),1,8);
    if(!preg_match('/^([1-9][0-9]*)-([1-9][0-9]*)$/D',input('plan',32),$m))fail(422,'Choose a package.');
    [$asset,$kind]=store63();
    try{
        tx(function()use($m,$slot,$uid,$sponsor,$headline,$url,$asset,$kind){
            lock63($slot);
            $p=one('SELECT * FROM z63_packages WHERE id=? AND revision=? AND enabled=1 FOR UPDATE',[$m[1],$m[2]]);
            if(!$p)fail(409,'The package changed. Refresh to see the new price.');
            if(busy63($slot))fail(409,'That slot was just reserved. Please select another.');
            run('INSERT INTO z63_campaigns(advertiser,slot,package_id,package_name,days_count,price_minor,sponsor,headline,destination,asset,media_kind,submitted) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',
                [$uid,$slot,$p['id'],$p['label'],$p['days_count'],$p['price_minor'],$sponsor,$headline,$url,$asset,$kind,time()]);
            team62('content','An advertising campaign is waiting for approval.');
        });
    }catch(\Throwable $e){unlink(folder63().'/'.$asset);throw $e;}
    flash('Your advert is awaiting review.');go('my-ads');
}
function decision63():never {
    $u=user();$uid=(int)$u['id'];$id=id();$op=enum(input('op'),['approve','reject','withdraw','pay','stop','refund']);
    if($op!=='withdraw')permit(in_array($op,['pay','refund'],true)?'access':'content');
    $slot=(int)findOrFail(one('SELECT slot FROM z63_campaigns WHERE id=?',[$id]))['slot'];
    if($op==='approve')$slot=integer($_POST['position']??$slot,1,8);
    tx(function()use($uid,$id,$op,$slot){
        lock63($slot);
        $r=findOrFail(one('SELECT * FROM z63_campaigns WHERE id=? FOR UPDATE',[$id]));
        $state=state63($r);$now=time();$note='';
        if($op==='withdraw'&&$r['advertiser']!=$uid)fail(403,'Only the advertiser can withdraw.');
        if($op!=='withdraw'&&$r['advertiser']==$uid)fail(403,'You cannot review your own campaign.');
        if($state==='approved'&&open64('ad',$id))fail(409,'An x402 payment is in progress. Check the test payment log.');
        if($op==='approve'&&$state==='pending'){
            if(busy63($slot))fail(409,slot63($slot).' was booked during review. Reopen Advertising and choose another free slot.');
            run("UPDATE z63_campaigns SET state='approved',slot=?,reviewed_by=?,reviewed_at=? WHERE id=?",[$slot,$uid,$now,$id]);
            audit('ad_approved','campaign',$id);
            $msg='Approved for '.slot63($slot).'. Open My advertising to arrange payment within 48 hours.';
        }elseif($op==='pay'&&$state==='approved'){
            $ref=input('reference',80);
            if(input('confirmed')!=='yes'||minor(input('amount',12))!==(int)$r['price_minor'])fail(422,'Confirm receipt of the full quoted amount.');
            if(one('SELECT id FROM z63_campaigns WHERE receipt=?',[$ref]))fail(409,'That receipt has already been recorded.');
            run("UPDATE z63_campaigns SET state='live',paid_by=?,receipt=?,starts=?,ends=? WHERE id=?",[$uid,$ref,$now,$now+86400*(int)$r['days_count'],$id]);
            $msg='Payment recorded. Your advert is live.';
        }elseif($op==='refund'&&$r['receipt']!==null&&in_array($state,['live','completed','stopped'],true)){
            $ref=input('reference',80);
            if(input('confirmed')!=='yes')fail(422,'Confirm the full refund.');
            if(one('SELECT id FROM z63_campaigns WHERE refund_ref=?',[$ref]))fail(409,'That refund reference has already been recorded.');
            run("UPDATE z63_campaigns SET state='refunded',refund_ref=?,refunded_at=? WHERE id=?",[$ref,$now,$id]);
            $msg='Your full refund has been recorded.';
        }elseif(($op==='stop'&&$state==='live')||($op==='withdraw'&&in_array($state,['pending','approved'],true))||($op==='reject'&&in_array($state,['pending','approved'],true))){
            $new=['stop'=>'stopped','withdraw'=>'withdrawn','reject'=>'rejected'][$op];
            $note=$op==='withdraw'?'Withdrawn by advertiser':input('note',500);
            run('UPDATE z63_campaigns SET state=?,note=?,stopped_at=? WHERE id=?',[$new,$note,$now,$id]);
            $msg=ucfirst($new).'. See My advertising for details.';
        }else fail(409,'This action is no longer available. Refresh your dashboard.');
        notify((int)$r['advertiser'],"Campaign #$id. ".$msg);
    });
    flash('Campaign updated.');go($op==='withdraw'?'my-ads':'ads');
}
function media63():never {
    $r=findOrFail(one('SELECT * FROM z63_campaigns WHERE id=?',[id()]));
    $u=current();
    if(state63($r)!=='live'&&(!$u||empty($u['email_verified_at'])||($r['advertiser']!=$u['id']&&!canAdmin($u,'content'))))fail(404,'Unavailable.');
    file63(folder63().'/'.$r['asset'],$r['media_kind']==='image');
}
function creative63(array $r):string {
    $id=(int)$r['id'];$src=e(url('ad-media',['id'=>$id]));
    $visual=$r['media_kind']==='image'?'<img alt="'.e($r['sponsor']).'" src="'.$src.'" loading="lazy" decoding="async">':'<button type="button" data-movie="'.$src.'">▶ '.browseLabel('Play video','Lire la vidéo').'</button>';
    $open='<a data-visit href="'.e($r['destination']).'" target="_blank" rel="sponsored noopener noreferrer">';
    if($r['media_kind']==='image')$visual=$open.$visual.'</a>';
    return '<article class="z62-ad a63-card" data-ad="'.$id.'" data-token="'.e(csrf()).'"><small>'.browseLabel('Advertisement','Publicité').' · '.sprintf('%02d',$r['slot']).'</small><div class="a63-visual">'.$visual.'</div>'.$open.'<strong>'.e($r['sponsor']).' ↗</strong><span>'.e($r['headline']).'</span></a></article>';
}
function event63():never {
    $id=id();$event=enum(input('event',12),['clicks','impressions']);
    $u=current();$now=time();$key=$id.'-'.$event;
    if(($u['role']??'')!=='admin'&&($_SESSION['ad63'][$key]??0)<=$now-1800){
        $updated=run("UPDATE z63_campaigns SET $event=$event+1 WHERE id=? AND state='live' AND ends>? AND advertiser<>?",[$id,$now,$u['id']??0]);
        if($updated->rowCount()){
            $_SESSION['ad63'][$key]=$now;
            $_SESSION['ad63']=array_filter($_SESSION['ad63'],fn($t)=>$t>$now-1800);
        }
    }
    http_response_code(204);exit;
}
function plans63():string {
    $html='<details class="card a63-pack"><summary>Pricing and duration</summary><p>Changes apply to new submissions. Each package covers one slot and accepts images or video.</p>';
    foreach([...all('SELECT * FROM z63_packages ORDER BY id'),[]] as $p){
        $html.=form('ad-package',hidden('package_id',$p['id']??0).field('label','Name',$p['label']??'').field('days','Days (1–365)',(string)($p['days_count']??7),'number')
            .field('price','Price in USD',isset($p['price_minor'])?number_format($p['price_minor']/100,2,'.',''):'')
            .selectField('enabled','Visibility',[1=>'Available',0=>'Hidden'],(string)($p['enabled']??1)), $p?'Save':'Add package',[],false,'a63-plan');
    }
    return $html.'</details>';
}
function pct63(int $clicks,int $views):string {return $views?number_format(100*$clicks/$views,2).'%':'—';}
function metrics63(array $r,bool $admin):string {
    $h='<div class="a63-metrics">';
    $values=['Impressions'=>number_format((int)$r['impressions']),'Clicks'=>number_format((int)$r['clicks']),'Click rate'=>pct63((int)$r['clicks'],(int)$r['impressions']),$admin?'Net receipts':'Total spent'=>money($r['net'])];
    foreach($values as $key=>$v)$h.='<div><small>'.e($key).'</small><strong>'.e($v).'</strong></div>';
    return $h.'</div>';
}
function campaigns63(bool $admin):never {
    $u=$admin?permit('content'):user();
    $where=$admin?'':' WHERE advertiser=?';$args=$admin?[]:[$u['id']];
    $totals=one("SELECT COALESCE(SUM(impressions),0) impressions,COALESCE(SUM(clicks),0) clicks,
        COALESCE(SUM(CASE WHEN receipt IS NOT NULL AND refunded_at IS NULL THEN price_minor ELSE 0 END),0) net,
        COALESCE(SUM(CASE WHEN refunded_at IS NOT NULL THEN price_minor ELSE 0 END),0) refunds FROM z63_campaigns".$where,$args);
    $path=$admin?'ads':'my-ads';
    $name=$admin?'Advertising dashboard':'My advertising';
    $h=title($name,'All-time performance across your campaigns. Times are shown in UTC.').metrics63($totals,$admin);
    if($admin){
        $h.=text('Gross revenue was '.money((int)$totals['net']+(int)$totals['refunds']).'. Recorded refunds total '.money($totals['refunds']).'. Only confirmed payments count.').inventory63().plans63()
            .'<div class="actions">'.linkTo('text-ads','Upload images and manage owner adverts',[],'secondary').linkTo('advertise','View public prices',[],'secondary').'</div>';
    }else $h.='<div class="actions">'.linkTo('advertise','Create an advert',[],'primary').linkTo('contact','Arrange payment',['topic'=>'advert'],'secondary').'</div>';
    $h.='<details class="a63-info"><summary>How are results counted?</summary>'.text('An impression counts after at least half the card is visible for one continuous second. Clicks count visits to the sponsor link. Video plays do not count as visits. Each metric counts at most once per browser session per campaign in 30 minutes. Administrators and the campaign owner are excluded. These are estimates.').'</details>';
    $filter=queryText('filter',15);
    $filters=[''=>'All','pending'=>'Pending','approved'=>'Awaiting payment','live'=>'Live','history'=>'History'];
    enum($filter,array_keys($filters));
    $h.='<div class="actions">';
    foreach($filters as $value=>$label)$h.=linkTo($path,$label,['filter'=>$value],$value===$filter?'primary':'secondary');
    $h.='</div>';
    $now=time();$hold=$now-172800;
    $cond=match($filter){
        'pending'=>"state='pending'",'approved'=>"state='approved' AND reviewed_at>$hold",'live'=>"state='live' AND ends>$now",
        'history'=>"(state NOT IN ('pending','approved','live') OR (state='live' AND ends<=$now) OR (state='approved' AND reviewed_at<=$hold))",default=>'1=1'};
    $where.=($admin?' WHERE ':' AND ').$cond;
    $list=all('SELECT * FROM z63_campaigns'.$where.' ORDER BY id DESC LIMIT 21 OFFSET '.offset(),$args);
    $h.=rows($path,['filter'=>$filter],$list,fn($r)=>campaignCard63($r,$admin,canAdmin($u,'access')));
    render($name,'<div class="a63-wrap">'.$h.'</div>');
}
function campaignCard63(array $r,bool $admin,bool $owner):string {
    $id=(int)$r['id'];$state=state63($r);$src=e(url('ad-media',['id'=>$id]));
    $media=$r['media_kind']==='image'?'<img src="'.$src.'" loading="lazy" alt="Advert preview">':'<video src="'.$src.'" controls preload="none" playsinline></video>';
    $desc='#'.$id.' · '.slot63((int)$r['slot']).' · '.$r['package_name'].' · '.$r['days_count'].' days · '.money($r['price_minor']);
    $body='<div class="a63-review"><div>'.$media.'</div><div>'.badge(ucfirst($state)).'<small>'.e($desc).'</small><h2>'.e($r['sponsor']).'</h2>'.text($r['headline']).'<a target="_blank" rel="noopener noreferrer" href="'.e($r['destination']).'">'.e($r['destination']).'</a>';
    $date=fn($t)=>gmdate('d M Y H:i',(int)$t);
    $body.=text('Submitted '.$date($r['submitted']).($admin?' · Advertiser #'.$r['advertiser']:''));
    if($state==='approved')$body.=text('Payment deadline '.$date($r['reviewed_at']+172800).'. Quote campaign #'.$id.' when contacting the team.');
    if($r['starts'])$body.=text('Started '.$date($r['starts']).' · '.($state==='live'?'Ends ':'Ended ').$date(min($r['ends'],$r['stopped_at']??PHP_INT_MAX,$r['refunded_at']??PHP_INT_MAX)));
    if($r['note']!=='')$body.=text($r['note']);
    if($owner&&$r['receipt'])$body.=text('Receipt '.$r['receipt'].($r['refund_ref']?' · Refund '.$r['refund_ref']:''));
    $body.='</div></div>';
    $r['net']=$r['receipt']!==null&&$r['refunded_at']===null?$r['price_minor']:0;
    $body.=metrics63($r,$admin);
    $btn=fn($op,$label,$fields='')=>form('ad-decision',hidden('op',$op).$fields,$label,['id'=>$id]);
    if(!$admin&&$state==='approved')$body.=cardButtons76('ad',$id);
    if(!$admin&&$state==='approved'&&enabled64())$body.=linkTo('x402','Pay with Coxy Wallet · Testnet',['purpose'=>'ad','id'=>$id],'primary');
    if($r['starts']&&$r['receipt']===null)$body.=badge('Test payment · no cash revenue');
    if(!$admin&&in_array($state,['pending','approved'],true))$body.=$btn('withdraw','Withdraw request');
    if($admin){
        if($state==='pending')$body.=approval76($r);
        if(in_array($state,['pending','approved','live'],true)){
            $label=$state==='live'?'Stop campaign':'Reject request';
            $body.='<details><summary>'.$label.'</summary>'.$btn($state==='live'?'stop':'reject',$label,field('note','Reason for advertiser')).'</details>';
        }
        if($owner&&($state==='approved'||$r['receipt']!==null)&&in_array($state,['approved','live','stopped','completed'],true)){
            $pay=$state==='approved';$label=$pay?'Record payment and publish':'Record full refund';
            $fields=field('reference','Unique accounting reference').($pay?field('amount','Amount received in USD'):'')
                .'<label class="check"><input type="checkbox" name="confirmed" value="yes" required>I confirm that '.e(money($r['price_minor'])).' was '.($pay?'received':'refunded').' outside Zonke.</label>';
            $body.='<details><summary>'.$label.'</summary>'.$btn($pay?'pay':'refund',$label,$fields).'</details>';
        }
    }
    return box($body,'a63-campaign');
}
function inventory63():string {
    $now=time();
    $numbers=array_column(all("SELECT slot,SUM(impressions) seen,SUM(clicks) visits,
        SUM(CASE WHEN receipt IS NOT NULL AND refunded_at IS NULL THEN price_minor ELSE 0 END) revenue,
        SUM(CASE WHEN state='pending' THEN 1 ELSE 0 END) waiting FROM z63_campaigns GROUP BY slot"),null,'slot');
    $busy=array_column(all("SELECT slot,sponsor,state,ends,reviewed_at FROM z63_campaigns WHERE (state='live' AND ends>?) OR (state='approved' AND reviewed_at>?)",[$now,$now-172800]),null,'slot');
    $legacy=array_column(all('SELECT slot,sponsor,expires FROM z62_ads WHERE expires>=UTC_DATE()'),null,'slot');
    $h='<details class="card a63-inventory"><summary>All eight positions</summary><div class="a63-scroll"><table><thead><tr><th>Position</th><th>Current booking</th><th>Pending</th><th>Impressions</th><th>Clicks</th><th>Net receipts</th></tr></thead><tbody>';
    for($i=1;$i<=8;$i++){
        $row=$numbers[$i]??[];$label='Available';
        if(isset($busy[$i])){
            $r=$busy[$i];$live=$r['state']==='live';
            $label=($live?'Live':'Reserved').' · '.$r['sponsor'].' · until '.gmdate('d M Y H:i',$live?(int)$r['ends']:$r['reviewed_at']+172800);
        }elseif(isset($legacy[$i]))$label='Owner · '.$legacy[$i]['sponsor'].' · through '.$legacy[$i]['expires'];
        $h.='<tr><td>'.e(slot63($i)).'</td><td>'.e($label).'</td><td>'.(int)($row['waiting']??0).'</td><td>'.number_format((int)($row['seen']??0)).'</td><td>'.number_format((int)($row['visits']??0)).'</td><td>'.e(money($row['revenue']??0)).'</td></tr>';
    }
    return $h.'</tbody></table></div><small>Totals cover media campaigns only. Owner placements are shown for availability.</small></details>';
}

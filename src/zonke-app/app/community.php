<?php
declare(strict_types=1);
namespace Zonke;
require_once __DIR__.'/clips062.php';
require_once __DIR__.'/advertising.php';

function footer62(string $lang):string {
    $h='';
    foreach(['contact'=>'Contact','support'=>'Support','gdpr'=>'GDPR & Data Protection','terms'=>'Terms & Conditions','privacy'=>'Privacy Policy'] as $key=>$name){
        if($lang==='fr')$name=['support'=>'Assistance','gdpr'=>'RGPD et protection des données','terms'=>'Conditions générales','privacy'=>'Confidentialité'][$key]??$name;
        $h.=in_array($key,['contact','support'],true)?linkTo($key,$name,['lang'=>$lang]):linkTo('page',$name,['slug'=>$key,'lang'=>$lang]);
    }
    return linkTo('advertise',$lang==='fr'?'Publicité':'Advertise',['lang'=>$lang]).$h;
}

function info62(string $key):never {
    $l=studioLang();$fr=$l==='fr';$route=$_GET['r']??'page';
    if($route==='support' && current() && current()['email_verified_at'] && (current()['role']!=='admin'||canAdmin(current(),'support')))supportPage();
    if($route==='page' && !in_array($key,['about','how-it-works','privacy','gdpr','terms'],true))studioPublicEntry('page');
    $book=require __DIR__.($fr?'/fr062.php':'/en062.php');
    if(!isset($book[$key]))studioPublicEntry('page');
    [$name,$lead,$sections]=$book[$key];
    $h=title($name,$lead);
    $extra=['public'=>true,'locale'=>$l,'bilingual'=>true,'description'=>$lead];
    if($route==='page')$extra['slug']=$key;
    if($key==='blog' && studioPublicEntries(studioLive(),'article'))$h.=studioBlogCards(studioLive(),$l,35);
    foreach($sections as $heading=>$paragraphs){
        $body='';
        foreach(explode('|',$paragraphs) as $paragraph)$body.=text($paragraph);
        $h.=$key==='faq'?'<details class="card studio-faq"><summary>'.e($heading).'</summary>'.$body.'</details>':box('<h2>'.e($heading).'</h2>'.$body);
    }
    if($key==='faq' && studioLive()['faqs'])$h.=studioFaqs(studioLive(),$l);
    if($key==='contact'){
        $choices=$fr?['general'=>'Question générale','support'=>'Assistance','privacy'=>'Données personnelles','advert'=>'Publicité','report'=>'Signalement']:['general'=>'General question','support'=>'Support','privacy'=>'Data protection','advert'=>'Advertising','report'=>'Report a concern'];
        $h.=box(form('contact-send',field('sender',$fr?'Votre nom':'Your name').field('reply_email',$fr?'Adresse électronique':'Email address','','email').selectField('topic',$fr?'Sujet':'Topic',$choices,queryText('topic',12)).area('body',$fr?'Votre message':'Your message').'<label class="z62-trap" aria-hidden="true">Leave empty<input name="website" autocomplete="off" tabindex="-1"></label>'.linkTo('page',$fr?'Confidentialité':'Privacy Policy',['slug'=>'privacy','lang'=>$l]),$fr?'Envoyer':'Send message',['lang'=>$l]));
    }
    if($key==='support')$h.='<div class="actions">'.linkTo('forgot',$fr?'Récupérer mon compte':'Recover my account',[],'secondary').linkTo('tickets',$fr?'Mes demandes privées':'My private tickets',[],'secondary').'</div>';
    if($key!=='contact')$h.='<div class="actions">'.linkTo('contact',$fr?'Nous contacter':'Contact us',['lang'=>$l,'topic'=>in_array($key,['privacy','gdpr'])?'privacy':($key==='support'?'support':'general')],'primary').linkTo('home',$fr?'Explorer':'Browse work',['lang'=>$l],'secondary').'</div>';
    render($name,'<div class="z62-copy">'.$h.'</div>',false,$extra);
}

function send62():never {
    rate('public-contact',ip(),5,3600);
    $email=input('reply_email',254);
    if(input('website',90,false)!==''||!filter_var($email,FILTER_VALIDATE_EMAIL))fail(422,'Please enter a valid email address.');
    $topic=enum(input('topic',12),['general','support','privacy','advert','report']);
    $name=input('sender',90);$body=input('body',3000);
    tx(function()use($name,$email,$topic,$body){
        run('INSERT INTO z62_contacts(sender,reply_email,subject,body) VALUES(?,?,?,?)',[$name,$email,$topic,$body]);
        team62('support','A new enquiry is waiting in the contact inbox.');
    });
    flash(browseLabel('Your message is in the support inbox.','Votre message a été reçu.'));
    go('contact',['lang'=>studioLang()]);
}
function team62(string $role,string $message):void {
    run("INSERT INTO notifications(user_id,body) SELECT u.id,? FROM users u JOIN admin_access a ON a.user_id=u.id WHERE (u.role='admin' OR (u.role='owner' AND a.access_role='owner')) AND u.status='active' AND a.access_role IN ('owner','admin',?)",[$message,$role]);
}
function enquiries62():never {
    permit('support');
    $list=all('SELECT * FROM z62_contacts ORDER BY closed,id DESC LIMIT 21 OFFSET '.offset());
    render('Contact inbox',title('Contact inbox','Reply through your email application. Close a request after you have answered it.').rows('enquiries',[],$list,function($r){
        return box(badge($r['subject']).badge($r['closed']?'Closed':'Open').'<h3>'.e($r['sender']).'</h3><small>'.e($r['created']).'</small>'.text($r['body']).'<a href="mailto:'.e(rawurlencode($r['reply_email'])).'">'.e($r['reply_email']).'</a><div class="actions">'.form('enquiry-update',hidden('change',$r['closed']?'open':'close'),$r['closed']?'Reopen':'Close',['id'=>$r['id']]).form('enquiry-update',hidden('change','remove').'<label><input type="checkbox" required> Delete permanently</label>','Delete',['id'=>$r['id']]).'</div>');
    }));
}
function enquiry62():never {
    permit('support');$op=enum(input('change'),['open','close','remove']);
    if($op==='remove')run('DELETE FROM z62_contacts WHERE id=?',[id()]);
    else run('UPDATE z62_contacts SET closed=? WHERE id=?',[(int)($op==='close'),id()]);
    go('enquiries');
}
function unread62(array $u):int {
    return (int)one('SELECT COUNT(*) n FROM notifications WHERE user_id=? AND read_at IS NULL',[$u['id']])['n'];
}
function alertLink62(array $u):string {
    $n=unread62($u);
    return '<a id="z62-alert" href="'.e(url('notifications')).'">Notifications <b aria-live="polite">'.$n.'</b></a>';
}
function alerts62():never {
    $u=user();header('Content-Type: application/json');header('Cache-Control: no-store');
    echo json_encode(['count'=>unread62($u)]);exit;
}
function read62():never {
    $u=user();run('UPDATE notifications SET read_at=UTC_TIMESTAMP() WHERE id=? AND user_id=? AND read_at IS NULL',[id(),$u['id']]);
    go('notifications');
}
function decorate62(string $html,string $route,?array $u):string {
    $html=videos62($html);
    if($route==='support' && $u && !str_contains($html,'z62-copy'))$html=linkTo('contact',browseLabel('Contact us','Nous contacter'),['lang'=>studioLang()],'secondary').$html;
    if($u && in_array($route,['admin','dashboard','notifications'],true)){
        $buttons=linkTo('x402-log','Test payments',[],'secondary');
        if($u['role']==='admin'){
            foreach(['support'=>['enquiries','Open enquiries','SELECT COUNT(*) n FROM z62_contacts WHERE closed=0'],
                'content'=>['ads','Advertising · pending',"SELECT COUNT(*) n FROM z63_campaigns WHERE state='pending'"],
                'jobs'=>['review-clips','Videos to review',"SELECT COUNT(*) n FROM z62_clips WHERE state='pending'"]] as $perm=>[$path,$label,$sql])
                if(canAdmin($u,$perm))$buttons.=linkTo($path,$label.' ('.one($sql)['n'].')',[],'secondary');
        }else{
            $buyer=$u['role']==='buyer';
            $buttons.=linkTo('my-ads','My advertising',[],'secondary').linkTo('clips',$buyer?'Manage job videos':'Manage profile video',[],'primary').linkTo($buyer?'my-jobs':'my-bids',$buyer?'My jobs':'My proposals',[],'secondary').linkTo('projects','My projects',[],'secondary');
        }
        $recent=all('SELECT id,body FROM notifications WHERE user_id=? AND read_at IS NULL ORDER BY id DESC LIMIT 3',[$u['id']]);
        $list='';
        foreach($recent as $r)$list.='<div class="z62-note">'.text($r['body']).form('alert-read','','Mark read',['id'=>$r['id']]).'</div>';
        $panel=box('<h2>'.($route==='notifications'?'Unread updates':'Quick actions').'</h2><div class="actions">'.$buttons.linkTo('notifications','All notifications',[],'secondary').'</div>'.($list?:text('You are up to date.')),'z62-panel');
        $html=$panel.$html;
    }
    if($u && $u['email_verified_at'] && (($route==='my-jobs'&&$u['role']==='buyer')||($route==='profile'&&$u['role']==='freelancer')))$html=linkTo('clips','Manage card videos',[],'secondary').$html;
    if(in_array($route,['home','jobs','talents'],true)){try{$html=rails62($html);}catch(\PDOException $e){logFailure($e);}}
    return $html;
}
function ads62():never {
    permit('content');$h=title('Advertising','Upload an optional image and set the sponsor, link and end date for each position. Dates use UTC. Clear the sponsor to release a slot.');
    if(!ready761('images'))render('Advertising',$h.setupNotice761());
    $ads=array_column(all('SELECT a.*,i.asset FROM z62_ads a LEFT JOIN z76_slot_images i ON i.slot=a.slot'),null,'slot');
    for($i=1;$i<=8;$i++){
        $a=$ads[$i]??[];
        $h.=slotForm76($i,$a);
    }
    render('Advertising',$h);
}
function adSave62():never {
    permit('content');if(!ready761('images'))fail(503,'Complete the advertising database upgrade first.');$i=integer(id(),1,8);$s=input('sponsor',45,false);
    $upload=($_FILES['creative']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE;
    $remove=($_POST['remove_image']??'')==='1';
    if($upload&&($s===''||$remove))fail(422,'Enter a sponsor and uncheck Remove before uploading a new image.');
    $asset=null;
    if($upload){
        [$asset,$kind]=store63();
        if($kind!=='image'){@unlink(folder63().'/'.$asset);fail(422,'Choose a JPEG, PNG or WebP image.');}
    }
    try{$old=tx(function()use($i,$s,$asset,$remove){
    lock63($i);
    if($s!=='' && busy63($i,false))fail(409,'This position has a media booking.');
    if($s==='')run('DELETE FROM z62_ads WHERE slot=?',[$i]);
    else{
        $dest=input('destination',512);$date=newDeadline(input('expires',10));
        if(!$date||!filter_var($dest,FILTER_VALIDATE_URL)||parse_url($dest,PHP_URL_SCHEME)!=='https'||parse_url($dest,PHP_URL_USER)!==null)fail(422,'Use an HTTPS website and a valid end date.');
        run('REPLACE INTO z62_ads(slot,sponsor,headline,destination,expires) VALUES(?,?,?,?,?)',[$i,$s,input('headline',75),$dest,$date]);
    }
    $old=one('SELECT asset FROM z76_slot_images WHERE slot=? FOR UPDATE',[$i])['asset']??null;
    if($s===''||$remove)run('DELETE FROM z76_slot_images WHERE slot=?',[$i]);
    elseif($asset)run('REPLACE INTO z76_slot_images(slot,asset) VALUES(?,?)',[$i,$asset]);
    else $old=null;
    audit('owner_ad_saved','slot',$i);
    return $old;
    });}catch(\Throwable $e){if($asset)@unlink(folder63().'/'.$asset);throw $e;}
    if($old&&preg_match('/^[a-f0-9]{32}$/D',$old))@unlink(folder63().'/'.$old);
    flash('Advertising slot updated.');go('text-ads');
}
function rails62(string $html):string {
    $ads=array_column(all((ready761('images')?'SELECT a.*,i.asset FROM z62_ads a LEFT JOIN z76_slot_images i ON i.slot=a.slot':'SELECT a.*,NULL AS asset FROM z62_ads a').' WHERE expires>=UTC_DATE() ORDER BY a.slot LIMIT 8'),null,'slot');
    $media=array_column(all("SELECT id,slot,headline,sponsor,destination,media_kind FROM z63_campaigns WHERE state='live' AND ends>?",[time()]),null,'slot');
    $rails=['',''];
    for($i=1;$i<=8;$i++){
        if(isset($media[$i])){$rails[(int)($i>4)].=creative63($media[$i]);continue;}
        $a=$ads[$i]??null;
        $dest=$a['destination']??url('advertise',['slot'=>$i,'lang'=>studioLang()]);
        if(!empty($a['asset'])){
            $image=e(url('slot-image',['id'=>$i,'v'=>$a['asset']]));
            $rails[(int)($i>4)].='<article class="z62-ad a63-card"><small>'.browseLabel('Advertisement','Publicité').' · '.sprintf('%02d',$i).'</small><div class="a63-visual"><a href="'.e($dest).'" rel="sponsored noopener noreferrer"><img alt="'.e($a['sponsor']).'" src="'.$image.'" loading="lazy" decoding="async"></a></div><a href="'.e($dest).'" rel="sponsored noopener noreferrer"><strong>'.e($a['sponsor']).' ↗</strong><span>'.e($a['headline']).'</span></a></article>';
            continue;
        }
        $rails[(int)($i>4)].='<a class="z62-ad" rel="sponsored noopener noreferrer" href="'.e($dest).'"><small>'.browseLabel('Advertisement','Publicité').' · '.sprintf('%02d',$i).'</small><strong>'.e($a['sponsor']??browseLabel(['Reach buyers','Show your work','Promote a course','Share your tools','Reach talent','Launch a service','Promote an event','Grow your brand'][$i-1],['Trouvez des clients','Présentez vos créations','Proposez un cours','Partagez vos outils','Trouvez des talents','Lancez un service','Annoncez un événement','Développez votre marque'][$i-1])).'</strong><span>'.e($a['headline']??browseLabel('Advertise here','Votre annonce ici')).'</span><b>↗</b></a>';
    }
    return '<div class="z62-board"><div class="z62-middle">'.$html.'</div><aside class="z62-left">'.$rails[0].'</aside><aside class="z62-right">'.$rails[1].'</aside></div>';
}

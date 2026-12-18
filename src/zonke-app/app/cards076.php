<?php
declare(strict_types=1);
namespace Zonke;

// Only test credentials on an explicitly enabled staging installation.
function cardEnabled76(string $provider):bool {
    return getenv('ZONKE_CARD_MODE')==='test'&&ready761('cards')&&in_array($provider,['stripe','paystack'],true)
        &&str_starts_with((string)getenv('ZONKE_'.strtoupper($provider).'_TEST_KEY'),'sk_test_');
}
function cardButtons76(string $kind,int $id):string {
    if(!function_exists('curl_init'))return '';
    $buttons='';
    foreach(['stripe'=>'Stripe','paystack'=>'Paystack'] as $provider=>$label){
        if(!cardEnabled76($provider))continue;
        $buttons.=form('card-start',hidden('purpose',$kind).hidden('provider',$provider),'Credit or debit card · '.$label.' test',['id'=>$id]);
    }
    if(!$buttons)return '';
    $prior=one("SELECT ref,provider FROM z76_card_orders WHERE uid=? AND purpose=? AND target=? AND state='pending' ORDER BY created DESC LIMIT 1",[(int)user()['id'],$kind,$id]);
    return box(text('Test checkout in USD. Use test cards only. No real money moves.').$buttons.
        ($prior?linkTo('card-return','Check last '.ucfirst($prior['provider']).' payment',['ref'=>$prior['ref']]):''));
}
function request76(string $provider,string $path,?array $post=null):array {
    if(!cardEnabled76($provider)||!function_exists('curl_init'))fail(503,'Test checkout requires PHP cURL and an enabled provider.');
    $stripe=$provider==='stripe';
    $url=($stripe?'https://api.stripe.com/v1/checkout/sessions':'https://api.paystack.co/transaction').$path;
    $key=(string)getenv('ZONKE_'.strtoupper($provider).'_TEST_KEY');
    if(!preg_match('/^sk_test_[a-zA-Z0-9_]+$/D',$key))fail(503,'Invalid test configuration.');
    $headers=['Authorization: Bearer '.$key,'Accept: application/json'];
    $ch=curl_init($url);
    if($post!==null){
        $headers[]=$stripe?'Content-Type: application/x-www-form-urlencoded':'Content-Type: application/json';
        if($stripe)$headers[]='Idempotency-Key: '.$post['client_reference_id'];
        curl_setopt($ch,CURLOPT_POSTFIELDS,$stripe?http_build_query($post):json_encode($post,JSON_THROW_ON_ERROR));
    }
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_HTTPHEADER=>$headers,
        CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_TIMEOUT=>18]);
    $body=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
    $data=is_string($body)?json_decode($body,true):null;
    if($status<200||$status>=300||!is_array($data)||(!$stripe&&(!($data['status']??false)||!is_array($data['data']??null))))
        fail(502,'The card provider could not confirm this request. Check test credentials, USD support and provider status. Check existing payments before trying again.');
    return $stripe?$data:$data['data'];
}
function cardStart76():never {
    $u=user();$uid=(int)$u['id'];$kind=enum(input('purpose',12),['ad','milestone']);$id=id();
    $provider=enum(input('provider',12),['stripe','paystack']);
    if(!cardEnabled76($provider))fail(403,'This card gateway is not enabled.');
    if($kind==='milestone'&&$u['role']!=='buyer')fail(403,'A buyer account is required.');
    $base=rtrim(config()['base_url'],'/').'/';
    if(!str_starts_with($base,'https://'))fail(503,'Configure the HTTPS site URL before card checkout.');
    rate('card-start',(string)$uid,10,900);
    $ref=bin2hex(random_bytes(16));
    $price=tx(function()use($kind,$id,$uid,$ref,$provider){
        [$amount]=target64($kind,$id,$uid);
        if($amount<1||$amount>99999999)fail(422,'This price is outside the card test range.');
        if(open64($kind,$id))fail(409,'A wallet payment is pending. Check the payment log first.');
        if(one("SELECT ref FROM z76_card_orders WHERE purpose=? AND target=? AND state='review' FOR UPDATE",[$kind,$id]))
            fail(409,'A test payment needs review. Contact support before trying again.');
        if(one("SELECT ref FROM z76_card_orders WHERE purpose=? AND target=? AND state IN ('created','pending') AND created>? FOR UPDATE",[$kind,$id,time()-900]))
            fail(409,'A checkout is already in progress. Check the last payment or wait up to 15 minutes before restarting.');
        run('INSERT INTO z76_card_orders(ref,uid,purpose,target,amount,provider,created) VALUES(?,?,?,?,?,?,?)',[$ref,$uid,$kind,$id,$amount,$provider,time()]);
        return $amount;
    });
    $return=$base.url('card-return',['ref'=>$ref]);
    $stripe=$provider==='stripe';
    try{
        if($stripe){
            $r=request76($provider,'',['mode'=>'payment','payment_method_types'=>['card'],'client_reference_id'=>$ref,
                'success_url'=>$return,'cancel_url'=>$base.url($kind==='ad'?'my-ads':'payments'),
                'line_items'=>[['quantity'=>1,'price_data'=>['currency'=>'usd','unit_amount'=>$price,
                  'product_data'=>['name'=>'Zonke test '.$kind.' #'.$id]]]]]);
            $remote=$r['id']??'';$url=$r['url']??'';
            if(($r['livemode']??true)!==false||!preg_match('/^cs_test_[a-zA-Z0-9]+$/D',$remote))fail(502,'Invalid Stripe test checkout.');
        }else{
            $r=request76($provider,'/initialize',['reference'=>$ref,'amount'=>$price,'currency'=>'USD','email'=>$u['email'],'callback_url'=>$return,'channels'=>['card']]);
            $remote=$r['reference']??'';$url=$r['authorization_url']??'';
            if($remote!==$ref)fail(502,'Paystack reference mismatch.');
        }
        if(!is_string($url)||!str_starts_with($url,$stripe?'https://checkout.stripe.com/':'https://checkout.paystack.com/')||!filter_var($url,FILTER_VALIDATE_URL))fail(502,'Invalid checkout destination.');
        run("UPDATE z76_card_orders SET state='pending',remote_id=? WHERE ref=?",[$remote,$ref]);
    }catch(\Throwable $e){
        run("UPDATE z76_card_orders SET state='failed' WHERE ref=? AND state='created'",[$ref]);throw $e;
    }
    // Use an explicit link. The site's form-action policy restricts form redirects.
    render('Card checkout',box(title('Test card payment',money($price).' · '.ucfirst($provider))
        .text('Use a test card on the provider’s secure page. Return to Zonke to confirm your payment.')
        .'<a class="primary" rel="noreferrer" href="'.e($url).'">Continue to '.ucfirst($provider).'</a>'));
}
function order76():array {
    if(!ready761('cards'))fail(503,'Card orders are temporarily unavailable.');
    $ref=queryText('ref',32);
    if(!preg_match('/^[a-f0-9]{32}$/D',$ref))fail(404,'Invalid checkout reference.');
    return findOrFail(one('SELECT * FROM z76_card_orders WHERE ref=? AND uid=?',[$ref,user()['id']]));
}
function cardReturn76():never {
    $o=order76();
    $h=title('Test card payment',ucfirst($o['provider']).' · '.money($o['amount']).' · '.$o['purpose'].' #'.$o['target']);
    if($o['state']==='pending')$h.='<div id="verify76">'.form('card-check','','Verify payment',['ref'=>$o['ref']]).'</div><script src="assets/verify076.js" defer></script>';
    else $h.=text('Payment status is '.$o['state'].'.');
    render('Test payment',box($h.linkTo($o['purpose']==='ad'?'my-ads':'payments','Return to dashboard')));
}
function verified76(array $o,array $r):bool {
    if($o['provider']==='stripe'){
        return ($r['livemode']??true)===false&&($r['mode']??'')==='payment'&&($r['status']??'')==='complete'
          &&($r['payment_status']??'')==='paid'&&($r['currency']??'')==='usd'&&($r['amount_total']??null)===(int)$o['amount']
          &&($r['client_reference_id']??'')===$o['ref']&&($r['id']??'')===$o['remote_id'];
    }
    return $o['provider']==='paystack'&&($r['domain']??'')==='test'&&($r['status']??'')==='success'
        &&($r['channel']??'')==='card'&&($r['reference']??'')===$o['ref']&&($r['currency']??'')==='USD'&&($r['amount']??null)===(int)$o['amount'];
}
function applyCard76(array $o,array $response):void {
    if(!verified76($o,$response))fail(409,'No matching successful test payment was confirmed. Check the provider before retrying.');
    tx(function()use($o){
        $uid=(int)$o['uid'];$id=(int)$o['target'];$kind=$o['purpose'];
        $order=findOrFail(one('SELECT * FROM z76_card_orders WHERE ref=? AND uid=? FOR UPDATE',[$o['ref'],$uid]));
        if($order['state']==='paid')return;
        if($order['state']!=='pending'||$order['remote_id']!==$o['remote_id'])fail(409,'Checkout unavailable.');
        [$price,$row,$intent]=array_pad(target64($kind,$id,$uid,true),3,null);
        if(open64($kind,$id)||$price!==(int)$o['amount'])fail(409,'The booking or funding request changed. Contact support before retrying.');
        $now=time();
        if($kind==='ad'){
            run("UPDATE z63_campaigns SET state='live',starts=?,ends=? WHERE id=?",[$now,$now+86400*(int)$row['days_count'],$id]);
            notify($uid,"Campaign #$id is live in test mode.");
        }else{
            $iid=(int)$intent['id'];$source=finAccount('issuance');$escrow=finAccount('escrow',$iid);
            if((int)$escrow['balance_minor']!==0)fail(409,'Already funded.');
            finPost('fund',$iid,$iid,$uid,$price,[[$source,'debit',$price],[$escrow,'credit',$price]]);
            run("UPDATE finance_intents SET status='funded' WHERE id=?",[$iid]);
            notify((int)$row['freelancer_id'],"Milestone #$id funded in sandbox escrow.");
            notify($uid,"Test card deposit confirmed for milestone #$id.");
        }
        run("UPDATE z76_card_orders SET state='paid',settled=? WHERE ref=?",[$now,$o['ref']]);
        audit('card_test_paid',$kind,$id,$uid);
    });
}
function cardCheck76():never {
    $o=order76();$back=$o['purpose']==='ad'?'my-ads':'payments';
    if($o['state']==='paid')go($back);
    if($o['state']!=='pending')fail(409,'Checkout unavailable.');
    rate('card-verify',(string)$o['uid'],25,900);
    $path=$o['provider']==='stripe'?'/':'/verify/';
    $r=request76($o['provider'],$path.rawurlencode($o['remote_id']));
    try{applyCard76($o,$r);}
    catch(HttpError $e){
        if(verified76($o,$r)&&in_array($e->status,[403,404,409],true)){
            run("UPDATE z76_card_orders SET state='review' WHERE ref=? AND state='pending'",[$o['ref']]);
            fail(409,'The provider confirmed a test payment but the booking or milestone changed. Contact support before attempting another payment.');
        }
        throw $e;
    }
    flash('Test card payment verified. No real funds moved.');go($back);
}

function gatewayPanel76():string {
    if(!ready761('cards'))return setupNotice761();
    $body='<h2>Credit and debit cards</h2>'.text('Test mode only. Card payments never count towards cash revenue.');
    foreach(['stripe','paystack'] as $name){
        $status=!cardEnabled76($name)?'Disabled':(!function_exists('curl_init')?'PHP cURL required':'Configured for testing');
        $body.='<p>'.ucfirst($name).' '.badge($status).'</p>';
    }
    $body.='<details><summary>Recent test orders</summary>';
    $orders=all('SELECT uid,provider,purpose,target,amount,state,created FROM z76_card_orders ORDER BY created DESC LIMIT 20');
    if(!$orders)$body.=text('No test orders yet.');
    foreach($orders as $o)$body.=text(implode(' · ',[gmdate('Y-m-d H:i',(int)$o['created']).' UTC',ucfirst($o['provider']),'Account #'.$o['uid'],$o['purpose'].' #'.$o['target'],money($o['amount']),$o['state']]));
    return box($body.'</details>');
}

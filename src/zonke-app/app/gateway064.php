<?php
declare(strict_types=1);
namespace Zonke;
use Zonke\X402 as X;
require_once __DIR__.'/xprotocol.php';
require_once __DIR__.'/xnetwork.php';
require_once __DIR__.'/token065.php';
require_once __DIR__.'/escrow065.php';
function evm65(string $rail):bool{return in_array($rail,['eth','base'],true);}
function native65(string $rail):bool{return in_array($rail,['coxy','coxyusd'],true);}
const USDC64='31dde3db98ad05feb688d4dbb146b3b6054e1246cbcef98c79b0bf665553444378';
function env64(string $key):string {return trim((string)getenv('ZONKE_X402_'.$key));}
function enabled64():bool {return env64('MODE')==='preprod';}
function remote64():X\HttpRemote {
    $bf=env64('BLOCKFROST');X\demand(str_starts_with($bf,'preprod'),'PREPROD_PROVIDER_REQUIRED');
    $url=rtrim(env64('FACILITATOR'),'/');
    X\demand(!$url||preg_match('~^https://[A-Za-z0-9.-]+(:[0-9]+)?(/[a-zA-Z0-9_-]+)*$~D',$url)===1,'FACILITATOR_URL_INVALID');
    return new X\HttpRemote(['blockfrost_project_id'=>$bf,'facilitator_url'=>$url,'facilitator_bearer'=>env64('BEARER')]);
}
function open64(string $purpose,int $id):?array {
    return one("SELECT * FROM z64_orders WHERE purpose=? AND target=? AND (state IN ('pending','signed','review') OR (state IN ('quoted','draft') AND (expires>=? OR (rail IN ('ada','usdcx','eth','base') AND expires>=?)))) ORDER BY id DESC LIMIT 1".(db()->inTransaction()?' FOR UPDATE':''),[$purpose,$id,time(),time()-300]);
}
function target64(string $purpose,int $id,int $uid,bool $settling=false):array {
    if($purpose==='ad'){
        $slot=(int)findOrFail(one('SELECT slot FROM z63_campaigns WHERE id=?',[$id]))['slot'];
        lock63($slot);
        $r=findOrFail(one('SELECT * FROM z63_campaigns WHERE id=? AND advertiser=? FOR UPDATE',[$id,$uid]));
        if(state63($r)!=='approved'||(!$settling&&$r['reviewed_at']+172800<time()+1800))fail(409,'A current approval with at least 30 minutes left is required.');
        return [(int)$r['price_minor'],$r];
    }
    if($purpose!=='milestone')fail(422,'Unknown purpose.');
    finRequire();
    $pid=(int)findOrFail(one('SELECT project_id FROM milestones WHERE id=?',[$id]))['project_id'];
    $p=findOrFail(one('SELECT * FROM projects WHERE id=? AND buyer_id=? FOR UPDATE',[$pid,$uid]));
    separate65($pid);
    $m=findOrFail(one('SELECT * FROM milestones WHERE id=? AND project_id=? FOR UPDATE',[$id,$pid]));
    finOpen(finControl(true));$fp=findOrFail(finProject($pid));$i=finIntent($pid,$id,true);finCheckIntent($i,$m,$fp);
    if($p['payment_mode']!=='sandbox'||$p['currency']!=='USD'||!in_array($p['status'],['active','submitted','changes_requested'],true)||$m['status']!=='planned'||$i['status']!=='pending'||projectPlanPending($pid))fail(409,'Milestone is not available for a sandbox deposit.');
    return [(int)$i['amount_minor'],$p,$i];
}
function quote64(string $kind,int $id,int $uid,string $rail,string $payer):array {
    return tx(function()use($kind,$id,$uid,$rail,$payer){
        [$price]=target64($kind,$id,$uid);
        $current=open64($kind,$id);if($current)return $current;
        X\demand($price>0&&$price<=100000000,'TEST_AMOUNT_LIMIT');
        $eth=evm65($rail);$ada=$rail==='coxy';$base=$rail==='base';
        $dest=env64($eth?($base?'BASE_TO':'SEPOLIA_TO'):'CARDANO_TO');
        if($eth){
            $dest=strtolower($dest);$payer=strtolower($payer);
            foreach([$dest,$payer] as $address)X\demand((bool)preg_match('/^0x[0-9a-f]{40}$/D',$address)&&$address!=='0x'.str_repeat('0',40),'SEPOLIA_ADDRESS_REQUIRED');
            X\demand($dest!==$payer&&env64($base?'BASE':'SEPOLIA')==='on','SEPOLIA_DISABLED_OR_SELF_TRANSFER');
        }else{
            remote64();
            if(preg_match("/^[a-f0-9]{114}$/D",$payer))$payer=X\bech32($payer);$to=X\addressHex($dest);$from=X\addressHex($payer);
            X\demand(substr($to,2,56)!==substr($from,2,56),'SELF_PAYMENT');
        }
        $now=time();$expires=$now+(native65($rail)?600:1200);
        $units=match($rail){
            'coxy','ada'=>max(2000000,$price*10000),
            'coxyusd','usdcx'=>$price*10000,
            'base','eth'=>$price*1000000000,
            default=>throw new X\Fault('UNKNOWN_RAIL')};
        $ticket=null;
        if($rail==='coxyusd'){
            X\demand(env64('TOKEN_SIGN')==='on','WALLET_UPGRADE_REQUIRED');
            $req=X\requirements($dest,3,$units);
            $req['asset']=USDC64;$req['scheme']='zonke-cardano-native-v1';
            $req['extra']['carrierLovelace']='2000000';
        }elseif($ada){
            X\demand(env64('FACILITATOR')!==''&&env64('BEARER')!=='','FACILITATOR_NOT_CONFIGURED');
            $req=X\requirements($dest,3,$units);
        }else{
            // The suffix binds ordinary wallet transfers to exactly one immutable order.
            $units+=random_int(1,9999)*($eth?100000:1);
            $network=$eth?($base?'eip155:84532':'eip155:11155111'):'cardano:preprod';
            $asset=$eth?'native':($rail==='ada'?'lovelace':USDC64);
            $ticket=hash('sha256',"$network|$asset|$dest|$units");
            $req=['scheme'=>'zonke-receipt-v1','network'=>$network,'asset'=>$asset,'amount'=>(string)$units,'payTo'=>$dest,'maxTimeoutSeconds'=>1200,'extra'=>['payer'=>$payer,'confirmations'=>$eth?12:3]];
        }
        $resource=rtrim(config()['base_url'],'/').'/?r=x402&purpose='.$kind.'&id='.$id.'&quote='.bin2hex(random_bytes(12));
        $oid=insert('INSERT INTO z64_orders(purpose,target,uid,price_minor,rail,payer,pay_to,units,issued,expires,resource_url,requirements_json,ticket) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$kind,$id,$uid,$price,$rail,$payer,$dest,$units,$now,$expires,$resource,X\json($req),$ticket]);
        return findOrFail(one('SELECT * FROM z64_orders WHERE id=?',[$oid]));
    });
}
function cardProof64(X\Remote $remote,array $o):int {
    $h=$o['tx_hash'];$t=$remote->chain('/txs/'.$h);if(!$t)return -1;
    X\demand(($t['hash']??'')===$h&&($t['valid_contract']??null)===true&&X\hex64($t['block']??null),'TX_INVALID');
    $ts=X\uint($t['block_time']??null);$n=X\uint($t['block_height']??null);
    X\demand($ts>=$o['issued']&&$ts<=$o['expires'],'WRONG_TIME');
    $b=$remote->chain('/blocks/'.$n);$tip=$remote->chain('/blocks/latest');
    if(!$b||!$tip||$b['hash']!==$t['block']||abs(X\uint($tip['time'])-time())>180)return -1;
    $io=$remote->chain('/txs/'.$h.'/utxos');if(!$io)return -1;
    X\demand(($io['hash']??null)===$h&&!empty($io['inputs'])&&!empty($io['outputs']),'BAD_CHAIN_DATA');
    $payer=false;$hits=0;
    foreach($io['inputs'] as $v){
        if(!empty($v['reference'])||!empty($v['collateral']))continue;
        X\demand($v['address']!==$o['pay_to'],'TREASURY_INPUT');
        if($v['address']===$o['payer'])$payer=true;
    }
    foreach($io['outputs'] as $v){
        if($v['address']!==$o['pay_to'])continue;
        X\demand(empty($v['collateral'])&&empty($v['data_hash'])&&empty($v['inline_datum'])&&empty($v['reference_script_hash']),'UNSUPPORTED_OUTPUT');
        $amounts=array_column($v['amount'],'quantity','unit');
        X\demand(count($amounts)===count($v['amount']),'BAD_OUTPUT');
        if(in_array($o['rail'],['usdcx','coxyusd'],true))X\demand(count($amounts)===2&&X\uint($amounts['lovelace']??0)>0&&X\uint($amounts[USDC64]??0)===(int)$o['units'],'WRONG_USDCX');
        else X\demand(count($amounts)===1&&X\uint($amounts['lovelace']??0)===(int)$o['units'],'WRONG_ADA');
        $hits++;
    }
    X\demand($payer&&$hits===1,'WRONG_PAYMENT');
    return X\uint($tip['height'])-$n;
}
function rpc64(string $method,array $args,bool $base=false):mixed {
    $ctx=stream_context_create(['http'=>['method'=>'POST','header'=>"Content-Type: application/json\r\nConnection: close\r\n",'timeout'=>8,'follow_location'=>0,'content'=>X\json(['jsonrpc'=>'2.0','method'=>$method,'params'=>$args,'id'=>1])]]);
    $raw=@file_get_contents($base?'https://sepolia.base.org':'https://ethereum-sepolia-rpc.publicnode.com',false,$ctx,0,1500000);
    if(!$raw)throw new X\Fault('RPC_OFFLINE',503);
    $r=X\decode($raw);X\demand(array_key_exists('result',$r)&&!isset($r['error']),'RPC_UNAVAILABLE',503);return $r['result'];
}
function evmProof64(array $o,callable $rpc):int {
    $chain=$o['rail']==='base'?'0x14a34':'0xaa36a7';
    X\demand($rpc('eth_chainId',[])===$chain,'NETWORK_MISMATCH');
    $h='0x'.$o['tx_hash'];$t=$rpc('eth_getTransactionByHash',[$h]);$r=$rpc('eth_getTransactionReceipt',[$h]);
    if(!$r||!$t)return -1;
    X\demand($r['status']==='0x1'&&$r['transactionHash']===$h&&$t['hash']===$h&&$t['chainId']===$chain&&$t['from']===$o['payer']&&$t['to']===$o['pay_to']&&$t['input']==='0x'&&$t['value']==='0x'.dechex((int)$o['units']),'WRONG_SEPOLIA_PAYMENT');
    $b=$rpc('eth_getBlockByNumber',[$r['blockNumber'],false]);$tip=$rpc('eth_getBlockByNumber',['latest',false]);
    if(!$b||!$tip||$b['hash']!==$r['blockHash']||$t['blockHash']!==$b['hash']||abs(time()-hexdec($tip['timestamp']))>180)return -1;
    $ts=hexdec($b['timestamp']);X\demand($ts>=$o['issued']&&$ts<=$o['expires'],'WRONG_TIME');
    return (int)(hexdec($tip['number'])-hexdec($b['number']));
}
function finish64(array $o):void {
    tx(function()use($o){
        $uid=(int)$o['uid'];$id=(int)$o['target'];
        [$price,$row,$intent]=array_pad(target64($o['purpose'],$id,$uid,true),3,null);
        $order=findOrFail(one('SELECT * FROM z64_orders WHERE id=? FOR UPDATE',[$o['id']]));
        if($order['state']==='paid')return;
        X\demand($price===(int)$o['price_minor']&&$order['tx_hash']===$o['tx_hash']&&in_array($order['state'],['signed','pending'],true),'TARGET_CHANGED');
        $now=time();
        if($o['purpose']==='ad'){
            run("UPDATE z63_campaigns SET state='live',starts=?,ends=? WHERE id=?",[$now,$now+86400*(int)$row['days_count'],$id]);
            notify($uid,"Campaign #$id is live following testnet confirmation.");
        }else{
            $iid=(int)$intent['id'];$source=finAccount('issuance');$escrow=finAccount('escrow',$iid);
            X\demand((int)$escrow['balance_minor']===0,'ESCROW_ALREADY_FUNDED');
            finPost('fund',$iid,$iid,$uid,$price,[[$source,'debit',$price],[$escrow,'credit',$price]]);
            run("UPDATE finance_intents SET status='funded' WHERE id=?",[$iid]);
            notify((int)$row['freelancer_id'],"Milestone #$id funded in sandbox escrow via testnet.");
            notify($uid,"Test deposit confirmed for milestone #$id.");
        }
        run("UPDATE z64_orders SET state='paid',settled=?,message='Confirmed',signed_cbor=NULL WHERE id=?",[$now,$o['id']]);
    });
}
function reconcile64(int $id):void {
    if(!enabled64())return;
    $now=time();
    if(!run("UPDATE z64_orders SET lease_until=?,checked=? WHERE id=? AND state IN ('pending','signed') AND lease_until<? AND checked<?",[$now+200,$now,$id,$now,$now-15])->rowCount())return;
    $o=one('SELECT * FROM z64_orders WHERE id=?',[$id]);
    $message='Waiting for confirmations';$state=$o['state'];
    try{
        if($o['rail']==='coxyusd'){
            X\demand($o['tx_hash']===$o['body_hash'],'BODY_HASH_CHANGED');
            $depth=cardProof64(remote64(),$o);
            if($depth>=3){finish64($o);return;}
            if($depth<0&&$now<$o['expires']&&$o['state']==='signed'){
                X\submit65($o);$state='pending';
            }
        }elseif($o['rail']==='coxy'){
            $r=remote64();$v=X\evidence($r,$o);
            if($v['status']==='confirmed'){finish64($o);return;}
            if($v['status']==='mismatch'){$state='review';$message=$v['code'];}
            elseif($v['code']==='CHAIN_TX_NOT_SEEN'&&$o['state']==='signed'&&$now<$o['expires']){
                $state='signed';$message='Submission uncertain. Checking the same signed transaction.';
                X\checkSupported($r,3);
                if(($r->verify(X\envelope($o))['isValid']??false)===true){
                    $reply=$r->settle(X\envelope($o));
                    if(($reply['success']??false)===true){$state='pending';$message='Submitted. Waiting for chain confirmation.';}
                }
            }
        }else{
            $depth=evm65($o['rail'])?evmProof64($o,fn($m,$a)=>rpc64($m,$a,$o['rail']==='base')):cardProof64(remote64(),$o);
            if($depth>=(evm65($o['rail'])?12:3)){finish64($o);return;}
        }
    }catch(HttpError $e){$state='review';$message='Target no longer eligible. Contact support.';}
    catch(\Throwable $e){$message='Check incomplete. The original transaction will be checked again.';}
    if($now>$o['expires']+3600){$state='review';$message='Confirmation delayed. Contact support before any further payment.';}
    run("UPDATE z64_orders SET state=?,message=?,lease_until=0 WHERE id=? AND state IN ('pending','signed')",[$state,$message,$id]);
}
function issue64(array $o):never {
    $challenge=X\challenge($o);
    $data=['id'=>(int)$o['id'],'state'=>$o['state'],'rail'=>$o['rail'],'expires'=>(int)$o['expires'],'challenge'=>$challenge,'hash'=>$o['tx_hash'],'message'=>$o['message'],'payer'=>$o['payer']];
    if($o['draft_json'])$data['draft']=X\decode($o['draft_json']);
    if(in_array($o['state'],['quoted','draft'],true)){
        http_response_code(402);header('PAYMENT-REQUIRED: '.base64_encode(X\json($challenge)));
    }elseif($o['state']==='paid'){
        header('PAYMENT-RESPONSE: '.base64_encode(X\json(['success'=>true,'network'=>$challenge['accepts'][0]['network'],'transaction'=>(evm65($o['rail'])?'0x':'').$o['tx_hash'],'payer'=>$o['payer']])));
    }else http_response_code(202);
    echo X\json($data);exit;
}
function api64():never {
    $uid=(int)user()['id'];header('Content-Type: application/json');header('Cache-Control: no-store');
    try{
        X\demand(enabled64(),'PREPROD_DISABLED',503);$op=input('op',16);
        rate('gateway64',(string)$uid,80,900);
        if($op==='quote'){
            rate('quote64',(string)$uid,10,900);
            issue64(quote64(input('purpose',12),id(),$uid,input('rail',10),input('payer',128)));
        }
        $id=id();$get=fn()=>findOrFail(one('SELECT * FROM z64_orders WHERE id=? AND uid=?',[$id,$uid]));
        $o=$get();
        if($op==='check'){
            if($o['state']==='quoted'&&in_array($o['rail'],['ada','usdcx'],true))discover64($o,remote64());
            reconcile64($id);issue64($get());}
        if($op==='retry'&&$o['state']==='review'){
            run("UPDATE z64_orders SET state='pending',checked=0,lease_until=0 WHERE id=? AND state='review'",[$id]);
            reconcile64($id);issue64($get());
        }
        if($op==='status'||in_array($o['state'],['paid','signed','pending','review'],true))issue64($o);
        X\demand(time()<$o['expires']+(native65($o['rail'])?0:300)&&in_array($o['state'],['quoted','draft'],true),'ORDER_CLOSED');
        if($op==='draft'){
            X\demand(native65($o['rail']),'WRONG_RAIL');
            if($o['state']==='quoted'){
                $r=remote64();if($o['rail']==='coxy')X\checkSupported($r,3);
                $d=X\prepareFromChain($r,X\addressHex($o['payer']),$o['pay_to'],(int)$o['expires'],1000000,(int)$o['units'],$o['rail']==='coxyusd');
                run("UPDATE z64_orders SET state='draft',draft_json=?,body_hex=?,body_hash=?,wallet_hex=?,nonce=? WHERE id=? AND state='quoted'",[X\json($d),$d['body_hex'],$d['body_hash'],$d['wallet_hex'],$d['nonce'],$id]);
            }
            issue64($get());
        }
        X\demand($op==='pay','INVALID_ACTION');
        $raw=base64_decode($_SERVER['HTTP_PAYMENT_SIGNATURE']??'',true);
        X\demand(is_string($raw)&&strlen($raw)>0&&strlen($raw)<16000,'PAYMENT_SIGNATURE_REQUIRED');
        $pay=X\decode($raw);$signed=null;
        if(native65($o['rail'])){
            X\demand($o['state']==='draft','DRAFT_REQUIRED');
            $v=X\validatePayload($o,$pay);$hash=$v['tx_hash'];$signed=$v['signed_cbor'];
        }else{
            X\demand(($pay['x402Version']??null)===2&&($pay['resource']['url']??null)===$o['resource_url']&&X\same($pay['accepted']??[],X\decode($o['requirements_json'])),'QUOTE_MISMATCH');
            $hash=$pay['payload']['transaction']??'';
            X\demand(X\hex64($hash),'INVALID_TX_HASH');
            $o['tx_hash']=$hash;
            $depth=evm65($o['rail'])?evmProof64($o,fn($m,$a)=>rpc64($m,$a,$o['rail']==='base')):cardProof64(remote64(),$o);
            X\demand($depth>=0,'AWAITING_INDEX',202);
        }
        run("UPDATE z64_orders SET state=?,tx_hash=?,signed_cbor=? WHERE id=? AND state=? AND expires>?",[$signed?'signed':'pending',$hash,$signed,$id,$o['state'],time()-(native65($o['rail'])?0:300)]);
        issue64($get());
    }catch(X\Fault $e){http_response_code($e->http);echo X\json(['error'=>$e->reason]);}
    catch(HttpError $e){http_response_code(409);echo X\json(['error'=>$e->getMessage()]);}
    catch(\Throwable){http_response_code(503);echo X\json(['error'=>'Check the payment log and provider settings. Do not send a second payment.']);}
    exit;
}
function history64():never {
    $u=user();$admin=canAdmin($u,'wallet-admin');
    $list=all('SELECT * FROM z64_orders'.($admin?'':' WHERE uid=?').' ORDER BY id DESC LIMIT 21 OFFSET '.offset(),$admin?[]:[$u['id']]);
    $h=title('Test payment log','Sandbox only. No cash value. Do not pay twice.');
    render('Test payments',$h.rows('x402-log',[],$list,function($o)use($u){
        $state=$o['state'];if(in_array($state,['quoted','draft'],true)&&time()>=$o['expires'])$state='expired';
        return box(badge($state).'<h3>'.e($o['purpose'].' #'.$o['target'].' · '.$o['rail'].' · order '.$o['id']).'</h3>'.text($o['message'].' '.($o['tx_hash']??'')).($o['uid']==$u['id']?linkTo('x402','Open',['order'=>$o['id']],'secondary'):''));
    }));
}
function checkout64():never {
    $uid=(int)user()['id'];
    if(!enabled64())render('Test payments',title('Preprod checkout is disabled.'));
    $kind=queryText('purpose',12);$id=optionalId('id');$oid=optionalId('order');$price='';
    if($kind!==''){
        [$price]=tx(fn()=>target64($kind,$id,$uid));
        $oid=(int)(open64($kind,$id)['id']??0);
    }
    if($oid){
        $r=findOrFail(one('SELECT * FROM z64_orders WHERE id=? AND uid=?',[$oid,$uid]));
        $price=$r['price_minor'];$kind=$r['purpose'];$id=$r['target'];
    }
    $base=env64('WALLET');
    if($base&&!preg_match('~^https://[A-Za-z0-9.-]+(/[a-zA-Z0-9_-]+)*/?$~D',$base))fail(503,'Invalid Coxy Wallet URL.');
    if($base)foreach(headers_list()as $line)if(str_starts_with(strtolower($line),'content-security-policy:'))header(str_replace("connect-src 'self'","connect-src 'self' https://".parse_url($base,PHP_URL_HOST),$line));
    $cfg=['purpose'=>$kind,'target'=>$id,'order'=>$oid,'wallet'=>$base,'client'=>env64('CLIENT'),'csrf'=>csrf(),'callback'=>rtrim(config()['base_url'],'/').'/coxy-return.php'];
    $rails=[];
    if(env64('CARDANO_TO')!==''&&env64('BLOCKFROST')!==''){
        if($base&&env64('CLIENT')!==''&&env64('FACILITATOR')!==''&&env64('BEARER')!=='')$rails['coxy']='ADA · Coxy Connect';
        if($base&&env64('CLIENT')!==''&&env64('TOKEN_SIGN')==='on')$rails['coxyusd']='USDCx · Coxy Connect';
        $rails['ada']='ADA · Wallet transfer';$rails['usdcx']='USDCx · Wallet transfer';
    }
    if(env64('SEPOLIA')==='on'&&env64('SEPOLIA_TO')!=='')$rails['eth']='ETH · Sepolia';
    if(env64('BASE')==='on'&&env64('BASE_TO')!=='')$rails['base']='ETH · Base Sepolia';
    if(!$rails)render('Checkout',title('Test network settings are incomplete.'));
    $h=title('Coxy Wallet · x402','Test networks only. No real funds.').'<link rel="stylesheet" href="assets/checkout065.css"><section class="card narrow" id="x64" data-settings="'.e(X\json($cfg)).'"><h2 id="summary">'.e($price?$kind.' #'.$id.' · '.money($price).' test equivalent':'Returning from Coxy Wallet').'</h2>
    <div id="choose">'.str_replace('<select ', '<select id="rail" ',selectField('rail','Payment method',$rails)).'<p id="hint"></p><button id="connect" type="button">Connect Coxy Wallet</button>
    <label>Public sending address<input id="payer" autocomplete="off"></label><button type="button" id="quote">Get payment request</button></div>
    <div id="terms" hidden><p id="details" class="prose"></p><p>Recipient</p><p class="prose" id="recipient"></p><button id="copy">Copy address</button><button id="amount">Copy amount</button>
    <div id="native" hidden><p id="draft"></p><button id="prepare">Prepare transaction</button><button id="sign">Review in Coxy Wallet</button></div>
    <div id="external" hidden>'.($base?'<a href="'.e($base).'" rel="noopener noreferrer" target="_blank" class="secondary">Open Coxy Wallet</a>':'').'<button id="evm" hidden>Send with Sepolia wallet</button>
    <label>Transaction hash after sending<input id="hash" autocomplete="off"></label><button id="verify">Verify transfer</button></div></div>
    <button id="retry64" hidden>Recheck original payment</button><p id="status64" role="status"></p><p class="prose" id="tx64"></p><div class="actions">'.linkTo('x402-log','Test payment log',[],'secondary').linkTo('dashboard','Workspace',[],'secondary').'</div></section><script type="module" src="assets/checkout065.js"></script>';
    render('Preprod checkout',$h);
}
// Search only recent incoming Cardano payments. An explicit transaction ID also works.
function discover64(array $o,X\Remote $r):void {
    $id=(int)$o['id'];$now=time();
    if(!in_array($o['rail'],['ada','usdcx'],true)||$o['state']!=='quoted'||$now>$o['expires']+300)return;
    if(!run("UPDATE z64_orders SET checked=? WHERE id=? AND state='quoted' AND checked<?",[$now,$id,$now-30])->rowCount())return;
    $list=$r->chain('/addresses/'.$o['pay_to'].'/transactions?count=10&order=desc')??[];
    foreach($list as $tx){
        if(($tx['block_time']??0)<$o['issued'])continue;
        if(!X\hex64($tx['tx_hash']??null))continue;
        $o['tx_hash']=$tx['tx_hash'];
        try{
            if(cardProof64($r,$o)<0)continue;
            run("UPDATE z64_orders SET state='pending',tx_hash=?,checked=0 WHERE id=? AND state='quoted'",[$o['tx_hash'],$id]);
            return;
        }catch(X\Fault $e){if($e->http===503)throw $e;}
    }
}

<?php
declare(strict_types=1);
namespace Zonke;
use Zonke\X402 as X;
function escrow65(int $id,bool $lock=false):?array {
    return one('SELECT * FROM z65_escrows WHERE project_id=?'.($lock?' FOR UPDATE':''),[$id]);
}
function separate65(int $id):void {
    if(escrow65($id,true))fail(409,'This project is reserved for Plutus escrow. Separate deposits are disabled.');
}
function script65(string $hash):string {
    if(!preg_match('/^[0-9a-f]{56}$/D',$hash))fail(422,'Invalid script hash.');
    $alphabet='qpzry9x8gf2tvdw0s3jn54khce6mua7l';
    $a=wBits(array_values(unpack('C*',hex2bin('70'.$hash))),8,5,true);
    $check=wPolymod(array_merge(wHrp('addr_test'),$a,[0,0,0,0,0,0]))^1;
    for($i=5;$i>=0;$i--)$a[]=($check>>($i*5))&31;
    return 'addr_test1'.implode('',array_map(fn($v)=>$alphabet[$v],$a));
}
function terms65(array $p,array $ms,array $c,string $buyer,string $worker,int $now):array {
    $n=fn($i)=>['int'=>(int)$i];$b=fn($h)=>['bytes'=>$h];$list=fn($a)=>['list'=>$a];
    $con=fn($fields)=>['constructor'=>0,'fields'=>$fields];
    $reviewers=$c['reviewers']??[];$admins=$c['admins']??[];$validators=$c['validators']??[];
    $policy=$c['policy']??'';$seed=$c['seed']??'';$platform=$c['platform']??'';
    if(($c['project']??0)!==(int)$p['id']||!preg_match('/^[a-f0-9]{64}#[0-9]{1,5}$/D',$seed)||!array_is_list($validators)||count($validators)!==7||!array_is_list($reviewers)||count($reviewers)!==3||!array_is_list($admins)||count($admins)!==5)fail(422,'Incomplete v4.2 project registration.');
    $parties=[$buyer,$worker,$platform,...$reviewers,...$admins];
    $hashes=[...$parties,$policy,...$validators];
    foreach($hashes as $h)if(!is_string($h)||!preg_match('/^[a-f0-9]{56}$/D',$h)||$h===str_repeat('0',56))fail(422,'Invalid public hash.');
    if(count(array_unique($hashes))!==count($hashes))fail(422,'Duplicate script or participant.');
    $accept=integer($c['accept_by']??0,$now+1800,4102444800);
    $reserve=integer($c['reserve']??0,5000000,100000000);
    $terms=[];$sum=0;$schedule=[];
    foreach($ms as $m){
        $date=$m['deadline']??'';$deadline=$date?strtotime($date.' 23:59:59 UTC'):false;
        if($deadline===false||$deadline<=$accept||$m['status']!=='planned')fail(409,'Every milestone must be planned and due after the acceptance deadline.');
        $amount=integer($m['amount_minor'],1,100000000)*10000;$sum+=$amount;
        $row=[(int)$m['id'],$m['title'],$date,$amount];$schedule[]=$row;
        $terms[]=$con([$n($deadline*1000),$n(($deadline+172800)*1000),$n(($deadline+345600)*1000),$n(($deadline+604800)*1000),$n($amount),$b(hash('sha256',X\json($row)))]);
    }
    if(!$terms||count($terms)>10||$sum!==(int)$p['amount_minor']*10000)fail(409,'Milestone total does not match the contract.');
    $names=['50524f4a454354','574f524b'];
    foreach([$worker,...$reviewers,...$admins] as $h)$names[]='43'.$h;
    $spec=hash('sha256',X\json([(int)$p['id'],$buyer,$worker,$schedule,$policy]));
    $datum=$con([$n($p['id']),$b($buyer),$b($worker),$list(array_map($b,$reviewers)),$list(array_map($b,$admins)),$list([]),$list([]),$con([]),$n(2),$n(3),$b($platform),
        $n(200),$n(100),$n(0),$n($accept*1000),$list($terms),$n(0),$n(2),$con([]),$b($policy),$b($names[0]),...array_map($b,$validators),
        $n(5000000),$n(3000000),$n(3000000),$b($spec),$b(hash('sha256',X\json(array_column($ms,'title'))))]);
    return ['network'=>'preprod','project'=>(int)$p['id'],'seed'=>$seed,'policy'=>$policy,'validators'=>$validators,'address'=>script65($validators[0]),'client'=>$buyer,'freelancer'=>$worker,'accept_by'=>$accept,'principal'=>$sum,'reserve'=>$reserve,'names'=>$names,'datum'=>$datum,'schedule'=>$schedule];
}
function reserve65():never {
    $uid=(int)user('buyer')['id'];$id=id();
    if(!enabled64()||env64('ESCROW')!=='on'||input('confirm')!=='yes')fail(409,'Confirm Preprod escrow first.');
    finRequire();wLabRequire();
    $path=dirname(__DIR__).'/escrow-public/'.$id.'.json';
    if(!is_file($path)||filesize($path)>16384)fail(409,'The operator must install this project’s public v4.2 manifest first.');
    $c=X\decode(file_get_contents($path));
    tx(function()use($id,$uid,$c){
        $p=findOrFail(one('SELECT * FROM projects WHERE id=? AND buyer_id=? FOR UPDATE',[$id,$uid]));
        if($p['status']!=='active'||$p['payment_mode']!=='sandbox'||$p['currency']!=='USD'||projectPlanPending($id))fail(409,'This project is not eligible.');
        separate65($id);finOpen(finControl(true));$fp=findOrFail(finProject($id));
        $ms=all('SELECT * FROM milestones WHERE project_id=? ORDER BY id FOR UPDATE',[$id]);
        foreach($ms as $m){
            $i=finIntent($id,(int)$m['id'],true);finCheckIntent($i,$m,$fp);
            if($i['status']!=='pending'||open64('milestone',(int)$m['id']))fail(409,'A milestone already has funding or a payment in progress.');
        }
        $buyer=findOrFail(wLabLink($uid));$worker=findOrFail(wLabLink((int)$p['freelancer_id']));
        $plan=terms65($p,$ms,$c,wCredential($buyer['address']),wCredential($worker['address']),time());
        $plan['client_address']=$buyer['address'];
        run('INSERT INTO z65_escrows(project_id,buyer_id,freelancer_id,policy,seed,plan_json,created_at) VALUES(?,?,?,?,?,?,?)',[$id,$uid,$p['freelancer_id'],$plan['policy'],$plan['seed'],X\json($plan),time()]);
    });
    go('escrow',['id'=>$id]);
}
function escrowEvidence65(X\Remote $r,array $plan,string $hash):array {
    X\demand(X\hex64($hash),'INVALID_TX');
    $tx=$r->chain('/txs/'.$hash);if(!$tx)return ['state'=>'waiting'];
    X\demand(($tx['hash']??'')===$hash&&($tx['valid_contract']??null)===true&&X\hex64($tx['block']??null),'INVALID_CONTRACT_TX');
    $height=X\uint($tx['block_height']);$tip=$r->chain('/blocks/latest');$block=$r->chain('/blocks/'.$height);
    if(!$tip||!$block||$block['hash']!==$tx['block']||abs(X\uint($tip['time'])-time())>180||X\uint($tip['height'])<$height+3)return ['state'=>'waiting'];
    $io=$r->chain('/txs/'.$hash.'/utxos');
    X\demand(($io['hash']??null)===$hash,'TX_DATA_MISSING');
    $seed=false;$match=[];
    foreach($io['inputs'] as $i)if(empty($i['reference'])&&empty($i['collateral'])&&$i['tx_hash'].'#'.$i['output_index']===$plan['seed']&&$i['address']===$plan['client_address'])$seed=true;
    foreach($io['outputs'] as $o){
        if($o['address']!==$plan['address']||!empty($o['collateral']))continue;
        $values=array_column($o['amount'],'quantity','unit');
        if(!isset($values[$plan['policy'].$plan['names'][0]]))continue;
        X\demand(count($values)===12&&count($o['amount'])===12&&X\uint($values['lovelace']??0)===$plan['principal']+$plan['reserve'],'PRINCIPAL_OR_RESERVE');
        foreach($plan['names'] as $name)X\demand(($values[$plan['policy'].$name]??null)==='1','MISSING_PROJECT_ASSET');
        X\demand(!empty($o['inline_datum'])&&X\hex64($o['data_hash']??null)&&empty($o['reference_script_hash']),'INLINE_DATUM_REQUIRED');
        $datum=$r->chain('/scripts/datum/'.$o['data_hash']);
        X\demand(is_array($datum['json_value']??null)&&X\same($datum['json_value'],$plan['datum']),'DATUM_MISMATCH');
        $match[]=X\uint($o['output_index']);
    }
    X\demand($seed&&count($match)===1,'SEED_OR_OUTPUT_MISMATCH');
    $live=$r->chain('/addresses/'.$plan['address'].'/utxos/'.$plan['policy'].$plan['names'][0]);
    X\demand(is_array($live)&&array_is_list($live)&&count($live)===1,'PROJECT_TOKEN_NOT_AT_VALIDATOR');
    $unspent=$live[0]['tx_hash']===$hash&&$live[0]['output_index']===$match[0];
    return ['state'=>$unspent?'locked':'moved','output'=>$match[0],'block'=>$tx['block']];
}
function checkEscrow65():never {
    $u=user();$id=id();$row=findOrFail(escrow65($id));
    if(!enabled64()||!in_array((int)$u['id'],[(int)$row['buyer_id'],(int)$row['freelancer_id']],true))fail(403,'Project party required.');
    if(!$row['tx_hash']&&$u['id']!=$row['buyer_id'])fail(403,'Buyer must register the first deposit.');
    rate('contract65',(string)$u['id'],16,900);
    $hash=$row['tx_hash']?:strtolower(input('hash',64));
    try{$v=escrowEvidence65(remote64(),X\decode($row['plan_json']),$hash);}
    catch(\Throwable){fail(409,'No matching confirmed unspent project output. Check the original transaction and provider. Do not pay again.');}
    if($v['state']==='waiting')flash('Waiting for three additional blocks. Recheck this same transaction.');
    else tx(function()use($row,$id,$hash,$v){
        $old=findOrFail(escrow65($id,true));
        if($old['state']==='returned')fail(409,'Contract was returned.');
        if($old['tx_hash']&&$old['tx_hash']!==$hash)fail(409,'Already registered.');
        run('UPDATE z65_escrows SET state=?,tx_hash=?,output_index=?,block_hash=?,checked_at=? WHERE project_id=?',[$v['state'],$hash,$v['output'],$v['block'],time(),$id]);
        if(!$old['tx_hash'])notify((int)$row['freelancer_id'],"Project #$id has a verified Preprod genesis transaction. Check its latest state before proceeding.");
    });
    go('escrow',['id'=>$id]);
}
function escrowPage65():never {
    $u=user();$id=id();$r=findOrFail(escrow65($id));
    if($u['id']!=$r['buyer_id']&&$u['id']!=$r['freelancer_id']&&!canAdmin($u,'wallet-admin'))fail(403,'Project access required.');
    $p=X\decode($r['plan_json']);
    if(($_GET['download']??'')==='plan'){
        header('Content-Type: application/json');header('Content-Disposition: attachment; filename="project-'.$id.'.json"');echo X\json($p);exit;
    }
    $h=title('Plutus escrow · Project #'.$id,'Cardano Preprod · v4.2.0 · Last verified snapshot only.');
    $h.=box(badge($r['state']).text('Principal '.number_format($p['principal']/1000000,6).' tADA plus '.number_format($p['reserve']/1000000,6).' tADA reserve. Participant acceptance deadline '.gmdate('Y-m-d H:i',$p['accept_by']).' UTC.').text('Validator address '.$p['address']).text('Seed '.$p['seed']).text('Policy '.$p['policy']).linkTo('escrow','Download public transaction plan',['id'=>$id,'download'=>'plan'],'secondary'));
    if($r['tx_hash'])$h.=box(text('Genesis '.$r['tx_hash'].'#'.$r['output_index'].' checked '.gmdate('Y-m-d H:i:s',$r['checked_at']).' UTC. A moved output does not prove payout.'));
    if($r['state']==='returned')$h.=box(text('Verified pre-acceptance refund '.$r['refund_hash']));
    if($r['state']==='locked'&&$u['id']==$r['buyer_id'])$h.=box(form('escrow-return',field('hash','Pre-acceptance cancellation transaction ID'),'Verify returned funds',['id'=>$id]));
    if($r['state']!=='returned'&&($u['id']==$r['buyer_id']||($r['tx_hash']&&$u['id']==$r['freelancer_id'])))$h.=box(form('escrow-check',$r['tx_hash']?'':field('hash','Genesis transaction ID after external signing and submission'),'Check contract on Preprod',['id'=>$id]));
    render('Contract escrow',$h);
}
function cancelProof65(X\Remote $r,array $record,array $p,string $hash):string {
    X\demand(X\hex64($hash)&&$record['tx_hash']!==null,'INVALID_TX');
    $t=$r->chain('/txs/'.$hash);
    X\demand(($t['hash']??null)===$hash&&($t['valid_contract']??null)===true&&X\hex64($t['block']??null),'MISSING_TRANSACTION');
    $height=X\uint($t['block_height']);$block=$r->chain('/blocks/'.$height);$tip=$r->chain('/blocks/latest');
    X\demand(($block['hash']??null)===$t['block']&&X\uint($tip['height']??0)>=$height+3&&abs(X\uint($tip['time']??0)-time())<=180,'AWAIT_CONFIRMATIONS');
    $io=$r->chain('/txs/'.$hash.'/utxos');$spent=false;$returned=0;
    X\demand(($io['hash']??null)===$hash,'INCOMPLETE_TX');
    foreach($io['inputs'] as $i){
        if(empty($i['collateral'])&&empty($i['reference'])&&$i['address']===$p['address']&&$i['tx_hash']===$record['tx_hash']&&$i['output_index']===(int)$record['output_index'])$spent=true;
    }
    $tag=['constructor'=>0,'fields'=>[['constructor'=>0,'fields'=>[['constructor'=>0,'fields'=>[['bytes'=>$record['tx_hash']]]],['int'=>(int)$record['output_index']]]]]];
    foreach($io['outputs'] as $out){
        foreach($out['amount'] as $a)X\demand(!str_starts_with($a['unit'],$p['policy']),'ASSET_STILL_PRESENT');
        if(!empty($out['collateral'])||$out['address']!==$p['client_address']||empty($out['inline_datum'])||!X\hex64($out['data_hash']??null))continue;
        $datum=$r->chain('/scripts/datum/'.$out['data_hash']);
        if(X\same($datum['json_value']??[],$tag))$returned+=X\uint(array_column($out['amount'],'quantity','unit')['lovelace']??0);
    }
    X\demand($spent&&$returned>=$p['reserve']+$p['principal'],'WRONG_REFUND');
    return $t['block'];
}
function checkCancel65():never {
    $u=user('buyer');$id=id();$r=findOrFail(escrow65($id));
    if(!enabled64()||$r['buyer_id']!=$u['id']||$r['state']!=='locked')fail(409,'Only a verified genesis output can be checked.');
    rate('contract65',(string)$u['id'],16,900);
    $hash=strtolower(input('hash',64));
    try{$block=cancelProof65(remote64(),$r,X\decode($r['plan_json']),$hash);}
    catch(\Throwable){fail(409,'Could not verify a matching confirmed cancellation and full tagged refund.');}
    tx(function()use($id,$r,$block,$hash){
        $update=run("UPDATE z65_escrows SET state='returned',refund_hash=?,refund_block=?,checked_at=? WHERE project_id=? AND state='locked'",[$hash,$block,time(),$id]);
        if($update->rowCount())notify((int)$r['freelancer_id'],"Preprod contract #$id was cancelled before acceptance.");
    });
    go('escrow',['id'=>$id]);
}

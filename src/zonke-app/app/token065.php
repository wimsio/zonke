<?php
declare(strict_types=1);
namespace Zonke\X402;
use const Zonke\USDC64;

function value65(int $ada,int $token):string {
    if(!$token)return cbInt($ada);
    $policy=hex2bin(substr(USDC64,0,56));$name=hex2bin(substr(USDC64,56));
    return cbArray([cbInt($ada),"\xa1".cbBytes($policy)."\xa1".cbBytes($name).cbInt($token)]);
}
function tokenDraft65(string $wallet,string $merchant,array $rows,array $params,int $slot,int $ttlBudget,int $feeCap,int $amount):array {
    $wallet=parseAddressHex($wallet);$to=addressHex($merchant);
    demand(substr($wallet,0,2)==='00'&&substr($wallet,2,56)!==substr($to,2,56),'SENDER_ADDRESS');
    demand($amount>=1&&$amount<=1000000000000&&$ttlBudget>=90&&$ttlBudget<=480&&$slot>1000,'TOKEN_TERMS');
    $a=uint($params['min_fee_a']??null,1000);$b=uint($params['min_fee_b']??null,10000000);
    $coins=uint($params['coins_per_utxo_size']??null,100000);$max=uint($params['max_tx_size']??null,65536);
    demand($a&&$b&&$coins&&$max,'PROTOCOL_PARAMETERS_INVALID');
    $pool=[];$seen=[];
    foreach($rows as $u){
        demand(hex64($u['tx_hash']??null)&&($u['address']??'')===bech32($wallet),'UNEXPECTED_UTXO');
        $idx=uint($u['output_index'],65535);$ref=$u['tx_hash'].'#'.$idx;
        demand(!isset($seen[$ref]),'DUPLICATE_INPUT');$seen[$ref]=1;
        if(!empty($u['data_hash'])||!empty($u['inline_datum'])||!empty($u['reference_script_hash']))continue;
        $values=array_column($u['amount'],'quantity','unit');
        if(count($values)!==count($u['amount'])||array_diff(array_keys($values),['lovelace',USDC64]))continue;
        $pool[]=['ref'=>$ref,'hash'=>$u['tx_hash'],'index'=>$idx,'lovelace'=>uint($values['lovelace']??null),'token'=>uint($values[USDC64]??0,900000000000000)];
    }
    usort($pool,fn($x,$y)=>($y['token']<=>$x['token'])?:($y['lovelace']<=>$x['lovelace']));
    $inputs=[];$ada=0;$tokens=0;$ttl=$slot+$ttlBudget;
    $mock=cbMap([0=>cbArray([cbArray([cbBytes(str_repeat("\0",32)),cbBytes(str_repeat("\0",64))])])]);
    $send=cbArray([cbBytes(hex2bin($to)),value65(2000000,$amount)]);
    demand((160+strlen($send))*$coins<=2000000,'TOKEN_MIN_ADA');
    while($pool&&count($inputs)<8){
        if($tokens>=$amount)usort($pool,fn($x,$y)=>($x['token']<=>$y['token'])?:($y['lovelace']<=>$x['lovelace']));
        $u=array_shift($pool);$inputs[]=$u;$ada+=$u['lovelace'];$tokens+=$u['token'];
        if($tokens<$amount)continue;
        $remaining=$tokens-$amount;demand($remaining<=900000000000000,'TOKEN_CHANGE_LIMIT');
        usort($inputs,fn($x,$y)=>strcmp($x['hash'],$y['hash'])?:$x['index']<=>$y['index']);
        $refs=array_map(fn($i)=>cbArray([cbBytes(hex2bin($i['hash'])),cbInt($i['index'])]),$inputs);
        $fee=250000;
        for($i=0;$i<12;$i++){
            $change=$ada-2000000-$fee;if($change<1)break;
            $back=cbArray([cbBytes(hex2bin($wallet)),value65($change,$remaining)]);
            if($change<(160+strlen($back))*$coins)break;
            $body=cbMap([0=>cbArray($refs),1=>cbArray([$send,$back]),2=>cbInt($fee),3=>cbInt($ttl),15=>cbInt(0)]);
            $size=strlen(signedTx($body,$mock));$newFee=$size*$a+$b+1000;
            demand($size<=$max&&$newFee<=$feeCap,'TRANSACTION_LIMIT');
            if($fee!==$newFee){$fee=$newFee;continue;}
            return ['body_hex'=>bin2hex($body),'body_hash'=>digest($body),'unsigned_tx_hex'=>bin2hex(signedTx($body,cbMap([]))),'nonce'=>$inputs[0]['ref'],'inputs'=>$inputs,'wallet_hex'=>$wallet,'merchant_hex'=>$to,'fee_lovelace'=>$fee,'change_lovelace'=>$change,'ttl_slot'=>$ttl,'token_change'=>$remaining,'token_sent'=>$amount];
        }
    }
    throw new Fault('NEED_PREPROD_USDCX_AND_ADA_FOR_CHANGE');
}
function submit65(array $o):void {
    demand($o['rail']==='coxyusd'&&$o['tx_hash']===$o['body_hash']&&$o['expires']>time(),'EXPIRED_OR_CHANGED');
    $ch=challenge($o);
    $validated=validatePayload($o,['x402Version'=>2,'resource'=>$ch['resource'],'accepted'=>$ch['accepts'][0],'payload'=>['transaction'=>$o['signed_cbor'],'nonce'=>$o['nonce']]]);
    $c=curl_init('https://cardano-preprod.blockfrost.io/api/v0/tx/submit');
    curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>base64_decode($validated['signed_cbor'],true),CURLOPT_HTTPHEADER=>['Content-Type: application/cbor','project_id: '.\Zonke\env64('BLOCKFROST')],CURLOPT_FOLLOWLOCATION=>false,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>18,CURLOPT_CONNECTTIMEOUT=>5]);
    $out=curl_exec($c);$code=curl_getinfo($c,CURLINFO_RESPONSE_CODE);curl_close($c);
    demand($code===200&&is_string($out)&&json_decode($out,true)===$o['tx_hash'],'SUBMISSION_UNCERTAIN',503);
}

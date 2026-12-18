<?php
declare(strict_types=1);
namespace Zonke\X402;
const NETWORK='cardano:preprod';




final class Fault extends \RuntimeException {
 public function __construct(public readonly string $reason,public readonly int $http=422){parent::__construct($reason);}
}
function demand(bool $ok,string $reason,int $http=422):void{if(!$ok)throw new Fault($reason,$http);}
function json(array $v):string{return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);}
function decode(string $v):array{$j=json_decode($v,true,48,JSON_THROW_ON_ERROR);demand(is_array($j),'INVALID_JSON');return $j;}
function hex64(mixed $s):bool{return is_string($s)&&preg_match('/^[a-f0-9]{64}$/D',$s)===1;}
function uint(mixed $x,int $max=PHP_INT_MAX):int{
 demand(is_int($x)||(is_string($x)&&preg_match('/^(0|[1-9][0-9]{0,15})$/D',$x)===1),'INVALID_INTEGER');
 $n=(int)$x;demand($n>=0&&$n<=$max,'INTEGER_OUT_OF_RANGE');return $n;
}
function canon(mixed $v):mixed {if(!is_array($v))return $v;if(!array_is_list($v))ksort($v,SORT_STRING);foreach($v as &$x)$x=canon($x);return $v;}
function same(array $a,array $b):bool{return json(canon($a))===json(canon($b));}
function parseAddressHex(string $h):string{
 demand(preg_match('/^(?:[0-9a-f]{58}|[0-9a-f]{114})$/D',$h)===1,'ADDRESS_HEX_INVALID');
 $b=hex2bin($h);$tag=ord($b[0]);
 // Shelley base key/key (0) or enterprise key (6), testnet only.
 // Coxy signing baseline uses base key/key. Merchant may also use enterprise key.
 demand(($tag===0&&strlen($b)===57)||($tag===0x60&&strlen($b)===29),'ADDRESS_NOT_TESTNET_PAYMENT_KEY');
 return $h;
}
function polymod(array $v):int{$c=1;$g=[0x3b6a57b2,0x26508e6d,0x1ea119fa,0x3d4233dd,0x2a1462b3];foreach($v as $x){$top=$c>>25;$c=(($c&0x1ffffff)<<5)^$x;for($i=0;$i<5;$i++)if(($top>>$i)&1)$c^=$g[$i];}return $c;}
function hrp():array{$s=str_split('addr_test');return array_merge(array_map(fn($c)=>ord($c)>>5,$s),[0],array_map(fn($c)=>ord($c)&31,$s));}
function addressHex(string $addr):string{
 demand(str_starts_with($addr,'addr_test1')&&strlen($addr)<=120&&strtolower($addr)===$addr,'INVALID_PREPROD_ADDRESS');
 $alphabet='qpzry9x8gf2tvdw0s3jn54khce6mua7l';$v=[];foreach(str_split(substr($addr,10)) as $c){$i=strpos($alphabet,$c);demand($i!==false,'ADDRESS_CHAR_INVALID');$v[]=$i;}
 demand(count($v)>6&&polymod(array_merge(hrp(),$v))===1,'ADDRESS_CHECKSUM_INVALID');$bits=0;$acc=0;$b='';foreach(array_slice($v,0,-6) as $x){$acc=(($acc<<5)|$x)&8191;$bits+=5;while($bits>=8){$bits-=8;$b.=chr(($acc>>$bits)&255);}}
 demand($bits<5&&(($acc<<(8-$bits))&255)===0,'ADDRESS_PADDING_INVALID');return parseAddressHex(bin2hex($b));
}
function bech32(string $h):string{$b=hex2bin(parseAddressHex($h));$bits=0;$acc=0;$v=[];foreach(str_split($b) as $c){$acc=(($acc<<8)|ord($c))&8191;$bits+=8;while($bits>=5){$bits-=5;$v[]=($acc>>$bits)&31;}}if($bits)$v[]=($acc<<(5-$bits))&31;$sum=polymod(array_merge(hrp(),$v,[0,0,0,0,0,0]))^1;for($i=0;$i<6;$i++)$v[]=($sum>>(5*(5-$i)))&31;$a='qpzry9x8gf2tvdw0s3jn54khce6mua7l';return 'addr_test1'.implode('',array_map(fn($i)=>$a[$i],$v));}
function cbInt(int $x,int $major=0):string{demand($x>=0,'CBOR_NEGATIVE');$m=$major<<5;return match(true){$x<24=>chr($m|$x),$x<=255=>chr($m|24).chr($x),$x<=65535=>chr($m|25).pack('n',$x),$x<=4294967295=>chr($m|26).pack('N',$x),default=>chr($m|27).pack('N2',intdiv($x,4294967296),$x%4294967296)};}
function cbBytes(string $b):string{return cbInt(strlen($b),2).$b;}
function cbArray(array $a):string{return cbInt(count($a),4).implode('',$a);}
function cbMap(array $a):string{ksort($a,SORT_NUMERIC);$s='';foreach($a as $k=>$v)$s.=cbInt($k).$v;return cbInt(count($a),5).$s;}
function digest(string $body):string{return bin2hex(sodium_crypto_generichash($body,'',32));}
function body(array $inputs,string $recipient,string $wallet,int $fee,int $change,int $ttl,int $amount):string{
 usort($inputs,fn($a,$b)=>strcmp($a['hash'],$b['hash'])?:($a['index']<=>$b['index']));
 $refs=array_map(fn($x)=>cbArray([cbBytes(hex2bin($x['hash'])),cbInt($x['index'])]),$inputs);
 return cbMap([0=>cbArray($refs),1=>cbArray([cbArray([cbBytes(hex2bin($recipient)),cbInt($amount)]),cbArray([cbBytes(hex2bin($wallet)),cbInt($change)])]),2=>cbInt($fee),3=>cbInt($ttl),15=>cbInt(0)]);
}
function signedTx(string $body,string $witness):string{return cbArray([$body,$witness,"\xf5","\xf6"]);}
function singleAda(array $row):?int{
 $a=$row['amount']??null;if(!is_array($a)||count($a)!==1||($a[0]['unit']??null)!=='lovelace')return null;
 return uint($a[0]['quantity']??null,45000000000000000);
}
function buildDraft(string $wallet,string $merchant,array $utxos,array $params,int $slot,int $ttlBudget,int $feeCap,int $amount):array{
 $wallet=parseAddressHex($wallet);demand(substr($wallet,0,2)==='00','COXY_BASE_KEY_ADDRESS_REQUIRED');$to=addressHex($merchant);demand($wallet!==$to,'SELF_PAYMENT_DISABLED');
 demand($slot>1000&&$ttlBudget>=90&&$ttlBudget<=480,'TTL_BUDGET_INVALID');
 $a=uint($params['min_fee_a']??null,1000);$b=uint($params['min_fee_b']??null,10000000);$coins=uint($params['coins_per_utxo_size']??null,100000);$max=uint($params['max_tx_size']??null,65536);
 demand($a>0&&$b>0&&$coins>0&&$max>=1000,'PROTOCOL_PARAMETERS_INVALID');$min=max(2000000,260*$coins);
 demand($amount>=(160+strlen(cbArray([cbBytes(hex2bin($to)),cbInt($amount)])))*$coins,'PRICE_BELOW_MIN_UTXO');
 $all=[];$seen=[];foreach($utxos as $u){if(!is_array($u)||!hex64($u['tx_hash']??null))throw new Fault('INVALID_UTXO_PROVIDER',503);$idx=uint($u['output_index']??null,65535);$ref=$u['tx_hash'].'#'.$idx;demand(!isset($seen[$ref]),'DUPLICATE_UTXO_PROVIDER',503);$seen[$ref]=true;
  if(isset($u['address'])&&addressHex((string)$u['address'])!==$wallet)throw new Fault('UTXO_ADDRESS_MISMATCH',503);
  if(!empty($u['data_hash'])||!empty($u['inline_datum'])||!empty($u['reference_script_hash']))continue;
  $value=singleAda($u);if($value!==null&&$value>0)$all[]=['hash'=>$u['tx_hash'],'index'=>$idx,'lovelace'=>$value,'ref'=>$ref];}
 usort($all,fn($x,$y)=>($y['lovelace']<=>$x['lovelace'])?:strcmp($x['ref'],$y['ref']));$selected=[];$sum=0;$ttl=$slot+$ttlBudget;
 $mock=cbMap([0=>cbArray([cbArray([cbBytes(str_repeat("\0",32)),cbBytes(str_repeat("\0",64))])])]);
 foreach(array_slice($all,0,8) as $u){$selected[]=$u;$sum+=$u['lovelace'];$fee=250000;for($i=0;$i<12;$i++){$change=$sum-$amount-$fee;if($change<$min)break;
  $raw=body($selected,$to,$wallet,$fee,$change,$ttl,$amount);$size=strlen(signedTx($raw,$mock));demand($size<=$max,'TX_SIZE_LIMIT');$newFee=$a*$size+$b+1000;demand($newFee<=$feeCap,'FEE_CAP_EXCEEDED');if($newFee!==$fee){$fee=$newFee;continue;}
  return ['body_hex'=>bin2hex($raw),'body_hash'=>digest($raw),'unsigned_tx_hex'=>bin2hex(signedTx($raw,cbMap([]))),'nonce'=>$selected[0]['ref'],'inputs'=>$selected,'wallet_hex'=>$wallet,'merchant_hex'=>$to,'fee_lovelace'=>$fee,'change_lovelace'=>$change,'ttl_slot'=>$ttl];}}
 throw new Fault('INSUFFICIENT_ADA_ONLY_UTXOS');
}
function requirements(string $merchant,int $depth,int $amount):array{addressHex($merchant);demand($depth>=1&&$depth<=20,'CONFIRMATION_POLICY_INVALID');return ['scheme'=>'exact','network'=>NETWORK,'asset'=>'lovelace','amount'=>(string)$amount,'payTo'=>$merchant,'maxTimeoutSeconds'=>600,'extra'=>['assetTransferMethod'=>'default','confirmationPolicy'=>['l1Confirmations'=>$depth]]];}
function challenge(array $o):array{return ['x402Version'=>2,'resource'=>['url'=>$o['resource_url'],'description'=>'Zonke test payment','mimeType'=>'text/plain'],'accepts'=>[decode($o['requirements_json'])]];}
function validatePayload(array $order,array $p):array{
 demand(($p['x402Version']??null)===2&&is_array($p['accepted']??null)&&same($p['accepted'],decode($order['requirements_json'])),'REQUIREMENTS_MISMATCH');
 demand(($p['resource']['url']??null)===$order['resource_url'],'RESOURCE_MISMATCH');$pl=$p['payload']??null;demand(is_array($pl)&&($pl['nonce']??null)===$order['nonce'],'NONCE_MISMATCH');
 $base=$pl['transaction']??null;demand(is_string($base)&&strlen($base)<=10000,'SIGNED_TX_INVALID');$bytes=base64_decode($base,true);demand($bytes!==false&&base64_encode($bytes)===$base,'SIGNED_TX_BASE64_INVALID');
 $raw=hex2bin((string)$order['body_hex']);demand(is_string($raw)&&digest($raw)===$order['body_hash'],'STORED_DRAFT_INVALID',503);
 $prefix="\x84".$raw;demand(str_starts_with($bytes,$prefix)&&str_ends_with($bytes,"\xf5\xf6"),'SIGNED_BODY_MISMATCH');$wit=substr($bytes,strlen($prefix),-2);
 // Existing Coxy Connect signs an untagged single Ed25519 witness set.
 demand(preg_match('/^a10081825820([a-f0-9]{64})5840([a-f0-9]{128})$/D',bin2hex($wit),$m)===1,'COXY_WITNESS_FORMAT_UNSUPPORTED');
 $pub=hex2bin($m[1]);$sig=hex2bin($m[2]);$pkh=bin2hex(sodium_crypto_generichash($pub,'',28));
 demand(hash_equals(substr($order['wallet_hex'],2,56),$pkh)&&sodium_crypto_sign_verify_detached($sig,hex2bin($order['body_hash']),$pub),'SIGNATURE_INVALID');
 return ['signed_cbor'=>$base,'tx_hash'=>$order['body_hash']];
}
function envelope(array $o):array{$ch=challenge($o);return ['x402Version'=>2,'paymentPayload'=>['x402Version'=>2,'resource'=>$ch['resource'],'accepted'=>$ch['accepts'][0],'payload'=>['transaction'=>$o['signed_cbor'],'nonce'=>$o['nonce']]],'paymentRequirements'=>$ch['accepts'][0]];}

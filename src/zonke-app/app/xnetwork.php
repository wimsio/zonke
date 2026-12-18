<?php
declare(strict_types=1);
namespace Zonke\X402;
interface Remote {
 public function supported():array;
 public function verify(array $request):array;
 public function settle(array $request):array;
 public function chain(string $path):?array;
}
final class HttpRemote implements Remote{
 public function __construct(private array $cfg){}
 private function request(string $url,array $headers,?array $body=null,int $timeout=15,bool $allow404=false):?array{
  demand(function_exists('curl_init'),'PHP_CURL_REQUIRED',503);$h=curl_init($url);demand($h!==false,'HTTP_INIT_FAILED',503);
  $data='';$tooLarge=false;$opts=[CURLOPT_HTTPHEADER=>array_merge(['Accept: application/json'], $headers),CURLOPT_CONNECTTIMEOUT=>5,CURLOPT_TIMEOUT=>$timeout,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_WRITEFUNCTION=>static function($ch,$chunk)use(&$data,&$tooLarge){if(strlen($data)+strlen($chunk)>1500000){$tooLarge=true;return 0;}$data.=$chunk;return strlen($chunk);}];
  if($body!==null){$opts[CURLOPT_POST]=true;$opts[CURLOPT_POSTFIELDS]=json($body);}$ok=false;$status=0;
  try{curl_setopt_array($h,$opts);$ok=curl_exec($h);$status=(int)curl_getinfo($h,CURLINFO_RESPONSE_CODE);}finally{curl_close($h);}
  demand($ok===true&&!$tooLarge,'REMOTE_TRANSPORT_UNCERTAIN',503);
  if($allow404&&$status===404)return null;
  demand($status===200,'REMOTE_HTTP_'.$status,503);
  try{return decode($data);}catch(\Throwable){throw new Fault('REMOTE_INVALID_JSON',503);}
 }
 private function facilitator(string $path,?array $body=null,int $timeout=15):array{
  return $this->request($this->cfg['facilitator_url'].$path,['Authorization: Bearer '.$this->cfg['facilitator_bearer'],'Content-Type: application/json'],$body,$timeout)??throw new Fault('FACILITATOR_UNAVAILABLE',503);
 }
 public function supported():array{return $this->facilitator('/supported');}
 public function verify(array $request):array{return $this->facilitator('/verify',$request,15);}
 public function settle(array $request):array{return $this->facilitator('/settle',$request,90);}
 public function chain(string $path):?array{
  demand(preg_match('~^/(?:scripts/datum/[a-f0-9]{64}|addresses/addr_test1[a-z0-9]+/utxos/[0-9a-f]{70}|blocks/(?:latest|[0-9]{1,15})|epochs/latest/parameters|addresses/addr_test1[a-z0-9]+/transactions\?count=10&order=desc|addresses/addr_test1[a-z0-9]+/utxos\?count=100&page=[1-5]&order=asc|txs/[a-f0-9]{64}(?:/utxos)?)$~D',$path)===1,'CHAIN_PATH_FORBIDDEN',503);
  return $this->request('https://cardano-preprod.blockfrost.io/api/v0'.$path,['project_id: '.$this->cfg['blockfrost_project_id']],null,12,true);
 }
}
function checkSupported(Remote $r,int $depth):void{
 foreach($r->supported()['kinds']??[] as $k){$ex=$k['extra']??[];$c=$ex['l1Confirmations']??[];if(($k['x402Version']??null)===2&&($k['scheme']??null)==='exact'&&($k['network']??null)===NETWORK&&in_array('default',$ex['assetTransferMethods']??[],true)&&($ex['areFeesSponsored']??null)===false&&is_int($c['minimum']??null)&&is_int($c['maximum']??null)&&$depth>=$c['minimum']&&$depth<=$c['maximum'])return;}
 throw new Fault('FACILITATOR_PREPROD_POLICY_UNSUPPORTED',503);
}
function prepareFromChain(Remote $r,string $wallet,string $merchant,int $expiry,int $feeCap,int $amount,bool $token=false):array{
 $address=bech32($wallet);$utxos=[];for($page=1;$page<=5;$page++){$rows=$r->chain('/addresses/'.$address.'/utxos?count=100&page='.$page.'&order=asc')??[];demand(array_is_list($rows),'UTXO_PROVIDER_INVALID',503);$utxos=array_merge($utxos,$rows);if(count($rows)<100)break;}
 $params=$r->chain('/epochs/latest/parameters');$tip=$r->chain('/blocks/latest');demand(is_array($params)&&is_array($tip),'CHAIN_NOT_READY',503);
 $ts=uint($tip['time']??null);$now=time();demand($ts<=$now+30&&$ts>=$now-120,'CHAIN_TIP_STALE',503);
 // The latest block can be behind the actual slot. Leave headroom below quote timeout.
 $slot=uint($tip['slot']??null)+max(0,$now-$ts);$budget=min(420,$expiry-$now-15);demand($budget>=90,'QUOTE_TOO_CLOSE_TO_EXPIRY',409);
 if($token)return tokenDraft65($wallet,$merchant,$utxos,$params,$slot,$budget,$feeCap,$amount);
 return buildDraft($wallet,$merchant,$utxos,$params,$slot,$budget,$feeCap,$amount);
}
/** Independent direct Preprod provider verification (separate from facilitator HTTP verdict).
 * Status: confirmed / pending / mismatch. Provider failure throws, not a rejection.
 */
function evidence(Remote $r,array $o):array{
 $hash=$o['tx_hash'];demand(hex64($hash),'TX_HASH_MISSING',503);$d=decode($o['draft_json']);$req=decode($o['requirements_json']);
 $tx=$r->chain('/txs/'.$hash);if($tx===null)return ['status'=>'pending','code'=>'CHAIN_TX_NOT_SEEN','depth'=>null];
 if(($tx['hash']??null)!==$hash||($tx['valid_contract']??null)!==true||!hex64($tx['block']??null))return ['status'=>'mismatch','code'=>'CHAIN_TX_INVALID','depth'=>null];
 if(uint($tx['block_time']??null)<(int)$o['issued']||uint($tx['block_time']??null)>(int)$o['expires'])return ['status'=>'mismatch','code'=>'OUTSIDE_WINDOW'];
 if(uint($tx['fees']??null)!==(int)$d['fee_lovelace'])return ['status'=>'mismatch','code'=>'CHAIN_FEE_MISMATCH','depth'=>null];
 $height=uint($tx['block_height']??null);$block=$r->chain('/blocks/'.$height);$tip=$r->chain('/blocks/latest');if($block===null||$tip===null)return ['status'=>'pending','code'=>'CHAIN_BLOCK_NOT_SEEN','depth'=>null];
 if(($block['hash']??null)!==$tx['block'])return ['status'=>'pending','code'=>'CHAIN_CANONICAL_BLOCK_CHANGED','depth'=>null];
 $latest=uint($tip['height']??null);if($latest<$height)return ['status'=>'pending','code'=>'CHAIN_TIP_BEHIND','depth'=>null];
 if(uint($tip['time']??null)<time()-120)return ['status'=>'pending','code'=>'CHAIN_TIP_STALE','depth'=>null];
 $io=$r->chain('/txs/'.$hash.'/utxos');if($io===null)return ['status'=>'pending','code'=>'CHAIN_OUTPUTS_NOT_SEEN','depth'=>null];
 if(($io['hash']??null)!==$hash||!is_array($io['inputs']??null)||!is_array($io['outputs']??null)||count($io['outputs'])!==2||count($io['inputs'])!==count($d['inputs']))return ['status'=>'mismatch','code'=>'CHAIN_IO_MISMATCH','depth'=>null];
 $expected=[];foreach($d['inputs'] as $i)$expected[$i['ref']]=(int)$i['lovelace'];
 foreach($io['inputs'] as $i){$ref=($i['tx_hash']??'').'#'.($i['output_index']??'');if(!array_key_exists($ref,$expected)||singleAda($i)!==$expected[$ref]||($i['address']??null)!==bech32($d['wallet_hex'])||!empty($i['collateral'])||!empty($i['reference']))return ['status'=>'mismatch','code'=>'CHAIN_INPUT_MISMATCH','depth'=>null];unset($expected[$ref]);}
 $expectedOut=[0=>[$req['payTo'],(int)$req['amount']],1=>[bech32($d['wallet_hex']),(int)$d['change_lovelace']]];
 foreach($io['outputs'] as $v){$idx=$v['output_index']??null;if(!is_int($idx)||!isset($expectedOut[$idx])||($v['address']??null)!==$expectedOut[$idx][0]||singleAda($v)!==$expectedOut[$idx][1]||!empty($v['collateral'])||!empty($v['data_hash'])||!empty($v['inline_datum'])||!empty($v['reference_script_hash']))return ['status'=>'mismatch','code'=>'CHAIN_OUTPUT_MISMATCH','depth'=>null];unset($expectedOut[$idx]);}
 if($expectedOut||$expected)return ['status'=>'mismatch','code'=>'CHAIN_IO_MISSING','depth'=>null];
 $depth=$latest-$height;return $depth>=$req['extra']['confirmationPolicy']['l1Confirmations']?['status'=>'confirmed','code'=>'INDEPENDENT_CHAIN_CONFIRMED','depth'=>$depth]:['status'=>'pending','code'=>'CHAIN_DEPTH_PENDING','depth'=>$depth];
}

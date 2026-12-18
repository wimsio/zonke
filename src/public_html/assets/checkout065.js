import {CoxyConnect} from './coxy064.js';
const native65=r=>['coxy','coxyusd'].includes(r);
const evm65=r=>['eth','base'].includes(r);
const $=id=>document.getElementById(id);
const cfg=JSON.parse($('x64').dataset.settings);
const msg=s=>$('status64').textContent=s;
const storage='zonke64-return';
const sdk=cfg.wallet&&cfg.client?new CoxyConnect({walletOrigin:cfg.wallet,clientId:cfg.client,redirectUri:cfg.callback}):null;
let order,amount,timer,busy=false;
const bytes=hex=>Uint8Array.from(hex.match(/../g),x=>parseInt(x,16));
const b64=a=>btoa(String.fromCharCode(...a));
const fmt=(v,d)=>{let n=String(v).padStart(d+1,'0');return n.slice(0,-d)+'.'+n.slice(-d);};
function hint(){
 const rail=$('rail').value;
 $('connect').hidden=evm65(rail)||!sdk;
 $('hint').textContent=evm65(rail)?'Sepolia only. Use the same sending account for the entire payment.':native65(rail)?'Connect your Cardano Preprod account to sign a one-time payment.':'Connect or enter the exact public Preprod address that supplies the transaction inputs.';
 $('payer').readOnly=native65(rail);
 if(!sdk&&native65(rail))msg('Coxy Connect is not configured. Choose a wallet transfer instead.');
}
function schedule(fn,delay=20000){clearTimeout(timer);timer=setTimeout(()=>run(fn),delay);}
async function run(fn){
 if(busy)return;
 busy=true;
 try{await fn();}catch(e){msg(e.message+' · Check the payment log before trying again.');}finally{busy=false;}
}
function show(o){
 order=o;
 const req=o.challenge.accepts[0],eth=evm65(o.rail),native=native65(o.rail),live=['draft','quoted'].includes(o.state)&&Date.now()<o.expires*1000;
 amount=fmt(req.amount,eth?18:6);
 $('choose').hidden=true;$('terms').hidden=false;
 $('summary').textContent='Test order #'+o.id+' · '+o.state;
 $('recipient').textContent=req.payTo;
 $('details').textContent=amount+' '+(eth?(o.rail==='base'?'ETH on Base Sepolia':'ETH on Ethereum Sepolia'):['coxyusd','usdcx'].includes(o.rail)?'USDCx on Cardano Preprod':'tADA on Cardano Preprod')+' · Quote ends '+new Date(o.expires*1000).toLocaleString()+'. '+(native?'Check the wallet approval screen.':'Send the exact amount including the identifying suffix once, then '+(eth?'enter the transaction hash.':'wait for automatic detection or provide the transaction hash.')+' ')+(o.rail==='coxyusd'?'The recipient also receives 2 tADA. Verify both amounts. Asset '+req.asset:['usdcx'].includes(o.rail)?'Asset '+req.asset+'. Include the wallet-required minimum ADA.':'');
 $('native').hidden=!native||!live;$('external').hidden=native||!live;
 $('prepare').hidden=!!o.draft;$('sign').hidden=!o.draft;
 $('evm').hidden=!eth||!window.ethereum;
 const last=eth&&sessionStorage.getItem('z64-eth-'+o.id);
 if(last){$('evm').disabled=true;$('hash').value=last;}
 $('copy').hidden=$('amount').hidden=!live||native;
 if(o.draft)$('draft').textContent=(o.rail==='coxyusd'?'USDCx change '+fmt(o.draft.token_change,6)+' · ':'')+'Fee '+fmt(o.draft.fee_lovelace,6)+' tADA · Change '+fmt(o.draft.change_lovelace,6)+' tADA';
 $('tx64').textContent=o.hash||'';
 msg(o.state==='paid'?'Payment confirmed and applied.':o.message||(!live?'Do not send another payment. Check the log.':'Review the amount and recipient.'));
 $('retry64').hidden=o.state!=='review';
 if(['pending','signed'].includes(o.state))schedule(()=>api('check'),20000);
 if(o.state==='quoted'&&!eth&&!native&&Date.now()<(o.expires+300)*1000)schedule(()=>api('check'),35000);
}
async function api(op,data={},payment=null){
 const headers={};
 if(payment)headers['PAYMENT-SIGNATURE']=b64(new TextEncoder().encode(JSON.stringify(payment)));
 const r=await fetch(new URL('./?r=x402-api',location.href),{method:'POST',headers,body:new URLSearchParams({_csrf:cfg.csrf,op,id:order?.id||cfg.order||cfg.target,...data}),cache:'no-store'});
 const out=await r.json();
 if(out.error==='AWAITING_INDEX'){
  msg('Waiting for the transaction to appear on the network. Keep this page open.');
  schedule(()=>api(op,data,payment));return;
 }
 if(out.error)throw Error(out.error);
 if(!out.challenge)throw Error('Unexpected gateway response');
 show(out);
 if(op==='pay'&&out.state==='signed')schedule(()=>api('check'),100);
 return out;
}
async function send(tx){
 clearTimeout(timer);const c=order.challenge;
 await api('pay',{}, {x402Version:2,resource:c.resource,accepted:c.accepts[0],payload:{transaction:tx,nonce:order.draft?.nonce}});
}
function save(){sessionStorage.setItem(storage,JSON.stringify({order:order?.id||0,rail:$('rail').value,url:location.href}));}
async function connect(){
 if(!sdk)throw Error('Coxy Connect is not configured');
 save();await sdk.connect({scopes:native65($('rail').value)?['address.read','tx.request']:['address.read']});
}
async function account(){
 const a=await sdk?.account();
 if(!a?.ownership_verified||a.network!=='preprod')throw Error('Connect a verified Preprod account');
 return a;
}
$('rail').onchange=()=>{$('payer').value='';msg('');hint();};
$('connect').onclick=()=>run(connect);
$('quote').onclick=()=>run(async()=>{
 const rail=$('rail').value;
 if(native65(rail)&&!$('payer').value)return connect();
 if(evm65(rail)&&!$('payer').value&&window.ethereum)$('payer').value=(await window.ethereum.request({method:'eth_requestAccounts'}))[0];
 await api('quote',{purpose:cfg.purpose,rail,payer:$('payer').value.trim()});
});
$('copy').onclick=()=>run(()=>navigator.clipboard.writeText($('recipient').textContent));
$('amount').onclick=()=>run(()=>navigator.clipboard.writeText(amount));
$('prepare').onclick=()=>run(()=>api('draft'));
$('sign').onclick=()=>run(async()=>{
 if(!sdk?.session()||!sdk.hasPermission('tx.request')){$('rail').value=order.rail;return connect();}
 const a=await account();
 if(a.address_hex!==order.draft.wallet_hex)throw Error('Reconnect the original account');
 save();await sdk.signTx(order.draft.unsigned_tx_hex);
});
$('retry64').onclick=()=>run(()=>api('retry'));
$('verify').onclick=()=>run(()=>send($('hash').value.trim().toLowerCase().replace(/^0x/,'')));
$('evm').onclick=()=>run(async()=>{
 if(sessionStorage.getItem('z64-eth-'+order.id))throw Error('Sepolia transaction already sent. Verify the original hash');
 const chainId=order.rail==='base'?'0x14a34':'0xaa36a7';
 const provider=window.ethereum;
 if(await provider.request({method:'eth_chainId'})!==chainId)await provider.request({method:'wallet_switchEthereumChain',params:[{chainId}]});
 if(await provider.request({method:'eth_chainId'})!==chainId)throw Error('Choose the quoted test network');
 const [from]=await provider.request({method:'eth_requestAccounts'});
 if(from.toLowerCase()!==order.payer||Date.now()>=order.expires*1000)throw Error('Check sender and expiry');
 const req=order.challenge.accepts[0];
 const hash=await provider.request({method:'eth_sendTransaction',params:[{from,to:req.payTo,value:'0x'+BigInt(req.amount).toString(16),chainId}]});
 sessionStorage.setItem('z64-eth-'+order.id,hash);$('evm').disabled=true;$('hash').value=hash;await send(hash.slice(2).toLowerCase());
});
await run(async()=>{
 const type=sdk?.getPendingReturnType();
 if(type){
  const saved=JSON.parse(sessionStorage.getItem(storage));
  if(!saved||new URL(saved.url).origin!==location.origin)throw Error('Return context missing');
  if(type==='connection'){
   await sdk.resume();const a=await account();
   sessionStorage.setItem(storage+'-address',JSON.stringify({address:a.address||a.address_bech32||a.address_hex,rail:saved.rail}));
   location.replace(saved.url);return;
  }
  cfg.order=saved.order;
  await api('status');
  if(order.state!=='draft')return;
  const witness=await sdk.resumeSignTx();
  if(!/^a10081825820[0-9a-f]{64}5840[0-9a-f]{128}$/i.test(witness))throw Error('Unsupported witness');
  history.replaceState(null,'',saved.url);
  await send(b64(bytes('84'+order.draft.body_hex+witness+'f5f6')));return;
 }
 const resumed=JSON.parse(sessionStorage.getItem(storage+'-address')||'null');
 if(resumed){sessionStorage.removeItem(storage+'-address');$('rail').value=resumed.rail;$('payer').value=resumed.address;msg('Coxy Wallet connected.');}
 hint();
 if(cfg.order){await api('status');if(evm65(order.rail)&&order.state==='quoted'&&$('hash').value)await send($('hash').value.slice(2).toLowerCase());}
});

'use strict';
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm'),path=require('node:path');
const src=fs.readFileSync(path.join(__dirname,'../../public_html/assets/wallet-lab-v060.js'),'utf8');
let n=0;function ok(v,s){assert.ok(v,s);console.log('PASS '+s);n++;}
async function exercise(provider){let listener,called=0;const button={disabled:false,addEventListener:(event,fn)=>{assert.equal(event,'click');listener=fn;}},status={textContent:''},challenge={textContent:'Test challenge'},signature={value:''},key={value:''};const ctx={TextEncoder,window:{cardano:provider?{coxy:provider}:{}},document:{getElementById:id=>({'wallet-cip30-sign':button,'wallet-sign-status':status,'wallet-challenge':challenge}[id]),querySelector:sel=>sel.includes('signature')?signature:key}};vm.runInNewContext(src,ctx);await listener();return {button,status,signature,key};}
(async()=>{
 let r=await exercise(null);ok(r.status.textContent.includes('No Coxy'), 'Missing Coxy bridge is not mistaken for a connection');ok(!r.button.disabled,'Button re-enabled after missing bridge');
 let calls=0;let mk=(network,result)=>({enable:async()=>({getNetworkId:async()=>network,getChangeAddress:async()=> '60'+'00'.repeat(28),signData:async(a,p)=>{calls++;assert.equal(a.length,58);assert.equal(p,Buffer.from('Test challenge').toString('hex'));return result;}})});
 r=await exercise(mk(1,{signature:'aa',key:'bb'}));ok(calls===0&&r.status.textContent.includes('Switch'), 'Mainnet signing blocked');
 r=await exercise(mk(0,{signature:'aa',key:'bb'}));ok(calls===1&&r.signature.value==='aa'&&r.key.value==='bb','Public proof fields populated');ok(r.status.textContent.includes('Verify ownership'),'Server proof verification still required');
 r=await exercise(mk(0,{signature:'bad!',key:'bb'}));ok(r.signature.value===''&&r.status.textContent.includes('unsupported'),'Malformed proof not populated');
 r=await exercise({enable:async()=>{throw new Error('rejected')}});ok(!r.button.disabled&&r.status.textContent.includes('declined'),'User rejection handled');
 console.log(n+' wallet browser fixture assertions passed. No actual browser or wallet called.');
})().catch(e=>{console.error(e);process.exit(1);});

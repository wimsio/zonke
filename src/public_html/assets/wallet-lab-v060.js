'use strict';
// Optional Coxy-provided CIP-30 interface, if already present in this page's environment.
// No third-party wallet discovery, extension requirement, or remote bridge invented here.
(() => {
 const button=document.getElementById('wallet-cip30-sign');
 const status=document.getElementById('wallet-sign-status');
 const challenge=document.getElementById('wallet-challenge');
 if(!button||!status||!challenge)return;
 const hex=bytes=>Array.from(bytes,b=>b.toString(16).padStart(2,'0')).join('');
 const isHex=(s,max)=>typeof s==='string'&&s.length>0&&s.length<=max&&s.length%2===0&&/^[a-fA-F0-9]+$/.test(s);
 button.addEventListener('click',async()=>{
  button.disabled=true;
  try{
   const provider=window.cardano?.coxy;
   if(!provider||typeof provider.enable!=='function'){status.textContent='No Coxy signData provider is available in this page. Use the hosted wallet manually; native connection requires its verified SDK.';return;}
   const api=await provider.enable();
   if(typeof api.signData!=='function'||typeof api.getNetworkId!=='function'||typeof api.getChangeAddress!=='function'){status.textContent='This Coxy provider does not support ownership proof.';return;}
   if(await api.getNetworkId()!==0){status.textContent='Switch to a Cardano testnet in Coxy Wallet. Select Preprod explicitly.';return;}
   const address=await api.getChangeAddress();
   if(!isHex(address,114))throw new Error('Address format');
   const proof=await api.signData(address,hex(new TextEncoder().encode(challenge.textContent)));
   if(!proof||!isHex(proof.signature,8192)||!isHex(proof.key,8192))throw new Error('Proof format');
   const signature=document.querySelector('textarea[name="signature"]'),key=document.querySelector('textarea[name="public_key"]');
   if(!signature||!key)throw new Error('Missing fields');
   signature.value=proof.signature;key.value=proof.key;
   status.textContent='Public proof received. Click Verify ownership to have Zonke validate it. No payment was requested.';
  }catch{status.textContent='Wallet proof was declined, unavailable or unsupported. Generate a new challenge and retry.';}
  finally{button.disabled=false;}
 });
})();

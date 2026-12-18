/**
 * Coxy Connect SDK v2.3.1.0 — extension-free mobile redirect protocol.
 * Public, browser-side OAuth 2.0 authorization code + PKCE with origin-bound grants.
 * Wallet PIN, mnemonic and signing key NEVER enter the host dApp API/SDK.
 * Transaction requests are Preprod-only and require BOTH a separate permission
 * and a new wallet-origin approval for every transaction.
 */
export class CoxyConnect {
  static version = '2.3.1.0';
  constructor({walletOrigin,clientId,redirectUri,chain='cardano',network='preprod'}={}) {
    if(typeof walletOrigin!=='string'||/(?:\/)(?:\.{1,2}|%2e(?:%2e)?)(?:\/|$)/i.test(walletOrigin)||walletOrigin.includes('\\'))throw new Error('INVALID_WALLET_BASE');
    const url=new URL(walletOrigin);
    if(url.protocol!=='https:'||url.username||url.password||url.search||url.hash||!/^\/(?:[a-zA-Z0-9_-]+\/)*[a-zA-Z0-9_-]*\/?$/.test(url.pathname))throw new Error('WALLET_HTTPS_BASE_REQUIRED');
    if(!/^[a-f0-9]{32}$/.test(clientId||''))throw new Error('CLIENT_ID_INVALID');
    const cb=new URL(redirectUri);
    if(cb.protocol!=='https:'||cb.origin!==location.origin||cb.username||cb.password||cb.hash||/(?:[?&])(?:code|state|error|coxy_sign_request)=/i.test(cb.search))throw new Error('REDIRECT_SAME_ORIGIN_HTTPS_REQUIRED');
    if(chain!=='cardano'||!['preprod','mainnet'].includes(network))throw new Error('UNSUPPORTED_NETWORK');
    this.walletOrigin=url.origin;
    this.walletBase=url.origin+url.pathname.replace(/\/$/,'');
    this.clientId=clientId;this.redirectUri=cb.href;this.chain=chain;this.network=network;
    const key=`${clientId}:${this.walletBase}:${this.redirectUri}:${network}`;
    this.flowKey='coxy:pkce:'+key;this.accessKey='coxy:access:'+key;this.signFlowKey='coxy:sign:'+key;
    this.handlers=new Map();
  }
  static base64url(bytes) {let value='';for(const b of bytes)value+=String.fromCharCode(b);return btoa(value).replace(/\+/g,'-').replace(/\//g,'_').replace(/=/g,'');}
  static random(n=32) {const value=new Uint8Array(n);crypto.getRandomValues(value);return value;}
  static scopes(value) {
    const parts=Array.isArray(value)?value:String(value).trim().split(/\s+/);
    if(!parts.length||parts.length>2||parts.length!==new Set(parts).size||!parts.includes('address.read')||parts.some(p=>!['address.read','tx.request'].includes(p)))throw new Error('UNSUPPORTED_PERMISSION_SCOPE');
    return parts.includes('tx.request')?'address.read tx.request':'address.read';
  }
  on(kind,handler){if(!['connected','disconnected','permissionsChanged'].includes(kind)||typeof handler!=='function')throw new Error('EVENT_INVALID');const h=this.handlers.get(kind)||new Set();h.add(handler);this.handlers.set(kind,h);return()=>h.delete(handler);}
  emit(kind,value){for(const h of this.handlers.get(kind)||[]){try{h(value);}catch{ /* consumer code must not break wallet security */ }}}
  session(){try{const s=JSON.parse(sessionStorage.getItem(this.accessKey)||'null');return s&&typeof s.token==='string'&&/^[a-f0-9]{64}$/.test(s.token)&&Number(s.expires)>Date.now()?s:null;}catch{return null;}}
  clearLocal(){sessionStorage.removeItem(this.accessKey);sessionStorage.removeItem(this.signFlowKey);}
  /** Public, registered-origin handshake. This does NOT create a user grant. */
  async handshake(){
    const url=new URL(this.walletBase+'/api.php');
    url.searchParams.set('action','connect2310_info');
    url.searchParams.set('client_id',this.clientId);
    url.searchParams.set('redirect_uri',this.redirectUri);
    url.searchParams.set('chain',this.chain);
    url.searchParams.set('network',this.network);
    const out=await this.fetchJson(url.href,{method:'GET'});
    if(out.protocol!=='coxy-connect-redirect-pkce'||out.version!=='2.3.1.0'||
       out.wallet_origin!==this.walletOrigin||out.wallet_base!==this.walletBase||
       out.client_id!==this.clientId||out.redirect_uri!==this.redirectUri||
       out.chain!==this.chain||out.network!==this.network||
       out.requires_user_consent!==true||!Array.isArray(out.permissions)||
       !out.permissions.includes('address.read')||out.permissions.some(p=>!['address.read','tx.request'].includes(p))){
      throw new Error('COXY_CONNECT_HANDSHAKE_MISMATCH');
    }
    return out;
  }
  /** A valid app authorization is always separate from dApp discovery. */
  async isConnected(){
    if(!this.session())return false;
    try{return Boolean(await this.account());}catch{return false;}
  }
  /** CIP-30-inspired helpers, not window.cardano injection or a drop-in CIP-30 adapter. */
  async getUsedAddresses(){const a=await this.account();return a?[a.address_hex]:[];}
  async getNetworkId(){const a=await this.account();if(!a)throw new Error('WALLET_NOT_CONNECTED');return a.network==='mainnet'?1:0;}
  getPendingReturnType(){
    const p=new URLSearchParams(location.search);
    return p.has('coxy_sign_request')?'signature':p.has('code')||p.has('error')?'connection':null;
  }
  async connect(options={}){
    const scope=CoxyConnect.scopes(options.scopes??options.scope??'address.read');
    if(this.network!=='preprod'&&scope.includes('tx.request'))throw new Error('MAINNET_SIGNING_DISABLED');
    // Fail early for unregistered/mismatched independent wallet installations.
    const handshake=await this.handshake();
    if(scope.includes('tx.request')&&!handshake.permissions.includes('tx.request'))throw new Error('TX_REQUEST_NOT_ENABLED_FOR_DAPP');
    const existing=sessionStorage.getItem(this.flowKey);
    if(existing){try{const saved=JSON.parse(existing);if(saved&&Date.now()-saved.created<600000&&Date.now()>=saved.created)throw new Error('AUTHORIZATION_ALREADY_PENDING');}catch(e){if(e.message==='AUTHORIZATION_ALREADY_PENDING')throw e;}}
    const verifier=CoxyConnect.base64url(CoxyConnect.random(48));
    const state=CoxyConnect.base64url(CoxyConnect.random(24));
    const hash=await crypto.subtle.digest('SHA-256',new TextEncoder().encode(verifier));
    const challenge=CoxyConnect.base64url(new Uint8Array(hash));
    sessionStorage.setItem(this.flowKey,JSON.stringify({verifier,state,scope,created:Date.now()}));
    const url=new URL(this.walletBase+'/authorize.php');
    for(const [k,v] of Object.entries({client_id:this.clientId,redirect_uri:this.redirectUri,state,code_challenge:challenge,scope,chain:this.chain,network:this.network}))url.searchParams.set(k,v);
    location.assign(url.href);
  }
  async requestPermissions(scopes=['address.read','tx.request']){return this.connect({scopes});}
  async fetchJson(url,options={}){
    const headers={...options.headers,'X-Coxy-Client-Origin':location.origin};
    const response=await fetch(url,{mode:'cors',credentials:'omit',cache:'no-store',...options,headers});
    let out;try{out=await response.json();}catch{throw new Error('INVALID_WALLET_RESPONSE');}
    if(!response.ok||!out?.ok)throw new Error(typeof out?.code==='string'?out.code:'WALLET_REQUEST_FAILED');
    return out;
  }
  async resume(){
    const qs=new URLSearchParams(location.search);const code=qs.get('code'),state=qs.get('state'),error=qs.get('error');
    if(!code&&!error)return null;
    const clean=new URL(location.href);for(const k of ['code','state','error'])clean.searchParams.delete(k);
    history.replaceState(null,'',clean.pathname+clean.search+clean.hash);
    let flow;try{flow=JSON.parse(sessionStorage.getItem(this.flowKey)||'null');}catch{flow=null;}
    sessionStorage.removeItem(this.flowKey);
    if(!flow||!state||!flow.state||state!==flow.state||Date.now()-flow.created>600000||Date.now()<flow.created-60000)throw new Error('AUTHORIZATION_STATE_INVALID');
    if(error)throw new Error('AUTHORIZATION_DENIED');
    if(!/^[a-f0-9]{64}$/.test(code||''))throw new Error('AUTHORIZATION_CODE_INVALID');
    const out=await this.fetchJson(this.walletBase+'/api.php?action=oauth_token',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({client_id:this.clientId,redirect_uri:this.redirectUri,code,code_verifier:flow.verifier})});
    if(out.scope!==flow.scope||out.token_type!=='Bearer'||!Number.isFinite(out.expires_in)||out.expires_in<=0||out.expires_in>3600||!/^[a-f0-9]{64}$/.test(out.access_token||''))throw new Error('AUTHORIZATION_TOKEN_INVALID');
    sessionStorage.setItem(this.accessKey,JSON.stringify({token:out.access_token,expires:Date.now()+out.expires_in*1000,scope:out.scope}));
    try{const wallet=await this.account();this.emit('connected',wallet);this.emit('permissionsChanged',out.scope.split(' '));return wallet;}
    catch(e){this.clearLocal();throw e;}
  }
  async userinfo(){
    const auth=this.session();if(!auth)return null;
    try{
      const info=await this.fetchJson(this.walletBase+'/api.php?action=oauth_userinfo',{method:'POST',headers:{'Content-Type':'application/json','Authorization':'Bearer '+auth.token},body:'{}'});
      if(info.scope!==auth.scope||!info.wallet?.ownership_verified||info.wallet?.chain!==this.chain||info.wallet?.network!==this.network)throw new Error('SCOPE_OR_NETWORK_MISMATCH');
      return info;
    }catch(e){this.clearLocal();this.emit('disconnected');throw e;}
  }
  async account(){const info=await this.userinfo();return info?.wallet??null;}
  async getPermissions(){const info=await this.userinfo();return info?info.scope.split(' '):[];}
  hasPermission(permission){return (this.session()?.scope||'').split(' ').includes(permission);}
  async disconnect(){
    const auth=this.session();this.clearLocal();sessionStorage.removeItem(this.flowKey);this.emit('disconnected');
    if(auth)try{await this.fetchJson(this.walletBase+'/api.php?action=oauth_revoke',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({access_token:auth.token})});}
    catch{ /* Browser cleared its token; user can revoke remotely in Wallet > Connected apps. */ }
  }
  async getCapabilities(){return this.fetchJson(this.walletBase+'/api.php?action=addon_health');}
  async getNetworks(){return this.fetchJson(this.walletBase+'/api.php?action=addon_networks');}
  async signData(){throw new Error('SIGN_DATA_NOT_ENABLED');}
  async signTx(transactionCbor){
    if(this.network!=='preprod')throw new Error('MAINNET_SIGNING_DISABLED');
    if(typeof transactionCbor!=='string'||!/^[a-f0-9]+$/i.test(transactionCbor)||transactionCbor.length<32||transactionCbor.length>32768||transactionCbor.length%2)throw new Error('UNSIGNED_TRANSACTION_CBOR_REQUIRED');
    const account=await this.account();
    if(!account?.ownership_verified||account.network!=='preprod')throw new Error('VERIFIED_PREPROD_ADDRESS_REQUIRED');
    if(!this.hasPermission('tx.request'))throw new Error('TX_REQUEST_SCOPE_REQUIRED');
    const existing=sessionStorage.getItem(this.signFlowKey);
    if(existing){
      try{const flow=JSON.parse(existing);if(flow&&Date.now()-flow.created<300000&&Date.now()>=flow.created)
        throw new Error('SIGNING_REQUEST_ALREADY_PENDING');}
      catch(e){if(e.message==='SIGNING_REQUEST_ALREADY_PENDING')throw e;}
      sessionStorage.removeItem(this.signFlowKey);
    }
    const auth=this.session();const state=CoxyConnect.base64url(CoxyConnect.random(24));
    const out=await this.fetchJson(this.walletBase+'/api.php?action=sign_request_create',{method:'POST',headers:{'Content-Type':'application/json','Authorization':'Bearer '+auth.token},body:JSON.stringify({transaction_cbor:transactionCbor,state})});
    const approval=new URL(out.approval_url);
    if(approval.origin!==this.walletOrigin||approval.protocol!=='https:'||approval.pathname!==new URL(this.walletBase+'/sign.php').pathname||!/^([a-f0-9]{32})$/.test(approval.searchParams.get('request')||''))throw new Error('SIGN_APPROVAL_ORIGIN_INVALID');
    if(out.request_id!==approval.searchParams.get('request'))throw new Error('SIGN_APPROVAL_REQUEST_MISMATCH');
    sessionStorage.setItem(this.signFlowKey,JSON.stringify({state,requestId:out.request_id,created:Date.now()}));
    location.assign(approval.href);
  }
  async resumeSignTx(){
    const p=new URLSearchParams(location.search);const id=p.get('coxy_sign_request'),state=p.get('state');if(!id)return null;
    let flow;try{flow=JSON.parse(sessionStorage.getItem(this.signFlowKey)||'null');}catch{flow=null;}
    const cleanReturn=()=>{
      sessionStorage.removeItem(this.signFlowKey);
      const clean=new URL(location.href);for(const k of ['coxy_sign_request','state'])clean.searchParams.delete(k);
      history.replaceState(null,'',clean.pathname+clean.search+clean.hash);
    };
    if(!flow||!state||flow.state!==state||flow.requestId!==id||Date.now()-flow.created>300000||Date.now()<flow.created-60000)
      throw new Error('SIGN_RETURN_STATE_INVALID');
    if(!this.hasPermission('tx.request'))throw new Error('TX_REQUEST_SCOPE_REQUIRED');
    const auth=this.session();if(!auth)throw new Error('WALLET_ACCESS_EXPIRED');
    const out=await this.fetchJson(this.walletBase+'/api.php?action=sign_request_status&id='+encodeURIComponent(id),
      {method:'POST',headers:{'Content-Type':'application/json','Authorization':'Bearer '+auth.token},body:'{}'});
    if(out.state!==state)throw new Error('SIGN_STATE_MISMATCH');
    if(out.status==='denied'){cleanReturn();throw new Error('USER_DECLINED_SIGNATURE');}
    if(out.status!=='approved')throw new Error('SIGN_REQUEST_NOT_APPROVED');
    if(!/^a[0-9a-f]{4,}$/i.test(out.witness_set_hex||''))throw new Error('INVALID_SIGNATURE_WITNESS');
    // On a temporary network failure do NOT discard the pending state or the
    // callback URL: the user can retry status without signing twice.
    cleanReturn();return out.witness_set_hex;
  }
  /** Redirect to an authenticated merchant-created Preprod payment intent.
   * A merchant backend must create the intent via coxy-payments.php first.
   * This does NOT sign, approve or mark an order paid.
   */
  startPayment(checkoutUrl){
    const url=new URL(checkoutUrl);
    if(url.protocol!=='https:'||url.origin!==this.walletOrigin||url.username||url.password||url.hash||
       url.pathname!==new URL(this.walletBase+'/pay.php').pathname||
       [...url.searchParams.keys()].join(',')!=='intent'||
       !/^[a-f0-9]{32}$/.test(url.searchParams.get('intent')||''))throw new Error('CHECKOUT_URL_NOT_TRUSTED');
    location.assign(url.href);
  }
  /** Advisory browser return, never proof of payment. Use merchant PHP SDK getStatus. */
  resumePaymentReturn(){
    const qs=new URLSearchParams(location.search);
    const id=qs.get('coxy_payment_id'),state=qs.get('coxy_payment_state');
    if(!id)return null;
    const clean=new URL(location.href);clean.searchParams.delete('coxy_payment_id');clean.searchParams.delete('coxy_payment_state');
    history.replaceState(null,'',clean.pathname+clean.search+clean.hash);
    if(!/^[a-f0-9]{32}$/.test(id)||!['created','prepared','submitting','submitted','uncertain','confirmed','cancelled','expired','review'].includes(state||''))
      throw new Error('PAYMENT_RETURN_INVALID');
    return {paymentId:id,advisoryState:state,verified:false};
  }
  async submitTx(){throw new Error('Transaction submission is not a dApp session action');}
}
export default CoxyConnect;

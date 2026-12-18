// Isolated DOM/timer/fetch fixtures. No network, credentials, or actual email.
'use strict';
const vm = require('node:vm');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const source = fs.readFileSync(path.join(__dirname,'../../public_html/assets/mail-poll-v052.js'),'utf8');
let checks=0;
function check(ok,label){assert.ok(ok,label);checks++;console.log('PASS '+label);}
function fixture() {
  const elements = new Map();
  const events = new Map();
  const timers = new Map();
  const calls=[]; const pending=[]; let tid=0;
  for(const id of ['mail-browser-poll','mail-poll-start','mail-poll-stop','mail-poll-status','mail-poll-accepted','mail-poll-failed'])elements.set(id,{dataset:{},disabled:false,textContent:'',handlers:{},addEventListener(k,f){this.handlers[k]=f;}});
  elements.get('mail-browser-poll').dataset={url:'?r=admin-mail-poll',csrf:'synthetic-fixture'};
  const get=id=>elements.get('mail-poll-'+id);
  const fetch=(url,opts)=>new Promise((resolve,reject)=>{calls.push({url:String(url),opts});pending.push({resolve,reject});});
  const location={href:'https://example.invalid/?r=admin-mail',origin:'https://example.invalid'};
  vm.runInNewContext(source,{document:{getElementById:id=>elements.get(id)},window:{fetch,addEventListener:(k,f)=>events.set(k,f)},location,URL,URLSearchParams,AbortController,fetch,setTimeout:(fn,ms)=>{timers.set(++tid,{fn,ms});return tid;},clearTimeout:id=>timers.delete(id)});
  const flush=()=>new Promise(resolve=>setImmediate(resolve));
  async function reply(r,ok=true,content='application/json'){pending.shift().resolve({ok,headers:{get:()=>content},json:async()=>r});await flush();}
  const result=(r={})=>({running:true,status:'empty',message:'No eligible messages',accepted:0,failed:0,next_seconds:30,remaining_seconds:870,...r});
  function tick(ms){const entry=[...timers].find(([id,v])=>v.ms===ms);assert.ok(entry,'timer '+ms);timers.delete(entry[0]);entry[1].fn();}
  const action=i=>calls[i]?.opts.body.get('action');
  return {get,calls,events,timers,reply,result,tick,action,flush};
}
(async()=>{
 let f=fixture();
 check(f.calls.length===0&&!f.get('start').disabled&&f.get('stop').disabled,'no automatic startup');
 f.get('start').handlers.click();
 check(f.action(0)==='start'&&f.calls[0].opts.method==='POST'&&f.calls[0].opts.body.get('_csrf')==='synthetic-fixture'&&f.calls[0].opts.credentials==='same-origin','explicit start uses same-origin POST and CSRF');
 await f.reply(f.result({status:'started',next_seconds:0,remaining_seconds:900}));f.tick(0);
 check(f.action(1)==='poll','starts first poll only after server authorization');
 await f.reply(f.result({accepted:1,status:'accepted'}));
 check(f.get('accepted').textContent==='1'&&[...f.timers.values()].some(t=>t.ms===30000),'updates counters and schedules next check');
 f.tick(30000);f.get('stop').handlers.click();
 check(f.calls.length===3,'stop does not overlap ongoing delivery');
 await f.reply(f.result({accepted:1,status:'accepted'}));
 check(f.action(3)==='stop','stop sent after current check completes');
 await f.reply(f.result({running:false,status:'stopped',remaining_seconds:0}));
 check(f.timers.size===0&&!f.get('start').disabled&&f.get('stop').disabled,'stop cancels future checks');
 f.get('start').handlers.click();await f.reply(f.result({next_seconds:0}));f.tick(0);await f.reply(f.result({running:false,status:'smtp_connect_failed',failed:1,remaining_seconds:0}));
 check(f.timers.size===0&&f.get('failed').textContent==='1','failure stops polling');
 f.get('start').handlers.click();await f.reply({},false,'text/html');
 check(f.timers.size===0&&!f.get('start').disabled&&f.get('status').textContent.includes('login expired'),'invalid or expired HTTP response stops polling');
 f=fixture();f.get('start').handlers.click();await f.reply(f.result({next_seconds:0}));f.tick(0);f.events.get('pagehide')();f.events.get('pageshow')({persisted:true});await f.reply(f.result({accepted:1}));
 check(f.timers.size===0&&f.get('status').textContent.includes('off'),'history restore cannot restart an old pending request');
 console.log(checks+' browser-control fixture assertions passed.');
})().catch(e=>{console.error(e);process.exitCode=1;});

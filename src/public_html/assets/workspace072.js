'use strict';
(() => {
 const $=s=>document.querySelector(s), $$=s=>Array.from(document.querySelectorAll(s));
 const root=document.documentElement, body=document.body, mobile=matchMedia('(max-width:1000px)');
 const storage=(k,v)=>{try{if(v===undefined)return localStorage.getItem(k);localStorage.setItem(k,v)}catch{}};
 const toggle=$('#toggle'), drawer=$('#sidebar'), groups=$$('#sidebar nav details'), find=$('#find'), results=$('#matches');
 const role=$('.logo small').textContent;
 const remember=(el)=>'zonke.section.'+role+'.'+el.querySelector('summary').textContent.trim();
 let folded=storage('zonke.narrow')==='1';
 function layout(){
   body.classList.remove('open');body.classList.toggle('fold',!mobile.matches&&folded);
   toggle.setAttribute('aria-expanded',String(!mobile.matches&&!folded));
   groups.forEach(el=>{el.open=body.classList.contains('fold')||storage(remember(el))!=='closed'});
   drawer.inert=mobile.matches;
 }
 function openDrawer(on){
   body.classList.toggle('open',on);toggle.setAttribute('aria-expanded',String(on));drawer.inert=!on;
   $('main').inert=on;$('.bar').inert=on;
   if(on)drawer.querySelector('a').focus();else toggle.focus();
 }
 groups.forEach(g=>g.addEventListener('toggle',()=>{if(!body.classList.contains('fold'))storage(remember(g),g.open?'open':'closed')}));
 layout();mobile.addEventListener('change',()=>{$('main').inert=false;$('.bar').inert=false;layout()});
 toggle.onclick=()=>{if(mobile.matches)openDrawer(true);else{folded=!folded;storage('zonke.narrow',folded?'1':'0');layout()}};
 $('#shade').onclick=()=>openDrawer(false);
 const links=$$('#sidebar nav a');
 function current(){
   const selected=location.hash==='#reports' && $('#reports')?'#reports':body.dataset.active;
   for(const a of links){
     const active=a.dataset.route===selected;
     a.classList.toggle('active',active);
     if(active)a.setAttribute('aria-current','page');else a.removeAttribute('aria-current');
   }
 }
 const pane=drawer.querySelector('nav'), key='zonke.scroll.'+role;
 try {pane.scrollTop=Number(sessionStorage.getItem(key))||0}catch{}
 addEventListener('pagehide',()=>{try{sessionStorage.setItem(key,String(pane.scrollTop))}catch{}});
 
 current();
 const here=pane.querySelector('a.active');
 if(here && here.closest('details').open){
   const y=here.getBoundingClientRect(), area=pane.getBoundingClientRect();
   if(y.bottom>area.bottom||y.top<area.top)pane.scrollTop+=y.top-area.top-50;
 }
 addEventListener('hashchange',current);
 drawer.addEventListener('click',e=>{if(mobile.matches&&e.target.closest('a'))openDrawer(false)});
 const popups=$$('.tools details');
 document.addEventListener('click',e=>{
   popups.forEach(p=>{if(!p.contains(e.target))p.open=false});
   if(!e.target.closest('.search')||e.target.closest('#matches a'))results.hidden=true;
 });
 function filter(){
   const term=find.value.trim().toLowerCase();
   const hits=links.filter(a=>a.textContent.toLowerCase().includes(term)).slice(0,9);
   results.replaceChildren(...hits.map(a=>a.cloneNode(true)));
   if(!hits.length){const p=document.createElement('p');p.textContent='No matching tools';results.append(p)}
   results.hidden=false;
 }
 find.oninput=filter;find.onfocus=filter;find.onclick=filter;
 document.addEventListener('keydown',e=>{
   if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();if(body.classList.contains('open'))openDrawer(false);popups.forEach(d=>d.open=false);find.focus();find.select();filter()}
   if(e.key==='Escape'){results.hidden=true;popups.forEach(d=>{if(d.open){d.open=false;d.querySelector('summary').focus()}});if(body.classList.contains('open'))openDrawer(false);if(e.target===find)find.blur()}
   if(e.target===find&&e.key==='Enter')results.querySelector('a')?.click();
   if(e.target===find&&e.key==='ArrowDown'){e.preventDefault();results.querySelector('a')?.focus()}
 });
 const themes=$$('[data-palette]');
 function paint(t){
   if(!themes.some(el=>el.dataset.palette===t))t=root.dataset.defaultTheme;
   root.dataset.theme=t;themes.forEach(el=>el.setAttribute('aria-pressed',String(el.dataset.palette===t)));
   $('meta[name="theme-color"]').content=getComputedStyle(root).getPropertyValue('--surface').trim();
 }
 paint(root.dataset.theme);
 themes.forEach(el=>el.onclick=()=>{const t=el.dataset.palette;paint(t);storage('zonke.theme.v1',t);$('#themes').open=false});
 addEventListener('storage',e=>{if(e.key==='zonke.theme.v1')paint(e.newValue)});
 const fs=$('#full');if(!document.fullscreenEnabled)fs.hidden=true;
 fs.onclick=async()=>{try{if(document.fullscreenElement)await document.exitFullscreen();else await root.requestFullscreen()}catch{fs.hidden=true}};
 if(!$('#main > .charts'))return;
 const series=JSON.parse($('.charts').dataset.series);
 const compact=new Intl.NumberFormat('en',{notation:'compact',maximumFractionDigits:1});
 function graph(period){
   const card=$('#chart-'+period),box=card.querySelector('.graph'),s=series[+card.querySelector('select').value];
   const monthly=period==='m',values=Object.values(s[period]),dates=Object.keys(s[period]),peak=Math.max(...values);
   const w=box.clientWidth,h=box.clientHeight;
   if(!w||!h)return;
   const step=Math.max(1,Math.ceil(peak/4)),max=step*4,L=peak>=100?43:29,R=15,T=14,H=h-43,W=w-L-R;
   const x=i=>L+(monthly?i/(values.length-1):(i+.5)/values.length)*W,y=v=>T+H*(1-v/max);
   const bottom=y(0),barWidth=W/values.length*.65;
   let svg='<svg role="group" viewBox="0 0 '+w+' '+h+'" aria-label="'+s.name+'"><defs><linearGradient id="fill'+period+'" x1="0" x2="0" y1="0" y2="1"><stop stop-color="var(--chart)" stop-opacity=".15"/><stop offset="1" stop-color="var(--chart)" stop-opacity=".005"/></linearGradient></defs>';
   for(let i=0;i<=4;i++){
     const v=step*i;
     svg+='<path class="ticks" d="M'+L+' '+y(v)+'h'+W+'"/><text text-anchor="end" x="'+(L-8)+'" y="'+(y(v)+4)+'">'+compact.format(v)+'</text>';
   }
   if(monthly){
     let path='M'+x(0)+' '+y(values[0]);
     for(let i=1;i<values.length;i++){
       const off=(x(i)-x(i-1))*.44;
       path+=' C'+(x(i-1)+off)+' '+y(values[i-1])+' '+(x(i)-off)+' '+y(values[i])+' '+x(i)+' '+y(values[i]);
     }
     svg+='<path d="'+path+' V'+bottom+' H'+L+' Z" fill="url(#fillm)"/><path d="'+path+'" stroke="var(--chart)" fill="none" stroke-width="2"/>';
   }
   values.forEach((v,i)=>{
     const date=new Date(dates[i]+(monthly?'-01':'')+'T00:00:00Z');
     const label=date.toLocaleDateString('en-US',monthly?{month:'short',timeZone:'UTC'}:{weekday:'short',timeZone:'UTC'});
     const caption=dates[i]+' · '+v.toLocaleString('en');
     svg+='<g tabindex="0" role="img" aria-label="'+caption+'"><text text-anchor="middle" x="'+x(i)+'" y="'+(h-7)+'">'+label+'</text>';
     svg+=monthly?'<circle class="point" cx="'+x(i)+'" cy="'+y(v)+'" r="4"/>':'<rect class="column" x="'+(x(i)-barWidth/2)+'" y="'+y(v)+'" width="'+barWidth+'" height="'+(bottom-y(v))+'" rx="3"/>';
     svg+='<rect x="'+(x(i)-barWidth*.74)+'" y="'+T+'" width="'+(barWidth*1.48)+'" height="'+H+'" fill="transparent"/></g>';
   });
   box.innerHTML=svg+'</svg><output hidden></output>'+(peak?'':'<span class="empty">No activity in this period</span>');
   const tip=box.querySelector('output');
   box.querySelectorAll('g').forEach(g=>{
     const show=()=>{tip.textContent=g.getAttribute('aria-label');tip.hidden=false};
     g.onfocus=g.onpointerenter=g.onclick=show;g.onblur=g.onpointerleave=()=>tip.hidden=true;
   });
 }
 for(const p of ['m','d']){
   const c=$('#chart-'+p);c.querySelector('select').onchange=()=>graph(p);
   if(window.ResizeObserver)new ResizeObserver(()=>graph(p)).observe(c.querySelector('.graph'));
   graph(p);
 }
 const cards=$$('[data-record]'), panels=$$('.records72');
 let pending, timer, version=0;
 function cancelRecords(){
   version++;clearTimeout(timer);pending?.abort();
   panels.forEach(el=>el.removeAttribute('aria-busy'));
 }
 function markRecord(card){
   cards.forEach(a=>a.setAttribute('aria-expanded',String(a===card)));
   panels.forEach(el=>{el.hidden=el.id!==card?.getAttribute('aria-controls');if(el.hidden)el.replaceChildren()});
   if(card?.dataset.index!==undefined){
     $$('.heading select').forEach(sel=>sel.value=card.dataset.index);graph('m');graph('d');
   }
 }
 function queryURL(form){
   const u=new URL(location.pathname,location.href);
   u.search=new URLSearchParams(new FormData(form));u.hash=form.closest('.records72').id;
   return u;
 }
 async function loadRecords(url,mode='open'){
   cancelRecords();
   const token=version, card=cards.find(a=>a.dataset.record===url.searchParams.get('metric'));
   if(!card){location.assign(url);return}
   const panel=document.getElementById(card.getAttribute('aria-controls'));
   pending=new AbortController();
   if(mode==='open'){
     markRecord(card);panel.textContent='Loading records…';
   }
   panel.setAttribute('aria-busy','true');
   try{
     const res=await fetch(url,{headers:{'X-Zonke-Records':'1'},cache:'no-store',signal:pending.signal});
     if(token!==version)return;
     if(!res.ok||res.headers.get('X-Zonke-Records')!=='1'){location.assign(url);return}
     const html=await res.text();
     if(token!==version)return;
     const template=document.createElement('template');template.innerHTML=html;
     if(mode==='filter')panel.querySelector('.results72').replaceWith(template.content.querySelector('.results72'));
     else panel.replaceChildren(template.content);
     if(mode==='filter')history.replaceState({records:true},'',url);
     else history.pushState({records:true},'',url);
     previousSearch=location.search;
     if(mode!=='filter'){
       panel.focus({preventScroll:true});
       const target=mode==='open'&&innerWidth>1000?card.closest('.metrics,.adstats'):panel;
       target.scrollIntoView({block:'start'});
     }
   }catch(err){
     if(token===version&&err.name!=='AbortError')location.assign(url);
   }finally{if(token===version)panel.removeAttribute('aria-busy')}
 }
 document.addEventListener('click',event=>{
   const link=event.target.closest('a[data-record],.records72 a[data-page],.records72 a[data-close]');
   if(!link||event.defaultPrevented||event.button!==0||event.metaKey||event.ctrlKey||event.shiftKey||event.altKey)return;
   event.preventDefault();
   if(link.hasAttribute('data-close')){
     cancelRecords();
     const prev=cards.find(a=>a.getAttribute('aria-expanded')==='true');
     markRecord(null);history.pushState({records:true},'',link.href);previousSearch=location.search;prev?.focus();return;
   }
   loadRecords(new URL(link.href),link.hasAttribute('data-page')?'page':'open');
 });
 panels.forEach(panel=>{
   panel.addEventListener('submit',ev=>{ev.preventDefault();loadRecords(queryURL(ev.target),'filter')});
   panel.addEventListener('change',ev=>{if(ev.target.matches('select'))loadRecords(queryURL(ev.target.form),'filter')});
   panel.addEventListener('input',ev=>{
     if(!ev.target.matches('input[type=search]'))return;
     cancelRecords();timer=setTimeout(()=>loadRecords(queryURL(ev.target.form),'filter'),300);
   });
 });
 let previousSearch=location.search;
 addEventListener('popstate',ev=>{
   cancelRecords();
   if(previousSearch!==location.search)location.reload();
 });
 function period(p){$$('[data-period]').forEach(btn=>{btn.setAttribute('aria-pressed',String(btn.dataset.period===p));$('#table-'+btn.dataset.period).hidden=btn.dataset.period!==p})}
 $$('[data-period]').forEach(btn=>btn.onclick=()=>period(btn.dataset.period));period('m');
 $('#print').onclick=()=>window.print();
})();
(() => {
 const field=document.querySelector('#find');
 const resize=()=>{field.placeholder=innerWidth<=760?'Search…':'Search dashboard, tools, reports…'};
 resize();addEventListener('resize',resize);
 addEventListener('pageshow',e=>{if(e.persisted)location.reload()});
})();

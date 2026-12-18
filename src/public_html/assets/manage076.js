(()=>{
 const form=document.querySelector('#filter76'), list=document.querySelector('#results76'), status=document.querySelector('#status76');
 if(!form||!list||!window.fetch)return;
 let request,timer;
 function search(url,delay=0){
   clearTimeout(timer); request?.abort();
   const token=request=new AbortController();
   status.textContent='Updating results…';
   timer=setTimeout(async()=>{
     try{
       const response=await fetch(url,{signal:token.signal,headers:{'X-Zonke-List':'1'},cache:'no-store'});
       if(!response.ok||response.headers.get('X-Zonke-List')!=='1')throw Error();
       const html=await response.text();
       if(request!==token)return;
       list.innerHTML=html;history.replaceState(null,'',url);status.textContent='Results updated.';
       if(url.searchParams.has('page'))form.scrollIntoView({block:'start'});
     }catch(e){if(request===token)status.textContent='Could not update the list. Press Search to reload.';}
   },delay);
 }
 form.addEventListener('input',e=>search(new URL('?'+new URLSearchParams(new FormData(form)),location.href),e.target.tagName==='SELECT'?0:280));
 list.addEventListener('click',e=>{
   const a=e.target.closest('.pager a');if(!a||e.ctrlKey||e.metaKey||e.shiftKey)return;
   e.preventDefault();search(new URL(a.href));
 });
})();

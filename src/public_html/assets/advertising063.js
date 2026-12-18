'use strict';
(() => {
  const cards = [...document.querySelectorAll('[data-ad]')];
  if (!cards.length) return;
  const timers = new Map(), visible = new Set(), counted = new Set();
  function send(card,event) {
    const data = new URLSearchParams({_csrf:card.dataset.token,event});
    fetch('?r=ad-event&id='+card.dataset.ad,{method:'POST',body:data,keepalive:true,credentials:'same-origin'}).catch(()=>{});
  }
  function schedule(card) {
    clearTimeout(timers.get(card));
    if (document.hidden || !visible.has(card) || counted.has(card)) return;
    timers.set(card,setTimeout(()=>{
      if (!document.hidden && visible.has(card)) {
        counted.add(card);
        send(card,'impressions');
      }
    },1000));
  }
  if ('IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries=>{
      for (const entry of entries) {
        if (entry.intersectionRatio>=0.5) visible.add(entry.target);
        else visible.delete(entry.target);
        schedule(entry.target);
      }
    },{threshold:[0,0.5]});
    cards.forEach(card=>observer.observe(card));
    document.addEventListener('visibilitychange',()=>cards.forEach(schedule));
  }
  cards.forEach(card=>{
    card.addEventListener('click',e=>{
      if (e.target.closest('[data-visit]')) send(card,'clicks');
      const play=e.target.closest('[data-movie]');
      if (!play) return;
      const dialog=document.createElement('dialog');
      dialog.className='z62-modal';
      const movie=document.createElement('video');
      movie.controls=true;
      movie.playsInline=true;
      movie.src=play.dataset.movie;
      const button=document.createElement('button');
      button.type='button';
      button.textContent=document.documentElement.lang==='fr'?'Fermer':'Close';
      dialog.append(movie,button);
      dialog.setAttribute('aria-label',card.querySelector('strong').textContent);
      dialog.onclick=ev=>{if(ev.target===dialog||ev.target===button)dialog.close();};
      dialog.onclose=()=>{movie.pause();dialog.remove();};
      document.body.append(dialog);
      dialog.showModal();
      movie.play().catch(()=>{});
    });
    card.addEventListener('auxclick',e=>{
      if(e.button===1 && e.target.closest('[data-visit]'))send(card,'clicks');
    });
  });
})();

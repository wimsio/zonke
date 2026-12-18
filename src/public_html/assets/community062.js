'use strict';
(() => {
  const counter = document.querySelector('#z62-alert b');
  let polling = false;
  async function refresh() {
    if (document.hidden || polling) return;
    polling = true;
    try {
      const res = await fetch('?r=alerts',{cache:'no-store',redirect:'error'});
      if (res.ok) counter.textContent = (await res.json()).count;
    } catch { /* Keep the last count while offline. */ }
    finally { polling = false; }
  }
  if (counter) {
    setInterval(refresh,60000);
    document.addEventListener('visibilitychange',refresh);
  }
  document.addEventListener('click',event => {
    const play = event.target.closest('.z62-play');
    if (!play) return;
    const modal = document.createElement('dialog');
    modal.className='z62-modal';
    modal.setAttribute('aria-label',play.closest('.zb-card').querySelector('h3').textContent);
    const video=document.createElement('video');
    video.controls=true;
    video.playsInline=true;
    video.src=play.dataset.video;
    const close=document.createElement('button');
    close.type='button';
    close.textContent=document.documentElement.lang==='fr'?'Fermer':'Close';
    modal.append(video,close);
    document.body.append(modal);
    modal.onclose=()=>{video.pause();modal.remove();};
    modal.onclick=e=>{if(e.target===close||e.target===modal)modal.close();};
    modal.showModal();
    video.play().catch(()=>{});
  });
  const upload=document.querySelector('.z62-upload');
  if(!upload)return;
  const movie=upload.elements.movie;
  let poster=null;
  upload.addEventListener('formdata',e=>{if(poster)e.formData.append('poster',poster,'cover.jpg');});
  movie.onchange=()=>{
    poster=null;
    const file=movie.files[0];
    movie.setCustomValidity('');
    if(!file)return;
    if(file.size>12582912){movie.setCustomValidity('The video must be 12 MiB or smaller.');movie.reportValidity();return;}
    const v=document.createElement('video');
    v.muted=true;v.playsInline=true;
    const url=URL.createObjectURL(file);
    const done=()=>URL.revokeObjectURL(url);
    v.onerror=done;
    v.onloadedmetadata=()=>{
      if(v.duration>30||!v.videoWidth){
        if(movie.files[0]===file){movie.setCustomValidity('Please choose a video of 30 seconds or less.');movie.reportValidity();}
        done();return;
      }
      v.currentTime=Math.min(0.5,v.duration/2);
    };
    v.onseeked=()=>{
      const c=document.createElement('canvas');
      c.width=c.height=400;
      const size=Math.min(v.videoWidth,v.videoHeight);
      c.getContext('2d').drawImage(v,(v.videoWidth-size)/2,(v.videoHeight-size)/2,size,size,0,0,400,400);
      c.toBlob(blob=>{if(movie.files[0]===file)poster=blob;},'image/jpeg',0.83);
      done();
    };
    v.src=url;
  };
})();

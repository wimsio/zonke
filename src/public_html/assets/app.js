'use strict';
const menu=document.querySelector('.menu');
const nav=document.getElementById('navigation');
if(menu&&nav){menu.addEventListener('click',()=>{const open=nav.classList.toggle('open');menu.setAttribute('aria-expanded',String(open));});}

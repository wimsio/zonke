'use strict';
(() => {
  const match = /^#verify=([a-f0-9]{48})$/.exec(location.hash);
  if (!match) return;
  const input = document.querySelector('#verify-account input[name="code"], input[name="email_link"]');
  if (!input) return;
  input.value = match[1];
  history.replaceState(null, '', location.pathname + location.search);
  if (input.type !== 'hidden') {
    input.type = 'hidden';
    input.required = false;
    input.parentElement.hidden = true;
    const label = document.createElement('p');
    label.textContent = 'Your link is ready. Choose Verify email to confirm this account.';
    input.form.prepend(label);
  }
})();
(() => {
  const pending = new Set();
  for (const form of document.querySelectorAll('main form')) {
    if (!['register','login','verify','resend'].includes(new URL(form.action).searchParams.get('r'))) continue;
    form.addEventListener('submit', event => {
      if (pending.has(form)) { event.preventDefault(); return; }
      if (event.defaultPrevented) return;
      pending.add(form);
      form.setAttribute('aria-busy','true');
      const button = form.querySelector('button[type="submit"]');
      if (button) button.disabled = true;
    });
  }
  window.addEventListener('pageshow', () => {
    for(const form of pending){
      form.removeAttribute('aria-busy');
      const button = form.querySelector('button[type="submit"]');
      if (button) button.disabled = false;
    }
    pending.clear();
  });
})();
(() => {
  const label=document.querySelector('[data-resend-wait]');
  if(!label)return;
  const button=label.closest('form').querySelector('button[type="submit"]');
  const deadline=Date.now()+Number(label.dataset.resendWait)*1000;
  function tick(){
    const left=Math.max(0,Math.ceil((deadline-Date.now())/1000));
    button.disabled=left>0;
    label.textContent=left?'You can resend in '+left+' seconds.':'';
    if(left)setTimeout(tick,1000);
  }
  tick();
})();

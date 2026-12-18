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

'use strict';
(() => {
  const form = document.querySelector('form.profile721');
  if (!form) {
    window.addEventListener('pageshow', event => {
      if (event.persisted) location.reload();
    });
    return;
  }
  let dirty = Boolean(document.querySelector('[data-profile-error]'));
  const guard = event => {
    if (!dirty) return;
    event.preventDefault();
    event.returnValue = true;
  };
  form.addEventListener('input', () => { dirty = true; });
  form.addEventListener('change', () => { dirty = true; });
  window.addEventListener('beforeunload', guard);
  form.addEventListener('submit', () => { dirty = false; });
})();

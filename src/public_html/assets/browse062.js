'use strict';
(() => {
  const fr = document.documentElement.lang === 'fr';
  const observer = new ResizeObserver(entries => {
    for (const {target} of entries) {
      const button = target.nextElementSibling;
      button.hidden = !target.classList.contains('expanded') && target.scrollHeight <= target.clientHeight + 1;
    }
  });
  function measure() {
    observer.disconnect();
    document.querySelectorAll('.zb-summary').forEach(p => observer.observe(p));
  }
  measure();
  document.addEventListener('click', event => {
    const more = event.target.closest('.zb-more');
    if (more) {
      const open = more.previousElementSibling.classList.toggle('expanded');
      more.setAttribute('aria-expanded', String(open));
      more.textContent = open ? (fr ? 'Réduire' : 'Show less') : (fr ? '…suite' : '…more');
    }
    const image = event.target.closest('.zb-image');
    if (!image) return;
    const dialog = document.createElement('dialog');
    dialog.className = 'zb-light';
    dialog.setAttribute('aria-label', image.closest('.zb-card').querySelector('h3').textContent);
    const close = document.createElement('button');
    close.type = 'button';
    close.textContent = '×';
    close.setAttribute('aria-label', fr ? 'Fermer' : 'Close');
    dialog.append(image.firstElementChild.cloneNode(true), close);
    dialog.onclick = e => { if (e.target === close || e.target === dialog) dialog.close(); };
    dialog.onclose = () => dialog.remove();
    document.body.append(dialog);
    dialog.showModal();
  });

  const form = document.querySelector('.zb-search');
  if (!form) return;
  const cats = document.querySelector('.zb-cats');
  const results = document.querySelector('#zb-results');
  const fields = form.elements;
  if (matchMedia('(max-width:760px)').matches) cats.open = false;
  let timer, request;
  function update(page = 1, delay = 0, focus = false) {
    clearTimeout(timer);
    request?.abort();
    const controller = request = new AbortController();
    const params = new URLSearchParams(new FormData(form));
    if (page > 1) params.set('page', page);
    const url = '?' + params;
    cats.querySelectorAll('a').forEach(a => {
      const value = a.dataset.cat === '0' ? '' : a.dataset.cat;
      if (fields.category.value === value) a.setAttribute('aria-current','true');
      else a.removeAttribute('aria-current');
      const link = new URLSearchParams(params);
      link.delete('page');
      link.set('category',value);
      a.href = '?' + link;
    });
    results.setAttribute('aria-busy','true');
    timer = setTimeout(async () => {
      try {
        const response = await fetch(url, {signal:controller.signal, headers:{'X-Zonke-Results':'1'}, cache:'no-store'});
        if (!response.ok || response.headers.get('X-Zonke-Results') !== '1') throw Error();
        const html = await response.text();
        if (controller.signal.aborted) return;
        results.innerHTML = html;
        history.replaceState(null,'',url);
        measure();
        if (focus) {
          results.firstElementChild.focus({preventScroll:true});
          form.scrollIntoView({block:'start'});
        }
      } catch {
        if (!controller.signal.aborted) location.assign(url);
      } finally {
        if (!controller.signal.aborted) results.removeAttribute('aria-busy');
      }
    }, delay);
  }
  form.onsubmit = event => { event.preventDefault(); update(); };
  fields.q.oninput = event => { if (!event.isComposing) update(1,190); };
  form.onchange = event => {
    if (event.target.name !== 'kind') return;
    fields.q.value = fields.category.value = '';
    update();
  };
  document.querySelector('.zb-layout').addEventListener('click',event => {
    const a = event.target.closest('a[data-cat], .pager a');
    if (!a || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    if (a.hasAttribute('data-cat')) {
      fields.category.value = a.dataset.cat === '0' ? '' : a.dataset.cat;
      if (matchMedia('(max-width:760px)').matches) cats.open = false;
    }
    update(Number(new URL(a.href).searchParams.get('page')) || 1,0,true);
  });
})();

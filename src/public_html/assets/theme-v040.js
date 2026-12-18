'use strict';
// Small synchronous script before the stylesheet: restore the theme before first paint.
(() => {
  const allowed = ['gradient', 'blue', 'green', 'purple', 'white', 'dark'];
  let theme = allowed.includes(document.documentElement.dataset.defaultTheme) ? document.documentElement.dataset.defaultTheme : 'gradient';
  try { const saved = localStorage.getItem('zonke.theme.v1'); if (allowed.includes(saved)) theme = saved; } catch (_) {}
  document.documentElement.dataset.theme = theme;
  const chrome = document.querySelector('meta[name="theme-color"]');
  if (chrome) chrome.content = ({gradient:'#131932',blue:'#10203c',green:'#102b24',purple:'#281737',white:'#ffffff',dark:'#151923'})[theme];
})();
// Pace monitors the document load only; avoid tracking chat/background requests.
window.paceOptions = { startOnPageLoad: false, document: true, ajax: false,
  elements: false, eventLag: false, restartOnPushState: false,
  restartOnRequestAfter: false, minTime: 0, ghostTime: 180 };

// The menu is enhanced before CSS paints; no-script fallback stays expanded.
(() => {
  if (document.documentElement.dataset.menuReady === 'true') return;
  function setOpen(menu, nav, open) {
    nav.classList.toggle('open', open);
    menu.setAttribute('aria-expanded', String(open));
  }
  document.addEventListener('click', event => {
    const menu = event.target instanceof Element ? event.target.closest('.top .menu') : null;
    const nav = document.getElementById('navigation');
    if (menu && nav) setOpen(menu, nav, !nav.classList.contains('open'));
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    const menu = document.querySelector('.top .menu');
    const nav = document.getElementById('navigation');
    if (menu && nav && nav.classList.contains('open')) { setOpen(menu, nav, false); menu.focus(); }
  });
  document.documentElement.dataset.menuReady = 'true';
})();

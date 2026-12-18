'use strict';
(() => {
  const root = document.documentElement;
  const themes = ['gradient','blue','green','purple'];
  const picker = document.getElementById('theme-picker');
  function applyTheme(value) {
    root.dataset.theme = value;
    const chrome = document.querySelector('meta[name="theme-color"]');
    if (chrome) chrome.content = ({gradient:'#131932',blue:'#10203c',green:'#102b24',purple:'#281737'})[value];
  }
  if (picker) {
    const theme = themes.includes(root.dataset.theme) ? root.dataset.theme : 'gradient';
    picker.value = theme;
    picker.disabled = false;
    picker.addEventListener('change', () => {
      const value = picker.value;
      if (!themes.includes(value)) return;
      applyTheme(value);
      try { localStorage.setItem('zonke.theme.v1', value); } catch (_) {}
    });
    // Theme choices are purely local presentation preferences, never sent to the server.
    window.addEventListener('storage', event => {
      if (event.key !== 'zonke.theme.v1') return;
      const value = themes.includes(event.newValue) ? event.newValue : 'gradient';
      applyTheme(value); picker.value = value;
    });
  }
  // A lightweight, delayed nonblocking progress panel. Fast pages do not flash a loader.
  const panel = document.getElementById('page-progress');
  const bar = document.getElementById('page-progress-bar');
  const label = document.getElementById('page-progress-percent');
  if (!panel || !bar || !label || !window.Pace || typeof window.Pace.start !== 'function') return;
  let finished = false, shown = false;
  const showTimer = setTimeout(() => {
    if (!finished) { panel.hidden = false; shown = true; }
  }, 180);
  let safetyTimer;
  function dismiss() { panel.hidden = true; }
  function update(n) {
    const value = Math.max(0, Math.min(100, Math.floor(Number(n) || 0)));
    bar.value = value; label.textContent = value + '%';
  }
  function finish() {
    if (finished) return;
    finished = true; clearTimeout(showTimer); clearTimeout(safetyTimer); update(100);
    if (shown) setTimeout(dismiss, 180); else dismiss();
  }
  function abandon() { // Never claim success or block the page when a resource hangs.
    if (finished) return;
    finished = true; clearTimeout(showTimer); dismiss();
    try { window.Pace.stop(); } catch (_) {}
  }
  window.Pace.on('progress', n => { if (!finished) update(n); });
  window.Pace.on('done', finish);
  // BFCache restoration must not leave a loading overlay on a usable page.
  window.addEventListener('pageshow', event => { if (event.persisted) abandon(); });
  safetyTimer = setTimeout(abandon, 10000);
  try { window.Pace.start(); } catch (_) { abandon(); }
})();

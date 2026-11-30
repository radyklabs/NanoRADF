/* NanoRADF — theme + switch + offline indicator. The theme toggle flips
 * [data-theme] on <html> and persists it in localStorage; switches and the
 * offline indicator are wired to their data-* roots. Auto-inits. */
(function () {
  'use strict';

  document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var root = document.documentElement;
      var current = root.getAttribute('data-theme');
      var next = current === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('nano.theme', next); } catch (e) {}
    });
  });

  document.querySelectorAll('[data-switch]').forEach(function (input) {
    input.addEventListener('change', function () {
      input.dispatchEvent(new CustomEvent('switch:change', { detail: { checked: input.checked, name: input.name } }));
    });
  });

  var offline = document.querySelector('[data-offline]');
  if (offline) {
    function setOffline (state) { offline.hidden = !state; }
    window.addEventListener('online', function () { setOffline (false); });
    window.addEventListener('offline', function () { setOffline (true); });
    setOffline (!navigator.onLine);
  }
})();
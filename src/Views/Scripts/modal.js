/* NanoRADF — modal / confirm-dialog / drawer. Opens a [data-modal] or
 * [data-drawer] panel, with a focus trap, Escape to close, and outside click
 * on the backdrop. Auto-inits. */
(function () {
  'use strict';

  function focusables (root) {
    return Array.prototype.slice.call(root.querySelectorAll(
      'a[href], button:not([disabled]), textarea, input, select, [tabindex]:not([tabindex="-1"])'
    )).filter(function (el) { return el.offsetParent !== null; });
  }

  function open (root) {
    root.hidden = false;
    var first = focusables (root)[0];
    if (first) { first.focus(); }
    var prev = document.activeElement;
    root.addEventListener('keydown', function trap (event) {
      if (event.key !== 'Tab') { return; }
      var list = focusables (root);
      if (!list.length) { return; }
      var idx = list.indexOf (document.activeElement);
      if (event.shiftKey && idx <= 0) { event.preventDefault(); list[list.length - 1].focus(); }
      else if (!event.shiftKey && idx === list.length - 1) { event.preventDefault(); list[0].focus(); }
    });
    root.__restore = function () { if (prev && prev.focus) { prev.focus(); } };
  }

  function close (root) {
    root.hidden = true;
    if (root.__restore) { root.__restore(); root.__restore = null; }
  }

  document.addEventListener('click', function (event) {
    var opener = event.target.closest('[data-modal-open], [data-drawer-open]');
    if (opener) {
      var target = document.getElementById (opener.getAttribute('data-modal-target') || opener.getAttribute('data-drawer-target') || '');
      if (target) { open (target); }
      return;
    }
    var closer = event.target.closest('[data-modal-close], [data-drawer-close], [data-modal-cancel]');
    if (closer) { var root = closer.closest('[data-modal], [data-drawer]'); if (root) { close (root); } }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') { return; }
    document.querySelectorAll('[data-modal]:not([hidden]), [data-drawer]:not([hidden])').forEach(close);
  });
})();
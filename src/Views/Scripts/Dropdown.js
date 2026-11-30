/* NanoRADF — dropdown. Toggles the content panel on trigger click, closes on
 * Escape / outside click, manages aria-expanded. Auto-inits [data-dropdown]. */
(function () {
  'use strict';

  function close (root, except) {
    var content = root.querySelector('[data-dropdown-content]');
    var trigger = root.querySelector('[data-dropdown-trigger]');
    if (!content || content === except) { return; }
    content.style.display = 'none';
    if (trigger) { trigger.setAttribute('aria-expanded', 'false'); }
  }

  function open (root) {
    var content = root.querySelector('[data-dropdown-content]');
    var trigger = root.querySelector('[data-dropdown-trigger]');
    if (!content) { return; }
    content.style.display = 'block';
    if (trigger) { trigger.setAttribute('aria-expanded', 'true'); }
  }

  document.addEventListener('click', function (event) {
    var trigger = event.target.closest('[data-dropdown-trigger]');
    if (trigger) {
      var root = trigger.closest('[data-dropdown]');
      var isOpen = root && root.querySelector('[data-dropdown-content]').style.display !== 'none';
      document.querySelectorAll('[data-dropdown]').forEach(function (other) { close (other, trigger.closest('[data-dropdown-content]')); });
      if (root) { open (root); }
      return;
    }
    document.querySelectorAll('[data-dropdown]').forEach(function (root) {
      if (!root.contains (event.target)) { close (root); }
    });
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      document.querySelectorAll('[data-dropdown]').forEach(function (root) {
        var content = root.querySelector('[data-dropdown-content]');
        if (content && content.style.display !== 'none') {
          close (root);
          var t = root.querySelector('[data-dropdown-trigger]');
          if (t) { t.focus(); }
        }
      });
    }
  });
})();
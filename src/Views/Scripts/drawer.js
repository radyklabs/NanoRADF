/* NanoRADF — drawer. Open/close via a trigger button referencing the panel
 * id; reuses the modal.js focus trap through [data-drawer-open]. Auto-inits. */
(function () {
  'use strict';

  document.querySelectorAll('[data-drawer-open]').forEach(function (trigger) {
    trigger.addEventListener('click', function () {
      var target = document.getElementById (trigger.getAttribute('data-drawer-target') || '');
      if (target) { target.hidden = !target.hidden; }
    });
  });
})();
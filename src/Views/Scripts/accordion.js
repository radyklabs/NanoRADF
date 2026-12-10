/* NanoRADF — accordion. Toggles a panel; one-open-at-a-time when
 * [data-accordion] has data-accordion-exclude="multiple" (otherwise single).
 * Auto-inits. */
(function () {
  'use strict';

  document.querySelectorAll('[data-accordion]').forEach(function (root) {
    var single = !root.hasAttribute('data-accordion-multiple');
    root.querySelectorAll('[data-accordion-trigger]').forEach(function (trigger) {
      trigger.addEventListener('click', function () {
        var target = document.getElementById (trigger.getAttribute('aria-controls'));
        var willOpen = target && target.hidden;
        if (single && willOpen) {
          root.querySelectorAll('[data-accordion-trigger]').forEach(function (other) {
            if (other !== trigger) {
              var p = document.getElementById (other.getAttribute('aria-controls'));
              if (p) { p.hidden = true; other.setAttribute('aria-expanded', 'false'); }
            }
          });
        }
        if (target) { target.hidden = !willOpen; trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false'); }
      });
    });
  });
})();
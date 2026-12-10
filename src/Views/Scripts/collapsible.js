/* NanoRADF — collapsible. Toggle body. Auto-inits [data-collapsible]. */
(function () {
  'use strict';

  document.querySelectorAll('[data-collapsible]').forEach(function (root) {
    var trigger = root.querySelector('[data-collapsible-trigger]');
    var body = trigger && document.getElementById (trigger.getAttribute('aria-controls'));
    if (!trigger || !body) { return; }
    trigger.addEventListener('click', function () {
      var open = body.hidden;
      body.hidden = !open;
      trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  });
})();
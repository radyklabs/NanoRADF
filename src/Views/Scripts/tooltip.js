/* NanoRADF — tooltip / popover / hover-card. Shows the panel on hover/focus,
 * hides on blur/leave. Shared across the three components. Auto-inits. */
(function () {
  'use strict';

  document.querySelectorAll('[data-tooltip]').forEach(function (root) {
    var panel = root.querySelector('[role="tooltip"]');
    if (!panel) { return; }
    root.addEventListener('mouseenter', function () { panel.hidden = false; root.classList.add('is-open'); });
    root.addEventListener('mouseleave', function () { panel.hidden = true; root.classList.remove('is-open'); });
    root.addEventListener('focusin', function () { panel.hidden = false; root.classList.add('is-open'); });
    root.addEventListener('focusout', function () { panel.hidden = true; root.classList.remove('is-open'); });
  });

  document.querySelectorAll('[data-popover]').forEach(function (root) {
    var trigger = root.querySelector('[data-popover-trigger]');
    var panel = root.querySelector('[data-popover-panel]');
    if (!trigger || !panel) { return; }
    trigger.addEventListener('click', function () {
      var open = panel.getAttribute('aria-hidden') === 'true';
      panel.setAttribute('aria-hidden', open ? 'false' : 'true');
      trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.querySelectorAll('[data-popover-panel]').forEach(function (other) {
        if (other !== panel) { other.setAttribute('aria-hidden', 'true'); }
      });
    });
  });

  document.querySelectorAll('[data-hover-card]').forEach(function (root) {
    var trigger = root.querySelector('[data-hover-card-trigger]');
    var panel = root.querySelector('[role="tooltip"]');
    if (!trigger || !panel) { return; }
    root.addEventListener('mouseenter', function () { panel.hidden = false; trigger.setAttribute('aria-expanded', 'true'); });
    root.addEventListener('mouseleave', function () { panel.hidden = true; trigger.setAttribute('aria-expanded', 'false'); });
  });
})();
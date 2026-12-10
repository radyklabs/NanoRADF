/* NanoRADF — tabs. Switches active tab + panel, arrow-key navigation between
 * tabs. Auto-inits [data-tabs]. */
(function () {
  'use strict';

  document.querySelectorAll('[data-tabs]').forEach(function (root) {
    var tabs = Array.prototype.slice.call(root.querySelectorAll('[data-tab]'));
    var panels = Array.prototype.slice.call(root.querySelectorAll('[data-tab-panel]'));
    if (!tabs.length) { return; }

    function activate (index) {
      tabs.forEach(function (tab, i) {
        var on = i === index;
        tab.setAttribute('aria-selected', on ? 'true' : 'false');
        tab.tabIndex = on ? 0 : -1;
        tab.classList.toggle('tabs__tab--active', on);
        if (panels[i]) { panels[i].hidden = !on; }
      });
      tabs[index].focus();
    }

    tabs.forEach(function (tab, index) {
      tab.addEventListener('click', function () { activate (index); });
      tab.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowRight') { event.preventDefault(); activate ((index + 1) % tabs.length); }
        else if (event.key === 'ArrowLeft') { event.preventDefault(); activate ((index - 1 + tabs.length) % tabs.length); }
      });
    });
  });
})();
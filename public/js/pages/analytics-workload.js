(function () {
  'use strict';

  function initRoot(root) {
    if (root.dataset.analyticsWorkloadReady) return;
    var toggle = root.querySelector('[data-workload-show-all]');
    if (!toggle) return;
    root.dataset.analyticsWorkloadReady = '1';
    var rows = Array.prototype.slice.call(root.querySelectorAll('[data-workload-row]'));
    var activeCount = rows.filter(function (row) { return row.dataset.workloadActive === 'true'; }).length;
    var showAll = false;

    function render() {
      toggle.setAttribute('aria-pressed', showAll ? 'true' : 'false');
      rows.forEach(function (row) {
        var active = row.dataset.workloadActive === 'true';
        row.hidden = !active && (!showAll || activeCount === 0);
      });
    }

    toggle.addEventListener('click', function () {
      showAll = !showAll;
      render();
    });

    render();
  }
  function init(scope) {
    if (scope?.matches?.('[data-analytics-workload]')) initRoot(scope);
    (scope || document).querySelectorAll('[data-analytics-workload]').forEach(initRoot);
  }
  window.UIMAnalyticsWorkload = { init: init };
  init(document);
})();

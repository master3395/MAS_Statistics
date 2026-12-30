/**
 * Count-up for .stmod-fe elements with [data-stmod-animate="1"] and data-target (integer).
 */
(function () {
  'use strict';

  function animateEl(el, target) {
    var startTime = null;
    var duration = 650;

    function frame(ts) {
      if (startTime === null) {
        startTime = ts;
      }
      var t = Math.min(1, (ts - startTime) / duration);
      var eased = 1 - Math.pow(1 - t, 3);
      el.textContent = String(Math.round(target * eased));
      if (t < 1) {
        window.requestAnimationFrame(frame);
      } else {
        el.textContent = String(target);
      }
    }

    el.textContent = '0';
    window.requestAnimationFrame(frame);
  }

  function run() {
    var list = document.querySelectorAll('.stmod-fe [data-stmod-animate="1"]');
    for (var i = 0; i < list.length; i++) {
      var el = list[i];
      var raw = el.getAttribute('data-target');
      if (raw === null || raw === '') {
        continue;
      }
      var target = parseInt(raw, 10);
      if (isNaN(target)) {
        continue;
      }
      animateEl(el, target);
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', run);
  } else {
    run();
  }
})();

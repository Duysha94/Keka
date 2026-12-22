/* KEKA → Setup: run the steps one batch at a time and show what happened. */
(function () {
  'use strict';
  const log = document.querySelector('.keka-log');
  const buttons = document.querySelectorAll('.keka-run-one, .keka-run-all');
  const ORDER = window.kekaSteps || ['film', 'collections', 'products', 'looks', 'news', 'pages', 'forms', 'theme', 'menus', 'plugins', 'finish'];
  function write(line) { log.hidden = false; log.textContent += line + '\n'; log.scrollTop = log.scrollHeight; }
  function busy(on) { buttons.forEach(function (b) { b.disabled = on; }); }
  async function runStep(step) {
    let offset = 0, res;
    write('— ' + step);
    do {
      res = await wp.apiFetch({ path: '/keka/v1/setup', method: 'POST', data: { step: step, offset: offset } });
      (res.log || []).forEach(write);
      offset = res.next;
      if (res.total > 1) write('  ' + Math.min(offset, res.total) + ' / ' + res.total);
    } while (!res.done);
  }
  async function run(steps) {
    busy(true);
    try {
      for (let i = 0; i < steps.length; i++) await runStep(steps[i]);
      write('Done. Reload the page to see the counts.');
    } catch (e) {
      write('Stopped: ' + (e && e.message ? e.message : e) + '. Run again to continue.');
    }
    busy(false);
  }
  document.addEventListener('click', function (e) {
    const one = e.target.closest('.keka-run-one'), all = e.target.closest('.keka-run-all');
    if (one) run([one.dataset.step]);
    if (all) run(ORDER);
  });
})();

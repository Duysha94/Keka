/* KEKA: a lookbook at one glance: large, or all of it small. */
import { $, $$, each, from, measure, show } from './core';

each('.looks-bar', bar => {
  const looks = bar.nextElementSibling; if (!looks) return;
  const shots = $$<HTMLImageElement>('img', looks), sizes = new Map(shots.map(i => [i, i.sizes])), btns = $$('button', bar), top = $('.top');
  bar.hidden = false;
  bar.addEventListener('click', e => {
    const b = from(e, 'button[data-view]'); if (!b || b.getAttribute('aria-pressed') === 'true') return;
    const small = b.dataset.view === 'over';
    btns.forEach(x => x.setAttribute('aria-pressed', String(x === b)));
    // A small frame asks for a small file; the photographs already here stay as they are.
    shots.forEach(i => { if (!small) i.sizes = sizes.get(i) ?? ''; else if (!i.complete || !i.naturalWidth) i.sizes = '(max-width: 699px) 25vw, 10vw'; });
    $$('.rv', looks).forEach(el => show(el, true));
    looks.classList.toggle('over', small);
    const y = bar.getBoundingClientRect().top - (top?.offsetHeight ?? 0);
    if (y < 0) scrollBy({ top: y, behavior: 'instant' });
    measure();
  });
});

/* KEKA: sections in which something moves sideways, follows the cursor, drifts or lies in layers. */
import { $, $$, FINE, RM, clamp, each, from, join, placeOf, view, type Place } from './core';
import { DESK } from './core/tokens';

// A picture that follows the cursor over a list.
each('.cats', list => {
  const peek = list.parentElement && $('.peek', list.parentElement), img = peek && $<HTMLImageElement>('img', peek); if (!FINE || !peek || !img) return;
  let px = 0, py = 0, tx = 0, ty = 0, raf = 0;
  const off = (): void => peek.classList.remove('on');
  list.addEventListener('pointermove', e => {
    const src = from(e, 'a[data-peek]')?.dataset.peek; if (!src) { off(); return; }
    if (img.getAttribute('src') !== src) img.src = src;
    tx = e.clientX + 32; ty = e.clientY - peek.offsetHeight / 2;
    if (!peek.classList.contains('on')) { px = tx; py = ty; peek.classList.add('on'); }
    if (!raf) raf = requestAnimationFrame(function step() { const k = RM ? 1 : .16; px += (tx - px) * k; py += (ty - py) * k; peek.style.transform = `translate3d(${px.toFixed(1)}px,${py.toFixed(1)}px,0)`; raf = Math.abs(tx - px) + Math.abs(ty - py) > .5 ? requestAnimationFrame(step) : 0; });
  });
  list.addEventListener('pointerleave', off);
});

// Rails you can drag.
each('.rail', rail => {
  const sec = rail.closest('section') ?? document, bar = $('.rail-bar span', sec), prev = $<HTMLButtonElement>('.js-rprev', sec), next = $<HTMLButtonElement>('.js-rnext', sec);
  const sync = (): void => {
    const max = rail.scrollWidth - rail.clientWidth || 1, part = rail.clientWidth / rail.scrollWidth;
    if (bar) bar.style.transform = `translateX(${(rail.scrollLeft / max) * (1 - part) * 100}%) scaleX(${part.toFixed(4)})`;
    if (prev) prev.disabled = rail.scrollLeft < 4;
    if (next) next.disabled = rail.scrollLeft > max - 4;
  };
  rail.addEventListener('scroll', sync, { passive: true });
  const step = (d: number): void => rail.scrollBy({ left: d * rail.clientWidth * .75, behavior: RM ? 'auto' : 'smooth' });
  prev?.addEventListener('click', () => step(-1));
  next?.addEventListener('click', () => step(1));
  rail.addEventListener('pointerdown', e => {
    if (e.pointerType !== 'mouse' || e.button !== 0 || from(e, 'button')) return;
    const x = e.clientX, left = rail.scrollLeft, drag = new AbortController(), { signal } = drag; let moved = 0;
    addEventListener('pointermove', m => { const dx = m.clientX - x; moved = Math.max(moved, Math.abs(dx)); if (moved > 4) { rail.classList.add('grabbing'); rail.scrollLeft = left - dx; } }, { signal });
    addEventListener('pointerup', () => {
      drag.abort(); rail.classList.remove('grabbing');
      // The click that ends a drag opens nothing.
      if (moved > 4) { const click = new AbortController(); rail.addEventListener('click', c => { c.preventDefault(); c.stopPropagation(); click.abort(); }, { capture: true, signal: click.signal }); setTimeout(() => click.abort(), 50); }
    }, { signal });
  });
  join({ layout: sync });
});

// The pair drifts at two speeds.
const drifts = $$('.drift');
if (drifts.length && !RM) {
  let at: Place[] = [];
  join({
    place() { at = drifts.map(el => placeOf(el.parentElement ?? el)); },
    scroll(_, y) { drifts.forEach((el, k) => { const r = at[k]; if (!r || r.y + r.h < y - 200 || r.y > y + view.h + 200) return; const off = (r.y - y + r.h / 2 - view.h / 2) * (k % 2 ? -.1 : .05); el.style.transform = `translate3d(0,${off.toFixed(1)}px,0)`; }); },
  });
}

// News cards laid one over the other.
const SPARE = 20;
each('.stack', stack => {
  const cards = $$('.card-in', stack).map(el => ({ el, was: 0, end: $$('.card-text > *', el).at(-1), row: el.parentElement?.classList.contains('is-row') ?? false }));
  let tops: number[] = [], list = false;
  join({
    // A card is one screen. Where a very long title, or a phone lying on its side, asks for more, the card grows by as much. A little
    // of the air at its foot may go first.
    layout() {
      list = innerWidth < DESK;
      cards.forEach(c => c.el.parentElement?.style.removeProperty('--more'));
      const more = cards.map(({ el, end, row }) => !end || (list && row) ? 0 : Math.ceil(end.offsetTop + end.offsetHeight + parseFloat(getComputedStyle(el).paddingBottom) - el.offsetHeight));
      cards.forEach((c, k) => { const by = more[k] ?? 0; if (by > SPARE) c.el.parentElement?.style.setProperty('--more', `${by}px`); });
    },
    // Where each card would lie if it did not stick: the list's top and the heights before it.
    place() { let y = placeOf(stack).y; tops = []; ([...stack.children] as HTMLElement[]).forEach(c => { if (c.classList.contains('card')) tops.push(y); y += c.offsetHeight; }); },
    scroll(_, y) {
      cards.forEach((c, k) => {
        const below = tops[k + 1]; if (k + 1 >= cards.length || below === undefined) return;
        // On a phone the older stories are a plain list: they lie still.
        const p = list && c.row ? 0 : Math.round(clamp(1 - (below - y) / view.h, 0, 1) * 500) / 500;
        if (p === c.was) return;
        c.was = p; c.el.style.transform = p > 0 ? `scale(${(1 - .06 * p).toFixed(4)})` : ''; c.el.style.setProperty('--dim', (.65 * p).toFixed(3));
      });
    },
  });
});

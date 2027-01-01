// A reveal starts a little before its block reaches the screen, and only when the reader will see it play. Whatever would
// otherwise be caught half-drawn is simply there, already whole: a block the scroll is about to reach faster than the reveal
// can finish, a block already on the screen, a block jumped over.
import { $, $$ } from './dom';
import { view } from './frame';

// The pace is the distance covered over the last third of a second: a reader turning the wheel notch by notch is slow,
// however quick each notch; a fling or a held key is fast.
let trail: [number, number][] = [], lastT = -1e9, lastY = view.y;
addEventListener('scroll', () => {
  const t = performance.now();
  if (t - lastT > 200) trail = [[Math.max(lastT, t - 300), lastY]]; // a new movement starts from where the page rested
  trail.push([t, view.y]); lastT = t; lastY = view.y;
  while (trail.length > 2 && t - (trail[1]?.[0] ?? t) > 300) trail.shift();
}, { passive: true });
const pace = (): number => { const t = performance.now(), first = trail[0]; if (!first || t - lastT > 200 || trail.length < 2) return 0; return Math.abs(view.y - first[1]) / Math.max(100, t - first[0]); };

const pending = new Set<HTMLElement>();
export function show(el: HTMLElement, now: boolean): void {
  if (!pending.delete(el)) return;
  io?.unobserve(el);
  // Drawn whole at once; two frames later the block's own transitions (hover and the like) come back.
  if (now) { el.classList.add('now', 'in'); requestAnimationFrame(() => requestAnimationFrame(() => el.classList.remove('now'))); return; }
  const img = el.matches('.rv-up, .card') ? $<HTMLImageElement>('img', el) : null;
  if (img && !img.complete) {
    // Wait a moment for the photograph, never longer: an empty frame is better than a late page.
    let done = false; const go = (): void => { if (!done) { done = true; el.classList.add('in'); } };
    img.addEventListener('load', go, { once: true }); img.addEventListener('error', go, { once: true }); img.loading = 'eager'; setTimeout(go, 250);
  } else el.classList.add('in');
}
// Late: gone by, already in view while the page is moving, or arriving before the reveal could play out.
const late = (r: DOMRect | DOMRectReadOnly): boolean => {
  if (r.bottom < 0) return true;
  const v = pace();
  if (v > .3 && r.top < view.h * .9) return true;
  return v > .05 && (r.top - view.h * .85) / v < 450;
};
// Blocks that come in together follow one another; a block that comes in alone does not wait.
const reveal = (list: [HTMLElement, DOMRect | DOMRectReadOnly][]): void => {
  let k = 0;
  list.sort((a, b) => (a[0].compareDocumentPosition(b[0]) & 4 ? -1 : 1)).forEach(([el, r]) => {
    if (late(r)) { show(el, true); return; }
    el.style.setProperty('--d', (Math.min(k++, 6) * .07).toFixed(2) + 's');
    show(el, false);
  });
};
const io = 'IntersectionObserver' in window ? new IntersectionObserver(es => reveal(es.filter(en => en.isIntersecting || en.boundingClientRect.bottom < 0).map(en => [en.target as HTMLElement, en.boundingClientRect])), { rootMargin: '0px 0px 20% 0px' }) : null;
// An observer only speaks when a block crosses the edge it watches; a block jumped over in one frame never crosses it. When
// the scroll settles, everything that should be visible by now is made visible.
let sweepT = 0;
const sweep = (): void => { const due = [...pending].map((el): [HTMLElement, DOMRect] => [el, el.getBoundingClientRect()]).filter(([, r]) => r.top < view.h * 1.2); if (due.length) reveal(due); };
addEventListener('scroll', () => { if (!pending.size) return; clearTimeout(sweepT); sweepT = setTimeout(sweep, 90); }, { passive: true });

export function watchReveals(): void {
  $$('.rv,.rv-line, .rv-up, .camp-ph, .card').filter(el => !el.classList.contains('in')).forEach(el => { if (io) { pending.add(el); io.observe(el); } else el.classList.add('in'); });
}

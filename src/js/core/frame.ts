// Scrolling costs one pass a frame, whatever takes part in it. A part sets its sizes in layout and measures where it stands
// on the page in place (both only when the page is laid out); scroll(dy, y) reads nothing and writes only what has changed.
import { FINE } from './env';
import { $ } from './dom';

export interface Part { layout?(): void; place?(): void; scroll?(dy: number, y: number): void }
export interface Place { y: number; h: number }

const parts: Part[] = [];
// Asking the browser for these makes it lay the page out, so they are asked once: when the page has scrolled, when the
// window has changed, when places are measured.
export const view = { y: scrollY, h: innerHeight };
addEventListener('scroll', () => { view.y = scrollY; }, { passive: true });
addEventListener('resize', () => { view.h = innerHeight; });
export const placeOf = (el: Element): Place => { const r = el.getBoundingClientRect(); return { y: r.top + view.y, h: r.height }; };

let on = false, lastY = view.y, raf = 0, width = innerWidth, joining = false;
const pass = (dy: number): void => { const y = lastY; parts.forEach(p => p.scroll?.(dy, y)); };
export const measure = (): void => { view.y = scrollY; view.h = innerHeight; parts.forEach(p => p.place?.()); lastY = view.y; pass(0); };
const relayout = (): void => { width = innerWidth; parts.forEach(p => p.layout?.()); measure(); };

/** Take part in the page. A part that comes after the start is laid out at once, and everything below it is measured again. */
export function join(part: Part): void {
  parts.push(part);
  if (!on) return;
  part.layout?.();
  if (!joining) { joining = true; queueMicrotask(() => { joining = false; measure(); }); }
}

/** Everything that is on the page has joined: lay it out and go. */
export function start(): void {
  if (on) return;
  on = true;
  addEventListener('scroll', () => { if (!raf) raf = requestAnimationFrame(() => { raf = 0; const y = view.y, dy = y - lastY; lastY = y; pass(dy); }); }, { passive: true });
  relayout();
  // A phone changes its height every time its address bar hides: that asks for new measures, not a new layout.
  let wait = 0;
  addEventListener('resize', () => { clearTimeout(wait); wait = setTimeout(() => { if (FINE || innerWidth !== width) relayout(); else measure(); }, 80); });
  const main = $('main');
  if (main && 'ResizeObserver' in window) { let ro = 0; new ResizeObserver(() => { cancelAnimationFrame(ro); ro = requestAnimationFrame(measure); }).observe(main); }
  document.fonts.load('500 100px Montserrat').then(relayout, () => {});
}

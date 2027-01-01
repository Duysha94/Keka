// Photographs, in time. Which file to take is written in the page (sizes); here only the moment is chosen. Pictures this
// screen does not show at all are left alone.
import { $$, later, thrifty } from '../core';

const load = (i: HTMLImageElement, calm = false): void => { if (i.loading !== 'lazy' || !i.offsetWidth) return; if (calm) i.fetchPriority = 'low'; i.loading = 'eager'; };
const LAZY = 'main img[loading="lazy"]';

export function photographs(): void {
  // They start loading well before they are reached, and once the page has settled the rest follow a few at a time, so even a
  // fast scroll does not land on an empty frame.
  if ('IntersectionObserver' in window) {
    const early = new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) { load(en.target as HTMLImageElement); early.unobserve(en.target); } }), { rootMargin: '0px 0px 300% 0px' });
    $$(LAZY).forEach(img => early.observe(img));
  }
  addEventListener('load', () => {
    const rest = $$<HTMLImageElement>(LAZY);
    if (thrifty() || !rest.length || rest.length > 60) return;
    let k = 0;
    const next = (): void => { rest.slice(k, k += 3).forEach(i => load(i, true)); if (k < rest.length) later(next); };
    setTimeout(() => later(next), 1200);
  });
}

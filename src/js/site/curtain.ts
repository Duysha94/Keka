// The opening curtain, once per visit. It is in the page from the first paint (the head already decided whether it shows). It
// lifts once the logo has drawn and the film is running underneath, so the first thing seen is the film already moving; it
// never waits longer than the stylesheet's own limit.
import { film } from '../core';

export function curtain(el: HTMLElement): void {
  if (document.documentElement.classList.contains('keka-seen')) { el.remove(); return; }
  try { sessionStorage.setItem('keka-curtain', '1'); } catch { /* private mode: it shows each time */ }
  let up = false;
  const lift = (): void => { if (up) return; up = true; el.classList.add('out'); setTimeout(() => el.remove(), 1100); };
  void film.ready.then(() => setTimeout(lift, Math.max(0, 1700 - performance.now())));
  setTimeout(lift, Math.max(0, 3300 - performance.now()));
}

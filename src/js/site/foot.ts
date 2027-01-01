// The running line and the footer.
import { $, RM, clamp, join, placeOf, view } from '../core';

export function runningLine(line: HTMLElement): void {
  if (RM) return;
  let anim: Animation | undefined, speed = 1, raf = 0, at = { y: 0, h: 0 };
  join({
    place() { at = placeOf(line); },
    scroll(dy, y) {
      if (at.y + at.h < y || at.y > y + view.h) return;
      anim ??= line.getAnimations()[0]; const a = anim; if (!a) return;
      speed = clamp(1 + dy * .12, -5, 7);
      if (!raf) raf = requestAnimationFrame(function step() { speed += (1 - speed) * .05; a.playbackRate = speed; if (Math.abs(speed - 1) > .02) raf = requestAnimationFrame(step); else { a.playbackRate = 1; raf = 0; } });
    },
  });
}

export function foot(el: HTMLElement): void {
  const mark = $('.foot-mark'), main = $('main'), top = $('.top'), logo = mark && $('svg', mark);
  if (mark && main && !RM) {
    let end = 0, tall = 1, was = -1;
    join({
      place() { const m = placeOf(main); end = m.y + m.h; tall = el.offsetHeight || 1; },
      scroll(_, y) { const r = Math.round(clamp((y + view.h - end) / tall, 0, 1) * 250) / 250; if (r !== was) { was = r; mark.style.setProperty('--rev', String(r)); } },
    });
  }
  // Tabbing into the footer while the page still lies over it: go to the end, so the focus is seen.
  el.addEventListener('focusin', () => { const end = document.documentElement.scrollHeight; if (el.classList.contains('stick') && view.y + view.h < end - 2) scrollTo({ top: end, behavior: 'instant' }); });
  // The footer is uncovered from under the page only when all of it fits below the header; the mark gives way first. Otherwise
  // it scrolls with the page, so nothing in it is ever hidden behind the header.
  if (mark && logo) join({ layout() {
    el.classList.remove('stick'); mark.style.removeProperty('--fh');
    const over = el.offsetHeight - (view.h - Math.max(0, top ? top.getBoundingClientRect().bottom : 0) - 4), h = logo.getBoundingClientRect().height;
    if (over > 0 && h - over >= 72) mark.style.setProperty('--fh', Math.floor(h - over) + 'px');
    if (over <= 0 || h - over >= 72) el.classList.add('stick');
  } });
}

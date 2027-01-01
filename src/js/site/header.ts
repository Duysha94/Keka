// The header, the menu sheet of a phone, and what the header learns from the scroll.
import { $, $$, T, clamp, from, join, menu as link, placeOf, view, type Place } from '../core';

export function header(top: HTMLElement): void {
  const btn = $('.menu-btn'), sheet = $('#menu');
  if (btn && sheet) {
    // While the menu lies over the page, the page under it cannot be reached: not by Tab, not by a screen reader.
    const under = [$('main'), $('.foot'), $('.skip')].filter(el => el !== null), word = btn.textContent;
    const set = (open: boolean): void => {
      if (sheet.hidden === !open) return;
      sheet.hidden = !open; btn.setAttribute('aria-expanded', String(open)); btn.textContent = open ? T.close : word;
      document.body.classList.toggle('lock', open); under.forEach(el => { el.inert = open; });
    };
    link.close = () => set(false);
    btn.addEventListener('click', () => set(!!sheet.hidden));
    sheet.addEventListener('click', e => { if (from(e, 'a')) set(false); });
    addEventListener('keydown', e => { if (e.key === 'Escape' && !sheet.hidden) { set(false); btn.focus(); } });
    // A phone turned on its side may show the whole menu in the header: the sheet closes.
    join({ layout() { if (!btn.offsetWidth) set(false); } });
  }

  const darkPage = document.body.classList.contains('keka-dark-page'), darks = $$('[data-dark]');
  if (darkPage) top.classList.add('dark');
  // The hairline that measures the page follows the scroll by itself where the browser can (site.css).
  const selfDrawn = CSS.supports('animation-timeline: scroll()');
  let end = 0, at: Place[] = [], was = -1, isDark: boolean | null = null;
  join({
    place() { end = document.documentElement.scrollHeight - view.h; at = darks.map(placeOf); },
    scroll(_, y) {
      if (!selfDrawn) { const p = end > 0 ? Math.round(clamp(y / end, 0, 1) * 400) / 400 : 0; if (p !== was) { was = p; top.style.setProperty('--prog', String(p)); } }
      if (!darkPage && at.length) { const d = at.some(a => a.y <= y + 60 && a.y + a.h > y + 60); if (d !== isDark) { isDark = d; top.classList.toggle('dark', d); } }
    },
  });
}

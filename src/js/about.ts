/* KEKA, About: the text inks itself in; leave only what matters. */
import { $, $$, RM, clamp, ease, each, join, placeOf, view } from './core';
import { STAGE } from './core/tokens';

const words = $$('.mani-text .w');
if (words.length) {
  let at: number[] = [], inked = 0;
  join({
    place() { at = words.map(w => placeOf(w).y); },
    // The words lie in reading order: only those between the last line and this one change.
    scroll(_, y) {
      const l = y + view.h * .68;
      while (inked < words.length && (RM || (at[inked] ?? 0) < l)) words[inked++]?.classList.add('on');
      while (!RM && inked > 0 && (at[inked - 1] ?? 0) >= l) words[--inked]?.classList.remove('on');
    },
  });
}

each('.zoom', zoom => {
  const fig = $('.z-fig', zoom), corners = $$('.z-word', zoom), quote = $('.z-quote', zoom); if (!fig) return;
  const ar = parseFloat(getComputedStyle(fig).getPropertyValue('--ar')) || .6667;
  let figH = 0, at = { y: 0, h: 1 }, W = 0, size: { w: number; h: number }[] = [], was = -1;
  join({
    layout() { figH = Math.min(view.h * (innerWidth < STAGE ? .5 : .76), innerWidth * .9 / ar); fig.style.height = figH + 'px'; },
    place() { at = placeOf(zoom); W = zoom.clientWidth; size = corners.map(w => ({ w: w.offsetWidth, h: w.offsetHeight })); was = -1; },
    scroll(_, y) {
      const H = view.h, g = clamp(W * .024, 16, 36), cy = H * .5;
      const t = RM ? 1 : clamp((y - at.y) / (at.h - H), 0, 1), e = ease(clamp(t / .8, 0, 1));
      if (t === was) return;
      was = t;
      fig.style.transform = `translate(-50%,-50%) scale(${(.3 + .7 * e).toFixed(4)})`;
      const wide = (k: number): number => size[k]?.w ?? 0, bh = size[0]?.h ?? 0, gap = 22, h0 = figH * .3, figW = figH * ar;
      const besides = (W - figW) / 2 - g > Math.max(...size.map(s => s.w)) + 12;
      corners.forEach((w, k) => {
        const right = k % 2 === 1, low = k > 1, lineW = low ? wide(2) + gap + wide(3) : wide(0) + gap + wide(1);
        const x0 = (W - lineW) / 2 + (right ? wide(k - 1) + gap : 0), y0 = low ? cy + h0 / 2 + 20 : cy - h0 / 2 - bh - 20;
        const x1 = right ? W - g - wide(k) : g, y1 = besides ? (low ? H - bh - 64 : 104) : (low ? cy + figH / 2 + 14 : Math.max(70, cy - figH / 2 - bh - 14));
        w.style.transform = `translate3d(${(x0 + (x1 - x0) * e).toFixed(1)}px,${(y0 + (y1 - y0) * e).toFixed(1)}px,0)`;
      });
      if (quote) quote.style.opacity = clamp((t - .82) / .12, 0, 1).toFixed(3);
    },
  });
});

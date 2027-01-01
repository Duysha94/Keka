/* KEKA: the window in which a photograph opens whole. It is made here, not in the page, so image plugins (WebP <picture>
   rewriting) cannot change it. */
import { T, dialog, esc, need, pad, thrifty } from './core';

type Images = HTMLImageElement[];
let show: ((items: Images, k: number, full: (img: HTMLImageElement) => string) => void) | null = null;

export function open(items: Images, k: number, full: (img: HTMLImageElement) => string): void {
  show ??= build();
  show(items, k, full);
}

function build(): NonNullable<typeof show> {
  const el = document.createElement('dialog');
  el.className = 'lightbox';
  el.setAttribute('aria-label', T.photo);
  el.innerHTML = `<button type="button" class="dlg-close" data-close>${esc(T.close)}</button>
      <div class="lbx-stage"><img class="lbx-img" alt="" decoding="async"></div>
      <div class="lbx-bar"><button type="button" class="lbx-prev">${esc(T.prev)}</button><p class="t-xs lbx-at"></p><button type="button" class="lbx-next">${esc(T.next)}</button></div>`;
  document.body.appendChild(el);
  const win = dialog(el, true), img = need<HTMLImageElement>('.lbx-img', el), stage = need('.lbx-stage', el), prev = need('.lbx-prev', el), next = need('.lbx-next', el), where = need('.lbx-at', el);
  let list: Images = [], at = 0, file: (i: HTMLImageElement) => string = i => i.src;
  const go = (k: number): void => {
    const n = list.length, one = list[(k + n) % n];
    if (!one) return;
    at = (k + n) % n;
    // The neighbours are fetched once this one is here: they would only share its line.
    img.onload = () => { img.classList.remove('loading'); if (!thrifty()) [at + 1, at - 1].forEach(j => { const nb = list[(j + n) % n]; if (nb) new Image().src = file(nb); }); };
    img.classList.add('loading'); img.src = file(one); img.alt = one.alt;
    where.textContent = n > 1 ? `${pad(at + 1)} / ${pad(n)}` : '';
    prev.hidden = next.hidden = n < 2;
  };
  prev.addEventListener('click', () => go(at - 1));
  next.addEventListener('click', () => go(at + 1));
  el.addEventListener('keydown', e => { if (e.key === 'ArrowLeft') go(at - 1); if (e.key === 'ArrowRight') go(at + 1); });
  stage.addEventListener('click', e => { if (e.target === stage) win?.close(); });
  let sx = 0, sy = 0;
  el.addEventListener('pointerdown', e => { sx = e.clientX; sy = e.clientY; });
  el.addEventListener('pointerup', e => { const dx = e.clientX - sx, dy = e.clientY - sy; if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.4) go(at + (dx < 0 ? 1 : -1)); });
  return (items, k, full) => { list = items; file = full; go(k); win?.open(); };
}

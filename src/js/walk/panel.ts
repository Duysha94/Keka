// What is said of the model in front: the name of the look, its pieces; and the row of all looks.
import { $, $$, T, esc, from, need, pad } from '../core';
import type { Look, Piece, Show } from './data';

export interface Panel { el: HTMLElement; at(): number; set(i: number): void; off(is: boolean): void }

export function panel(root: Element, show: Show, looks: Look[], go: (i: number) => void): Panel {
  const N = looks.length, el = need('.look', root), index = need('.index', root), live = $('#look-live'), hint = $('.walk-hint', root);
  const number = need('.look-no', el), pieces = need('.pieces', el), prev = need<HTMLButtonElement>('.js-prev', el), next = need<HTMLButtonElement>('.js-next', el);
  let cur = -1, name = need('.look-name', el);
  index.innerHTML = looks.map((l, i) => `<li><button type="button" data-go="${i}" aria-label="${esc(l.name)}"><img src="${esc(l.cut[0])}" alt="" width="${Math.round(50 * l.cut[1] / l.cut[2])}" height="50" decoding="async"></button></li>`).join('');
  const dots = $$('button', index);

  const quick = (p: Piece): string => `<button type="button" class="piece-add" aria-expanded="false" ${p.simple ? 'data-simple="1"' : ''}>${esc(T.add)}<span class="vh"> ${esc(p.name)}</span></button>
      <div class="piece-sizes" role="group" aria-label="${esc(T.size)}" hidden>${(p.sizes ?? []).map(s => `<button type="button" data-id="${s.id}" data-attr="${esc(s.attr)}" data-value="${esc(s.value)}"${s.stock ? '' : ' disabled'}>${esc(s.label)}</button>`).join('')}</div>`;
  const row = (p: Piece): string => `<li class="piece" data-id="${p.id}"><a class="piece-img" href="${esc(p.url)}" tabindex="-1" aria-hidden="true">${p.img ? `<img src="${esc(p.img[0])}" alt="" width="${p.img[1]}" height="${p.img[2]}">` : ''}</a>
      <div class="piece-info"><a class="piece-name" href="${esc(p.url)}">${esc(p.name)}</a><span class="piece-price">${esc(p.price)}</span>
      ${!show.shop ? '' : p.quick ? quick(p) : `<a class="piece-add" href="${esc(p.url)}">${esc(T.view)}<span class="vh"> ${esc(p.name)}</span></a>`}</div></li>`;

  prev.addEventListener('click', () => go(cur - 1));
  next.addEventListener('click', () => go(cur + 1));
  index.addEventListener('click', e => { const to = from(e, '[data-go]')?.dataset.go; if (to) go(Number(to)); });
  return {
    el,
    at: () => cur,
    /** The look with this number; after the last one, the finale. */
    set(i) {
      const l = looks[i], title = l ? l.name : show.title || T.lineup, to = l ? { url: l.link, text: l.collection + (l.season ? ', ' + l.season : '') } : show.link;
      cur = i;
      number.textContent = l ? `${pad(i + 1)} / ${pad(N)}` : T.finale;
      // A new heading each time, so its entrance plays again.
      const was = name; name = was.cloneNode(false) as HTMLElement; name.textContent = title; was.replaceWith(name);
      pieces.innerHTML = l?.pieces.length ? l.pieces.map(row).join('') : (to?.url ? `<li class="piece-coll"><a class="link" href="${esc(to.url)}">${esc(to.text)}</a></li>` : '');
      dots.forEach((b, k) => b.setAttribute('aria-current', String(k === i)));
      prev.disabled = i === 0; next.disabled = i === (show.finale && N > 1 ? N : N - 1);
      if (live && !el.classList.contains('off')) live.textContent = l ? T.lookOf.replace('%1$s', String(i + 1)).replace('%2$s', String(N)).replace('%3$s', title) : `${T.finale}, ${title}`;
      el.classList.add('swap');
    },
    off(is) {
      el.classList.toggle('off', is); index.classList.toggle('off', is); hint?.classList.toggle('off', is);
      el.inert = is; index.inert = is;
    },
  };
}

/* KEKA: the flight through the archive of collections. */
import { $, $$, RM, clamp, each, esc, join, json, later, near, need, pad, placeOf, thrifty, view } from './core';
import { STAGE } from './core/tokens';

interface Book { title: string; season?: string; where?: string; url: string; photos?: (number | string)[] }
/** One thing in the air: a collection's name, or one of its photographs (ar: its proportions). */
interface Item { el: HTMLElement; in: HTMLElement; book: number; depth: number; x: number; y: number; ar: number; on: boolean; weight: number }
interface Photo { item: Item; node: Element | null }

const STEP = 2100, EYE = 900, RATE = 2.4, FIRST = 700, FAR = 4300, SPOTS: readonly (readonly [number, number])[] = [[-.3, -.07], [.3, .09], [-.18, .26]];
/** A name has all but faded at this depth (render), and the perspective draws it by so much smaller. */
const GONE = EYE / (EYE + 440);

each('.arch', root => {
  const books = json<Book[]>('.keka-arch-data', root) ?? [], stage = need('.arch-stage', root), world = need('.arch-world', root), bar = need('.arch-bar span', root);
  const head = $('.arch-head', root), number = need('.arch-n', root), title = need('.js-at', root), where = need('.js-atw', root), open = need<HTMLAnchorElement>('.js-open', root), names = $$('.arch-list a', root);
  const items: Item[] = [];
  const hang = (html: string, rest: Pick<Item, 'book' | 'depth' | 'x' | 'y' | 'ar'>): void => {
    const el = document.createElement('div'); el.className = 'a-item'; el.innerHTML = html; world.append(el);
    items.push({ el, in: el.firstElementChild as HTMLElement, on: false, weight: 0, ...rest });
  };
  world.textContent = '';
  books.forEach((b, i) => {
    const depth = FIRST + i * STEP, side = i % 2 ? -1 : 1;
    // One name at a time, above the photographs it belongs to, gone before the next collection comes.
    hang(`<p class="a-title">${esc(b.title)}<small>${esc(b.season ?? '')}</small></p>`, { book: i, depth, x: 0, y: -.46, ar: 0 });
    (b.photos ?? []).map(Number).forEach((ar, k) => { const [x, y] = SPOTS[k % 3] ?? [0, 0]; hang(`<a class="a-ph" tabindex="-1" href="${esc(b.url)}" style="--ar:${ar.toFixed(4)}"></a>`, { book: i, depth: depth + 330 + k * 470, x: x * side, y, ar }); });
  });
  const DEPTH = FIRST + books.length * STEP + 300, flying = items.filter(it => !it.ar), titles = flying.map(it => it.in);
  // The photographs wait in a <template>, where nothing loads; each one is hung as the reader draws near, the rest when the
  // page has settled.
  const held = $<HTMLTemplateElement>('.keka-arch-photos', root), shots = held ? $$('img', held.content) : [];
  const photos: Photo[] = items.filter(it => it.ar).map((item, k) => { const i = shots[k]; return { item, node: i ? i.closest('picture') ?? i : null }; });
  const show = (p: Photo): void => { if (p.node) { p.item.in.append(p.node); p.node = null; } };
  const draw = (ahead: number): void => photos.forEach(p => { if (p.node && p.item.depth - cam < FAR + ahead) show(p); });

  let W = 0, H = 0, phone = false, topY = 0, cam = 0, aim = 0, raf = 0, last = 0, cur = -1;
  const read = (y: number): void => { aim = clamp((y - topY) * RATE, 0, DEPTH); };
  const setBook = (i: number): void => {
    cur = i; const b = books[i]; if (!b) return;
    number.textContent = pad(i + 1); title.textContent = b.title; where.textContent = b.where ?? ''; open.href = b.url;
    names.forEach((a, k) => a.setAttribute('aria-current', String(k === i)));
  };
  const render = (): void => {
    for (const it of items) {
      const rel = it.depth - cam;
      if (rel > FAR || rel < -EYE * .5) { if (it.on) { it.on = false; it.el.style.visibility = 'hidden'; } continue; }
      let o = clamp((FAR - rel) / 1800, 0, 1) * clamp((rel + EYE * .5) / (EYE * .38), 0, 1);
      if (!it.ar) { const w = 200 + 20 * Math.round(15 * clamp(1 - rel / 4000, 0, 1)); if (w !== it.weight) { it.weight = w; it.in.style.fontWeight = String(w); } o *= clamp((rel - 380) / 240, 0, 1) * clamp((2050 - rel) / 600, 0, 1); }
      it.el.style.transform = `translate3d(${(it.x * W * (phone ? .82 : 1)).toFixed(1)}px,${(it.y * H).toFixed(1)}px,${(-rel).toFixed(1)}px)`;
      it.el.style.opacity = o.toFixed(3);
      if (!it.on) { it.on = true; it.el.style.visibility = 'visible'; }
    }
    let c = 0; books.forEach((_, i) => { if (cam >= FIRST + i * STEP - 1100) c = i; });
    if (c !== cur) setBook(c);
    bar.style.transform = `scaleX(${clamp(cam / (DEPTH - 300), 0, 1).toFixed(4)})`;
  };
  const tick = (t: number): void => { const dt = clamp(t - last, 1, 64); last = t; cam += (aim - cam) * (RM ? 1 : near(dt, .007)); if (Math.abs(aim - cam) < .5) cam = aim; render(); raf = cam !== aim ? requestAnimationFrame(tick) : 0; };
  join({
    layout() {
      W = stage.clientWidth; H = stage.clientHeight; phone = W < STAGE;
      root.style.height = (H + DEPTH / RATE) + 'px';
      photos.forEach(({ item }) => { const wide = item.ar > 1; item.in.style.setProperty('--w', Math.min(W * (phone ? (wide ? .72 : .46) : (wide ? .3 : .19)), wide ? 560 : 340).toFixed(0) + 'px'); });
      titles.forEach(t => { t.style.fontWeight = '500'; t.style.fontSize = '100px'; });
      items.forEach(it => { it.weight = 0; }); // measured in the boldest it can be, a name then takes back the weight of its distance
      // offsetWidth, for a name that stands far off in the flight is drawn smaller than it is.
      // In a low window a name is smaller and flies lower: it has faded before it reaches the heading of the page.
      titles.map(t => t.offsetWidth || 1).forEach((w, k) => { const t = titles[k]; if (t) t.style.fontSize = Math.min(100 * W * .86 / w, W * (phone ? .16 : .11), Math.max(48, H * .36 - 119)).toFixed(1) + 'px'; });
      const under = (head ? head.offsetTop + head.offsetHeight : 0) - 10;
      titles.map(t => t.offsetHeight / 2 - parseFloat(t.style.fontSize) * .15).forEach((half, k) => { const it = flying[k]; if (it) it.y = -clamp((H / 2 - under - half * GONE) / (H * GONE), .1, .46); });
    },
    place() { topY = placeOf(root).y; read(view.y); cam = aim; render(); if (topY < view.y + view.h * 2.5) draw(400); },
    scroll(_, y) {
      read(y); if (cam === aim) return;
      draw(5000);
      if (!raf) { last = performance.now() - 16; tick(performance.now()); }
    },
  });
  addEventListener('load', () => { if (thrifty()) return; const next = (): void => { const p = photos.find(x => x.node); if (p) { show(p); later(next); } }; setTimeout(() => later(next), 1200); });
});

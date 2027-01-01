/* KEKA: the film of the show, and the line-up walking out of it. */
import { $, $$, FINE, RM, clamp, each, ease, esc, from, join, json, near, need, placeOf, view } from './core';
import { DESK } from './core/tokens';
import { film as filmOf } from './walk/film';
import { panel as panelOf } from './walk/panel';
import { family, hall, type Hall } from './walk/stage';
import type { Show } from './walk/data';

each('.walk', root => {
  const show = json<Show>('.keka-walk-data', root) ?? {}, looks = show.looks ?? [], N = looks.length, film = filmOf(root, show.film ?? {});
  if (!N) return;

  // The scroll, in heights of the screen: the film goes back to the wall, a step for each look, the finale (after the last look
  // everyone comes out once more and stands together), a rest.
  const INTRO = 1, STEP = .72, TAIL = .35, FIN = show.finale && N > 1 ? .95 : 0, END = INTRO + STEP * (N - 1), LAST = FIN ? N : N - 1;
  const top = $('.top'), stage = need('.stage', root), intro = need('.intro', root), line = need('.line', root), backdrop = $('.backdrop', root);
  const runway = need<SVGElement>('.runway', root), floor = need<SVGElement>('.rw-floor', root), edge = need<SVGElement>('.rw-edge', root), lights = $$<SVGElement>('.rw-g', root);
  const figures = looks.map((l, i) => {
    const el = document.createElement('div'), [src, w, h] = l.cut, img = `src="${esc(src)}" alt="" decoding="async" draggable="false"`;
    el.className = 'fig'; el.dataset.i = String(i);
    el.innerHTML = `<img class="refl" ${img}><img class="cast" ${img}><span class="shadow"></span><img class="fig-im" ${img} width="${w}" height="${h}">`;
    return { el, width: 0, on: null as boolean | null, air: '' };
  });
  line.replaceChildren(...figures.map(f => f.el));

  // Each of the three parts has where it is and where the scroll wants it: the film (Q), the line-up (P), the finale (R).
  let hallNow: Hall | null = null, secTop = 0, P = 0, pT = 0, Q = 0, qT = 0, R = 0, rT = 0, drawnQ = -1;
  const settled = (): boolean => P === pT && Q === qT && R === rT;
  const go = (i: number): void => { const G = hallNow; if (G) { const k = clamp(i, 0, LAST); scrollTo({ top: secTop + G.H * (k >= N ? END + FIN : INTRO + STEP * k), behavior: RM ? 'auto' : 'smooth' }); } };
  const panel = panelOf(root, { ...show, finale: FIN > 0 }, looks, go);
  const read = (G: Hall, page: number): void => {
    const y = (page - secTop) / G.H;
    qT = clamp(y / INTRO, 0, 1); pT = clamp((y - INTRO) / STEP, 0, N - 1); rT = FIN ? clamp((y - END - .08) / (FIN - .1), 0, 1) : 0;
  };

  const layout = (): void => {
    const W = stage.clientWidth, H = stage.clientHeight, phone = W < DESK;
    let tall = 0;
    if (phone) {
      // The panel under the models keeps one height, the tallest any look needs: the floor never moves.
      const was = panel.at(); panel.el.style.minHeight = '';
      looks.forEach((_, i) => { panel.set(i); tall = Math.max(tall, panel.el.offsetHeight); });
      panel.el.style.minHeight = tall + 'px'; panel.set(was < 0 ? 0 : was);
    } else panel.el.style.minHeight = '';
    const G = hallNow = hall(W, H, phone, tall, film.kind() === 'mobile' ? 9 / 16 : 16 / 9);
    const { frontX, frontH, floorY, horizonY, vpX, mark } = G;
    if (FIN) G.spots = family(G, looks, panel.el.offsetLeft + panel.el.offsetWidth);
    figures.forEach((f, i) => { const l = looks[i]; f.width = l ? frontH * l.cut[1] / l.cut[2] : 0; f.el.style.width = f.width + 'px'; f.el.style.height = frontH + 'px'; });
    // The runway: from the door at the far end to the front edge, lit, and dissolving into the distance.
    const half = W * (phone ? .5 : .3), nearL = frontX - half, nearR = frontX + half, farL = G.film.x, farR = farL + G.film.w;
    runway.setAttribute('viewBox', `0 0 ${W} ${H}`);
    floor.setAttribute('d', `M${farL},${horizonY} L${farR},${horizonY} L${nearR},${H} L${nearL},${H} Z`);
    edge.setAttribute('d', `M${farL},${horizonY} L${nearL},${H} M${farR},${horizonY} L${nearR},${H}`);
    lights.forEach(g => { g.setAttribute('y1', String(horizonY)); g.setAttribute('y2', String(H)); });
    // The hall's light follows the scene: shade at the far end, a pool of light where the front model stands.
    Object.entries({ '--hz': horizonY, '--vx': vpX, '--fx': frontX, '--fy': floorY }).forEach(([k, v]) => stage.style.setProperty(k, v.toFixed(0) + 'px'));
    // The house's mark on the back wall, where the film was: the door the line-up walks out of.
    if (backdrop) { backdrop.style.width = mark.w.toFixed(0) + 'px'; backdrop.style.transform = `translate3d(${mark.x.toFixed(1)}px,${mark.y.toFixed(1)}px,0)`; }
    root.style.height = (H * (END + 1 + FIN + TAIL)) + 'px';
    drawnQ = -1;
  };

  // Air between the hall and a model: far ones take on the wall's grey, and nobody is see-through.
  const air = (h: number): string => (h < .015 ? 'none' : `contrast(${((1 - h) / (1 + .84 * h)).toFixed(2)}) brightness(${(1 + .84 * h).toFixed(2)})`);
  const place = (G: Hall, i: number, q: number): void => {
    const f = figures[i], k = i - P + (1 - q) * 7; if (!f) return;
    let s, x, y, o, h = 0, step = k * 2, z = 200 - Math.round(k * 10);
    if (k >= 0) { s = 1 / (1 + G.depth * k); x = G.vpX + (G.frontX - G.vpX) * s; y = G.horizonY + (G.floorY - G.horizonY) * s; o = clamp(8 - k, 0, 1); h = .62 * Math.pow(1 - s, 1.6); }
    else { const e = Math.min(-k, 1.3); s = 1 + e * .55; x = G.frontX - e * G.W * (G.phone ? .7 : .36); y = G.floorY + e * G.H * .12; o = clamp(1.1 - e * 1.9, 0, 1); }
    const at = G.spots[i];
    if (R > 0 && at) {
      const last = i === N - 1, gap = .34 / N, u = clamp((R - (last ? 0 : i * gap)) / (1 - gap * (N - 1)), 0, 1), v = u * u * (3 - 2 * u);
      if (last) { s = 1 / (1 + (1 / at.s - 1) * v); x = G.frontX + (at.x - G.frontX) * v; y = G.floorY + (at.y - G.floorY) * v; o = 1; h = 0; }
      else {
        // From the door to the spot, at one pace: the nearer, the faster they seem to grow.
        const far = 9; s = 1 / (far + (1 / at.s - far) * v); const t = s / at.s;
        x = G.vpX + (at.x - G.vpX) * t; y = G.horizonY + (at.y - G.horizonY) * t; o = clamp(u * 9, 0, 1);
        // On the spot t may be a hair over one, and a power of less than nothing is not a number.
        h = .5 * Math.pow(Math.max(0, 1 - t), 1.6);
      }
      step = v * 6; z = Math.round(100 + s * 60 + v * at.z);
    }
    const { style } = f.el;
    o *= clamp(q * 1.5 - .2, 0, 1);
    if (o < .01) { if (f.on !== false) { f.on = false; style.visibility = 'hidden'; } return; }
    // A walk, not a glide: the weight goes from one foot to the other, and comes to rest when the look stands.
    const gait = RM ? 0 : Math.sin(step * Math.PI), lift = Math.abs(gait) * G.frontH * s * .009;
    style.transform = `translate3d(${(x - f.width / 2).toFixed(1)}px,${(y - G.frontH - lift).toFixed(1)}px,0) rotate(${(gait * .5).toFixed(3)}deg) scale(${s.toFixed(4)})`;
    style.opacity = o.toFixed(3);
    const haze = air(h); if (haze !== f.air) { f.air = haze; style.filter = haze; }
    style.zIndex = String(z);
    if (!f.on) { f.on = true; style.visibility = 'visible'; }
  };

  // The header is light only over the film.
  let isOver: boolean | null = null;
  const over = (G: Hall, y: number): void => { const o = Q < .45 && y < secTop + G.H; if (o !== isOver) { isOver = o; top?.classList.toggle('over', o); } };
  const render = (force: boolean): void => {
    const G = hallNow; if (!G) return;
    const q = ease(Q);
    if (force || Q !== drawnQ) {
      drawnQ = Q;
      const F = G.film, { style } = film.el;
      style.transform = `translate3d(${(F.x * q).toFixed(1)}px,${(F.y * q).toFixed(1)}px,0)`;
      style.width = (G.W + (F.w - G.W) * q).toFixed(1) + 'px';
      style.height = (G.H + (F.h - G.H) * q).toFixed(1) + 'px';
      film.el.classList.toggle('small', Q > .5);
      // Once the line-up has begun, the film has been seen: it fades out and stops, the pieces stay alone.
      style.opacity = clamp((.92 - Q) / .22, 0, 1).toFixed(3);
      style.visibility = Q >= .92 ? 'hidden' : 'visible';
      film.seen(Q >= .92);
      intro.style.opacity = clamp(1 - Q * 2.6, 0, 1).toFixed(3);
      intro.style.visibility = Q > .4 ? 'hidden' : 'visible';
      runway.style.opacity = clamp(Q * 1.6 - .3, 0, 1).toFixed(3);
      if (backdrop) backdrop.style.opacity = clamp((Q - .72) / .22, 0, 1).toFixed(3);
      panel.off(Q <= .7);
    }
    over(G, view.y);
    for (let i = 0; i < N; i++) place(G, i, q);
    if (FIN) { edge.style.opacity = (1 - R).toFixed(3); if (backdrop) backdrop.style.visibility = R > .02 && G.phone ? 'hidden' : 'visible'; }
    const c = R > .4 ? N : clamp(Math.round(P), 0, N - 1);
    if (c !== panel.at()) panel.set(c);
  };
  let raf = 0, last = 0;
  const tick = (t: number): void => {
    const dt = clamp(t - last, 1, 64), towards = (a: number, b: number, speed: number): number => { const n = a + (b - a) * (RM ? 1 : near(dt, speed)); return Math.abs(b - n) < .0004 ? b : n; };
    last = t;
    P = towards(P, pT, .0075); Q = towards(Q, qT, .01); R = towards(R, rT, .006);
    render(false);
    raf = settled() ? 0 : requestAnimationFrame(tick);
  };

  // At rest a look stands in front, whole: the scroll is brought to it.
  let rest = 0, dragging = false;
  const snap = (): void => {
    clearTimeout(rest);
    rest = setTimeout(() => {
      const G = hallNow; if (dragging || !G) return;
      const y = scrollY - secTop;
      if (qT > .3 && qT < 1) { go(0); return; }
      if (FIN && rT > 0 && rT < 1) { go(rT > .3 ? N : N - 1); return; }
      if (y < INTRO * G.H || y > G.H * END) return;
      const r = Math.round(pT); if (Math.abs(pT - r) > .015) go(r);
    }, 180);
  };
  join({
    layout,
    place() { if (hallNow) { secTop = placeOf(root).y; read(hallNow, view.y); render(true); } },
    // Below the line-up nothing moves here, so nothing is done.
    scroll(_, y) {
      const G = hallNow; if (!G) return;
      read(G, y); over(G, y);
      if (!settled() && !raf) { last = performance.now() - 16; tick(performance.now()); }
      if (y < secTop + G.H * (INTRO + STEP * N + FIN)) snap(); else clearTimeout(rest);
    },
  });

  // The arrows, a drag, a press on a model.
  addEventListener('keydown', e => {
    const G = hallNow; if (e.defaultPrevented || !G || $('dialog[open]') || from(e, 'input, textarea, select')) return;
    if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
    const y = scrollY - secTop; if (y < G.H * .5 || y > G.H * (END + FIN + TAIL)) return;
    e.preventDefault(); go(panel.at() + (e.key === 'ArrowRight' ? 1 : -1));
  });
  let pointer = -1, x0 = 0, y0 = 0, moved = 0;
  stage.addEventListener('pointerdown', e => {
    if (e.button !== 0 || from(e, 'button, a, .look, .index') || Q < .95) return;
    dragging = true; pointer = e.pointerId; x0 = e.clientX; y0 = scrollY; moved = 0;
    if (e.pointerType === 'mouse') { stage.setPointerCapture(pointer); stage.classList.add('dragging'); }
  });
  stage.addEventListener('pointermove', e => {
    const G = hallNow; if (!G || !dragging || e.pointerId !== pointer) return;
    const dx = e.clientX - x0; moved = Math.max(moved, Math.abs(dx));
    if (moved > 4) scrollTo(0, y0 - dx * (STEP * G.H) / (G.W * (G.phone ? .5 : .3)));
  });
  const drop = (): void => { dragging = false; stage.classList.remove('dragging'); };
  stage.addEventListener('pointerup', e => {
    if (!dragging || e.pointerId !== pointer) return;
    drop();
    const on = moved < 6 && document.elementFromPoint(e.clientX, e.clientY)?.closest<HTMLElement>('.fig')?.dataset.i;
    if (on) go(Number(on)); else snap();
  });
  stage.addEventListener('pointercancel', e => { if (e.pointerId === pointer) drop(); });
  line.addEventListener('click', e => { const i = from(e, '.fig')?.dataset.i; if (i && !FINE) go(Number(i)); });
});

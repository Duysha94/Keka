/* KEKA, brand site: one script for every page. Each page names itself on <main data-page>. */
(() => {
  // Set to false to hide the shop everywhere (nav, bag, prices, add buttons, shop pages) until it is ready.
  const SHOP_OPEN = true;
  if (!SHOP_OPEN) document.documentElement.classList.add('no-shop');

  const { looks, books, news, products, cats } = window.KEKA_DATA;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const FINE = matchMedia('(hover: hover) and (pointer: fine)').matches;
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
  const money = n => '£' + n.toLocaleString('en-GB');
  const pad = n => String(n).padStart(2, '0');
  const ease = t => (t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
  const main = $('main'), page = main ? main.dataset.page : '';
  // two trouser crops read badly on their own; those cards lead with the whole look
  ['photo-209-1', 'photo-225-1'].forEach(k => { const p = products.find(x => x.key === k); if (p) [p.img, p.cut] = [p.cut, p.img]; });
  const PBY = Object.fromEntries(products.map(p => [p.key, p]));
  const CAT = Object.fromEntries(cats);
  const NEWS = Object.fromEntries(news.map(n => [n.id, n]));
  const link = { product: k => `product.html#${k}`, book: id => `lookbook.html#${id}`, article: id => `article.html#${id}` };
  const SW = { Oxblood: '#4b1f26', Black: '#141414', Ivory: '#efe9dc', 'Green tartan': '#2f4a3e', Burgundy: '#6e1f2c', 'Navy pinstripe': '#1d2738', Tobacco: '#5a3f2b', Brown: '#4a3426', Petrol: '#1d4250', 'Green check': '#33443a' };
  const hashId = () => decodeURIComponent(location.hash.slice(1));
  const where = b => (b.where === 'Lookbook' ? `${b.season}, lookbook` : `${b.season}, ${b.where}`);
  const top = $('.top');
  const onLayout = [], onScroll = [];

  // ------------------------------------------------------------ header and menu
  const navKey = { product: 'shop', lookbook: 'lookbooks', article: 'news' }[page] || page;
  $$(`[data-nav="${navKey}"]`).forEach(a => a.setAttribute('aria-current', 'page'));
  if (page === 'news') top.classList.add('dark');
  const darks = $$('[data-dark]');
  const headerFrame = () => {
    const max = document.documentElement.scrollHeight - innerHeight;
    top.style.setProperty('--prog', max > 0 ? (scrollY / max).toFixed(4) : 0);
    if (page !== 'news') top.classList.toggle('dark', darks.some(d => { const r = d.getBoundingClientRect(); return r.top <= 60 && r.bottom > 60; }));
  };
  const menuBtn = $('.menu-btn'), menu = $('#menu');
  function setMenu(o) { if (menu.hidden === !o) return; menu.hidden = !o; menuBtn.setAttribute('aria-expanded', String(o)); menuBtn.textContent = o ? 'Close' : 'Menu'; document.body.classList.toggle('lock', o); }
  menuBtn.addEventListener('click', () => setMenu(menu.hidden));
  menu.addEventListener('click', e => { if (e.target.closest('a')) setMenu(false); });
  addEventListener('keydown', e => { if (e.key === 'Escape' && !menu.hidden) { setMenu(false); menuBtn.focus(); } });

  // ------------------------------------------------------------ bag and saved pieces
  const store = { get(k, d) { try { return JSON.parse(localStorage.getItem(k)) || d; } catch { return d; } }, set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} } };
  let bag = store.get('keka-bag', []).filter(k => PBY[k]);
  const sizes = store.get('keka-sizes', {});
  const saved = new Set(store.get('keka-saved', []).filter(k => PBY[k]));
  const saveState = () => { store.set('keka-bag', bag); store.set('keka-saved', [...saved]); store.set('keka-sizes', sizes); };
  const bagBtn = $('.bag-btn'), bagN = $('.bag-n');
  const bagListeners = [];
  function bagChanged() { bagN.textContent = bag.length; saveState(); bagListeners.forEach(f => f()); }
  function bump() { bagBtn.classList.remove('bump'); void bagBtn.offsetWidth; bagBtn.classList.add('bump'); }
  function addToBag(k) { if (!bag.includes(k)) { bag.push(k); bump(); bagChanged(); } }
  function removeFromBag(k) { bag = bag.filter(x => x !== k); bagChanged(); }
  const toggleBag = k => (bag.includes(k) ? removeFromBag(k) : addToBag(k));

  function Dlg(el) {
    let opener = null;
    const close = () => {
      if (!el.open) return;
      const done = () => { el.close(); document.body.classList.remove('lock'); opener && opener.focus && opener.focus({ preventScroll: true }); };
      if (RM) return done();
      el.classList.add('is-closing'); setTimeout(() => { el.classList.remove('is-closing'); done(); }, 300);
    };
    el.addEventListener('cancel', e => { e.preventDefault(); close(); });
    el.addEventListener('click', e => { if (e.target.closest('[data-close]') || e.target === el) close(); });
    return { el, close, open() { opener = document.activeElement; if (!el.open) { el.showModal(); document.body.classList.add('lock'); } $('.dlg-close', el).focus({ preventScroll: true }); } };
  }
  const bagDlg = Dlg($('#bag'));
  function renderBag() {
    $('.bag-list').innerHTML = bag.map(k => { const p = PBY[k]; return `<li data-key="${k}"><a class="ph" href="${link.product(k)}" tabindex="-1" aria-hidden="true"><img src="${p.img[0]}" alt="" width="${p.img[1]}" height="${p.img[2]}"></a><div><a href="${link.product(k)}"><b>${esc(p.name)}</b></a><span>${esc(p.colour)}${sizes[k] ? `, size ${sizes[k]}` : ''}</span><br><span>${money(p.price)}</span></div><button type="button" class="rm">Remove<span class="vh"> ${esc(p.name)}</span></button></li>`; }).join('');
    $('.bag-empty').hidden = bag.length > 0;
    $('.bag-sum').hidden = bag.length === 0;
    $('.bag-total').textContent = money(bag.reduce((a, k) => a + PBY[k].price, 0));
  }
  bagBtn.addEventListener('click', () => { renderBag(); bagDlg.open(); });
  $('.bag-list').addEventListener('click', e => {
    const li = e.target.closest('li'); if (!li || !e.target.closest('.rm')) return;
    removeFromBag(li.dataset.key); renderBag(); $('.dlg-close', bagDlg.el).focus();
  });
  bagN.textContent = bag.length;

  // ------------------------------------------------------------ cards
  function pcard(p) {
    const on = bag.includes(p.key);
    return `<article class="pcard rv" data-key="${p.key}"><div class="pcard-media"><a class="pcard-ph" href="${link.product(p.key)}" tabindex="-1" aria-hidden="true">
        <img class="main" src="${p.img[0]}" alt="" width="${p.img[1]}" height="${p.img[2]}" loading="lazy" decoding="async">
        <img class="alt" src="${p.cut[0]}" alt="" width="${p.cut[1]}" height="${p.cut[2]}" loading="lazy" decoding="async"></a>
        <button type="button" class="pcard-add shop-only" aria-pressed="${on}" aria-label="${on ? 'Remove' : 'Add'} ${esc(p.name)} ${on ? 'from' : 'to'} bag">${on ? 'Added' : 'Add'}</button></div>
      <a class="pcard-info" href="${link.product(p.key)}"><h3 class="pcard-name">${esc(p.name)}</h3><p class="pcard-price shop-only">${money(p.price)}</p></a></article>`;
  }
  document.addEventListener('click', e => { const b = e.target.closest('.pcard-add'); if (b) toggleBag(b.closest('.pcard').dataset.key); });
  bagListeners.push(() => $$('.pcard').forEach(card => {
    const k = card.dataset.key, b = $('.pcard-add', card), on = bag.includes(k);
    b.setAttribute('aria-pressed', String(on)); b.textContent = on ? 'Added' : 'Add';
    b.setAttribute('aria-label', `${on ? 'Remove' : 'Add'} ${PBY[k].name} ${on ? 'from' : 'to'} bag`);
  }));
  const excerpt = s => (s.length > 200 ? s.slice(0, s.lastIndexOf(' ', 196)) + '…' : s);
  const ncard = (n, long) => `<a class="ncard rv" href="${link.article(n.id)}"><span class="ph"><img src="${n.cover}" alt="" width="800" height="1200" loading="lazy" decoding="async"></span><span class="txt"><span class="t-xs grey">${esc(n.label)}</span><h3>${esc(n.title)}</h3></span>${long ? `<p>${esc(excerpt(n.body[0]))}</p>` : ''}</a>`;

  // ------------------------------------------------------------ forms and slow fades
  $$('.notify').forEach(f => f.addEventListener('submit', e => {
    e.preventDefault(); const em = $('input', f), out = $('.status', f);
    if (!em.checkValidity()) { out.textContent = 'Enter an email address like name@example.com.'; out.dataset.state = 'error'; em.focus(); return; }
    out.textContent = 'Thank you. This prototype sends nothing; the live site will write to you.'; out.dataset.state = 'ok';
  }));
  // a photograph is unveiled only once it has arrived, so the reveal never shows an empty frame
  const show = el => { const img = el.matches('.rv-up, .card') && $('img', el); if (img && !img.complete) { const go = () => el.classList.add('in'); img.addEventListener('load', go, { once: true }); img.addEventListener('error', go, { once: true }); img.loading = 'eager'; } else el.classList.add('in'); };
  const io = 'IntersectionObserver' in window ? new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) { show(en.target); io.unobserve(en.target); } }), { rootMargin: '0px 0px -6% 0px' }) : null;
  const REVEAL = '.fade, .rv, .rv-line, .rv-up, .camp-ph, .card';
  const stagger = (root, step = .09, per = 0) => $$(':scope > *', root).forEach((el, i) => el.style.setProperty('--d', ((per ? i % per : i) * step).toFixed(2) + 's'));
  const watchFadesSoon = () => setTimeout(() => watchFades(), 0);
  const watchFades = () => { $$('[data-stagger]').forEach(g => stagger(g)); $$(REVEAL).filter(el => !el.classList.contains('in')).forEach(el => (io ? io.observe(el) : el.classList.add('in'))); };

  // a running line that follows the scroll: faster as you scroll, backwards when you scroll up
  const marq = $('.marq-in');
  if (marq) {
    const half = '<span>Be like KEKA</span><i>/</i><span>New collections</span><i>/</i><span>Runway shows</span><i>/</i>';
    marq.innerHTML = half + half;
    let anim = null, mv = 1, mraf = 0;
    onScroll.push(dy => {
      if (RM) return; anim = anim || marq.getAnimations()[0]; if (!anim) return;
      const r = marq.getBoundingClientRect(); if (r.bottom < 0 || r.top > innerHeight) return;
      mv = clamp(1 + dy * .12, -5, 7);
      if (!mraf) mraf = requestAnimationFrame(function step() { mv += (1 - mv) * .05; anim.playbackRate = mv; if (Math.abs(mv - 1) > .02) mraf = requestAnimationFrame(step); else { anim.playbackRate = 1; mraf = 0; } });
    });
  }
  // the footer is uncovered under the page and the logo gains weight as it appears
  const footMark = $('.foot-mark');
  onScroll.push(() => {
    const rev = clamp((innerHeight - main.getBoundingClientRect().bottom) / $('.foot').offsetHeight, 0, 1);
    footMark.style.fontWeight = Math.round(200 + 400 * (RM ? 1 : rev));
  });
  // a picture that follows the cursor over a list
  function peekFollow(list, peek, srcOf) {
    if (!FINE || !list || !peek) return;
    const img = $('img', peek);
    let px = 0, py = 0, tx = 0, ty = 0, raf = 0;
    const off = () => peek.classList.remove('on');
    list.addEventListener('pointermove', e => {
      const a = e.target.closest('a'); if (!a) return off();
      const src = srcOf(a); if (img.getAttribute('src') !== src) img.src = src;
      tx = e.clientX + 32; ty = e.clientY - peek.offsetHeight / 2;
      if (!peek.classList.contains('on')) { px = tx; py = ty; peek.classList.add('on'); }
      if (!raf) raf = requestAnimationFrame(function step() { const k = RM ? 1 : .16; px += (tx - px) * k; py += (ty - py) * k; peek.style.transform = `translate3d(${px.toFixed(1)}px,${py.toFixed(1)}px,0)`; raf = Math.abs(tx - px) + Math.abs(ty - py) > .5 ? requestAnimationFrame(step) : 0; });
    });
    list.addEventListener('pointerleave', off);
  }


  // ================================================================= HOME: the film, then the line-up
  function home() {
    const walk = $('#walk'), stage = $('.stage'), film = $('.film'), video = $('video', film), intro = $('.intro');
    const line = $('.line'), look = $('.look'), index = $('.index'), runway = $('.runway path'), live = $('#look-live'), hint = $('.walk-hint');
    const N = looks.length, INTRO = 1, STEP = .72, TAIL = .35;
    let wantFilm = !RM, filmKind = '';
    const fbtn = $('.film-btn');
    function pickFilm() {
      const k = innerHeight > innerWidth * 1.05 ? 'mobile' : 'desktop';
      if (k !== filmKind) { filmKind = k; video.poster = `media/lineup-${k}.jpg`; video.src = `media/lineup-${k}.mp4`; }
      syncFilm();
    }
    function syncFilm() {
      if (wantFilm) { const p = video.play(); p && p.catch(() => {}); } else video.pause();
      fbtn.setAttribute('aria-pressed', String(!wantFilm)); fbtn.textContent = wantFilm ? 'Pause' : 'Play';
    }
    fbtn.addEventListener('click', () => { wantFilm = !wantFilm; syncFilm(); });

    line.innerHTML = looks.map((l, i) => `<div class="fig" data-i="${i}"><span class="shadow"></span><img src="${l.cut[0]}" alt="" width="${l.cut[1]}" height="${l.cut[2]}" decoding="async" draggable="false"></div>`).join('');
    const figs = $$('.fig', line);
    index.innerHTML = looks.map((l, i) => `<li><button type="button" data-go="${i}" aria-label="Look ${i + 1}, ${esc(l.name)}"><img src="${l.cut[0]}" alt="" width="${Math.round(50 * l.cut[1] / l.cut[2])}" height="50" decoding="async"></button></li>`).join('');

    let G = null, secTop = 0, P = 0, pT = 0, Q = 0, qT = 0, cur = -1;
    function layout() {
      const W = stage.clientWidth, H = stage.clientHeight, mob = W < 820, hh = 60;
      if (!mob) G = { W, H, mob, a: .62, frontX: W * .47, vpX: W * .86, floorY: H * .95, horizonY: H * .52, frontH: H * .78 };
      else { const floor = H - look.offsetHeight - 6; G = { W, H, mob, a: .8, frontX: W * .42, vpX: W * .8, floorY: floor, horizonY: hh + (floor - hh) * .36, frontH: (floor - hh - 8) * .96 }; }
      figs.forEach((f, i) => { const w = G.frontH * looks[i].cut[1] / looks[i].cut[2]; f._w = w; f.style.width = w + 'px'; f.style.height = G.frontH + 'px'; });
      const ar = filmKind === 'mobile' ? 9 / 16 : 16 / 9;
      const fw = mob ? W * .17 : clamp(W * .15, 150, 250), fh = fw / ar;
      G.film = { x: G.vpX - fw / 2, y: G.horizonY - fh, w: fw, h: fh };
      const nearL = G.frontX - W * (mob ? .5 : .3), nearR = G.frontX + W * (mob ? .5 : .3);
      runway.setAttribute('d', `M${G.film.x},${G.horizonY} L${G.film.x + fw},${G.horizonY} L${nearR},${H} L${nearL},${H} Z`);
      $('.runway').setAttribute('viewBox', `0 0 ${W} ${H}`);
      walk.style.height = (H * (1 + INTRO + STEP * (N - 1) + TAIL)) + 'px';
      secTop = walk.getBoundingClientRect().top + scrollY;
      readScroll(); render(true);
    }
    function readScroll() { if (!G) return; const y = scrollY - secTop; qT = clamp(y / (INTRO * G.H), 0, 1); pT = clamp((y - INTRO * G.H) / (STEP * G.H), 0, N - 1); }
    function place(i, Qe) {
      const f = figs[i], k = i - P + (1 - Qe) * 7;
      let s, x, y, o;
      if (k >= 0) { s = 1 / (1 + G.a * k); x = G.vpX + (G.frontX - G.vpX) * s; y = G.horizonY + (G.floorY - G.horizonY) * s; o = clamp(1.1 - k * .17, 0, 1); }
      else { const e = Math.min(-k, 1.3); s = 1 + e * .55; x = G.frontX - e * G.W * (G.mob ? .7 : .36); y = G.floorY + e * G.H * .12; o = clamp(1 - e * 1.4, 0, 1); }
      o *= clamp(Qe * 1.5 - .2, 0, 1);
      f.style.transform = `translate3d(${(x - f._w / 2).toFixed(1)}px,${(y - G.frontH).toFixed(1)}px,0) scale(${s.toFixed(4)})`;
      f.style.opacity = o.toFixed(3);
      f.style.zIndex = String(200 - Math.round(k * 10));
      f.style.visibility = o < .01 ? 'hidden' : 'visible';
    }
    let lastQ = -1;
    function render(force) {
      if (!G) return;
      const Qe = ease(Q);
      if (force || Q !== lastQ) {
        lastQ = Q; const F = G.film;
        film.style.transform = `translate3d(${(F.x * Qe).toFixed(1)}px,${(F.y * Qe).toFixed(1)}px,0)`;
        film.style.width = (G.W + (F.w - G.W) * Qe).toFixed(1) + 'px';
        film.style.height = (G.H + (F.h - G.H) * Qe).toFixed(1) + 'px';
        intro.style.opacity = clamp(1 - Q * 2.6, 0, 1).toFixed(3);
        intro.style.visibility = Q > .4 ? 'hidden' : 'visible';
        film.classList.toggle('small', Q > .5);
        $('.runway').style.opacity = clamp(Q * 1.6 - .3, 0, 1).toFixed(3);
        const on = Q > .7;
        look.classList.toggle('off', !on); index.classList.toggle('off', !on); hint.classList.toggle('off', !on);
        look.inert = !on; index.inert = !on;
      }
      top.classList.toggle('over', Q < .45 && scrollY < secTop + G.H);
      for (let i = 0; i < N; i++) place(i, Qe);
      const c = clamp(Math.round(P), 0, N - 1);
      if (c !== cur) setLook(c);
    }
    function pieceRow(k) {
      const p = PBY[k], on = bag.includes(k);
      return `<li class="piece" data-key="${k}"><a class="piece-img" href="${link.product(k)}" tabindex="-1" aria-hidden="true"><img src="${p.img[0]}" alt="" width="${p.img[1]}" height="${p.img[2]}"></a>
        <div class="piece-info"><a class="piece-name" href="${link.product(k)}">${esc(p.name)}</a><span class="piece-price shop-only">${money(p.price)}</span>
        <button type="button" class="piece-add shop-only" aria-pressed="${on}">${on ? 'Added' : 'Add to bag'}<span class="vh"> ${esc(p.name)}</span></button></div></li>`;
    }
    function setLook(i) {
      cur = i; const l = looks[i];
      $('.look-no').textContent = `Look ${pad(i + 1)} / ${pad(N)}`;
      $('.look-name').textContent = l.name;
      $('.pieces').innerHTML = l.pieces.map(pieceRow).join('');
      $('.js-sum').textContent = money(l.pieces.reduce((a, k) => a + PBY[k].price, 0));
      $$('button', index).forEach((b, k) => b.setAttribute('aria-current', String(k === i)));
      $('.js-prev').disabled = i === 0; $('.js-next').disabled = i === N - 1;
      if (!look.classList.contains('off')) live.textContent = `Look ${i + 1} of ${N}, ${l.name}`;
      look.classList.remove('swap'); void look.offsetWidth; look.classList.add('swap');
    }
    bagListeners.push(() => $$('.piece', look).forEach(row => { const b = $('.piece-add', row), on = bag.includes(row.dataset.key); b.setAttribute('aria-pressed', String(on)); b.firstChild.textContent = on ? 'Added' : 'Add to bag'; }));
    look.addEventListener('click', e => {
      const row = e.target.closest('.piece');
      if (row && e.target.closest('.piece-add')) toggleBag(row.dataset.key);
      else if (e.target.closest('.add-look')) looks[cur].pieces.forEach(addToBag);
    });

    let raf = 0, last = 0;
    function kick() { if (!raf) { last = performance.now(); raf = requestAnimationFrame(tick); } }
    function tick(t) {
      const dt = Math.min(64, t - last); last = t;
      P += (pT - P) * (RM ? 1 : 1 - Math.exp(-dt * .0075)); Q += (qT - Q) * (RM ? 1 : 1 - Math.exp(-dt * .01));
      if (Math.abs(pT - P) < .0004) P = pT;
      if (Math.abs(qT - Q) < .0004) Q = qT;
      render(false);
      raf = (P !== pT || Q !== qT) ? requestAnimationFrame(tick) : 0;
    }
    const yOf = i => secTop + G.H * (INTRO + STEP * i);
    function go(i) { scrollTo({ top: yOf(clamp(i, 0, N - 1)), behavior: RM ? 'auto' : 'smooth' }); }
    let snapT = 0, dragging = false;
    function scheduleSnap() {
      clearTimeout(snapT);
      snapT = setTimeout(() => {
        if (dragging || !G) return;
        const y = scrollY - secTop;
        if (qT > .3 && qT < 1) return go(0);
        if (y < INTRO * G.H || y > G.H * (INTRO + STEP * (N - 1))) return;
        const r = Math.round(pT); if (Math.abs(pT - r) > .015) go(r);
      }, 180);
    }
    addEventListener('scroll', () => { readScroll(); kick(); scheduleSnap(); }, { passive: true });
    $('.js-prev').addEventListener('click', () => go(cur - 1));
    $('.js-next').addEventListener('click', () => go(cur + 1));
    index.addEventListener('click', e => { const a = e.target.closest('[data-go]'); if (a) go(+a.dataset.go); });
    addEventListener('keydown', e => {
      if (e.defaultPrevented || $('dialog[open]') || e.target.closest('input, textarea')) return;
      if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
      const y = scrollY - secTop; if (y < G.H * .5 || y > G.H * (INTRO + STEP * (N - 1) + TAIL)) return;
      e.preventDefault(); go(cur + (e.key === 'ArrowRight' ? 1 : -1));
    });
    let pid = null, x0 = 0, s0 = 0, moved = 0;
    stage.addEventListener('pointerdown', e => {
      if (e.button !== 0 || e.target.closest('button, a, .look, .index') || Q < .95) return;
      dragging = true; pid = e.pointerId; x0 = e.clientX; s0 = scrollY; moved = 0;
      if (e.pointerType === 'mouse') { stage.setPointerCapture(pid); stage.classList.add('dragging'); }
    });
    stage.addEventListener('pointermove', e => {
      if (!dragging || e.pointerId !== pid) return;
      const dx = e.clientX - x0; moved = Math.max(moved, Math.abs(dx));
      if (moved > 4) scrollTo(0, s0 - dx * (STEP * G.H) / (G.W * (G.mob ? .5 : .3)));
    });
    const end = e => {
      if (!dragging || e.pointerId !== pid) return;
      dragging = false; stage.classList.remove('dragging');
      if (moved < 6) { const f = document.elementFromPoint(e.clientX, e.clientY)?.closest('.fig'); if (f) return go(+f.dataset.i); }
      scheduleSnap();
    };
    stage.addEventListener('pointerup', end);
    stage.addEventListener('pointercancel', e => { if (e.pointerId === pid) { dragging = false; stage.classList.remove('dragging'); } });
    line.addEventListener('click', e => { const f = e.target.closest('.fig'); if (f && !FINE) go(+f.dataset.i); });
    addEventListener('resize', pickFilm);
    pickFilm();
    onLayout.push(layout);

    // new in: a rail you can drag, with a progress line
    const rail = $('.js-newin'), bar = $('.rail-bar span');
    rail.innerHTML = ['photo-225-0', 'photo-223-0', 'DSC02700-0', 'photo-226-0', 'photo-209-0', 'photo-210-0', 'photo-216-0', 'photo-212-0'].map(k => pcard(PBY[k])).join('');
    const railSync = () => {
      const max = rail.scrollWidth - rail.clientWidth || 1;
      bar.style.transform = `translateX(${(rail.scrollLeft / max) * (1 - rail.clientWidth / rail.scrollWidth) * 100}%) scaleX(${(rail.clientWidth / rail.scrollWidth).toFixed(4)})`;
      $('.js-rprev').disabled = rail.scrollLeft < 4; $('.js-rnext').disabled = rail.scrollLeft > max - 4;
    };
    rail.addEventListener('scroll', railSync, { passive: true });
    const step = d => rail.scrollBy({ left: d * rail.clientWidth * .75, behavior: RM ? 'auto' : 'smooth' });
    $('.js-rprev').addEventListener('click', () => step(-1));
    $('.js-rnext').addEventListener('click', () => step(1));
    let rd = null;
    rail.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse' || e.button !== 0 || e.target.closest('button')) return; rd = { x: e.clientX, s: rail.scrollLeft, moved: 0 }; });
    addEventListener('pointermove', e => { if (!rd) return; const dx = e.clientX - rd.x; rd.moved = Math.max(rd.moved, Math.abs(dx)); if (rd.moved > 4) { rail.classList.add('grabbing'); rail.scrollLeft = rd.s - dx; } });
    addEventListener('pointerup', () => { if (!rd) return; const moved = rd.moved; rd = null; rail.classList.remove('grabbing'); if (moved > 4) { const block = e => { e.preventDefault(); e.stopPropagation(); }; rail.addEventListener('click', block, { capture: true, once: true }); setTimeout(() => rail.removeEventListener('click', block, { capture: true }), 50); } });
    onLayout.push(railSync);

    // shop by category: words, and the piece follows the cursor
    const catImg = { outerwear: 'photo-225-0', tailoring: 'photo-223-0', trousers: 'photo-223-1', tops: 'DSC02700-0' };
    $('.js-cats').innerHTML = cats.map(([id, name]) => { const n = products.filter(p => p.cat === id).length, p = PBY[catImg[id]]; return `<li class="rv"><a href="shop.html#${id}" data-peek="${p.img[0]}"><span class="ct">${esc(name)}</span><span class="cr"><span class="t-xs grey">${pad(n)} pieces</span><span class="cthumb" aria-hidden="true"><img src="${p.img[0]}" alt="" width="${p.img[1]}" height="${p.img[2]}" loading="lazy"></span></span></a></li>`; }).join('');
    peekFollow($('.js-cats'), $('.js-cats').parentElement.querySelector('.peek'), a => a.dataset.peek);

    // Tudor: the two photographs drift at different speeds
    const drifts = $$('.drift');
    onScroll.push(() => { if (RM) return; drifts.forEach((el, k) => { const r = el.parentElement.getBoundingClientRect(); if (r.bottom < -200 || r.top > innerHeight + 200) return; const off = (r.top + r.height / 2 - innerHeight / 2) * (k ? -.1 : .05); el.style.transform = `translate3d(0,${off.toFixed(1)}px,0)`; }); });

    newsStack($('.js-news'), news.slice(0, 3));
    stagger($('.js-newin'), .08); stagger($('.js-cats'), .08);
    const ct = $('.camp-t .w'); ct.innerHTML = [...ct.textContent].map((c, i) => `<span class="ch" style="--i:${i}">${c}</span>`).join('');
    const curtain = $('.curtain');
    let seen = false; try { seen = sessionStorage.getItem('keka-curtain') === '1'; sessionStorage.setItem('keka-curtain', '1'); } catch {}
    if (curtain && !RM && !seen) {
      curtain.hidden = false;
      setTimeout(() => curtain.classList.add('out'), 1500);
      setTimeout(() => curtain.remove(), 2600);
    } else if (curtain) curtain.remove();
  }

  // ================================================================= SHOP
  function shop() {
    if (!SHOP_OPEN) { $('.shop-open').hidden = true; $('.closed').hidden = false; return; }
    const catF = $('.js-cat'), collF = $('.js-coll'), grid = $('.js-grid'), count = $('.fcount');
    let fCat = 'all', fColl = 'all';
    catF.innerHTML = [['all', 'All'], ...cats].map(([id, name]) => `<button type="button" data-cat="${id}">${esc(name)}</button>`).join('');
    collF.innerHTML = [['all', 'All collections'], ['trace', 'TRACE'], ['tudor', 'Tudor']].map(([id, name]) => `<button type="button" data-coll="${id}">${esc(name)}</button>`).join('');
    function draw() {
      const list = products.filter(p => (fCat === 'all' || p.cat === fCat) && (fColl === 'all' || p.book === fColl));
      const html = list.map(pcard);
      if (list.length > 8) html.splice(8, 0, `<div class="interlude"><div class="row"><a href="lookbook.html#trace" style="--ar:.6667"><img src="media/photos/photo-226.jpg" alt="TRACE on the runway" width="800" height="1200" loading="lazy"></a><a href="lookbook.html#trace" style="--ar:.6667"><img src="media/photos/photo-216.jpg" alt="TRACE on the runway" width="800" height="1200" loading="lazy"></a><a href="lookbook.html#tudor" style="--ar:.6667"><img src="media/photos/DSC02700.jpg" alt="Tudor on the runway" width="800" height="1200" loading="lazy"></a></div><div class="cap"><p class="t-xs grey">Every piece here walked the runway first</p><a class="link" href="lookbooks.html">The collections</a></div></div>`);
      grid.innerHTML = html.join('') || '<p class="cap grey">Nothing here yet.</p>';
      count.textContent = `${list.length} ${list.length === 1 ? 'piece' : 'pieces'}`;
      $$('.pcard', grid).forEach((c, i) => c.style.setProperty('--d', ((i % 4) * .08).toFixed(2) + 's')); watchFades();
      $$('[data-cat]', catF).forEach(b => b.setAttribute('aria-pressed', String(b.dataset.cat === fCat)));
      $$('[data-coll]', collF).forEach(b => b.setAttribute('aria-pressed', String(b.dataset.coll === fColl)));
    }
    function fromHash() { const h = hashId(); if (CAT[h]) { fCat = h; fColl = 'all'; } else if (h === 'trace' || h === 'tudor') { fColl = h; fCat = 'all'; } else { fCat = 'all'; fColl = 'all'; } draw(); }
    catF.addEventListener('click', e => { const b = e.target.closest('[data-cat]'); if (!b) return; fCat = b.dataset.cat; history.replaceState(null, '', fCat === 'all' ? location.pathname : '#' + fCat); draw(); });
    collF.addEventListener('click', e => { const b = e.target.closest('[data-coll]'); if (!b) return; fColl = b.dataset.coll; draw(); });
    addEventListener('hashchange', fromHash);
    fromHash();
  }

  // ================================================================= PRODUCT
  function product() {
    let size = null;
    const cur = () => PBY[hashId()] || products[0];
    function draw() {
      const p = cur();
      document.title = `${p.name}, KEKA`;
      size = sizes[p.key] || null;
      $('.js-gal').innerHTML = `<figure class="pack"><img src="${p.img[0]}" alt="${esc(p.name)}" width="${p.img[1]}" height="${p.img[2]}"></figure>
        <figure class="pack"><img src="${p.cut[0]}" alt="${esc(p.name)}, worn in the look ${esc(p.lookName)}" width="${p.cut[1]}" height="${p.cut[2]}"></figure>
        <figure class="shot" style="--ar:.6667"><img src="${p.photo}" alt="${esc(p.name)} on the runway, ${esc(p.coll)}" width="800" height="1200" loading="lazy"></figure>`;
      const c = $('.crumbs .js-cat'); c.textContent = CAT[p.cat]; c.href = `shop.html#${p.cat}`;
      $('.js-name').textContent = p.name;
      $('.js-price').textContent = money(p.price);
      $('.js-colour').textContent = p.colour; $('.js-sw').style.setProperty('--sw', SW[p.colour] || '#999');
      $('.js-sizes').innerHTML = ['XS', 'S', 'M', 'L', 'XL'].map(s => `<button type="button" class="size" aria-pressed="${s === size}">${s}</button>`).join('');
      $('.js-desc').textContent = p.desc;
      $('.js-lookp').innerHTML = `Shown in the look “${esc(p.lookName)}”, ${esc(p.coll)}, ${esc(p.season)}. <a href="${link.book(p.book)}">View the collection</a>`;
      const m = PBY[looks.find(l => l.id === p.look).pieces.find(k => k !== p.key)];
      const mate = $('.js-mate'); mate.href = link.product(m.key);
      mate.innerHTML = `<span class="ph"><img src="${m.img[0]}" alt="" width="${m.img[1]}" height="${m.img[2]}"></span><span><span class="t-xs grey">Complete the look</span><b>${esc(m.name)}</b><span>${money(m.price)}</span></span>`;
      watchFadesSoon(); $('.js-more').innerHTML = products.filter(x => x.book === p.book && x.key !== p.key && x.key !== m.key).slice(0, 4).map(pcard).join('');
      $('.add-msg').textContent = '';
      sync(); scrollTo(0, 0);
    }
    function sync() {
      const p = cur();
      $('.js-add').textContent = bag.includes(p.key) ? 'In your bag, remove' : 'Add to bag';
      const s = $('.js-save'); s.setAttribute('aria-pressed', String(saved.has(p.key))); s.textContent = saved.has(p.key) ? 'Saved' : 'Save';
    }
    $('.js-sizes').addEventListener('click', e => {
      const b = e.target.closest('.size'); if (!b) return; size = b.textContent;
      $$('.size').forEach(x => x.setAttribute('aria-pressed', String(x === b))); $('.add-msg').textContent = '';
    });
    $('.js-add').addEventListener('click', () => {
      const p = cur();
      if (bag.includes(p.key)) { removeFromBag(p.key); sync(); return; }
      if (!size) { $('.add-msg').textContent = 'Choose a size.'; $('.js-sizes button').focus(); return; }
      sizes[p.key] = size; addToBag(p.key); $('.add-msg').textContent = `Added to your bag, size ${size}.`; sync();
    });
    $('.js-save').addEventListener('click', () => { const p = cur(); saved.has(p.key) ? saved.delete(p.key) : saved.add(p.key); saveState(); sync(); });
    bagListeners.push(sync);
    addEventListener('hashchange', draw);
    draw();
  }

  // ================================================================= COLLECTIONS: the flight, then every collection as a row
  function lookbooks() {
    const arch = $('.arch'), stageEl = $('.arch-stage'), world = $('.arch-world');
    const SP = 2100, PERSP = 900, RATE = 2.4, BOOK0 = 700, FAR = 4300;
    const PAT = [[-.3, -.07], [.3, .09], [-.18, .26]];
    const items = [];
    books.forEach((b, i) => {
      const D = BOOK0 + i * SP, flip = i % 2 ? -1 : 1;
      items.push({ kind: 't', i, D, x: 0, y: 0 });
      b.photos.slice(0, 3).forEach((ph, k) => items.push({ kind: 'p', i, D: D + 620 + k * 470, x: PAT[k][0] * flip, y: PAT[k][1], ph }));
    });
    const DEPTH = BOOK0 + books.length * SP + 300;
    world.setAttribute('aria-hidden', 'true');
    world.innerHTML = items.map(it => it.kind === 't'
      ? `<div class="a-item"><p class="a-title">${esc(books[it.i].title)}<small>${esc(books[it.i].season)}</small></p></div>`
      : `<div class="a-item"><a class="a-ph" tabindex="-1" href="${link.book(books[it.i].id)}" style="--ar:${(it.ph[1] / it.ph[2]).toFixed(4)}"><img data-src="${it.ph[0]}" alt="" width="${it.ph[1]}" height="${it.ph[2]}" decoding="async"></a></div>`).join('');
    const els = $$('.a-item', world);
    $('.arch-list').innerHTML = books.map(b => `<li><a href="${link.book(b.id)}">${esc(b.title)}</a></li>`).join('');
    let AG = null, topY = 0, cam = 0, camT = 0, raf = 0, last = 0, cur = -1, loaded = false;
    function layout() {
      const W = stageEl.clientWidth, H = stageEl.clientHeight, mob = W < 820;
      AG = { W, H, mob };
      arch.style.height = (H + DEPTH / RATE) + 'px';
      topY = arch.getBoundingClientRect().top + scrollY;
      els.forEach((el, n) => {
        const it = items[n];
        if (it.kind === 'p') { const land = it.ph[1] > it.ph[2]; el.firstChild.style.setProperty('--w', Math.min(W * (mob ? (land ? .72 : .46) : (land ? .3 : .19)), land ? 560 : 340).toFixed(0) + 'px'); }
        else { const t = el.firstChild; t.style.fontWeight = 500; t.style.fontSize = '100px'; const w = t.getBoundingClientRect().width || 1; t.style.fontSize = Math.min(100 * W * .86 / w, W * (mob ? .16 : .11)).toFixed(1) + 'px'; }
      });
      read(); cam = camT; draw();
    }
    const read = () => { if (AG) camT = clamp((scrollY - topY) * RATE, 0, DEPTH); };
    function draw() {
      const { W, H, mob } = AG;
      els.forEach((el, n) => {
        const it = items[n], rel = it.D - cam;
        if (rel > FAR || rel < -PERSP * .5) { if (el._v) { el.style.visibility = 'hidden'; el._v = false; } return; }
        let o = clamp((FAR - rel) / 1800, 0, 1) * clamp((rel + PERSP * .5) / (PERSP * .38), 0, 1);
        if (it.kind === 't') { const k = clamp(1 - rel / 4000, 0, 1); el.firstChild.style.fontWeight = Math.round(200 + 300 * k); o *= clamp((rel + 200) / 600, 0, 1); }
        el.style.transform = `translate3d(${(it.x * W * (mob ? .82 : 1)).toFixed(1)}px,${(it.y * H).toFixed(1)}px,${(-rel).toFixed(1)}px)`;
        el.style.opacity = o.toFixed(3);
        if (!el._v) { el.style.visibility = 'visible'; el._v = true; }
      });
      let c = 0; for (let i = 0; i < books.length; i++) if (cam >= BOOK0 + i * SP - 1100) c = i;
      if (c !== cur) setBook(c);
      $('.arch-bar span').style.transform = `scaleX(${clamp(cam / (DEPTH - 300), 0, 1).toFixed(4)})`;
    }
    function setBook(i) {
      cur = i; const b = books[i];
      $('.arch-n').textContent = pad(i + 1);
      $('.js-at').textContent = b.title; $('.js-atw').textContent = where(b);
      $('.js-open').href = link.book(b.id);
      $$('.arch-list a').forEach((x, k) => x.setAttribute('aria-current', String(k === i)));
    }
    function tick(t) { const dt = Math.min(64, t - last); last = t; cam += (camT - cam) * (RM ? 1 : 1 - Math.exp(-dt * .007)); if (Math.abs(camT - cam) < .5) cam = camT; draw(); raf = cam !== camT ? requestAnimationFrame(tick) : 0; }
    onScroll.push(() => {
      read(); if (!raf) { last = performance.now(); raf = requestAnimationFrame(tick); }
      if (!loaded && arch.getBoundingClientRect().top < innerHeight * 2.5) { loaded = true; $$('img[data-src]', world).forEach(img => { img.src = img.dataset.src; img.removeAttribute('data-src'); }); }
    });
    onLayout.push(layout);
    $('.js-colls').innerHTML = books.map(b => `<section class="coll" aria-labelledby="c-${b.id}">
        <a class="row" data-stagger href="${link.book(b.id)}" tabindex="-1" aria-hidden="true">${b.photos.slice(0, 3).map(([src, w, h]) => `<span class="rv-up" style="--ar:${(w / h).toFixed(4)}"><img src="${src}" alt="" width="${w}" height="${h}" loading="lazy" decoding="async"></span>`).join('')}</a>
        <div class="coll-cap"><p><a class="t-m" id="c-${b.id}" href="${link.book(b.id)}">${esc(b.title)}</a><span class="t-xs grey">${esc(where(b))}</span></p><a class="link" href="${link.book(b.id)}">View the collection</a></div></section>`).join('');
  }

  // ================================================================= ONE COLLECTION
  function lookbook() {
    const viewer = Dlg($('#viewer')), vimg = $('.js-vimg');
    let b = books[0], at = 0;
    function show(k) { at = (k + b.photos.length) % b.photos.length; const [src, w, h] = b.photos[at]; vimg.src = src; vimg.width = w; vimg.height = h; vimg.alt = `${b.title}, look ${at + 1}`; $('.js-vat').textContent = `${pad(at + 1)} / ${pad(b.photos.length)}`; }
    function draw() {
      const i = Math.max(0, books.findIndex(x => x.id === hashId())); b = books[i];
      document.title = `${b.title}, KEKA`;
      $('.js-no').textContent = `Collection ${pad(i + 1)} / ${pad(books.length)}`;
      $('.js-title').textContent = b.title;
      $('.js-meta').textContent = where(b);
      $('.js-text').textContent = b.text;
      const sh = $('.js-shop'); sh.hidden = !(b.id === 'trace' || b.id === 'tudor'); sh.href = `shop.html#${b.id}`;
      $('.js-looks').innerHTML = b.photos.map(([src, w, h], k) => `<figure class="rv" style="--d:${((k % 3) * .09).toFixed(2)}s" data-k="${k}"><button type="button" class="ph" style="--ar:${(w / h).toFixed(4)}" aria-label="Open look ${k + 1}"><img src="${src}" alt="${esc(b.title)}, look ${k + 1}" width="${w}" height="${h}" loading="lazy" decoding="async"></button><figcaption class="t-xs grey">Look ${pad(k + 1)}</figcaption></figure>`).join('');
      const nb = books[(i + 1) % books.length]; $('.js-next').href = link.book(nb.id); $('.js-next-t').textContent = nb.title;
      watchFades(); scrollTo(0, 0);
    }
    $('.js-looks').addEventListener('click', e => { const f = e.target.closest('figure'); if (!f) return; show(+f.dataset.k); viewer.open(); });
    $('.js-vprev').addEventListener('click', () => show(at - 1));
    $('.js-vnext').addEventListener('click', () => show(at + 1));
    viewer.el.addEventListener('keydown', e => { if (e.key === 'ArrowLeft') show(at - 1); if (e.key === 'ArrowRight') show(at + 1); });
    addEventListener('hashchange', draw);
    draw();
  }

  // ================================================================= ABOUT: the statement inks itself in; leave only what matters
  function about() {
    const TEXT = 'KEKA treats clothing as a *visual language.* Precise construction and contemporary tailoring meet softer silhouettes, *masculine* meets *feminine,* history meets the present. Every piece begins as a sketch by Kostiantyn Lieontiev, designer of KEKA and founder of London Fashion Day, and is made with Atelier Novikova in Ukraine, in wool, linen, cotton, knitwear and organza. _Who wears it, of whatever gender or age, is not the question. How it holds the body is._';
    let bold = false, ital = false;
    $('.mani-text').innerHTML = TEXT.split(' ').map(tok => {
      if (tok[0] === '*') { bold = true; tok = tok.slice(1); }
      if (tok[0] === '_') { ital = true; tok = tok.slice(1); }
      let endB = false, endI = false;
      if (tok.endsWith('*')) { endB = true; tok = tok.slice(0, -1); }
      if (tok.endsWith('_')) { endI = true; tok = tok.slice(0, -1); }
      let h = `<span class="w">${esc(tok)}</span>`;
      if (bold) h = `<b>${h}</b>`; if (ital) h = `<i>${h}</i>`;
      if (endB) bold = false; if (endI) ital = false;
      return h;
    }).join(' ');
    const words = $$('.mani-text .w');
    onScroll.push(() => { const l = innerHeight * .68; for (const w of words) w.classList.toggle('on', RM || w.getBoundingClientRect().top < l); });

    const zoom = $('.zoom'), fig = $('.z-fig'), zw = $$('.z-word'), quote = $('.z-quote');
    let figH = 0;
    onLayout.push(() => { figH = innerWidth < 820 ? innerHeight * .5 : Math.min(innerHeight * .76, innerWidth * .9 / .6667); fig.style.height = figH + 'px'; });
    onScroll.push(() => {
      const r = zoom.getBoundingClientRect(), H = innerHeight; if (r.bottom < 0 || r.top > H) return;
      const W = zoom.clientWidth, g = clamp(W * .024, 16, 36), cy = H * .5;
      const t = RM ? 1 : clamp(-r.top / (zoom.offsetHeight - H), 0, 1), e = ease(clamp(t / .8, 0, 1));
      const s = .3 + .7 * e; fig.style.transform = `translate(-50%,-50%) scale(${s.toFixed(4)})`;
      const sz = zw.map(w => [w.offsetWidth, w.offsetHeight]), bh = sz[0][1], gap = 22;
      const h0 = figH * .3, figW = figH * .6667;
      const besides = (W - figW) / 2 - g > Math.max(...sz.map(x => x[0])) + 12;
      zw.forEach((w, k) => {
        const lineW = k < 2 ? sz[0][0] + gap + sz[1][0] : sz[2][0] + gap + sz[3][0];
        const right = k % 2 === 1, low = k > 1;
        const x0 = (W - lineW) / 2 + (right ? sz[k - 1][0] + gap : 0);
        const y0 = low ? cy + h0 / 2 + 20 : cy - h0 / 2 - bh - 20;
        const x1 = right ? W - g - sz[k][0] : g;
        const y1 = besides ? (low ? H - bh - 64 : 60 + 44) : (low ? cy + figH / 2 + 14 : Math.max(60 + 10, cy - figH / 2 - bh - 14));
        w.style.transform = `translate3d(${(x0 + (x1 - x0) * e).toFixed(1)}px,${(y0 + (y1 - y0) * e).toFixed(1)}px,0)`;
      });
      quote.style.opacity = clamp((t - .82) / .12, 0, 1).toFixed(3);
    });
  }

  // ================================================================= NEWS: every story is a full-screen card laid over the last
  const MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  const dateHtml = d => { const [y, m, dd] = d.split('-'); return `${dd ? `${dd}.${m}` : MON[+m - 1]}<br>${y}`; };
  function newsStack(root, list) {
    root.innerHTML = list.map((n, i) => `<li class="card"><article class="card-in" aria-labelledby="nt-${n.id}">
        <div class="card-text"><p class="t-xs card-no">${pad(i + 1)} / ${pad(list.length)}</p>
          <p class="card-date"><time datetime="${n.date}">${dateHtml(n.date)}</time></p>
          <h2 class="card-t" id="nt-${n.id}"><a href="${link.article(n.id)}">${esc(n.title)}</a></h2>
          <p class="card-x">${esc(excerpt(n.body[0]))}</p>
          <a class="btn" href="${link.article(n.id)}" tabindex="-1" aria-hidden="true">Read the story</a></div>
        <figure class="card-ph"><img src="${n.cover}" alt="" width="800" height="1200" loading="lazy" decoding="async"></figure></article></li>`).join('');
    const cards = $$('.card-in', root);
    onScroll.push(() => cards.forEach((c, k) => {
      const next = cards[k + 1]; if (!next) return;
      const p = clamp(1 - next.getBoundingClientRect().top / innerHeight, 0, 1);
      c.style.transform = p > 0 ? `scale(${(1 - .06 * p).toFixed(4)})` : ''; c.style.setProperty('--dim', (.65 * p).toFixed(3));
    }));
  }
  function newsPage() { newsStack($('.stack'), news); }
  function article() {
    function draw() {
      const n = NEWS[hashId()] || news[0];
      document.title = `${n.title}, KEKA`;
      const d = $('.js-date'); d.textContent = n.label; d.setAttribute('datetime', n.date);
      $('.js-title').textContent = n.title;
      const c = $('.js-cover'); c.src = n.cover; c.alt = n.title;
      $('.js-cap').textContent = n.label;
      $('.js-text').innerHTML = n.body.map(p => `<p>${esc(p)}</p>`).join('') + `<p class="art-src t-xs"><a href="${n.url}" target="_blank" rel="noopener">Read on keka.design</a></p>`;
      $('.js-more').innerHTML = news.filter(x => x.id !== n.id).map(x => ncard(x)).join(''); watchFadesSoon();
      scrollTo(0, 0);
    }
    addEventListener('hashchange', draw);
    draw();
  }

  // ------------------------------------------------------------ start
  ({ home, shop, product, lookbooks, lookbook, about, news: newsPage, article })[page]?.();
  watchFades();
  let lastY = scrollY, sraf = 0;
  addEventListener('scroll', () => { const dy = scrollY - lastY; lastY = scrollY; if (!sraf) sraf = requestAnimationFrame(() => { sraf = 0; onScroll.forEach(f => f(dy)); }); }, { passive: true });
  onScroll.push(headerFrame);
  const relayout = () => { onLayout.forEach(f => f()); onScroll.forEach(f => f(0)); };
  let rt = 0;
  addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(relayout, 80); });
  relayout();
  addEventListener('load', relayout);
  document.fonts && document.fonts.load('500 100px Montserrat').then(relayout, () => {});
})();

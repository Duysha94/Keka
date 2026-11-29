/* KEKA, brand site: one script for every page. Each page names itself on <main data-page>. */
(() => {
  // Set to false to hide the shop everywhere (nav, bag, prices, add buttons) until it is ready.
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
  const PBY = Object.fromEntries(products.map(p => [p.key, p]));
  const CAT = Object.fromEntries(cats);
  const BOOK = Object.fromEntries(books.map(b => [b.id, b]));
  const NEWS = Object.fromEntries(news.map(n => [n.id, n]));
  const link = { product: k => `product.html#${k}`, book: id => `lookbook.html#${id}`, article: id => `article.html#${id}` };
  const SW = { Oxblood: '#4b1f26', Black: '#141414', Ivory: '#efe9dc', 'Green tartan': '#2f4a3e', Burgundy: '#6e1f2c', 'Navy pinstripe': '#1d2738', Tobacco: '#5a3f2b', Brown: '#4a3426', Petrol: '#1d4250', 'Green check': '#33443a' };
  const HEART = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>';
  const PLUS = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';
  const hashId = () => decodeURIComponent(location.hash.slice(1));

  function fit(el, width, wght) {
    const prev = el.style.fontWeight;
    if (wght) el.style.fontWeight = wght;
    el.style.fontSize = '100px';
    const w = el.getBoundingClientRect().width || 1;
    el.style.fontSize = (100 * width / w).toFixed(2) + 'px';
    if (wght) el.style.fontWeight = prev;
  }
  const onScroll = [], onLayout = [];

  // ------------------------------------------------------------ header and menu
  const navKey = { product: 'shop', lookbook: 'lookbooks', article: 'news' }[page] || page;
  $$(`[data-nav="${navKey}"]`).forEach(a => a.setAttribute('aria-current', 'page'));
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
  function fly(img) {
    if (RM || !img || !img.getBoundingClientRect().width) return bump();
    const a = img.getBoundingClientRect(), b = bagN.getBoundingClientRect();
    const c = img.cloneNode(); c.className = 'fly'; c.alt = ''; c.removeAttribute('loading');
    Object.assign(c.style, { left: a.left + 'px', top: a.top + 'px', width: a.width + 'px', height: a.height + 'px' });
    document.body.append(c);
    const dx = b.left + b.width / 2 - (a.left + a.width / 2), dy = b.top + b.height / 2 - (a.top + a.height / 2);
    c.animate([{ transform: 'translate(0,0) scale(1)', opacity: 1 }, { transform: `translate(${dx * .5}px,${dy * .5 - 60}px) scale(.6)`, opacity: 1, offset: .45 }, { transform: `translate(${dx}px,${dy}px) scale(.1)`, opacity: .3 }],
      { duration: 720, easing: 'cubic-bezier(.45,0,.2,1)' }).finished.then(() => { c.remove(); bump(); });
  }
  function addToBag(k, img) { if (!bag.includes(k)) { bag.push(k); fly(img); bagChanged(); } }
  function removeFromBag(k) { bag = bag.filter(x => x !== k); bagChanged(); }
  function toggleBag(k, img) { bag.includes(k) ? removeFromBag(k) : addToBag(k, img); }

  function Dlg(el) {
    let opener = null;
    const close = () => {
      if (!el.open) return;
      const done = () => { el.close(); document.body.classList.remove('lock'); opener && opener.focus && opener.focus({ preventScroll: true }); };
      if (RM) return done();
      el.classList.add('is-closing'); setTimeout(() => { el.classList.remove('is-closing'); done(); }, 240);
    };
    el.addEventListener('cancel', e => { e.preventDefault(); close(); });
    el.addEventListener('click', e => { if (e.target.closest('[data-close]') || e.target === el) close(); });
    return { el, body: $('.dlg-body', el), close, open(html) { opener = document.activeElement; if (html != null) this.body.innerHTML = html; if (!el.open) { el.showModal(); document.body.classList.add('lock'); } this.body.scrollTop = 0; $('.dlg-close', el).focus({ preventScroll: true }); } };
  }
  const bagDlg = Dlg($('#bag'));
  function renderBag() {
    $('.bag-list').innerHTML = bag.map(k => { const p = PBY[k]; return `<li data-key="${k}"><a class="ph" href="${link.product(k)}"><img src="${p.img[0]}" alt="" width="${p.img[1]}" height="${p.img[2]}"></a><div><a href="${link.product(k)}"><b>${esc(p.name)}</b></a><span>${esc(p.coll)}${sizes[k] ? `, size ${sizes[k]}` : ''}, ${money(p.price)}</span></div><button type="button" class="rm">Remove<span class="vh"> ${esc(p.name)}</span></button></li>`; }).join('');
    $('.bag-empty').hidden = bag.length > 0;
    $('.bag-sum').hidden = bag.length === 0;
    $('.bag-total').textContent = money(bag.reduce((a, k) => a + PBY[k].price, 0));
  }
  bagBtn.addEventListener('click', () => { renderBag(); bagDlg.open(null); });
  $('.bag-list').addEventListener('click', e => {
    const li = e.target.closest('li'); if (!li || !e.target.closest('.rm')) return;
    removeFromBag(li.dataset.key); renderBag(); $('.dlg-close', bagDlg.el).focus();
  });
  bagN.textContent = bag.length;

  // ------------------------------------------------------------ product cards
  function pcard(p) {
    const inBag = bag.includes(p.key);
    return `<article class="pcard" data-key="${p.key}"><a href="${link.product(p.key)}">
      <div class="pcard-ph"><span class="pcard-tag lbl">${esc(p.coll)}</span>
        <img class="main" src="${p.img[0]}" alt="${esc(p.name)}" width="${p.img[1]}" height="${p.img[2]}" loading="lazy" decoding="async">
        <img class="alt" src="${p.cut[0]}" alt="" width="${p.cut[1]}" height="${p.cut[2]}" loading="lazy" decoding="async"></div>
      <div class="pcard-info"><h3 class="pcard-name">${esc(p.name)}</h3><p class="pcard-price">${money(p.price)}<small>${esc(p.colour)}</small></p></div></a>
      <div class="pcard-addwrap shop-only"><button type="button" class="pcard-add" aria-pressed="${inBag}" aria-label="${inBag ? 'Remove' : 'Add'} ${esc(p.name)} ${inBag ? 'from' : 'to'} bag">${PLUS}</button></div></article>`;
  }
  document.addEventListener('click', e => {
    const b = e.target.closest('.pcard-add'); if (!b) return;
    const card = b.closest('.pcard'); toggleBag(card.dataset.key, $('img.main', card));
  });
  bagListeners.push(() => $$('.pcard').forEach(card => {
    const k = card.dataset.key, b = $('.pcard-add', card), on = bag.includes(k);
    b.setAttribute('aria-pressed', String(on)); b.setAttribute('aria-label', `${on ? 'Remove' : 'Add'} ${PBY[k].name} ${on ? 'from' : 'to'} bag`);
  }));
  const jcard = n => `<a class="jcard" href="${link.article(n.id)}"><span class="ph"><img src="${n.cover}" alt="" width="800" height="1200" loading="lazy" decoding="async"></span><span><time datetime="${n.date}">${esc(n.label)}</time><h3>${esc(n.title)}</h3></span></a>`;

  // ------------------------------------------------------------ shared: forms, reveals, marquee, footer
  $$('.notify').forEach(f => f.addEventListener('submit', e => {
    e.preventDefault(); const em = $('input', f), out = $('.status', f);
    if (!em.checkValidity()) { out.textContent = 'Enter an email address like name@example.com.'; out.dataset.state = 'error'; em.focus(); return; }
    out.textContent = 'Thank you. This prototype sends nothing; the live site will write to you.'; out.dataset.state = 'ok';
  }));
  const io = 'IntersectionObserver' in window ? new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } }), { rootMargin: '0px 0px -8% 0px' }) : null;
  const watchReveals = () => $$('.reveal:not(.in)').forEach(el => (io ? io.observe(el) : el.classList.add('in')));

  const marq = $('.marq-in');
  if (marq) {
    const half = '<span>Be like KEKA</span><i>new pieces</i><span>Be like KEKA</span><i>new shows</i>';
    marq.innerHTML = half + half;
    let anim = null, mv = 1, mraf = 0;
    onScroll.push(dy => {
      if (RM) return; anim = anim || marq.getAnimations()[0]; if (!anim) return;
      const r = marq.getBoundingClientRect(); if (r.bottom < 0 || r.top > innerHeight) return;
      mv = clamp(1 + dy * .14, -6, 8);
      if (!mraf) mraf = requestAnimationFrame(function step() { mv += (1 - mv) * .05; anim.playbackRate = mv; if (Math.abs(mv - 1) > .02) mraf = requestAnimationFrame(step); else { anim.playbackRate = 1; mraf = 0; } });
    });
  }
  const foot = $('.foot'), footMark = $('.foot-mark span');
  onLayout.push(() => fit(footMark, foot.clientWidth - 2 * parseFloat(getComputedStyle(foot).paddingLeft), 900));
  onScroll.push(() => {
    const rev = clamp((innerHeight - main.getBoundingClientRect().bottom) / foot.offsetHeight, 0, 1);
    footMark.style.fontWeight = Math.round(100 + 800 * (RM ? 1 : rev));
  });

  // ================================================================= HOME
  function home() {
    const walk = $('#walk'), stage = $('.stage'), film = $('.film'), video = $('video', film), intro = $('.intro');
    const line = $('.line'), look = $('.look'), index = $('.index'), runway = $('.runway path'), live = $('#look-live');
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
      fbtn.setAttribute('aria-pressed', String(!wantFilm));
      $('.vh', fbtn).textContent = wantFilm ? 'Pause film' : 'Play film';
    }
    fbtn.addEventListener('click', () => { wantFilm = !wantFilm; syncFilm(); });

    line.innerHTML = looks.map((l, i) => `<div class="fig" data-i="${i}"><span class="shadow"></span><img src="${l.cut[0]}" alt="" width="${l.cut[1]}" height="${l.cut[2]}" decoding="async" draggable="false"></div>`).join('');
    const figs = $$('.fig', line);
    index.innerHTML = looks.map((l, i) => `<li><button type="button" data-go="${i}" aria-label="Look ${i + 1}, ${esc(l.name)}"><img src="${l.cut[0]}" alt="" width="${Math.round(52 * l.cut[1] / l.cut[2])}" height="52" decoding="async"></button></li>`).join('');
    $('.digits').innerHTML = [0, 1].map(() => `<span class="d"><span class="reel">${'0123456789'.split('').map(c => `<span>${c}</span>`).join('')}</span></span>`).join('');
    $('.of').textContent = '/ ' + pad(N);

    let G = null, secTop = 0, P = 0, pT = 0, Q = 0, qT = 0, cur = -1;
    function layout() {
      const W = stage.clientWidth, H = stage.clientHeight, mob = W < 820;
      if (!mob) G = { W, H, mob, a: .62, frontX: W * .45, vpX: W * .855, floorY: H * .955, horizonY: H * .5, frontH: H * .8 };
      else { const top = 64, floor = H - look.offsetHeight - 6; G = { W, H, mob, a: .8, frontX: W * .42, vpX: W * .8, floorY: floor, horizonY: top + (floor - top) * .36, frontH: (floor - top) * .96 }; }
      figs.forEach((f, i) => { const w = G.frontH * looks[i].cut[1] / looks[i].cut[2]; f._w = w; f.style.width = w + 'px'; f.style.height = G.frontH + 'px'; });
      const ar = filmKind === 'mobile' ? 9 / 16 : 16 / 9;
      const fw = mob ? W * .17 : clamp(W * .15, 150, 250), fh = fw / ar;
      G.film = { x: G.vpX - fw / 2, y: G.horizonY - fh, w: fw, h: fh };
      const nearL = G.frontX - W * (mob ? .5 : .3), nearR = G.frontX + W * (mob ? .5 : .3);
      runway.setAttribute('d', `M${G.film.x},${G.horizonY} L${G.film.x + fw},${G.horizonY} L${nearR},${H} L${nearL},${H} Z`);
      $('.runway').setAttribute('viewBox', `0 0 ${W} ${H}`);
      walk.style.height = (H * (1 + INTRO + STEP * (N - 1) + TAIL)) + 'px';
      secTop = walk.getBoundingClientRect().top + scrollY;
      fit($('.intro h1 span'), W - 2 * parseFloat(getComputedStyle(intro).paddingLeft));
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
        intro.style.transform = `translateY(${(-Q * 60).toFixed(1)}px)`;
        intro.style.visibility = Q > .4 ? 'hidden' : 'visible';
        $('.runway').style.opacity = clamp(Q * 1.6 - .3, 0, 1).toFixed(3);
        const on = Q > .7;
        look.classList.toggle('off', !on); index.classList.toggle('off', !on);
        look.inert = !on; index.inert = !on;
        document.body.classList.toggle('at-film', Q < .5 && scrollY < secTop + G.H);
      }
      for (let i = 0; i < N; i++) place(i, Qe);
      const c = clamp(Math.round(P), 0, N - 1);
      if (c !== cur) setLook(c);
    }
    function pieceCard(k) {
      const p = PBY[k], inBag = bag.includes(k), isSaved = saved.has(k);
      return `<li class="piece" data-key="${k}"><a class="piece-img" href="${link.product(k)}"><img src="${p.img[0]}" alt="${esc(p.name)}" width="${p.img[1]}" height="${p.img[2]}"></a>
        <div class="piece-info"><div><p class="piece-name"><a href="${link.product(k)}">${esc(p.name)}</a></p><p class="piece-price shop-only">${money(p.price)}<small>sample</small></p></div>
        <div class="acts"><button type="button" class="heart" aria-pressed="${isSaved}" aria-label="Save ${esc(p.name)}">${HEART}</button><button type="button" class="plus shop-only" aria-pressed="${inBag}" aria-label="${inBag ? 'Remove' : 'Add'} ${esc(p.name)} ${inBag ? 'from' : 'to'} bag">${PLUS}</button></div></div></li>`;
    }
    function setLook(i) {
      cur = i; const l = looks[i];
      $$('.reel', look).forEach((r, k) => { r.style.transform = `translateY(${-pad(i + 1)[k] * 10}%)`; });
      $('.js-count').textContent = `Look ${i + 1} of ${N}`;
      $('.look-coll').textContent = `${l.coll}, ${l.season}`;
      $('.look-name').textContent = l.name;
      $('.pieces').innerHTML = l.pieces.map(pieceCard).join('');
      $('.js-sum').textContent = money(l.pieces.reduce((a, k) => a + PBY[k].price, 0));
      $$('button', index).forEach((b, k) => b.setAttribute('aria-current', String(k === i)));
      $('.js-prev').disabled = i === 0; $('.js-next').disabled = i === N - 1;
      if (!look.classList.contains('off')) live.textContent = `Look ${i + 1} of ${N}, ${l.name}`;
      look.classList.remove('swap'); void look.offsetWidth; look.classList.add('swap');
    }
    function refreshPieces() { $$('.piece', look).forEach(card => { const k = card.dataset.key, b = $('.plus', card), on = bag.includes(k); b.setAttribute('aria-pressed', String(on)); b.setAttribute('aria-label', `${on ? 'Remove' : 'Add'} ${PBY[k].name} ${on ? 'from' : 'to'} bag`); }); }
    bagListeners.push(refreshPieces);
    look.addEventListener('click', e => {
      const card = e.target.closest('.piece');
      if (card && e.target.closest('.plus')) toggleBag(card.dataset.key, $('img', card));
      else if (card && e.target.closest('.heart')) { const k = card.dataset.key; saved.has(k) ? saved.delete(k) : saved.add(k); e.target.closest('.heart').setAttribute('aria-pressed', String(saved.has(k))); saveState(); }
      else if (e.target.closest('.add-look')) looks[cur].pieces.forEach((k, n) => setTimeout(() => addToBag(k, $$('.piece img', look)[n]), n * 120));
    });

    let raf = 0, last = 0;
    const ring = $('.ring');
    let rx = 0, ry = 0, tx = 0, ty = 0, ringOn = false;
    function kick() { if (!raf) { last = performance.now(); raf = requestAnimationFrame(tick); } }
    function tick(t) {
      const dt = Math.min(64, t - last); last = t;
      P += (pT - P) * (RM ? 1 : 1 - Math.exp(-dt * .0085)); Q += (qT - Q) * (RM ? 1 : 1 - Math.exp(-dt * .011));
      if (Math.abs(pT - P) < .0004) P = pT;
      if (Math.abs(qT - Q) < .0004) Q = qT;
      render(false);
      let ringMoving = false;
      if (ringOn) { const kr = RM ? 1 : 1 - Math.exp(-dt * .022); rx += (tx - rx) * kr; ry += (ty - ry) * kr; ring.style.transform = `translate3d(${rx.toFixed(1)}px,${ry.toFixed(1)}px,0)`; ringMoving = Math.abs(tx - rx) + Math.abs(ty - ry) > .4; }
      raf = (P !== pT || Q !== qT || ringMoving) ? requestAnimationFrame(tick) : 0;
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
      }, 170);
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
      if (e.pointerType === 'mouse') { stage.setPointerCapture(pid); ring.classList.add('down'); }
    });
    stage.addEventListener('pointermove', e => {
      if (e.pointerType === 'mouse' && FINE) {
        tx = e.clientX; ty = e.clientY;
        const show = Q > .95 && (dragging || !e.target.closest('button, a, .look, .index'));
        if (show && !ringOn) { rx = tx; ry = ty; }
        ringOn = show; ring.classList.toggle('on', show); stage.classList.toggle('ring-on', show); kick();
      }
      if (!dragging || e.pointerId !== pid) return;
      const dx = e.clientX - x0; moved = Math.max(moved, Math.abs(dx));
      if (moved > 4) scrollTo(0, s0 - dx * (STEP * G.H) / (G.W * (G.mob ? .5 : .3)));
    });
    stage.addEventListener('pointerup', e => {
      if (!dragging || e.pointerId !== pid) return;
      dragging = false; ring.classList.remove('down');
      if (moved < 6) { const f = e.target.closest('.fig') || document.elementFromPoint(e.clientX, e.clientY)?.closest('.fig'); if (f) return go(+f.dataset.i); }
      scheduleSnap();
    });
    stage.addEventListener('pointercancel', e => { if (e.pointerId === pid) { dragging = false; ring.classList.remove('down'); } });
    stage.addEventListener('pointerleave', () => { ringOn = false; ring.classList.remove('on'); stage.classList.remove('ring-on'); });
    line.addEventListener('click', e => { const f = e.target.closest('.fig'); if (f && !FINE) go(+f.dataset.i); });
    addEventListener('resize', pickFilm);
    pickFilm();
    onLayout.push(() => { layout(); fit($('.camp-t span'), innerWidth * .96, 900); });

    // new in, shop by piece, news
    const newIn = ['photo-225-0', 'photo-223-0', 'DSC02700-0', 'photo-226-0', 'photo-209-0', 'photo-210-0', 'photo-216-0', 'photo-212-0'];
    $('.js-newin').innerHTML = newIn.map(k => pcard(PBY[k])).join('');
    const catImg = { outerwear: 'photo-225-0', tailoring: 'photo-223-0', trousers: 'photo-223-1', tops: 'DSC02700-0' };
    $('.js-cats').innerHTML = cats.map(([id, name]) => { const n = products.filter(p => p.cat === id).length, p = PBY[catImg[id]]; return `<li><a href="shop.html#${id}" data-peek="${p.img[0]}"><span class="ct">${esc(name)}<sup>${pad(n)}</sup></span><span class="cthumb" aria-hidden="true"><img src="${p.img[0]}" alt="" width="${p.img[1]}" height="${p.img[2]}" loading="lazy"></span></a></li>`; }).join('');
    peekFollow($('.js-cats'), $('.peek', $('.js-cats').parentElement), a => a.dataset.peek);
    $('.js-journal').innerHTML = news.slice(0, 3).map(jcard).join('');
  }

  // a picture that follows the cursor over a list
  function peekFollow(list, peek, srcOf) {
    if (!FINE || !list || !peek) return;
    const img = $('img', peek);
    let px = 0, py = 0, tx = 0, ty = 0, raf = 0;
    const off = () => peek.classList.remove('on');
    list.addEventListener('pointermove', e => {
      const a = e.target.closest('a'); if (!a) return off();
      const src = srcOf(a); if (img.getAttribute('src') !== src) img.src = src;
      tx = e.clientX + 28; ty = e.clientY - peek.offsetHeight / 2;
      if (!peek.classList.contains('on')) { px = tx; py = ty; peek.classList.add('on'); }
      if (!raf) raf = requestAnimationFrame(function step() { const k = RM ? 1 : .2; px += (tx - px) * k; py += (ty - py) * k; peek.style.transform = `translate3d(${px.toFixed(1)}px,${py.toFixed(1)}px,0)`; raf = Math.abs(tx - px) + Math.abs(ty - py) > .5 ? requestAnimationFrame(step) : 0; });
    });
    list.addEventListener('pointerleave', off);
  }

  // ================================================================= SHOP
  function shop() {
    if (!SHOP_OPEN) { $('.shop-open').hidden = true; $('.closed').hidden = false; return; }
    const catChips = $('.js-cat'), collChips = $('.js-coll'), grid = $('.js-grid'), count = $('.fcount');
    let fCat = 'all', fColl = 'all';
    const colls = [['all', 'All collections'], ['trace', 'TRACE'], ['tudor', 'Tudor']];
    catChips.innerHTML = [['all', 'All'], ...cats].map(([id, name]) => `<button type="button" class="chip" data-cat="${id}">${esc(name)}<sup>${id === 'all' ? products.length : products.filter(p => p.cat === id).length}</sup></button>`).join('');
    collChips.innerHTML = colls.map(([id, name]) => `<button type="button" class="chip" data-coll="${id}">${esc(name)}</button>`).join('');
    function draw() {
      const list = products.filter(p => (fCat === 'all' || p.cat === fCat) && (fColl === 'all' || p.book === fColl));
      let html = list.map(pcard);
      if (list.length > 8) html.splice(8, 0, `<div class="interlude"><div class="jrow"><a href="lookbook.html#trace" style="--ar:.6667"><img src="media/photos/photo-226.jpg" alt="TRACE on the runway" width="800" height="1200" loading="lazy"></a><a href="lookbook.html#trace" style="--ar:.6667"><img src="media/photos/photo-216.jpg" alt="TRACE on the runway" width="800" height="1200" loading="lazy"></a><a href="lookbook.html#tudor" style="--ar:.6667"><img src="media/photos/DSC02700.jpg" alt="Tudor on the runway" width="800" height="1200" loading="lazy"></a></div><div class="interlude-cap"><p><b>Seen on the runway.</b> Every piece here walked first.</p><a class="ul" href="lookbooks.html">The collections</a></div></div>`);
      grid.innerHTML = html.join('') || '<p class="wrap muted">Nothing here yet.</p>';
      count.textContent = `${list.length} ${list.length === 1 ? 'piece' : 'pieces'}`;
      $$('[data-cat]', catChips).forEach(b => b.setAttribute('aria-pressed', String(b.dataset.cat === fCat)));
      $$('[data-coll]', collChips).forEach(b => b.setAttribute('aria-pressed', String(b.dataset.coll === fColl)));
    }
    function fromHash() { const h = hashId(); if (CAT[h]) { fCat = h; fColl = 'all'; } else if (h === 'trace' || h === 'tudor') { fColl = h; fCat = 'all'; } else { fCat = 'all'; fColl = 'all'; } draw(); }
    catChips.addEventListener('click', e => { const b = e.target.closest('[data-cat]'); if (!b) return; fCat = b.dataset.cat; history.replaceState(null, '', fCat === 'all' ? location.pathname : '#' + fCat); draw(); });
    collChips.addEventListener('click', e => { const b = e.target.closest('[data-coll]'); if (!b) return; fColl = b.dataset.coll; draw(); });
    addEventListener('hashchange', fromHash);
    fromHash();
  }

  // ================================================================= PRODUCT
  function product() {
    let size = null;
    function draw() {
      const p = PBY[hashId()] || products[0];
      document.title = `${p.name}, KEKA`;
      size = sizes[p.key] || null;
      $('.js-gal').innerHTML = `<figure class="pack"><img src="${p.img[0]}" alt="${esc(p.name)}" width="${p.img[1]}" height="${p.img[2]}"></figure>
        <figure class="pack"><img src="${p.cut[0]}" alt="${esc(p.name)} in the look ${esc(p.lookName)}" width="${p.cut[1]}" height="${p.cut[2]}"></figure>
        <figure class="shot" style="--ar:.6667"><img src="${p.photo}" alt="${esc(p.name)} on the runway, ${esc(p.coll)}" width="800" height="1200" loading="lazy"><figcaption>On the runway, ${esc(p.coll)}${p.coll === 'TRACE' ? ', London Fashion Day Season 7' : ', London Fashion Day Season 5'}</figcaption></figure>`;
      const c = $('.crumbs .js-cat'); c.textContent = CAT[p.cat]; c.href = `shop.html#${p.cat}`;
      $('.js-name').textContent = p.name;
      $('.js-price').textContent = money(p.price);
      $('.js-colour').textContent = p.colour; $('.js-sw').style.setProperty('--sw', SW[p.colour] || '#999');
      $('.js-sizes').innerHTML = ['XS', 'S', 'M', 'L', 'XL'].map(s => `<button type="button" class="size" aria-pressed="${s === size}">${s}</button>`).join('');
      $('.js-desc').textContent = p.desc;
      $('.js-lookp').innerHTML = `Shown in the look “${esc(p.lookName)}”, ${esc(p.coll)}, ${esc(p.season)}. <a href="${link.book(p.book)}">View the lookbook</a>.`;
      const mateKey = looks.find(l => l.id === p.look).pieces.find(k => k !== p.key), m = PBY[mateKey];
      const mate = $('.js-mate'); mate.href = link.product(m.key);
      mate.innerHTML = `<span class="ph"><img src="${m.img[0]}" alt="" width="${m.img[1]}" height="${m.img[2]}"></span><span><span class="lbl">Complete the look</span><b>${esc(m.name)}</b><span>${money(m.price)}</span></span>`;
      $('.js-more').innerHTML = products.filter(x => x.book === p.book && x.key !== p.key && x.key !== m.key).map(pcard).join('');
      $('.add-msg').textContent = '';
      sync();
      scrollTo(0, 0);
    }
    function sync() {
      const p = PBY[hashId()] || products[0], on = bag.includes(p.key);
      $('.js-add').textContent = on ? 'In your bag, remove' : 'Add to bag';
      $('.js-save').setAttribute('aria-pressed', String(saved.has(p.key)));
    }
    $('.js-sizes').addEventListener('click', e => {
      const b = e.target.closest('.size'); if (!b) return; size = b.textContent;
      $$('.size').forEach(x => x.setAttribute('aria-pressed', String(x === b))); $('.add-msg').textContent = '';
    });
    $('.js-add').addEventListener('click', () => {
      const p = PBY[hashId()] || products[0];
      if (bag.includes(p.key)) { removeFromBag(p.key); sync(); return; }
      if (!size) { $('.add-msg').textContent = 'Choose a size first.'; $('.js-sizes button').focus(); return; }
      sizes[p.key] = size; addToBag(p.key, $('.js-gal img')); $('.add-msg').textContent = `Added, size ${size}. The store opens soon.`; sync();
    });
    $('.js-save').addEventListener('click', () => { const p = PBY[hashId()] || products[0]; saved.has(p.key) ? saved.delete(p.key) : saved.add(p.key); saveState(); sync(); });
    bagListeners.push(sync);
    addEventListener('hashchange', draw);
    draw();
  }

  // ================================================================= COLLECTIONS: the flight through the lookbooks
  function lookbooks() {
    const arch = $('.arch'), archStage = $('.arch-stage'), world = $('.arch-world');
    const SP = 2100, PERSP = 900, RATE = 2.4, BOOK0 = 700, FAR = 4300;
    const PAT = [[-.3, -.08], [.3, .08], [-.19, .25]];
    const items = [];
    books.forEach((b, i) => {
      const D = BOOK0 + i * SP, flip = i % 2 ? -1 : 1;
      items.push({ kind: 't', i, D, x: 0, y: -.02 });
      b.photos.slice(0, 3).forEach((ph, k) => items.push({ kind: 'p', i, D: D + 620 + k * 470, x: PAT[k][0] * flip, y: PAT[k][1], ph }));
    });
    const DEPTH = BOOK0 + books.length * SP + 300;
    world.setAttribute('aria-hidden', 'true');
    world.innerHTML = items.map(it => it.kind === 't'
      ? `<div class="a-item"><p class="a-title">${esc(books[it.i].title)}<small>${esc(books[it.i].season)}</small></p></div>`
      : `<div class="a-item"><a class="a-ph" tabindex="-1" href="${link.book(books[it.i].id)}" style="--ar:${(it.ph[1] / it.ph[2]).toFixed(4)}"><img data-src="${it.ph[0]}" alt="" width="${it.ph[1]}" height="${it.ph[2]}" decoding="async"></a></div>`).join('');
    const els = $$('.a-item', world);
    $('.arch-list').innerHTML = books.map((b, i) => `<li><a href="${link.book(b.id)}" data-i="${i}">${esc(b.title)}</a></li>`).join('');
    let AG = null, top = 0, cam = 0, camT = 0, raf = 0, last = 0, cur = -1, loaded = false;
    function layout() {
      const W = archStage.clientWidth, H = archStage.clientHeight, mob = W < 820;
      AG = { W, H, mob };
      arch.style.height = (H + DEPTH / RATE) + 'px';
      top = arch.getBoundingClientRect().top + scrollY;
      els.forEach((el, n) => {
        const it = items[n];
        if (it.kind === 'p') { const land = it.ph[1] > it.ph[2]; el.firstChild.style.setProperty('--w', Math.min(W * (mob ? (land ? .72 : .46) : (land ? .3 : .19)), land ? 560 : 340).toFixed(0) + 'px'); }
        else { const t = el.firstChild; t.style.fontWeight = 900; t.style.fontSize = '100px'; const w = t.getBoundingClientRect().width || 1; t.style.fontSize = Math.min(100 * W * .9 / w, W * (mob ? .2 : .15)).toFixed(1) + 'px'; }
      });
      read(); cam = camT; draw();
    }
    const read = () => { if (AG) camT = clamp((scrollY - top) * RATE, 0, DEPTH); };
    function draw() {
      const { W, H, mob } = AG;
      els.forEach((el, n) => {
        const it = items[n], rel = it.D - cam;
        if (rel > FAR || rel < -PERSP * .5) { if (el._v) { el.style.visibility = 'hidden'; el._v = false; } return; }
        let o = clamp((FAR - rel) / 1800, 0, 1) * clamp((rel + PERSP * .5) / (PERSP * .38), 0, 1);
        if (it.kind === 't') { const k = clamp(1 - rel / 4200, 0, 1); el.firstChild.style.fontWeight = Math.round(100 + 800 * k * k); o *= clamp((rel + 200) / 600, 0, 1); }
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
      $('.arch-t b').textContent = b.title;
      $('.arch-t span').textContent = b.where === 'Lookbook' ? `${b.season}, lookbook` : `${b.season}, ${b.where}`;
      $('.arch-open').href = link.book(b.id);
      $$('.arch-list a').forEach((x, k) => x.setAttribute('aria-current', String(k === i)));
    }
    function tick(t) {
      const dt = Math.min(64, t - last); last = t;
      cam += (camT - cam) * (RM ? 1 : 1 - Math.exp(-dt * .007));
      if (Math.abs(camT - cam) < .5) cam = camT;
      draw(); raf = cam !== camT ? requestAnimationFrame(tick) : 0;
    }
    onScroll.push(() => {
      read(); if (!raf) { last = performance.now(); raf = requestAnimationFrame(tick); }
      if (!loaded && arch.getBoundingClientRect().top < innerHeight * 2.5) { loaded = true; $$('img[data-src]', world).forEach(img => { img.src = img.dataset.src; img.removeAttribute('data-src'); }); }
    });
    onLayout.push(layout);
    $('.js-books').innerHTML = books.map(b => { const [src, w, h] = b.photos[0]; return `<a class="bk" href="${link.book(b.id)}"><span class="ph"><img src="${src}" alt="" width="${w}" height="${h}" loading="lazy" decoding="async"></span><b>${esc(b.title)}</b><span>${esc(b.season)}${b.where !== 'Lookbook' ? `, ${esc(b.where)}` : ''}</span></a>`; }).join('');
  }

  // ================================================================= ONE LOOKBOOK
  function lookbook() {
    const zoom = Dlg($('#zoom-dlg'));
    function draw() {
      const i = Math.max(0, books.findIndex(b => b.id === hashId())), b = books[i];
      document.title = `${b.title}, KEKA`;
      $('.js-no').textContent = `Lookbook ${pad(i + 1)} / ${pad(books.length)}`;
      $('.js-title').textContent = b.title;
      $('.js-meta').textContent = b.where === 'Lookbook' ? `${b.season}, lookbook` : `${b.season}, ${b.where}`;
      $('.js-text').textContent = b.text;
      const sh = $('.js-shop'); sh.hidden = !(b.id === 'trace' || b.id === 'tudor'); sh.href = `shop.html#${b.id}`;
      const rows = [], ph = b.photos.slice(); const pat = [3, 2, 3, 2, 3];
      for (let r = 0; ph.length; r++) rows.push(ph.splice(0, pat[r % pat.length]));
      $('.js-photos').innerHTML = rows.map(row => `<div class="jrow stack-m reveal">${row.map(([src, w, h], k) => `<figure style="--ar:${(w / h).toFixed(4)}" data-src="${src}"><img src="${src}" alt="${esc(b.title)}, photograph" width="${w}" height="${h}" loading="lazy" decoding="async"></figure>`).join('')}</div>`).join('');
      const nb = books[(i + 1) % books.length], nx = $('.js-next');
      nx.href = link.book(nb.id); $('b', nx).textContent = nb.title;
      watchReveals(); scrollTo(0, 0);
    }
    $('.js-photos').addEventListener('click', e => { const f = e.target.closest('figure'); if (f) zoom.open(`<img src="${f.dataset.src}" alt="">`); });
    addEventListener('hashchange', draw);
    draw();
  }

  // ================================================================= ABOUT
  function about() {
    const MANI = 'KEKA {DSC02744} treats clothing as a *visual language.* Precise construction {photo-225} meets softer silhouettes, *masculine* meets *feminine,* history {DSC02726} meets the present. Sketched by Kostiantyn Lieontiev, made with Atelier Novikova in Ukraine {photo-216} and shown on runways from London to Harbin {photo-212} _for anyone who wears it._';
    let bold = false, ital = false;
    $('.mani-text').innerHTML = MANI.split(' ').map(tok => {
      const m = tok.match(/^\{(.+)\}$/);
      if (m) return `<span class="inl" style="--ar:.6667"><img src="media/photos/${m[1]}.jpg" alt="" width="800" height="1200" loading="lazy" decoding="async"></span>`;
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
    const bits = $$('.mani-text .w, .mani-text .inl');
    onScroll.push(() => { const l = innerHeight * .7; for (const el of bits) el.classList.toggle('on', RM || el.getBoundingClientRect().top < l); });
    const zoom = $('.zoom'), zFig = $('.z-fig'), zWords = $$('.z-word'), zQuote = $('.z-quote');
    onLayout.push(() => { zFig.style.height = innerWidth < 820 ? 'min(64svh, calc(92vw / .6667))' : 'min(86svh, calc(92vw / .6667))'; });
    onScroll.push(() => {
      const r = zoom.getBoundingClientRect(), H = innerHeight; if (r.bottom < 0 || r.top > H) return;
      const W = zoom.clientWidth, g = clamp(W * .028, 16, 40), t = RM ? 1 : clamp(-r.top / (zoom.offsetHeight - H), 0, 1), e = ease(clamp(t / .78, 0, 1));
      zFig.style.transform = `translate(-50%,-50%) scale(${(.28 + .72 * e).toFixed(4)})`;
      const wght = Math.round(900 - 760 * e); zWords.forEach(w => (w.style.fontWeight = wght));
      zWords.forEach((w, k) => {
        const bw = w.offsetWidth, bh = w.offsetHeight, right = k % 2 === 1, low = k > 1;
        const x0 = (W - bw) / 2, y0 = H / 2 - bh * 2 + k * bh, x1 = right ? W - g - bw : g, y1 = low ? H - bh - (W < 820 ? 120 : 104) : 76;
        w.style.transformOrigin = `${right ? '100%' : '0'} ${low ? '100%' : '0'}`;
        w.style.transform = `translate3d(${(x0 + (x1 - x0) * e).toFixed(1)}px,${(y0 + (y1 - y0) * e).toFixed(1)}px,0) scale(${(1 - .36 * e).toFixed(4)})`;
      });
      zQuote.style.opacity = clamp((t - .8) / .12, 0, 1).toFixed(3);
    });
  }

  // ================================================================= NEWS
  const MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  const dateHtml = d => { const [y, m, dd] = d.split('-'); return `${dd ? `${dd}.${m}` : MON[+m - 1]}<br>${y}`; };
  function newsPage() {
    const excerpt = s => (s.length > 230 ? s.slice(0, s.lastIndexOf(' ', 226)) + '…' : s);
    $('.stack').innerHTML = news.map((n, i) => `<li class="card"><article class="card-in" aria-labelledby="nt-${i}">
        <div class="card-text"><p class="lbl card-no">${pad(i + 1)} / ${pad(news.length)}</p>
          <p class="card-date"><time datetime="${n.date}">${dateHtml(n.date)}</time></p>
          <div class="card-body"><h2 class="card-t" id="nt-${i}"><a href="${link.article(n.id)}">${esc(n.title)}</a></h2><p class="card-x">${esc(excerpt(n.body[0]))}</p>
          <a class="pill light" href="${link.article(n.id)}" aria-hidden="true" tabindex="-1">Read the story</a></div></div>
        <figure class="card-ph"><img src="${n.cover}" alt="" width="800" height="1200" style="--ar:.6667" loading="lazy" decoding="async"></figure></article></li>`).join('');
    const cards = $$('.card-in');
    onScroll.push(() => cards.forEach((c, k) => {
      const next = cards[k + 1]; if (!next) return;
      const p = clamp(1 - next.getBoundingClientRect().top / innerHeight, 0, 1);
      c.style.transform = p > 0 ? `scale(${(1 - .07 * p).toFixed(4)})` : ''; c.style.setProperty('--dim', (.6 * p).toFixed(3));
    }));
  }
  function article() {
    function draw() {
      const n = NEWS[hashId()] || news[0];
      document.title = `${n.title}, KEKA`;
      $('.js-date').innerHTML = n.label; $('.js-date').setAttribute('datetime', n.date);
      $('.js-title').textContent = n.title;
      const c = $('.js-cover'); c.src = n.cover; c.alt = n.title;
      $('.js-cap').textContent = n.label;
      $('.js-text').innerHTML = n.body.map(p => `<p>${esc(p)}</p>`).join('') + `<p class="art-src"><a href="${n.url}" target="_blank" rel="noopener">Read on keka.design</a></p>`;
      $('.js-more').innerHTML = news.filter(x => x.id !== n.id).map(jcard).join('');
      scrollTo(0, 0);
    }
    addEventListener('hashchange', draw);
    draw();
  }

  // ------------------------------------------------------------ start
  ({ home, shop, product, lookbooks, lookbook, about, news: newsPage, article })[page]?.();
  watchReveals();
  let lastY = scrollY, sraf = 0;
  addEventListener('scroll', () => {
    const dy = scrollY - lastY; lastY = scrollY;
    if (!sraf) sraf = requestAnimationFrame(() => { sraf = 0; onScroll.forEach(f => f(dy)); });
  }, { passive: true });
  const relayout = () => { onLayout.forEach(f => f()); onScroll.forEach(f => f(0)); };
  let rt = 0;
  addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(relayout, 80); });
  relayout();
  Promise.all(['900 100px Montserrat', '100 100px Montserrat', 'italic 200 100px Montserrat'].map(f => document.fonts.load(f))).then(relayout, () => {});
  addEventListener('load', relayout);
})();

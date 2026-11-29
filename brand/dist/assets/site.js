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
  const onLayout = [];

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
    return `<article class="pcard" data-key="${p.key}"><div class="pcard-media"><a class="pcard-ph" href="${link.product(p.key)}" tabindex="-1" aria-hidden="true">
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
  const ncard = (n, long) => `<a class="ncard" href="${link.article(n.id)}"><span class="ph"><img src="${n.cover}" alt="" width="800" height="1200" loading="lazy" decoding="async"></span><span class="txt"><span class="t-xs grey">${esc(n.label)}</span><h3>${esc(n.title)}</h3></span>${long ? `<p>${esc(excerpt(n.body[0]))}</p>` : ''}</a>`;

  // ------------------------------------------------------------ forms and slow fades
  $$('.notify').forEach(f => f.addEventListener('submit', e => {
    e.preventDefault(); const em = $('input', f), out = $('.status', f);
    if (!em.checkValidity()) { out.textContent = 'Enter an email address like name@example.com.'; out.dataset.state = 'error'; em.focus(); return; }
    out.textContent = 'Thank you. This prototype sends nothing; the live site will write to you.'; out.dataset.state = 'ok';
  }));
  const io = 'IntersectionObserver' in window ? new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } }), { rootMargin: '0px 0px -6% 0px' }) : null;
  const watchFades = () => $$('.fade:not(.in)').forEach(el => (io ? io.observe(el) : el.classList.add('in')));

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

    const newIn = ['photo-225-0', 'photo-223-0', 'DSC02700-0', 'photo-226-0'];
    $('.js-newin').innerHTML = newIn.map(k => pcard(PBY[k])).join('');
    const catImg = { outerwear: 'photo-209-0', tailoring: 'photo-216-0', trousers: 'photo-223-1', tops: 'photo-210-0' };
    $('.js-tiles').innerHTML = cats.map(([id, name]) => { const p = PBY[catImg[id]]; return `<a class="tile" href="shop.html#${id}"><span class="ph"><img src="${p.img[0]}" alt="" width="${p.img[1]}" height="${p.img[2]}" loading="lazy" decoding="async"></span><span class="t-s">${esc(name)}</span></a>`; }).join('');
    $('.js-news').innerHTML = news.slice(0, 3).map(n => ncard(n)).join('');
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
      $('.js-more').innerHTML = products.filter(x => x.book === p.book && x.key !== p.key && x.key !== m.key).slice(0, 4).map(pcard).join('');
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

  // ================================================================= COLLECTIONS
  function lookbooks() {
    $('.js-colls').innerHTML = books.map(b => `<section class="coll" aria-labelledby="c-${b.id}">
        <a class="row fade" href="${link.book(b.id)}" tabindex="-1" aria-hidden="true">${b.photos.slice(0, 3).map(([src, w, h]) => `<span style="--ar:${(w / h).toFixed(4)}"><img src="${src}" alt="" width="${w}" height="${h}" loading="lazy" decoding="async"></span>`).join('')}</a>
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
      $('.js-looks').innerHTML = b.photos.map(([src, w, h], k) => `<figure class="fade" data-k="${k}"><button type="button" class="ph" style="--ar:${(w / h).toFixed(4)}" aria-label="Open look ${k + 1}"><img src="${src}" alt="${esc(b.title)}, look ${k + 1}" width="${w}" height="${h}" loading="lazy" decoding="async"></button><figcaption class="t-xs grey">Look ${pad(k + 1)}</figcaption></figure>`).join('');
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

  // ================================================================= NEWS
  function newsPage() { $('.js-news').innerHTML = news.map(n => ncard(n, true)).join(''); }
  function article() {
    function draw() {
      const n = NEWS[hashId()] || news[0];
      document.title = `${n.title}, KEKA`;
      const d = $('.js-date'); d.textContent = n.label; d.setAttribute('datetime', n.date);
      $('.js-title').textContent = n.title;
      const c = $('.js-cover'); c.src = n.cover; c.alt = n.title;
      $('.js-cap').textContent = n.label;
      $('.js-text').innerHTML = n.body.map(p => `<p>${esc(p)}</p>`).join('') + `<p class="art-src t-xs"><a href="${n.url}" target="_blank" rel="noopener">Read on keka.design</a></p>`;
      $('.js-more').innerHTML = news.filter(x => x.id !== n.id).map(x => ncard(x)).join('');
      scrollTo(0, 0);
    }
    addEventListener('hashchange', draw);
    draw();
  }

  // ------------------------------------------------------------ start
  ({ home, shop, product, lookbooks, lookbook, news: newsPage, article })[page]?.();
  watchFades();
  const relayout = () => onLayout.forEach(f => f());
  let rt = 0;
  addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(relayout, 80); });
  relayout();
  addEventListener('load', relayout);
})();

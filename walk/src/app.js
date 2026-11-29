/* KEKA, The Walk: the film opens, the line-up walks out of it, the pieces go to the bag. */
(() => {
  const { looks, books, news } = window.KEKA_DATA;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const FINE = matchMedia('(hover: hover) and (pointer: fine)').matches;
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
  const money = n => '£' + n.toLocaleString('en-GB');
  const pad = n => String(n).padStart(2, '0');
  const ease = t => (t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
  const N = looks.length;
  const INTRO = 1, STEP = .72, TAIL = .35; // in stage heights

  const walk = $('#walk'), stage = $('.stage'), film = $('.film'), video = $('video', film), intro = $('.intro');
  const line = $('.line'), look = $('.look'), index = $('.index'), runway = $('.runway path');
  const live = $('#look-live');

  // ------------------------------------------------------------ fit type to a width
  function fit(el, width, wght) {
    const prev = el.style.fontWeight;
    if (wght) el.style.fontWeight = wght;
    el.style.fontSize = '100px';
    const w = el.getBoundingClientRect().width || 1;
    el.style.fontSize = (100 * width / w).toFixed(2) + 'px';
    if (wght) el.style.fontWeight = prev;
  }

  // ------------------------------------------------------------ film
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

  // ------------------------------------------------------------ the line
  line.innerHTML = looks.map((l, i) => `<div class="fig" data-i="${i}"><span class="shadow"></span><img src="${l.cut[0]}" alt="" width="${l.cut[1]}" height="${l.cut[2]}" decoding="async" draggable="false"></div>`).join('');
  const figs = $$('.fig', line);
  index.innerHTML = looks.map((l, i) => `<li><button type="button" data-go="${i}" aria-label="Look ${i + 1}, ${esc(l.name)}"><img src="${l.cut[0]}" alt="" width="${Math.round(52 * l.cut[1] / l.cut[2])}" height="52" decoding="async"></button></li>`).join('');
  $('.digits').innerHTML = [0, 1].map(() => `<span class="d"><span class="reel">${'0123456789'.split('').map(c => `<span>${c}</span>`).join('')}</span></span>`).join('');
  $('.of').textContent = '/ ' + pad(N);

  let G = null, secTop = 0;
  let P = 0, pT = 0, Q = 0, qT = 0, cur = -1;

  function layout() {
    const W = stage.clientWidth, H = stage.clientHeight, mob = W < 820;
    if (!mob) {
      G = { W, H, mob, a: .62, frontX: W * .45, vpX: W * .855, floorY: H * .955, horizonY: H * .5, frontH: H * .8 };
    } else {
      const top = 64, floor = H - look.offsetHeight - 6;
      G = { W, H, mob, a: .8, frontX: W * .42, vpX: W * .8, floorY: floor, horizonY: top + (floor - top) * .36, frontH: (floor - top) * .96 };
    }
    figs.forEach((f, i) => { const w = G.frontH * looks[i].cut[1] / looks[i].cut[2]; f._w = w; f.style.width = w + 'px'; f.style.height = G.frontH + 'px'; });
    const ar = filmKind === 'mobile' ? 9 / 16 : 16 / 9;
    const fw = mob ? W * .17 : clamp(W * .15, 150, 250), fh = fw / ar;
    G.film = { x: G.vpX - fw / 2, y: G.horizonY - fh, w: fw, h: fh };
    // the runway: a pale floor from the film's foot to the front edge of the stage
    const nearL = G.frontX - W * (mob ? .5 : .3), nearR = G.frontX + W * (mob ? .5 : .3);
    runway.setAttribute('d', `M${G.film.x},${G.horizonY} L${G.film.x + fw},${G.horizonY} L${nearR},${H} L${nearL},${H} Z`);
    $('.runway').setAttribute('viewBox', `0 0 ${W} ${H}`);
    walk.style.height = (H * (1 + INTRO + STEP * (N - 1) + TAIL)) + 'px';
    secTop = walk.getBoundingClientRect().top + scrollY;
    fit($('.intro h1 span'), W - 2 * parseFloat(getComputedStyle(intro).paddingLeft));
    readScroll(); render(true);
  }

  function readScroll() {
    if (!G) return;
    const y = scrollY - secTop;
    qT = clamp(y / (INTRO * G.H), 0, 1);
    pT = clamp((y - INTRO * G.H) / (STEP * G.H), 0, N - 1);
  }

  function place(i, Qe) {
    const f = figs[i];
    const k = i - P + (1 - Qe) * 7;
    let s, x, y, o;
    if (k >= 0) {
      s = 1 / (1 + G.a * k);
      x = G.vpX + (G.frontX - G.vpX) * s;
      y = G.horizonY + (G.floorY - G.horizonY) * s;
      o = clamp(1.1 - k * .17, 0, 1);
    } else { // walking past the camera
      const e = Math.min(-k, 1.3);
      s = 1 + e * .55; x = G.frontX - e * G.W * (G.mob ? .7 : .36); y = G.floorY + e * G.H * .12; o = clamp(1 - e * 1.4, 0, 1);
    }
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
      lastQ = Q;
      const F = G.film;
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

  // ------------------------------------------------------------ the front look's pieces
  const PIECES = Object.fromEntries(looks.flatMap(l => l.pieces.map(p => [p.key, { ...p, look: l }])));
  const store = { get(k, d) { try { return JSON.parse(localStorage.getItem(k)) || d; } catch { return d; } }, set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} } };
  let bag = store.get('keka-walk-bag', []).filter(k => PIECES[k]);
  let saved = new Set(store.get('keka-walk-saved', []).filter(k => PIECES[k]));
  const HEART = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z" fill="none" stroke="currentColor" stroke-width="1.4"/></svg>';
  const PLUS = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';

  function pieceCard(p) {
    const inBag = bag.includes(p.key), isSaved = saved.has(p.key);
    return `<li class="piece" data-key="${p.key}"><div class="piece-img"><img src="${p.img[0]}" alt="${esc(p.name)}" width="${p.img[1]}" height="${p.img[2]}"></div>
      <div class="piece-info"><div><p class="piece-name">${esc(p.name)}</p><p class="piece-price">${money(p.price)}<small>sample</small></p></div>
      <div class="acts"><button type="button" class="heart" aria-pressed="${isSaved}" aria-label="Save ${esc(p.name)}">${HEART}</button><button type="button" class="plus" aria-pressed="${inBag}" aria-label="${inBag ? 'Remove' : 'Add'} ${esc(p.name)} ${inBag ? 'from' : 'to'} bag">${PLUS}</button></div></div></li>`;
  }

  function setLook(i) {
    cur = i;
    const l = looks[i];
    $$('.reel', look).forEach((r, k) => { r.style.transform = `translateY(${-pad(i + 1)[k] * 10}%)`; });
    $('.js-count').textContent = `Look ${i + 1} of ${N}`;
    $('.look-coll').textContent = `${l.coll}, ${l.season}`;
    $('.look-name').textContent = l.name;
    $('.pieces').innerHTML = l.pieces.map(pieceCard).join('');
    $('.js-sum').textContent = money(l.pieces.reduce((a, p) => a + p.price, 0));
    $$('button', index).forEach((b, k) => b.setAttribute('aria-current', String(k === i)));
    $('.js-prev').disabled = i === 0; $('.js-next').disabled = i === N - 1;
    if (!look.classList.contains('off')) live.textContent = `Look ${i + 1} of ${N}, ${l.name}`;
    look.classList.remove('swap'); void look.offsetWidth; look.classList.add('swap');
  }

  // ------------------------------------------------------------ motion loop
  let raf = 0, last = 0;
  const ring = $('.ring');
  let rx = 0, ry = 0, tx = 0, ty = 0, ringOn = false;
  function kick() { if (!raf) { last = performance.now(); raf = requestAnimationFrame(tick); } }
  function tick(t) {
    const dt = Math.min(64, t - last); last = t;
    const kp = RM ? 1 : 1 - Math.exp(-dt * .0085), kq = RM ? 1 : 1 - Math.exp(-dt * .011);
    P += (pT - P) * kp; Q += (qT - Q) * kq;
    if (Math.abs(pT - P) < .0004) P = pT;
    if (Math.abs(qT - Q) < .0004) Q = qT;
    render(false);
    let ringMoving = false;
    if (ringOn) {
      const kr = RM ? 1 : 1 - Math.exp(-dt * .022);
      rx += (tx - rx) * kr; ry += (ty - ry) * kr;
      ring.style.transform = `translate3d(${rx.toFixed(1)}px,${ry.toFixed(1)}px,0)`;
      ringMoving = Math.abs(tx - rx) + Math.abs(ty - ry) > .4;
    }
    raf = (P !== pT || Q !== qT || ringMoving) ? requestAnimationFrame(tick) : 0;
  }

  // ------------------------------------------------------------ scroll, snap, keys, drag
  const yOf = i => secTop + G.H * (INTRO + STEP * i);
  function go(i) { scrollTo({ top: yOf(clamp(i, 0, N - 1)), behavior: RM ? 'auto' : 'smooth' }); }
  let snapT = 0, dragging = false;
  function scheduleSnap() {
    clearTimeout(snapT);
    snapT = setTimeout(() => {
      if (dragging || !G) return;
      const y = scrollY - secTop;
      if (qT > .3 && qT < 1) return go(0); // finish the film's shrink
      if (y < INTRO * G.H || y > G.H * (INTRO + STEP * (N - 1))) return;
      const r = Math.round(pT);
      if (Math.abs(pT - r) > .015) go(r);
    }, 170);
  }
  addEventListener('scroll', () => { readScroll(); kick(); scheduleSnap(); }, { passive: true });

  $('.js-prev').addEventListener('click', () => go(cur - 1));
  $('.js-next').addEventListener('click', () => go(cur + 1));
  document.addEventListener('click', e => {
    const a = e.target.closest('[data-go]'); if (!a) return;
    e.preventDefault(); setMenu(false); go(+a.dataset.go);
  });
  addEventListener('keydown', e => {
    if (e.defaultPrevented || $('dialog[open]') || e.target.closest('input, textarea, .strip')) return;
    if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
    const y = scrollY - secTop;
    if (y < G.H * .5 || y > G.H * (INTRO + STEP * (N - 1) + TAIL)) return;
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
  const endDrag = e => {
    if (!dragging || e.pointerId !== pid) return;
    dragging = false; ring.classList.remove('down');
    if (moved < 6) { const f = e.target.closest('.fig') || document.elementFromPoint(e.clientX, e.clientY)?.closest('.fig'); if (f) return go(+f.dataset.i); }
    scheduleSnap();
  };
  stage.addEventListener('pointerup', endDrag);
  stage.addEventListener('pointercancel', e => { if (e.pointerId === pid) { dragging = false; ring.classList.remove('down'); } });
  stage.addEventListener('pointerleave', () => { ringOn = false; ring.classList.remove('on'); stage.classList.remove('ring-on'); });
  // touch: a tap on a figure brings it forward (the stage pans vertically on its own)
  line.addEventListener('click', e => { const f = e.target.closest('.fig'); if (f && !FINE) go(+f.dataset.i); });

  // ------------------------------------------------------------ bag
  const bagBtn = $('.bag-btn'), bagN = $('.bag-n');
  function saveState() { store.set('keka-walk-bag', bag); store.set('keka-walk-saved', [...saved]); }
  function renderBagCount() {
    bagN.textContent = bag.length;
    const held = document.querySelector('.held');
    if (held) { held.hidden = !bag.length; held.textContent = `Your bag holds ${bag.length} ${bag.length === 1 ? 'piece' : 'pieces'} from the line-up. They stay there on this device.`; }
  }
  function bump() { bagBtn.classList.remove('bump'); void bagBtn.offsetWidth; bagBtn.classList.add('bump'); }
  function fly(img) {
    if (RM || !img) return bump();
    const a = img.getBoundingClientRect(), b = bagN.getBoundingClientRect();
    const c = img.cloneNode(); c.className = 'fly'; c.alt = '';
    Object.assign(c.style, { left: a.left + 'px', top: a.top + 'px', width: a.width + 'px', height: a.height + 'px' });
    document.body.append(c);
    const dx = b.left + b.width / 2 - (a.left + a.width / 2), dy = b.top + b.height / 2 - (a.top + a.height / 2);
    c.animate([{ transform: 'translate(0,0) scale(1)', opacity: 1 }, { transform: `translate(${dx * .5}px,${dy * .5 - 60}px) scale(.6)`, opacity: 1, offset: .45 }, { transform: `translate(${dx}px,${dy}px) scale(.1)`, opacity: .3 }],
      { duration: 720, easing: 'cubic-bezier(.45,0,.2,1)' }).finished.then(() => { c.remove(); bump(); });
  }
  function addKey(k, img) { if (!bag.includes(k)) { bag.push(k); fly(img); } }
  look.addEventListener('click', e => {
    const card = e.target.closest('.piece');
    if (card && e.target.closest('.plus')) {
      const k = card.dataset.key;
      if (bag.includes(k)) bag = bag.filter(x => x !== k); else addKey(k, $('img', card));
    } else if (card && e.target.closest('.heart')) {
      const k = card.dataset.key; saved.has(k) ? saved.delete(k) : saved.add(k);
      e.target.closest('.heart').setAttribute('aria-pressed', String(saved.has(k))); saveState(); return;
    } else if (e.target.closest('.add-look')) {
      looks[cur].pieces.forEach((p, n) => setTimeout(() => addKey(p.key, $$('.piece img', look)[n]), n * 120));
      setTimeout(() => { renderBagCount(); refreshCards(); saveState(); }, 140);
    } else return;
    renderBagCount(); refreshCards(); saveState();
  });
  function refreshCards() {
    $$('.piece', look).forEach(card => {
      const k = card.dataset.key, p = PIECES[k], b = $('.plus', card), inBag = bag.includes(k);
      b.setAttribute('aria-pressed', String(inBag));
      b.setAttribute('aria-label', `${inBag ? 'Remove' : 'Add'} ${p.name} ${inBag ? 'from' : 'to'} bag`);
    });
  }
  renderBagCount();

  // ------------------------------------------------------------ dialogs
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
  const bagDlg = Dlg($('#bag')), viewer = Dlg($('#book')), reader = Dlg($('#article'));
  function renderBag() {
    const list = $('.bag-list');
    list.innerHTML = bag.map(k => { const p = PIECES[k]; return `<li data-key="${k}"><div class="ph"><img src="${p.img[0]}" alt="" width="${p.img[1]}" height="${p.img[2]}"></div><div><b>${esc(p.name)}</b><span>${esc(p.look.coll)}, ${money(p.price)}</span></div><button type="button" class="rm">Remove<span class="vh"> ${esc(p.name)}</span></button></li>`; }).join('');
    $('.bag-empty').hidden = bag.length > 0;
    $('.bag-sum').hidden = bag.length === 0;
    $('.bag-total').textContent = money(bag.reduce((a, k) => a + PIECES[k].price, 0));
  }
  bagBtn.addEventListener('click', () => { renderBag(); bagDlg.open(null); });
  $('.bag-list').addEventListener('click', e => {
    const li = e.target.closest('li'); if (!li || !e.target.closest('.rm')) return;
    bag = bag.filter(k => k !== li.dataset.key); saveState(); renderBag(); renderBagCount(); refreshCards();
    $('.dlg-close', bagDlg.el).focus();
  });

  // ------------------------------------------------------------ lookbook viewer
  function openBook(i) {
    const b = books[i];
    viewer.open(`<article class="book"><header class="book-head">
        <h2 id="book-title">${esc(b.title)}</h2><p class="book-meta">${esc(b.season)}${b.where !== 'Lookbook' ? `, ${esc(b.where)}` : ''}</p>
        <p class="book-text">${esc(b.text)}</p><p class="book-count"><span class="js-at">01</span> / ${pad(b.photos.length)}</p>
        <div class="book-nav"><button type="button" class="ico js-bprev" aria-label="Previous photograph"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.4"/></svg></button><button type="button" class="ico js-bnext" aria-label="Next photograph"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="1.4"/></svg></button></div>
        ${i + 1 < books.length ? `<button type="button" class="next-book" data-next="${i + 1}">Next: ${esc(books[i + 1].title)}</button>` : ''}
      </header><ol class="strip" tabindex="0" aria-label="${esc(b.title)} photographs">
      ${b.photos.map(([src, w, h], k) => `<li style="--ar:${(w / h).toFixed(4)}"><img src="${src}" alt="${esc(b.title)}, photograph ${k + 1}" width="${w}" height="${h}" ${k > 2 ? 'loading="lazy"' : ''}></li>`).join('')}</ol></article>`);
    const strip = $('.strip', viewer.body), items = $$('li', strip), at = $('.js-at', viewer.body);
    const current = () => { let best = 0, bd = Infinity; const horiz = strip.scrollWidth > strip.clientWidth + 4; items.forEach((li, k) => { const d = horiz ? Math.abs(li.offsetLeft - strip.scrollLeft) : Math.abs(li.offsetTop - viewer.body.scrollTop); if (d < bd) { bd = d; best = k; } }); return best; };
    const step = d => items[clamp(current() + d, 0, items.length - 1)].scrollIntoView({ behavior: RM ? 'auto' : 'smooth', inline: 'start', block: 'nearest' });
    strip.addEventListener('scroll', () => (at.textContent = pad(current() + 1)), { passive: true });
    $('.js-bprev', viewer.body).addEventListener('click', () => step(-1));
    $('.js-bnext', viewer.body).addEventListener('click', () => step(1));
    strip.addEventListener('keydown', e => { if (e.key === 'ArrowRight') { e.preventDefault(); step(1); } if (e.key === 'ArrowLeft') { e.preventDefault(); step(-1); } });
  }
  $('#book').addEventListener('click', e => { const n = e.target.closest('[data-next]'); if (n) openBook(+n.dataset.next); });

  // ------------------------------------------------------------ manifesto: the sentence inks itself in
  const MANI = 'KEKA {DSC02744} treats clothing as a *visual language.* Precise construction {photo-225} meets softer silhouettes, *masculine* meets *feminine,* history {DSC02726} meets the present. Sketched by Kostiantyn Lieontiev, made with Atelier Novikova in Ukraine {photo-216} and shown on runways from London to Harbin {photo-212} _for anyone who wears it._';
  (() => {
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
      if (bold) h = `<b>${h}</b>`;
      if (ital) h = `<i>${h}</i>`;
      if (endB) bold = false; if (endI) ital = false;
      return h;
    }).join(' ');
  })();
  const maniBits = $$('.mani-text .w, .mani-text .inl');
  function maniFrame() {
    const line = innerHeight * .64;
    for (const el of maniBits) el.classList.toggle('on', RM || el.getBoundingClientRect().top < line);
  }

  // ------------------------------------------------------------ leave only what matters
  const zoom = $('.zoom'), zFig = $('.z-fig'), zWords = $$('.z-word'), zQuote = $('.z-quote');
  zFig.style.height = innerWidth < 820 ? 'min(64svh, calc(92vw / .6667))' : 'min(86svh, calc(92vw / .6667))';
  function zoomFrame() {
    const r = zoom.getBoundingClientRect(), H = innerHeight;
    if (r.bottom < 0 || r.top > H) return;
    const W = zoom.clientWidth, g = clamp(W * .028, 16, 40);
    const t = RM ? 1 : clamp(-r.top / (zoom.offsetHeight - H), 0, 1);
    const e = ease(clamp(t / .78, 0, 1));
    zFig.style.transform = `translate(-50%,-50%) scale(${(.28 + .72 * e).toFixed(4)})`;
    const wght = Math.round(900 - 760 * e);
    zWords.forEach(w => (w.style.fontWeight = wght));
    zWords.forEach((w, k) => {
      const bw = w.offsetWidth, bh = w.offsetHeight;
      const x0 = (W - bw) / 2, y0 = H / 2 - bh * 2 + k * bh;
      const right = k % 2 === 1, low = k > 1;
      const x1 = right ? W - g - bw : g, y1 = low ? H - bh - (W < 820 ? 120 : 104) : 76;
      w.style.transformOrigin = `${right ? '100%' : '0'} ${low ? '100%' : '0'}`;
      w.style.transform = `translate3d(${(x0 + (x1 - x0) * e).toFixed(1)}px,${(y0 + (y1 - y0) * e).toFixed(1)}px,0) scale(${(1 - .36 * e).toFixed(4)})`;
    });
    zQuote.style.opacity = clamp((t - .8) / .12, 0, 1).toFixed(3);
  }

  // ------------------------------------------------------------ the archive: a flight through the lookbooks
  const arch = $('#lookbooks'), archStage = $('.arch-stage'), world = $('.arch-world');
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
    : `<div class="a-item"><button type="button" class="a-ph" tabindex="-1" data-book="${it.i}" style="--ar:${(it.ph[1] / it.ph[2]).toFixed(4)}"><img data-src="${it.ph[0]}" alt="" width="${it.ph[1]}" height="${it.ph[2]}" decoding="async"></button></div>`).join('');
  const aEls = $$('.a-item', world);
  $('.arch-list').innerHTML = books.map((b, i) => `<li><button type="button" data-book-go="${i}">${esc(b.title)}</button></li>`).join('');
  let AG = null, archTop = 0, cam = 0, camT = 0, archRaf = 0, archLast = 0, curBook = -1, archLoaded = false;
  function archLayout() {
    const W = archStage.clientWidth, H = archStage.clientHeight, mob = W < 820;
    AG = { W, H, mob };
    arch.style.height = (H + DEPTH / RATE) + 'px';
    archTop = arch.getBoundingClientRect().top + scrollY;
    aEls.forEach((el, n) => {
      const it = items[n];
      if (it.kind === 'p') {
        const land = it.ph[1] > it.ph[2];
        const w = Math.min(W * (mob ? (land ? .72 : .46) : (land ? .3 : .19)), land ? 560 : 340);
        el.firstChild.style.setProperty('--w', w.toFixed(0) + 'px');
      } else {
        const t = el.firstChild; t.style.fontWeight = 900; t.style.fontSize = '100px';
        const w = t.getBoundingClientRect().width || 1;
        t.style.fontSize = Math.min(100 * W * .9 / w, W * (mob ? .2 : .15)).toFixed(1) + 'px';
      }
    });
  }
  function archRead() { if (AG) camT = clamp((scrollY - archTop) * RATE, 0, DEPTH); }
  function archRender() {
    const { W, H, mob } = AG;
    aEls.forEach((el, n) => {
      const it = items[n], rel = it.D - cam;
      if (rel > FAR || rel < -PERSP * .5) { if (el._v) { el.style.visibility = 'hidden'; el._v = false; } return; }
      let o = clamp((FAR - rel) / 1800, 0, 1) * clamp((rel + PERSP * .5) / (PERSP * .38), 0, 1);
      if (it.kind === 't') {
        const k = clamp(1 - rel / 4200, 0, 1);
        el.firstChild.style.fontWeight = Math.round(100 + 800 * k * k);
        o *= clamp((rel + 200) / 600, 0, 1);
      }
      el.style.transform = `translate3d(${(it.x * W * (mob ? .82 : 1)).toFixed(1)}px,${(it.y * H).toFixed(1)}px,${(-rel).toFixed(1)}px)`;
      el.style.opacity = o.toFixed(3);
      if (!el._v) { el.style.visibility = 'visible'; el._v = true; }
    });
    let c = 0;
    for (let i = 0; i < books.length; i++) if (cam >= BOOK0 + i * SP - 1100) c = i;
    if (c !== curBook) setBook(c);
    $('.arch-bar span').style.transform = `scaleX(${clamp(cam / (DEPTH - 300), 0, 1).toFixed(4)})`;
  }
  function setBook(i) {
    curBook = i; const b = books[i];
    $('.arch-n').textContent = pad(i + 1);
    $('.arch-t b').textContent = b.title;
    $('.arch-t span').textContent = b.where === 'Lookbook' ? `${b.season}, lookbook` : `${b.season}, ${b.where}`;
    $$('.arch-list button').forEach((x, k) => x.setAttribute('aria-current', String(k === i)));
  }
  function archKick() { if (!archRaf) { archLast = performance.now(); archRaf = requestAnimationFrame(archTick); } }
  function archTick(t) {
    const dt = Math.min(64, t - archLast); archLast = t;
    cam += (camT - cam) * (RM ? 1 : 1 - Math.exp(-dt * .007));
    if (Math.abs(camT - cam) < .5) cam = camT;
    archRender();
    archRaf = cam !== camT ? requestAnimationFrame(archTick) : 0;
  }
  function archLoad() {
    if (archLoaded) return;
    const r = arch.getBoundingClientRect();
    if (r.top > innerHeight * 2.5 || r.bottom < -innerHeight) return;
    archLoaded = true;
    $$('img[data-src]', world).forEach(img => { img.src = img.dataset.src; img.removeAttribute('data-src'); });
  }
  world.addEventListener('click', e => { const b = e.target.closest('[data-book]'); if (b) openBook(+b.dataset.book); });
  $('.arch-open').addEventListener('click', () => openBook(curBook));
  $('.arch-list').addEventListener('click', e => {
    const b = e.target.closest('[data-book-go]'); if (!b) return;
    scrollTo({ top: archTop + (BOOK0 + +b.dataset.bookGo * SP - 300) / RATE, behavior: RM ? 'auto' : 'smooth' });
  });

  // ------------------------------------------------------------ news: cards stacked on black
  const MON = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  const dateHtml = d => { const [y, m, dd] = d.split('-'); return `${dd ? `${dd}.${m}` : MON[+m - 1]}<br>${y}`; };
  const excerpt = s => (s.length > 230 ? s.slice(0, s.lastIndexOf(' ', 226)) + '…' : s);
  $('.stack').innerHTML = news.map((n, i) => `<li class="card"><article class="card-in" aria-labelledby="nt-${i}">
      <div class="card-text"><p class="lbl card-no">${pad(i + 1)} / ${pad(news.length)}</p>
        <p class="card-date"><time datetime="${n.date}">${dateHtml(n.date)}</time></p>
        <div class="card-body"><h3 class="card-t" id="nt-${i}">${esc(n.title)}</h3><p class="card-x">${esc(excerpt(n.body[0]))}</p>
        <button type="button" class="pill card-read" data-news="${i}">Read the story</button></div></div>
      <figure class="card-ph"><img src="${n.cover}" alt="" width="800" height="1200" style="--ar:.6667" loading="lazy" decoding="async"></figure></article></li>`).join('');
  const cards = $$('.card-in');
  function stackFrame() {
    const H = innerHeight;
    cards.forEach((c, k) => {
      const next = cards[k + 1]; if (!next) return;
      const p = clamp(1 - next.getBoundingClientRect().top / H, 0, 1);
      c.style.transform = p > 0 ? `scale(${(1 - .07 * p).toFixed(4)})` : '';
      c.style.setProperty('--dim', (.6 * p).toFixed(3));
    });
  }
  $('.stack').addEventListener('click', e => {
    const r = e.target.closest('[data-news]'); if (!r) return; const n = news[+r.dataset.news];
    reader.open(`<article class="read"><time datetime="${n.date}">${n.label}</time><h2 id="read-title">${esc(n.title)}</h2><figure><img src="${n.cover}" alt="" width="800" height="1200"></figure>${n.body.map(p => `<p>${esc(p)}</p>`).join('')}<p class="read-src"><a href="${n.url}" target="_blank" rel="noopener">Read on keka.design</a></p></article>`);
  });

  // ------------------------------------------------------------ store: a line that runs with your scroll
  const half = '<span>Coming soon</span><i>be like keka</i><span>The store</span><i>opens soon</i>';
  $('.marq-in').innerHTML = half + half;
  const shop = $('.shop');
  let marqAnim = null, mv = 1, mraf = 0;
  function marqKick(dy) {
    if (RM) return;
    marqAnim = marqAnim || $('.marq-in').getAnimations()[0];
    if (!marqAnim) return;
    const r = shop.getBoundingClientRect(); if (r.bottom < 0 || r.top > innerHeight) return;
    mv = clamp(1 + dy * .14, -6, 8);
    if (!mraf) mraf = requestAnimationFrame(function step() {
      mv += (1 - mv) * .05; marqAnim.playbackRate = mv;
      if (Math.abs(mv - 1) > .02) mraf = requestAnimationFrame(step); else { marqAnim.playbackRate = 1; mraf = 0; }
    });
  }

  // ------------------------------------------------------------ footer: KEKA thickens as it is uncovered
  const foot = $('.foot'), footMark = $('.foot-mark span'), mainEl = $('main');
  function footFrame() {
    const rev = clamp((innerHeight - mainEl.getBoundingClientRect().bottom) / foot.offsetHeight, 0, 1);
    footMark.style.fontWeight = Math.round(100 + 800 * (RM ? 1 : rev));
  }

  // ------------------------------------------------------------ notify forms
  $$('.notify').forEach(f => f.addEventListener('submit', e => {
    e.preventDefault(); const em = $('input', f), out = $('.status', f);
    if (!em.checkValidity()) { out.textContent = 'Enter an email address like name@example.com.'; out.dataset.state = 'error'; em.focus(); return; }
    out.textContent = 'Thank you. This prototype sends nothing; the live store will write to you when it opens.'; out.dataset.state = 'ok';
  }));

  // ------------------------------------------------------------ menu and in-page links
  const menuBtn = $('.menu-btn'), menu = $('#menu');
  function setMenu(o) { if (menu.hidden === !o) return; menu.hidden = !o; menuBtn.setAttribute('aria-expanded', String(o)); menuBtn.textContent = o ? 'Close' : 'Menu'; document.body.classList.toggle('lock', o); }
  menuBtn.addEventListener('click', () => setMenu(menu.hidden));
  menu.addEventListener('click', e => { if (e.target.closest('a')) setMenu(false); });
  addEventListener('keydown', e => { if (e.key === 'Escape' && !menu.hidden) { setMenu(false); menuBtn.focus(); } });
  $$('a[href^="#"]:not([data-go])').forEach(a => a.addEventListener('click', e => {
    const t = document.getElementById(a.getAttribute('href').slice(1)); if (!t) return;
    e.preventDefault(); setMenu(false); scrollTo({ top: t.getBoundingClientRect().top + scrollY, behavior: RM ? 'auto' : 'smooth' });
    if (a.classList.contains('skip')) { t.setAttribute('tabindex', '-1'); t.focus({ preventScroll: true }); }
  }));

  // ------------------------------------------------------------ page scroll effects
  let pageRaf = 0, lastY = scrollY;
  function pageFrame() { pageRaf = 0; maniFrame(); zoomFrame(); stackFrame(); footFrame(); archLoad(); }
  addEventListener('scroll', () => {
    const dy = scrollY - lastY; lastY = scrollY;
    marqKick(dy); archRead(); archKick();
    if (!pageRaf) pageRaf = requestAnimationFrame(pageFrame);
  }, { passive: true });

  // ------------------------------------------------------------ start
  setLook(0);
  pickFilm();
  const relayout = () => {
    layout(); archLayout();
    fit($('.foot-mark span'), foot.clientWidth - 2 * parseFloat(getComputedStyle(foot).paddingLeft), 900);
    archRead(); cam = camT; archRender(); pageFrame();
  };
  let rt = 0;
  addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(() => { pickFilm(); relayout(); }, 80); });
  relayout();
  Promise.all(['900 100px Montserrat', '100 100px Montserrat', 'italic 200 100px Montserrat'].map(f => document.fonts.load(f))).then(relayout, () => {});
  addEventListener('load', relayout);
  readScroll(); P = pT; Q = qT; render(true);
})();

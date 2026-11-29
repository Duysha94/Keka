/* KEKA, Tilt. The logo's square is turned 15 degrees; the whole site is built on that one gesture. */
(() => {
  const { books, news } = window.KEKA_DATA;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const FINE = matchMedia('(pointer: fine)').matches;
  const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
  const ease = t => 1 - Math.pow(1 - t, 3);
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const TILT = 15;               // degrees, measured from the KEKA logo
  const SQUARE = 521.8 / 640;    // side of the logo's square relative to the logo image

  // ------------------------------------------------------------ opening: the film closes into the logo
  (function opening() {
    const wrap = $('.opening'), stage = $('.opening-stage'), film = $('.film'), mark = $('.mark'), copy = $('.opening-copy');
    const v = $('video', film), btn = $('.film-btn');
    let want = !RM, cur = '';
    const pick = () => {
      const k = innerHeight > innerWidth * 1.05 ? 'mobile' : 'desktop';
      if (k !== cur) { cur = k; v.poster = `media/lineup-${k}.jpg`; v.src = `media/lineup-${k}.mp4`; }
      sync();
    };
    const sync = () => {
      if (want) { const p = v.play(); p && p.catch(() => {}); } else v.pause();
      btn.setAttribute('aria-pressed', String(!want));
      $('.vh', btn).textContent = want ? 'Pause film' : 'Play film';
    };
    btn.addEventListener('click', () => { want = !want; sync(); });
    addEventListener('resize', pick);
    pick();
    if (RM) { wrap.classList.add('is-static'); return; }

    let raf = 0;
    const frame = () => {
      raf = 0;
      const r = wrap.getBoundingClientRect();
      const W = stage.clientWidth, H = stage.clientHeight;
      const travel = Math.max(1, r.height - H);
      const p = clamp(-r.top / (travel * .78), 0, 1), e = ease(p);
      const L = Math.min(W * (W < 700 ? .86 : .54), H * .72);   // logo size at rest
      const s = L * SQUARE;
      const w = W + (s - W) * e, h = H + (s - H) * e;
      film.style.width = w.toFixed(1) + 'px';
      film.style.height = h.toFixed(1) + 'px';
      film.style.transform = `translate(-50%, -50%) rotate(${(TILT * e).toFixed(2)}deg)`;
      mark.style.width = mark.style.height = L.toFixed(1) + 'px';
      const m = clamp((p - .55) / .45, 0, 1);
      mark.style.opacity = m.toFixed(3);
      mark.style.transform = `translate(-50%, -50%) scale(${(1.12 - .12 * ease(m)).toFixed(4)})`;
      stage.style.setProperty('--p', p.toFixed(3));
      copy.style.opacity = clamp((p - .8) / .2, 0, 1).toFixed(3);
      if (r.bottom > 0 && r.top < innerHeight) raf = requestAnimationFrame(frame);
    };
    const kick = () => { if (!raf) raf = requestAnimationFrame(frame); };
    addEventListener('scroll', kick, { passive: true });
    addEventListener('resize', kick);
    new IntersectionObserver(([en]) => { if (en.isIntersecting) kick(); }).observe(wrap);
    kick();
  })();

  // ------------------------------------------------------------ dialogs
  function Dlg(el) {
    let opener = null;
    const close = () => {
      if (!el.open) return;
      const done = () => { el.close(); opener && opener.focus && opener.focus({ preventScroll: true }); };
      if (RM) return done();
      el.classList.add('is-closing');
      setTimeout(() => { el.classList.remove('is-closing'); done(); }, 280);
    };
    el.addEventListener('cancel', e => { e.preventDefault(); close(); });
    el.addEventListener('click', e => { if (e.target.closest('[data-close]')) close(); });
    return { el, body: $('.dlg-body', el), close, open(html) { opener = document.activeElement; this.body.innerHTML = html; el.showModal(); this.body.scrollTop = 0; this.body.scrollLeft = 0; $('.dlg-close', el).focus({ preventScroll: true }); } };
  }

  // ------------------------------------------------------------ lookbooks: tilted covers that straighten into a book
  const deck = $('.deck');
  deck.innerHTML = books.map((b, i) => `
    <li><button type="button" class="cover" data-book="${i}">
      <span class="cover-frame"><img src="${b.photos[0][0]}" alt="" width="${b.photos[0][1]}" height="${b.photos[0][2]}" loading="lazy" draggable="false"></span>
      <span class="cover-title">${esc(b.title)}</span>
      <span class="cover-meta">${esc(b.season)}, ${b.photos.length} photographs</span>
    </button></li>`).join('');
  const viewer = Dlg($('#book'));
  function openBook(i, fromEl) {
    const b = books[i];
    const html = `
      <article class="book">
        <header class="book-head">
          <h2 id="book-title">${esc(b.title)}</h2>
          <p class="book-meta">${esc(b.season)}${b.where !== 'Lookbook' ? `, ${esc(b.where)}` : ''}</p>
          <p class="book-text">${esc(b.text)}</p>
          <p class="book-count"><span class="js-at">1</span> of ${b.photos.length}</p>
          <div class="book-nav"><button type="button" class="ico js-prev" aria-label="Previous photograph"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.4"/></svg></button><button type="button" class="ico js-next" aria-label="Next photograph"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="1.4"/></svg></button></div>
          ${i + 1 < books.length ? `<button type="button" class="next-book" data-book="${i + 1}">Next lookbook: ${esc(books[i + 1].title)}</button>` : ''}
        </header>
        <ol class="strip" tabindex="0" aria-label="${esc(b.title)} photographs">
          ${b.photos.map(([src, w, h], k) => `<li style="--ar:${(w / h).toFixed(4)}"><img src="${src}" alt="${esc(b.title)}, photograph ${k + 1}" width="${w}" height="${h}" ${k > 2 ? 'loading="lazy"' : ''} ${k === 0 ? 'class="lead"' : ''}></li>`).join('')}
        </ol>
      </article>`;
    const show = () => { viewer.open(html); wireBook(); };
    const img = fromEl && $('img', fromEl);
    if (document.startViewTransition && !RM && img && !viewer.el.open) {
      img.style.viewTransitionName = 'lead';
      const t = document.startViewTransition(() => { img.style.viewTransitionName = ''; show(); const lead = $('.lead', viewer.body); if (lead) lead.style.viewTransitionName = 'lead'; });
      t.finished.finally(() => { const lead = $('.lead', viewer.body); if (lead) lead.style.viewTransitionName = ''; });
    } else show();
  }
  function wireBook() {
    const strip = $('.strip', viewer.body), at = $('.js-at', viewer.body);
    const items = $$('li', strip);
    const current = () => {
      const vertical = strip.scrollHeight > strip.clientHeight + 4 && getComputedStyle(strip).overflowY !== 'visible' && strip.scrollWidth <= strip.clientWidth + 4;
      let best = 0, bd = Infinity;
      items.forEach((li, k) => { const d = vertical ? Math.abs(li.offsetTop - strip.scrollTop) : Math.abs(li.offsetLeft - strip.scrollLeft); if (d < bd) { bd = d; best = k; } });
      return best;
    };
    const go = d => { const k = clamp(current() + d, 0, items.length - 1); items[k].scrollIntoView({ behavior: RM ? 'auto' : 'smooth', inline: 'start', block: 'nearest' }); };
    strip.addEventListener('scroll', () => { at.textContent = current() + 1; }, { passive: true });
    $('.js-prev', viewer.body).addEventListener('click', () => go(-1));
    $('.js-next', viewer.body).addEventListener('click', () => go(1));
    strip.addEventListener('keydown', e => { if (e.key === 'ArrowRight' || e.key === 'ArrowDown') { e.preventDefault(); go(1); } if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') { e.preventDefault(); go(-1); } });
  }
  deck.addEventListener('click', e => { const b = e.target.closest('[data-book]'); if (b) openBook(+b.dataset.book, b); });
  $('#book').addEventListener('click', e => { const n = e.target.closest('.next-book'); if (n) openBook(+n.dataset.book); });
  // drag the deck sideways with a mouse
  (function dragDeck() {
    let d = null;
    deck.addEventListener('pointerdown', e => { if (e.pointerType === 'mouse' && e.button === 0) d = { x: e.clientX, s: deck.scrollLeft, moved: false }; });
    addEventListener('pointermove', e => { if (!d) return; const dx = e.clientX - d.x; if (Math.abs(dx) > 5) { d.moved = true; deck.classList.add('is-dragging'); } deck.scrollLeft = d.s - dx; });
    addEventListener('pointerup', () => { if (d && d.moved) { deck.addEventListener('click', stop, { capture: true, once: true }); } d = null; deck.classList.remove('is-dragging'); });
    const stop = e => { e.stopPropagation(); e.preventDefault(); };
  })();

  // ------------------------------------------------------------ make your mark
  (function mark() {
    const form = $('.make'), input = $('#mark-name'), canvas = $('#mark-canvas'), out = $('.mark-out'), saveImg = $('#mark-img');
    const picks = $('.mark-photos');
    const options = [{ src: '', label: 'White' }, ...books.map(b => ({ src: b.photos[0][0], label: b.title }))];
    let photo = options[1].src;
    picks.innerHTML = options.map((o, i) => `<label class="pick"><input type="radio" name="mark-photo" value="${i}" id="mp-${i}" ${i === 1 ? 'checked' : ''}><span>${o.src ? `<img src="${o.src}" alt="" width="60" height="60" loading="lazy">` : '<i></i>'}<em>${esc(o.label)}</em></span></label>`).join('');
    const imgs = {};
    const load = src => imgs[src] || (imgs[src] = new Promise(res => { if (!src) return res(null); const im = new Image(); im.onload = () => res(im); im.onerror = () => res(null); im.src = src; }));

    function split(name) {
      const clean = name.replace(/\s+/g, ' ').trim().slice(0, 24) || 'KEKA';
      const words = clean.split(' ');
      if (words.length >= 2) { const half = Math.ceil(words.length / 2); return [words.slice(0, half).join(' '), words.slice(half).join(' ')]; }
      const w = words[0]; const cut = Math.ceil(w.length / 2);
      return [w.slice(0, cut), w.slice(cut)];
    }
    async function draw() {
      await document.fonts.load('400 200px Tinos');
      const [a, b] = split(input.value).map(s => s.toUpperCase());
      const C = canvas.getContext('2d'), W = 1080, H = 1920;
      canvas.width = W; canvas.height = H;
      C.fillStyle = '#ffffff'; C.fillRect(0, 0, W, H);
      const cx = W / 2, cy = H * .44, L = W * .9, s = L * SQUARE;
      const im = await load(photo);
      C.save(); C.translate(cx, cy); C.rotate(TILT * Math.PI / 180);
      C.beginPath(); C.rect(-s / 2, -s / 2, s, s);
      if (im) {
        C.save(); C.clip();
        const k = Math.max(s * 1.45 / im.width, s * 1.45 / im.height);
        C.rotate(-TILT * Math.PI / 180);
        C.drawImage(im, -im.width * k / 2, -im.height * k * .42, im.width * k, im.height * k);
        C.restore();
      }
      C.lineWidth = 3; C.strokeStyle = '#000'; C.strokeRect(-s / 2, -s / 2, s, s);
      C.restore();
      // the two halves set like KE / KA: first line up and left, second down and right
      const maxW = L * .62;
      const size = t => { let f = 260; C.font = `400 ${f}px Tinos`; while (C.measureText(t).width > maxW && f > 60) { f -= 4; C.font = `400 ${f}px Tinos`; } return f; };
      const f = Math.min(size(a), size(b || a));
      C.font = `400 ${f}px Tinos`; C.fillStyle = '#000'; C.textBaseline = 'alphabetic';
      C.fillText(a, cx - L * .43, cy - L * .02);
      C.fillText(b, cx - L * .43 + Math.max(L * .2, L * .62 - C.measureText(b).width), cy - L * .02 + f * .9);
      C.font = '500 34px "Host Grotesk", Arial, sans-serif'; C.fillStyle = '#000';
      C.fillText('BE LIKE KEKA', 90, H - 150);
      C.fillStyle = '#6b6b6b'; C.fillText('keka.design', 90, H - 100);
      saveImg.src = canvas.toDataURL('image/png');
      saveImg.alt = `KEKA mark for ${input.value.trim() || 'KEKA'}`;
    }
    let t = 0;
    input.addEventListener('input', () => { clearTimeout(t); t = setTimeout(draw, 120); });
    picks.addEventListener('change', e => { photo = options[+e.target.value].src; draw(); });
    form.addEventListener('submit', e => { e.preventDefault(); draw(); out.classList.add('is-ready'); $('.mark-hint').hidden = false; });
    $('.js-copy').addEventListener('click', async e => {
      const b = e.currentTarget;
      try { await navigator.clipboard.writeText('#BeLikeKEKA keka.design'); b.textContent = 'Caption copied'; }
      catch (err) { b.textContent = 'Copy failed. The caption is #BeLikeKEKA keka.design'; }
    });
    draw();
  })();

  // ------------------------------------------------------------ news: a tilted window follows the cursor
  const list = $('.news-list'), peek = $('.peek');
  list.innerHTML = news.map((n, i) => `<li><button type="button" class="news-row" data-news="${i}"><time datetime="${n.date}">${esc(n.label)}</time><span class="news-title">${esc(n.title)}</span><img class="news-thumb" src="${n.cover}" alt="" width="400" height="600" loading="lazy"></button></li>`).join('');
  if (FINE && !RM) {
    let tx = 0, ty = 0, x = 0, y = 0, raf = 0, on = false;
    const loop = () => { x += (tx - x) * .16; y += (ty - y) * .16; peek.style.transform = `translate(${x.toFixed(1)}px, ${y.toFixed(1)}px) rotate(${TILT}deg)`; raf = on || Math.abs(tx - x) + Math.abs(ty - y) > .5 ? requestAnimationFrame(loop) : 0; };
    list.addEventListener('pointermove', e => { tx = e.clientX + 28; ty = e.clientY - 120; if (!raf) raf = requestAnimationFrame(loop); });
    list.addEventListener('pointerover', e => { const r = e.target.closest('.news-row'); if (!r) return; $('img', peek).src = news[+r.dataset.news].cover; peek.classList.add('is-on'); on = true; });
    list.addEventListener('pointerleave', () => { peek.classList.remove('is-on'); on = false; });
  }
  const reader = Dlg($('#article'));
  list.addEventListener('click', e => {
    const r = e.target.closest('[data-news]'); if (!r) return;
    const n = news[+r.dataset.news];
    reader.open(`<article class="read"><time datetime="${n.date}">${esc(n.label)}</time><h2 id="read-title">${esc(n.title)}</h2>
      <figure><img src="${n.cover}" alt="" width="800" height="1200"></figure>
      ${n.body.map(p => `<p>${esc(p)}</p>`).join('')}
      <p class="read-src"><a href="${n.url}" target="_blank" rel="noopener">Read on keka.design</a></p></article>`);
  });

  // ------------------------------------------------------------ store letter
  $('.store form').addEventListener('submit', e => {
    e.preventDefault();
    const em = $('input[type=email]', e.target), out = $('.store-status', e.target);
    if (!em.checkValidity()) { out.textContent = 'Enter an email address like name@example.com.'; out.dataset.state = 'error'; em.focus(); return; }
    out.textContent = 'Thank you. This prototype sends nothing; the live store will write to you first.'; out.dataset.state = 'ok';
  });

  // ------------------------------------------------------------ menu on phones
  const menuBtn = $('.menu-btn'), menu = $('#menu');
  const setMenu = o => { menu.hidden = !o; menuBtn.setAttribute('aria-expanded', String(o)); document.body.classList.toggle('menu-open', o); };
  menuBtn.addEventListener('click', () => setMenu(menu.hidden));
  menu.addEventListener('click', e => { if (e.target.closest('a')) setMenu(false); });
  addEventListener('keydown', e => { if (e.key === 'Escape' && !menu.hidden) { setMenu(false); menuBtn.focus(); } });
  $$('a[href^="#"]').forEach(a => a.addEventListener('click', e => {
    const t = document.getElementById(a.getAttribute('href').slice(1)); if (!t) return;
    e.preventDefault(); t.scrollIntoView({ behavior: RM ? 'auto' : 'smooth' });
  }));
})();

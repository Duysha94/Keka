/* KEKA, Drape: page content, fabric sources, lookbooks, news, the printed word. */
(() => {
  const { books, news } = window.KEKA_DATA;
  const D = window.Drape;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const clamp = (v, a, b) => Math.max(a, Math.min(b, v));

  // ------------------------------------------------------------ film sheet
  const v = $('.sheet video'), btn = $('.film-btn');
  let want = !RM, cur = '';
  const pick = () => { const k = innerHeight > innerWidth * 1.05 ? 'mobile' : 'desktop'; if (k !== cur) { cur = k; v.poster = `media/lineup-${k}.jpg`; v.src = `media/lineup-${k}.mp4`; } sync(); };
  const sync = () => { if (want) { const p = v.play(); p && p.catch(() => {}); } else v.pause(); btn.setAttribute('aria-pressed', String(!want)); $('.vh', btn).textContent = want ? 'Pause film' : 'Play film'; };
  btn.addEventListener('click', () => { want = !want; sync(); });
  addEventListener('resize', pick); pick();

  // ------------------------------------------------------------ printed text for fabric
  const DPR = Math.min(devicePixelRatio || 1, 2);
  function printed(el, paint) {
    const r = el.getBoundingClientRect();
    const scale = Math.min(DPR, 2048 / Math.max(r.width, r.height, 1));
    const c = document.createElement('canvas');
    c.width = Math.max(2, Math.round(r.width * scale)); c.height = Math.max(2, Math.round(r.height * scale));
    const x = c.getContext('2d'); x.scale(scale, scale);
    x.fillStyle = '#fff'; x.fillRect(0, 0, r.width, r.height);
    paint(x, r.width, r.height);
    return c;
  }
  function fitText(x, text, maxW, maxSize, weight, family) {
    let f = maxSize; x.font = `${weight} ${f}px ${family}`;
    while (x.measureText(text).width > maxW && f > 10) { f -= 2; x.font = `${weight} ${f}px ${family}`; }
    return f;
  }
  const DISPLAY = '"Darker Grotesque", "Arial Narrow", sans-serif';

  // ------------------------------------------------------------ lookbook prints on the line
  const line = $('.line');
  line.innerHTML = books.map((b, i) => {
    const [src, w, h] = b.photos[0];
    return `<li style="--ar:${(w / h).toFixed(4)}"><span class="peg" aria-hidden="true"></span><span class="peg peg-r" aria-hidden="true"></span>
      <button type="button" class="print" data-cloth="print" data-sheen="0.05" data-book="${i}" aria-label="Open the ${esc(b.title)} lookbook"><img src="${src}" alt="" width="${w}" height="${h}" loading="lazy" decoding="async"></button>
      <p class="print-cap"><b>${esc(b.title)}</b><span>${esc(b.season)}</span></p></li>`;
  }).join('');

  // ------------------------------------------------------------ fabric setup
  async function setupFabric() {
    if (!D.enabled) return;
    await document.fonts.ready;
    await Promise.all([document.fonts.load(`900 120px ${DISPLAY}`), document.fonts.load(`600 40px ${DISPLAY}`)]).catch(() => {});
    D.add($('.sheet')).setSource(v, true);
    const banner = $('.banner');
    const bc = D.add(banner);
    const paintBanner = () => bc.setSource(printed(banner, (x, w, h) => {
      const lines = ['Fashion as identity.', 'Form as freedom.'];
      const f = Math.min(fitText(x, lines[0], w * .9, h * .42, 900, DISPLAY), fitText(x, lines[1], w * .9, h * .42, 900, DISPLAY));
      x.font = `900 ${f}px ${DISPLAY}`; x.fillStyle = '#000'; x.textBaseline = 'alphabetic';
      x.fillText(lines[0], w * .05, h * .5 - f * .06);
      x.fillText(lines[1], w * .05, h * .5 + f * .74);
      x.font = `600 ${Math.max(12, f * .16)}px ${DISPLAY}`; x.fillText('KEKA', w * .05, h * .12);
    }));
    paintBanner(); new ResizeObserver(paintBanner).observe(banner);
    $$('.print').forEach(el => { const c = D.add(el); const img = $('img', el); const go = () => c.setSource(img); img.complete ? go() : img.addEventListener('load', go, { once: true }); img.loading = 'eager'; });
    const scarf = $('.scarf'), sc = D.add(scarf);
    const paintScarf = () => sc.setSource(printed(scarf, (x, w, h) => {
      const word = ($('#word').value.trim() || 'KEKA').toUpperCase();
      x.strokeStyle = '#000'; x.lineWidth = 2; x.strokeRect(w * .04, h * .04, w * .92, h * .92);
      x.setLineDash([6, 6]); x.strokeRect(w * .06, h * .06, w * .88, h * .88); x.setLineDash([]);
      const f = fitText(x, word, w * .8, h * .5, 900, DISPLAY);
      x.fillStyle = '#000'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.font = `900 ${f}px ${DISPLAY}`;
      x.fillText(word, w / 2, h * .5);
      x.font = `600 ${Math.max(12, w * .035)}px ${DISPLAY}`; x.fillText('printed on KEKA cloth', w / 2, h * .86);
    }));
    paintScarf(); new ResizeObserver(paintScarf).observe(scarf);
    let t = 0; $('#word').addEventListener('input', () => { clearTimeout(t); t = setTimeout(paintScarf, 80); });
    D.repaintScarf = paintScarf;
  }
  setupFabric();
  // the scarf's fallback text follows the word when fabric is off
  $('#word').addEventListener('input', () => { $('.scarf-word').textContent = ($('#word').value.trim() || 'KEKA').toUpperCase(); });
  $('.word-form').addEventListener('submit', e => { e.preventDefault(); $('.word-hint').hidden = false; });

  // ------------------------------------------------------------ dialogs
  function Dlg(el) {
    let opener = null;
    const close = () => { if (!el.open) return; const done = () => { el.close(); opener && opener.focus && opener.focus({ preventScroll: true }); }; if (RM) return done(); el.classList.add('is-closing'); setTimeout(() => { el.classList.remove('is-closing'); done(); }, 260); };
    el.addEventListener('cancel', e => { e.preventDefault(); close(); });
    el.addEventListener('click', e => { if (e.target.closest('[data-close]')) close(); });
    return { el, body: $('.dlg-body', el), close, open(html) { opener = document.activeElement; this.body.innerHTML = html; if (!el.open) el.showModal(); this.body.scrollTop = 0; $('.dlg-close', el).focus({ preventScroll: true }); } };
  }
  const viewer = Dlg($('#book')), reader = Dlg($('#article'));
  function openBook(i) {
    const b = books[i];
    viewer.open(`<article class="book"><header class="book-head">
        <h2 id="book-title">${esc(b.title)}</h2><p class="book-meta">${esc(b.season)}${b.where !== 'Lookbook' ? `, ${esc(b.where)}` : ''}</p>
        <p class="book-text">${esc(b.text)}</p><p class="book-count"><span class="js-at">1</span> of ${b.photos.length}</p>
        <div class="book-nav"><button type="button" class="ico js-prev" aria-label="Previous photograph"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="1.4"/></svg></button><button type="button" class="ico js-next" aria-label="Next photograph"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="1.4"/></svg></button></div>
        ${i + 1 < books.length ? `<button type="button" class="next-book" data-next="${i + 1}">Next: ${esc(books[i + 1].title)}</button>` : ''}
      </header><ol class="strip" tabindex="0" aria-label="${esc(b.title)} photographs">
      ${b.photos.map(([src, w, h], k) => `<li style="--ar:${(w / h).toFixed(4)}"><img src="${src}" alt="${esc(b.title)}, photograph ${k + 1}" width="${w}" height="${h}" ${k > 2 ? 'loading="lazy"' : ''}></li>`).join('')}</ol></article>`);
    const strip = $('.strip', viewer.body), items = $$('li', strip), at = $('.js-at', viewer.body);
    const current = () => { let best = 0, bd = Infinity; const horiz = strip.scrollWidth > strip.clientWidth + 4; items.forEach((li, k) => { const d = horiz ? Math.abs(li.offsetLeft - strip.scrollLeft) : Math.abs(li.offsetTop - viewer.body.scrollTop); if (d < bd) { bd = d; best = k; } }); return best; };
    const go = d => items[clamp(current() + d, 0, items.length - 1)].scrollIntoView({ behavior: RM ? 'auto' : 'smooth', inline: 'start', block: 'nearest' });
    strip.addEventListener('scroll', () => (at.textContent = current() + 1), { passive: true });
    $('.js-prev', viewer.body).addEventListener('click', () => go(-1));
    $('.js-next', viewer.body).addEventListener('click', () => go(1));
    strip.addEventListener('keydown', e => { if (e.key === 'ArrowRight') { e.preventDefault(); go(1); } if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); } });
  }
  line.addEventListener('click', e => { const b = e.target.closest('[data-book]'); if (b) openBook(+b.dataset.book); });
  $('#book').addEventListener('click', e => { const n = e.target.closest('[data-next]'); if (n) openBook(+n.dataset.next); });

  $('.news-list').innerHTML = news.map((n, i) => `<li><button type="button" class="news-row" data-news="${i}"><img src="${n.cover}" alt="" width="400" height="600" loading="lazy"><span><time datetime="${n.date}">${esc(n.label)}</time><span class="news-title">${esc(n.title)}</span></span></button></li>`).join('');
  $('.news-list').addEventListener('click', e => {
    const r = e.target.closest('[data-news]'); if (!r) return; const n = news[+r.dataset.news];
    reader.open(`<article class="read"><time datetime="${n.date}">${esc(n.label)}</time><h2 id="read-title">${esc(n.title)}</h2><figure><img src="${n.cover}" alt="" width="800" height="1200"></figure>${n.body.map(p => `<p>${esc(p)}</p>`).join('')}<p class="read-src"><a href="${n.url}" target="_blank" rel="noopener">Read on keka.design</a></p></article>`);
  });

  $('.store form').addEventListener('submit', e => {
    e.preventDefault(); const em = $('input[type=email]', e.target), out = $('.store-status', e.target);
    if (!em.checkValidity()) { out.textContent = 'Enter an email address like name@example.com.'; out.dataset.state = 'error'; em.focus(); return; }
    out.textContent = 'Thank you. This prototype sends nothing; the live store will write to you first.'; out.dataset.state = 'ok';
  });

  const menuBtn = $('.menu-btn'), menu = $('#menu');
  const setMenu = o => { menu.hidden = !o; menuBtn.setAttribute('aria-expanded', String(o)); document.body.classList.toggle('menu-open', o); };
  menuBtn.addEventListener('click', () => setMenu(menu.hidden));
  menu.addEventListener('click', e => { if (e.target.closest('a')) setMenu(false); });
  addEventListener('keydown', e => { if (e.key === 'Escape' && !menu.hidden) { setMenu(false); menuBtn.focus(); } });
  $$('a[href^="#"]').forEach(a => a.addEventListener('click', e => { const t = document.getElementById(a.getAttribute('href').slice(1)); if (!t) return; e.preventDefault(); t.scrollIntoView({ behavior: RM ? 'auto' : 'smooth' }); }));
})();

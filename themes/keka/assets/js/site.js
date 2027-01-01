/* KEKA theme script. Every part looks for its own markup and does nothing when it is absent.
   The bag talks to WooCommerce through its Store API. */
(() => {
  'use strict';
  const K = window.KEKA || { text: {} };
  const T = K.text || {};
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const FINE = matchMedia('(hover: hover) and (pointer: fine)').matches;
  const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
  const pad = n => String(n).padStart(2, '0');
  const ease = t => (t < .5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
  const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
  const json = sel => { const el = $(sel); try { return el ? JSON.parse(el.textContent) : null; } catch { return null; } };
  const main = $('main');
  const top = $('.top');
  // Scrolling costs one pass a frame. onLayout sets sizes, places measures where things stand on the page (both
  // only when the page is laid out), onScroll(dy, y) reads nothing and writes only what has changed.
  const onLayout = [], places = [], onScroll = [];
  // Asking the browser for these makes it lay the page out, so they are asked once: when the page has scrolled,
  // when the window has changed, when places are measured.
  let atY = scrollY, winH = innerHeight;
  addEventListener('scroll', () => { atY = scrollY; }, { passive: true });
  addEventListener('resize', () => { winH = innerHeight; });
  const placeOf = el => { const r = el.getBoundingClientRect(); return { y: r.top + atY, h: r.height }; };

  // ------------------------------------------------------------ header and menu
  const menuBtn = $('.menu-btn'), menu = $('#menu');
  // While the menu lies over the page, the page under it cannot be reached: not by Tab, not by a screen reader.
  const under = [main, $('.foot'), $('.skip')].filter(Boolean);
  function setMenu(o) { if (!menu || menu.hidden === !o) return; menu.hidden = !o; menuBtn.setAttribute('aria-expanded', String(o)); menuBtn.textContent = o ? (T.close || 'Close') : (T.menu || 'Menu'); document.body.classList.toggle('lock', o); under.forEach(el => { el.inert = o; }); }
  if (menuBtn && menu) {
    T.menu = menuBtn.textContent;
    menuBtn.addEventListener('click', () => setMenu(menu.hidden));
    menu.addEventListener('click', e => { if (e.target.closest('a')) setMenu(false); });
    addEventListener('keydown', e => { if (e.key === 'Escape' && !menu.hidden) { setMenu(false); menuBtn.focus(); } });
    // A phone turned on its side may show the whole menu in the header: the sheet closes.
    onLayout.push(() => { if (!menuBtn.offsetWidth) setMenu(false); });
  }
  const darkPage = document.body.classList.contains('keka-dark-page');
  if (darkPage) top.classList.add('dark');
  const darks = $$('[data-dark]');
  // The hairline that measures the page follows the scroll by itself where the browser can (site.css).
  const selfDrawn = !!(window.CSS && CSS.supports && CSS.supports('animation-timeline: scroll()'));
  let pageEnd = 0, darkAt = [], prog = -1, isDark = null;
  places.push(() => { pageEnd = document.documentElement.scrollHeight - winH; darkAt = darks.map(placeOf); });
  onScroll.push((dy, y) => {
    if (!selfDrawn) { const p = pageEnd > 0 ? Math.round(clamp(y / pageEnd, 0, 1) * 400) / 400 : 0; if (p !== prog) { prog = p; top.style.setProperty('--prog', p); } }
    if (!darkPage && darkAt.length) { const d = darkAt.some(a => a.y <= y + 60 && a.y + a.h > y + 60); if (d !== isDark) { isDark = d; top.classList.toggle('dark', d); } }
  });

  // ------------------------------------------------------------ reveals
  // A reveal starts a little before its block reaches the screen, and only when the reader will see it play.
  // Whatever would otherwise be caught half-drawn is simply there, already whole: a block the scroll is about
  // to reach faster than the reveal can finish, a block already on the screen, a block jumped over.
  // The pace is the distance covered over the last third of a second: a reader turning the wheel notch by notch
  // is slow, however quick each notch; a fling or a held key is fast.
  let trail = [], rvT = -1e9, rvY = atY;
  addEventListener('scroll', () => {
    const t = performance.now();
    if (t - rvT > 200) trail = [[Math.max(rvT, t - 300), rvY]]; // a new movement starts from where the page rested
    trail.push([t, atY]); rvT = t; rvY = atY;
    while (trail.length > 2 && t - trail[1][0] > 300) trail.shift();
  }, { passive: true });
  const pace = () => { const t = performance.now(); if (t - rvT > 200 || trail.length < 2) return 0; return Math.abs(atY - trail[0][1]) / Math.max(100, t - trail[0][0]); };
  const pending = new Set();
  const show = (el, now) => {
    if (!pending.delete(el)) return;
    if (io) io.unobserve(el);
    // Drawn whole at once; two frames later the block's own transitions (hover and the like) come back.
    if (now) { el.classList.add('now', 'in'); requestAnimationFrame(() => requestAnimationFrame(() => el.classList.remove('now'))); return; }
    const img = el.matches('.rv-up, .card') && $('img', el);
    if (img && !img.complete) {
      // Wait a moment for the photograph, never longer: an empty frame is better than a late page.
      let done = false; const go = () => { if (!done) { done = true; el.classList.add('in'); } };
      img.addEventListener('load', go, { once: true }); img.addEventListener('error', go, { once: true }); img.loading = 'eager'; setTimeout(go, 250);
    } else el.classList.add('in');
  };
  // Late: gone by, already in view while the page is moving, or arriving before the reveal could play out.
  const late = r => {
    if (r.bottom < 0) return true;
    const v = pace();
    if (v > .3 && r.top < winH * .9) return true;
    return v > .05 && (r.top - winH * .85) / v < 450;
  };
  // Blocks that come in together follow one another; a block that comes in alone does not wait.
  const reveal = list => {
    let k = 0;
    list.sort((a, b) => (a[0].compareDocumentPosition(b[0]) & 4 ? -1 : 1)).forEach(([el, r]) => {
      if (late(r)) return show(el, true);
      el.style.setProperty('--d', (Math.min(k++, 6) * .07).toFixed(2) + 's');
      show(el, false);
    });
  };
  const io = 'IntersectionObserver' in window ? new IntersectionObserver(es => reveal(es.filter(en => en.isIntersecting || en.boundingClientRect.bottom < 0).map(en => [en.target, en.boundingClientRect])), { rootMargin: '0px 0px 20% 0px' }) : null;
  // An observer only speaks when a block crosses the edge it watches; a block jumped over in one frame never
  // crosses it. When the scroll settles, everything that should be visible by now is made visible.
  let sweepT = 0;
  const sweep = () => { const due = [...pending].map(el => [el, el.getBoundingClientRect()]).filter(([, r]) => r.top < winH * 1.2); if (due.length) reveal(due); };
  addEventListener('scroll', () => { if (!pending.size) return; clearTimeout(sweepT); sweepT = setTimeout(sweep, 90); }, { passive: true });

  // ------------------------------------------------------------ photographs, in time
  // Which file to take is written in the page (sizes); here only the moment is chosen. Pictures this screen does
  // not show at all are left alone.
  const load = (i, calm) => { if (i.loading !== 'lazy' || !i.offsetWidth) return; if (calm) i.fetchPriority = 'low'; i.loading = 'eager'; };
  // They start loading well before they are reached, and once the page has settled the rest follow a few at a
  // time, so even a fast scroll does not land on an empty frame.
  const early = 'IntersectionObserver' in window ? new IntersectionObserver(es => es.forEach(en => { if (en.isIntersecting) { load(en.target); early.unobserve(en.target); } }), { rootMargin: '0px 0px 300% 0px' }) : null;
  const later = f => ('requestIdleCallback' in window ? requestIdleCallback(f, { timeout: 900 }) : setTimeout(f, 250));
  const thrifty = () => { const c = navigator.connection; return !!c && (c.saveData || /(^|-)2g$/.test(c.effectiveType || '')); };
  const prefetch = () => {
    const rest = $$('main img[loading="lazy"]');
    if (thrifty() || !rest.length || rest.length > 60) return;
    let k = 0;
    const next = () => { rest.slice(k, k += 3).forEach(i => load(i, true)); if (k < rest.length) later(next); };
    setTimeout(() => later(next), 1200);
  };
  function watch() {
    $$('.rv,.rv-line, .rv-up, .camp-ph, .card').filter(el => !el.classList.contains('in')).forEach(el => { if (io) { pending.add(el); io.observe(el); } else el.classList.add('in'); });
    if (early) $$('main img[loading="lazy"]').forEach(img => early.observe(img));
    window.KEKA_ON = true;
  }

  // ------------------------------------------------------------ the running line and the footer logo
  const marq = $('.marq-in');
  if (marq && !RM) {
    let anim = null, mv = 1, mraf = 0, at = { y: 0, h: 0 };
    places.push(() => { at = placeOf(marq); });
    onScroll.push((dy, y) => {
      if (at.y + at.h < y || at.y > y + winH) return;
      anim = anim || marq.getAnimations()[0]; if (!anim) return;
      mv = clamp(1 + dy * .12, -5, 7);
      if (!mraf) mraf = requestAnimationFrame(function step() { mv += (1 - mv) * .05; anim.playbackRate = mv; if (Math.abs(mv - 1) > .02) mraf = requestAnimationFrame(step); else { anim.playbackRate = 1; mraf = 0; } });
    });
  }
  const footMark = $('.foot-mark'), foot = $('.foot');
  if (footMark && main && !RM) {
    let end = 0, tall = 1, rev = -1;
    places.push(() => { const m = placeOf(main); end = m.y + m.h; tall = foot.offsetHeight || 1; });
    onScroll.push((dy, y) => { const r = Math.round(clamp((y + winH - end) / tall, 0, 1) * 250) / 250; if (r !== rev) { rev = r; footMark.style.setProperty('--rev', r); } });
  }
  // The footer is uncovered from under the page only when all of it fits below the header; the mark gives way
  // first. Otherwise it scrolls with the page, so nothing in it is ever hidden behind the header.
  // Tabbing into the footer while the page still lies over it: go to the end, so the focus is seen.
  if (foot) foot.addEventListener('focusin', () => { if (foot.classList.contains('stick') && atY + winH < document.documentElement.scrollHeight - 2) scrollTo({ top: document.documentElement.scrollHeight, behavior: 'instant' }); });
  const footLogo = footMark && $('svg', footMark);
  if (foot && footLogo) onLayout.push(() => {
    foot.classList.remove('stick'); footMark.style.removeProperty('--fh');
    const avail = winH - Math.max(0, top ? top.getBoundingClientRect().bottom : 0) - 4, over = foot.offsetHeight - avail;
    const h = footLogo.getBoundingClientRect().height;
    if (over > 0 && h - over >= 72) footMark.style.setProperty('--fh', Math.floor(h - over) + 'px');
    if (over <= 0 || h - over >= 72) foot.classList.add('stick');
  });

  // ------------------------------------------------------------ dialogs
  // With back, the Back button of a phone closes the window and stays on the page.
  function Dlg(el, back) {
    if (!el) return null;
    let opener = null, step = false;
    const close = gone => {
      if (!el.open || el.classList.contains('is-closing')) return;
      if (step) { step = false; if (gone !== true) history.back(); }
      const done = () => { el.close(); document.body.classList.remove('lock'); if (opener && opener.focus) opener.focus({ preventScroll: true }); };
      if (RM) return done();
      el.classList.add('is-closing'); setTimeout(() => { el.classList.remove('is-closing'); done(); }, 300);
    };
    el.addEventListener('cancel', e => { e.preventDefault(); close(); });
    el.addEventListener('click', e => { if (e.target.closest('[data-close]') || e.target === el) close(); });
    if (back) addEventListener('popstate', () => { if (step) close(true); });
    return { el, close, open() { opener = document.activeElement; if (!el.open) { el.showModal(); document.body.classList.add('lock'); if (back) { step = true; history.pushState({ keka: 'window' }, ''); } } const c = $('.dlg-close', el); if (c) c.focus({ preventScroll: true }); } };
  }

  // ------------------------------------------------------------ one press, one answer
  // What a button has done is said aloud to those who do not see it.
  const voice = document.createElement('p');
  voice.className = 'vh voice'; voice.setAttribute('role', 'status'); document.body.append(voice);
  const say = words => { voice.textContent = ''; setTimeout(() => { voice.textContent = words; }, 60); };
  // While the answer is on its way the button takes no second press; then it tells the result and, after three
  // seconds, says its own word again.
  function press(btn, job, done, wait) {
    if (btn._busy) return Promise.resolve();
    const word = btn.firstChild;
    btn._word = btn._word || word.textContent; btn._busy = true; clearTimeout(btn._back);
    btn.setAttribute('aria-busy', 'true'); if (wait) word.textContent = wait;
    const end = words => { btn._busy = false; btn.removeAttribute('aria-busy'); word.textContent = words || btn._word; if (words) { say(words); btn._back = setTimeout(() => { word.textContent = btn._word; }, 3000); } };
    return job().then(() => end(done), err => { end(done ? T.error || 'Error' : ''); if (!done) throw err; });
  }

  // ------------------------------------------------------------ the bag (WooCommerce Store API)
  const bagBtn = $('.bag-btn'), bagN = $('.bag-n'), bagDlg = Dlg($('#bag'));
  let nonce = K.nonce || '';
  async function store(path, body, again) {
    const res = await fetch(K.store + path, {
      method: body ? 'POST' : 'GET', credentials: 'same-origin',
      headers: Object.assign({ 'Content-Type': 'application/json' }, nonce ? { Nonce: nonce } : {}),
      body: body ? JSON.stringify(body) : undefined
    });
    const n = res.headers.get('Nonce'); if (n) nonce = n;
    const data = await res.json().catch(() => ({}));
    // A page from the cache carries an old key; the answer brings a fresh one, so ask once more with it.
    if (!res.ok && body && n && !again && /nonce/.test(data.code || '')) return store(path, body, true);
    if (!res.ok) throw new Error(data && data.message ? data.message : res.statusText);
    return data;
  }
  const money = (minor, t) => {
    const u = +t.currency_minor_unit || 0, v = (+minor || 0) / Math.pow(10, u);
    const [i, d] = v.toFixed(u).split('.');
    return (t.currency_prefix || '') + i.replace(/\B(?=(\d{3})+(?!\d))/g, t.currency_thousand_separator || ',') + (d ? (t.currency_decimal_separator || '.') + d : '') + (t.currency_suffix || '');
  };
  function bump() { if (!bagBtn) return; bagBtn.classList.remove('bump'); void bagBtn.offsetWidth; bagBtn.classList.add('bump'); }
  function count(cart) { if (bagN && cart) bagN.textContent = cart.items_count || 0; }
  // WooCommerce's own blocks and extensions hear that the bag has changed.
  const tell = what => document.body.dispatchEvent(new CustomEvent('wc-blocks_' + what + '_cart', { bubbles: true, cancelable: true }));
  async function addToBag(id, attr, value, n = 1) {
    const body = { id: +id, quantity: n || 1 };
    if (attr) body.variation = [{ attribute: attr, value: value }];
    const cart = await store('cart/add-item', body);
    count(cart); bump(); tell('added_to');
    return cart;
  }
  function renderBag(cart) {
    const list = $('.bag-list', bagDlg.el), items = cart.items || [];
    list.innerHTML = items.map(it => {
      const img = it.images && it.images[0] ? `<img src="${esc(it.images[0].thumbnail || it.images[0].src)}" alt="" loading="lazy">` : '';
      const size = (it.variation || []).map(v => esc(v.value)).join(', ');
      return `<li data-key="${esc(it.key)}"><a class="ph" href="${esc(it.permalink)}" tabindex="-1" aria-hidden="true">${img}</a><div><a href="${esc(it.permalink)}"><b>${esc(it.name)}</b></a><span>${size ? (T.size || 'Size') + ' ' + size + (it.quantity > 1 ? ' × ' + it.quantity : '') : (it.quantity > 1 ? '× ' + it.quantity : '')}</span><br><span>${money(it.prices.price * it.quantity, it.prices)}</span></div><button type="button" class="rm">${esc(T.remove || 'Remove')}<span class="vh"> ${esc(it.name)}</span></button></li>`;
    }).join('');
    $('.bag-empty', bagDlg.el).hidden = items.length > 0;
    $('.bag-sum', bagDlg.el).hidden = items.length === 0;
    $('.bag-checkout', bagDlg.el).hidden = items.length === 0;
    // The sum of the lines above, in the prices shown there (with tax where the shop shows prices with tax).
    if (cart.totals) $('.bag-total', bagDlg.el).textContent = money(items.reduce((sum, it) => sum + it.prices.price * it.quantity, 0), cart.totals);
    count(cart);
  }
  if (bagBtn && bagDlg && K.store) {
    // The number in a cached page is somebody else's: with something in the bag, ask the shop.
    if (/(^|;\s*)woocommerce_items_in_cart=[1-9]/.test(document.cookie)) addEventListener('load', () => later(() => store('cart').then(count, () => {})));
    bagBtn.addEventListener('click', async () => { setMenu(false); bagDlg.open(); try { renderBag(await store('cart')); } catch { /* the drawer still opens */ } });
    $('.bag-list', bagDlg.el).addEventListener('click', async e => {
      const li = e.target.closest('li'); if (!li || !e.target.closest('.rm')) return;
      if (li._gone) return;
      li._gone = true;
      try { renderBag(await store('cart/remove-item', { key: li.dataset.key })); tell('removed_from'); $('.dlg-close', bagDlg.el).focus(); } catch { li._gone = false; }
    });
  }

  // On the pages of the bag and the checkout WooCommerce changes the bag itself: the number at the top follows.
  if (document.body.matches('.woocommerce-cart, .woocommerce-checkout')) window.addEventListener('load', () => {
    const d = window.wp && wp.data, bag = d && d.select('wc/store/cart');
    if (bag && bag.getCartData) d.subscribe(() => { const n = bag.getCartData().itemsCount; if (bagN && bag.hasFinishedResolution('getCartData') && bagN.textContent !== String(n)) bagN.textContent = n; });
  });

  // Quick sizes, on the cards and in the line-up: Add opens the sizes, a size goes to the bag. The focus comes back
  // to Add, which says what was added.
  document.addEventListener('click', e => {
    const add = e.target.closest('button.pcard-add, button.piece-add');
    if (add) {
      if (add.dataset.simple) { if (K.store) press(add, () => addToBag(add.dataset.simple === '1' ? add.closest('[data-id]').dataset.id : add.dataset.simple), T.added || 'Added'); return; }
      const sizes = add.nextElementSibling, open = sizes.hidden;
      sizes.hidden = !open; add.setAttribute('aria-expanded', String(open));
      if (open) { const first = $('button:not(:disabled)', sizes); if (first) first.focus({ preventScroll: true }); }
      return;
    }
    const size = e.target.closest('.pcard-sizes button, .piece-sizes button');
    if (!size || !K.store) return;
    const box = size.parentElement, btn = box.previousElementSibling;
    if (btn._busy) return;
    box.hidden = true; btn.setAttribute('aria-expanded', 'false'); btn.focus({ preventScroll: true });
    press(btn, () => addToBag(size.dataset.id, size.dataset.attr, size.dataset.value), `${T.added || 'Added'}, ${size.textContent}`);
  });

  // The product form is WooCommerce's own; the row of sizes lies over its list, and the two are kept together, so
  // WooCommerce's script and its extensions know what is chosen. The size goes to the bag without leaving the page.
  const cartForm = $('.keka-cart form.cart');
  if (cartForm && K.store) {
    const msg = $('.add-msg', cartForm), addBtn = $('.single_add_to_cart_button', cartForm), bar = $('.buybar'), buy = bar && $('.js-buy', bar);
    const sized = $('input[name=keka_size]', cartForm), list = $('table.variations select', cartForm), one = () => $('input[name=keka_size]:checked', cartForm);
    const name = addBtn.textContent, put = (b, t) => { if (!b || b._busy) return; b._word = t; clearTimeout(b._back); b.firstChild.textContent = t; };
    const word = () => { const no = stop(); put(addBtn, no && one() ? no : name); put(buy, no || T.add || 'Add to bag'); };
    const ask = () => { const f = $('input[name=keka_size]:not(:disabled)', cartForm); if (f) f.focus({ preventScroll: true }); };
    // What stands in the way of the bag: no size, or one that is sold out.
    const stop = () => { const r = one(); return sized && !r ? T.choose || 'Choose a size' : r && 'out' in r.dataset ? T.sold || 'Sold out' : ''; };
    const add = async () => {
      // An extension has put a field of its own into the form: the whole form goes the ordinary way, with it.
      if ([...new FormData(cartForm).keys()].some(k => !/^(attribute_|keka_size$|add-to-cart$|product_id$|variation_id$|quantity$)/.test(k))) { HTMLFormElement.prototype.submit.call(cartForm); return new Promise(() => {}); }
      const r = one(), n = cartForm.elements.quantity;
      return addToBag(r ? r.dataset.id : addBtn.value, r ? r.dataset.attr.replace(/^attribute_/, '') : '', r ? r.value : '', n ? +n.value : 1);
    };
    cartForm.noValidate = true;
    cartForm.addEventListener('change', e => {
      const r = e.target.closest('input[name=keka_size]'); if (!r) return;
      msg.textContent = ''; word();
      if (list) { list.value = r.value; list.dispatchEvent(new Event('change', { bubbles: true })); }
    });
    // The line at the bottom of a phone: there while neither the button itself nor the footer is on the screen.
    if (bar && 'IntersectionObserver' in window) {
      const seen = new Set(), eye = new IntersectionObserver(es => { es.forEach(en => (en.isIntersecting ? seen.add(en.target) : seen.delete(en.target))); const on = !seen.size; bar.classList.toggle('on', on); bar.inert = !on; });
      [addBtn, foot].forEach(el => el && eye.observe(el));
      word();
      buy.addEventListener('click', () => {
        if (!stop()) return press(buy, add, T.added || 'Added');
        $('#keka-sizes', cartForm).scrollIntoView({ block: 'center', behavior: RM ? 'auto' : 'smooth' }); ask();
      });
    }
    // Before WooCommerce's script, which answers a press without a size with the browser's own alert.
    cartForm.addEventListener('click', async e => {
      if (!e.target.closest('.single_add_to_cart_button')) return;
      e.preventDefault(); e.stopPropagation();
      if (addBtn._busy) return;
      const no = stop(), r = one();
      if (no) { msg.textContent = no; if (!r) ask(); return; }
      try {
        await press(addBtn, add, '');
        msg.textContent = (T.added || 'Added') + (r ? ', ' + (T.size || 'size') + ' ' + r.nextElementSibling.textContent : '') + '.';
      } catch (err) { msg.textContent = err.message || T.error; }
    }, true);
  }

  // the size guide opens over the piece; without the script its link leads to the page
  const guide = Dlg($('#size-guide'), true);
  if (guide) document.addEventListener('click', e => { if (e.target.closest('.guide-link')) { e.preventDefault(); guide.open(); } });

  // ------------------------------------------------------------ contact: a link chooses the subject of the form
  document.addEventListener('click', e => {
    const a = e.target.closest('a[data-topic]'), box = a && $('#enquiry'); if (!box) return;
    const list = $$('select', box).find(s => [...s.options].some(o => o.value === a.dataset.topic || o.text === a.dataset.topic)); if (!list) return;
    list.value = [...list.options].find(o => o.value === a.dataset.topic || o.text === a.dataset.topic).value;
    // No "change" is sent: Contact Form 7 answers it by marking the empty fields above in red.
    // On a phone the field is left alone: the keyboard would cover the form before it is read.
    if (FINE) setTimeout(() => { const f = $$('input:not([type=hidden]), textarea', box).find(i => i.offsetWidth && !i.value); if (f) f.focus({ preventScroll: true }); }, 60);
  });

  // ------------------------------------------------------------ newsletter (when no plugin form is set)
  $$('form.notify:not(.find)').forEach(f => f.addEventListener('submit', async e => {
    e.preventDefault();
    const em = $('input[type=email]', f), out = $('.status', f), btn = $('button[type=submit]', f);
    if (btn._busy) return;
    if (!em.checkValidity()) { out.textContent = T.bademail; out.dataset.state = 'error'; em.focus(); return; }
    out.textContent = '';
    try {
      await press(btn, async () => {
        const res = await fetch(K.subscribe, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email: em.value, website: (f.elements.website || {}).value || '' }) });
        if (!res.ok) throw new Error();
      }, '', T.sending || 'Sending');
      out.textContent = T.thanks; out.dataset.state = 'ok'; em.value = '';
    } catch { out.textContent = T.error; out.dataset.state = 'error'; }
  }));

  // ------------------------------------------------------------ a picture that follows the cursor over a list
  $$('.cats').forEach(list => {
    const peek = list.parentElement.querySelector('.peek'); if (!FINE || !peek) return;
    const img = $('img', peek); let px = 0, py = 0, tx = 0, ty = 0, raf = 0;
    const off = () => peek.classList.remove('on');
    list.addEventListener('pointermove', e => {
      const a = e.target.closest('a[data-peek]'); if (!a || !a.dataset.peek) return off();
      if (img.getAttribute('src') !== a.dataset.peek) img.src = a.dataset.peek;
      tx = e.clientX + 32; ty = e.clientY - peek.offsetHeight / 2;
      if (!peek.classList.contains('on')) { px = tx; py = ty; peek.classList.add('on'); }
      if (!raf) raf = requestAnimationFrame(function step() { const k = RM ? 1 : .16; px += (tx - px) * k; py += (ty - py) * k; peek.style.transform = `translate3d(${px.toFixed(1)}px,${py.toFixed(1)}px,0)`; raf = Math.abs(tx - px) + Math.abs(ty - py) > .5 ? requestAnimationFrame(step) : 0; });
    });
    list.addEventListener('pointerleave', off);
  });

  // ------------------------------------------------------------ rails you can drag
  $$('.rail').forEach(rail => {
    const sec = rail.closest('section'), bar = sec && $('.rail-bar span', sec), prev = sec && $('.js-rprev', sec), next = sec && $('.js-rnext', sec);
    const sync = () => {
      const max = rail.scrollWidth - rail.clientWidth || 1, frac = rail.clientWidth / rail.scrollWidth;
      if (bar) bar.style.transform = `translateX(${(rail.scrollLeft / max) * (1 - frac) * 100}%) scaleX(${frac.toFixed(4)})`;
      if (prev) prev.disabled = rail.scrollLeft < 4;
      if (next) next.disabled = rail.scrollLeft > max - 4;
    };
    rail.addEventListener('scroll', sync, { passive: true });
    const step = d => rail.scrollBy({ left: d * rail.clientWidth * .75, behavior: RM ? 'auto' : 'smooth' });
    if (prev) prev.addEventListener('click', () => step(-1));
    if (next) next.addEventListener('click', () => step(1));
    let rd = null;
    rail.addEventListener('pointerdown', e => { if (e.pointerType !== 'mouse' || e.button !== 0 || e.target.closest('button')) return; rd = { x: e.clientX, s: rail.scrollLeft, moved: 0 }; });
    addEventListener('pointermove', e => { if (!rd) return; const dx = e.clientX - rd.x; rd.moved = Math.max(rd.moved, Math.abs(dx)); if (rd.moved > 4) { rail.classList.add('grabbing'); rail.scrollLeft = rd.s - dx; } });
    addEventListener('pointerup', () => { if (!rd) return; const moved = rd.moved; rd = null; rail.classList.remove('grabbing'); if (moved > 4) { const block = e => { e.preventDefault(); e.stopPropagation(); }; rail.addEventListener('click', block, { capture: true, once: true }); setTimeout(() => rail.removeEventListener('click', block, { capture: true }), 50); } });
    onLayout.push(sync);
  });

  // On a phone the photographs of a piece are a strip to be moved sideways; with a keyboard it is moved by the arrows.
  const strip = $('.gal');
  if (strip) onLayout.push(() => { if (strip.scrollWidth > strip.clientWidth + 1) strip.tabIndex = 0; else strip.removeAttribute('tabindex'); });

  // ------------------------------------------------------------ the pair drifts at two speeds
  const drifts = $$('.drift');
  if (drifts.length && !RM) {
    let at = [];
    places.push(() => { at = drifts.map(el => placeOf(el.parentElement)); });
    onScroll.push((dy, y) => drifts.forEach((el, k) => { const r = at[k]; if (r.y + r.h < y - 200 || r.y > y + winH + 200) return; const off = (r.y - y + r.h / 2 - winH / 2) * (k % 2 ? -.1 : .05); el.style.transform = `translate3d(0,${off.toFixed(1)}px,0)`; }));
  }

  // ------------------------------------------------------------ news cards laid one over the other
  $$('.stack').forEach(stack => {
    const cards = $$('.card-in', stack), was = cards.map(() => 0), row = cards.map(c => c.parentElement.classList.contains('is-row'));
    let tops = [], list = false;
    // Where each card would lie if it did not stick: the list's top and the heights before it.
    places.push(() => { let y = placeOf(stack).y; list = innerWidth < 900; tops = []; [...stack.children].forEach(c => { if (c.classList.contains('card')) tops.push(y); y += c.offsetHeight; }); });
    onScroll.push((dy, y) => cards.forEach((c, k) => {
      if (k + 1 >= cards.length) return;
      // On a phone the older stories are a plain list: they lie still.
      const p = list && row[k] ? 0 : Math.round(clamp(1 - (tops[k + 1] - y) / winH, 0, 1) * 500) / 500;
      if (p === was[k]) return;
      was[k] = p; c.style.transform = p > 0 ? `scale(${(1 - .06 * p).toFixed(4)})` : ''; c.style.setProperty('--dim', (.65 * p).toFixed(3));
    }));
  });

  // ------------------------------------------------------------ the film, then the line-up
  let filmIsReady = () => {};
  const filmReady = new Promise(r => { filmIsReady = r; });
  const walk = $('.walk');
  if (walk) walkScene(walk, json('.keka-walk-data') || { looks: [], film: {} });
  else filmIsReady();
  function walkScene(root, data) {
    const stage = $('.stage', root), film = $('.film', root), video = $('video', film), intro = $('.intro', root);
    const looks = data.looks || [], N = looks.length, INTRO = 1, STEP = .72, TAIL = .35;
    // After the last look everyone comes out once more and stands together: the finale.
    const FIN = data.finale && N > 1 ? .95 : 0;
    const fbtn = $('.film-btn', film);
    // The page asked for the film while it was being read (video[data-k]); here it only changes when the screen
    // turns. The film shows itself once its first frame is really drawn, over the same frame as a still. With the
    // data saver on, or reduced motion, the still stays and the film is fetched by its Play button.
    const kind = () => (innerHeight > innerWidth * 1.05 && data.film.mobile ? 'mobile' : 'desktop');
    let wantFilm = !RM && !(navigator.connection && navigator.connection.saveData), filmKind = video.dataset.k || '';
    const shown = () => { if (!film.classList.contains('live')) film.classList.add('live'); filmIsReady(); };
    const onFrame = () => (video.requestVideoFrameCallback ? video.requestVideoFrameCallback(shown) : shown());
    video.addEventListener('playing', onFrame);
    video.addEventListener('timeupdate', () => { if (video.currentTime > 0) shown(); });
    video.addEventListener('error', filmIsReady);
    if (!video.paused && video.readyState > 2) onFrame();
    const pickFilm = () => {
      const k = kind();
      if (k !== filmKind && (wantFilm || filmKind)) {
        filmKind = k;
        const src = k === 'mobile' ? data.film.mobile : data.film.desktop;
        if (src) { video.src = src; video.preload = 'auto'; }
      }
      if (!video.getAttribute('src')) filmIsReady();
      syncFilm();
    };
    let filmGone = false;
    const syncFilm = () => { if (wantFilm && !filmGone && video.src) { const p = video.play(); if (p) p.catch(() => {}); } else video.pause(); fbtn.setAttribute('aria-pressed', String(!wantFilm)); fbtn.textContent = wantFilm ? (T.pause || 'Pause') : (T.play || 'Play'); };
    fbtn.addEventListener('click', () => { wantFilm = !wantFilm; pickFilm(); });
    addEventListener('resize', pickFilm);
    pickFilm();
    if (!N) return;

    const line = $('.line', root), look = $('.look', root), index = $('.index', root), live = $('#look-live'), hint = $('.walk-hint', root);
    const rwSvg = $('.runway', root), rwFloor = $('.rw-floor', root), rwEdge = $('.rw-edge', root), backdrop = $('.backdrop', root);
    line.innerHTML = looks.map((l, i) => `<div class="fig" data-i="${i}"><img class="refl" src="${esc(l.cut[0])}" alt="" decoding="async" draggable="false"><img class="cast" src="${esc(l.cut[0])}" alt="" decoding="async" draggable="false"><span class="shadow"></span><img class="fig-im" src="${esc(l.cut[0])}" alt="" width="${l.cut[1]}" height="${l.cut[2]}" decoding="async" draggable="false"></div>`).join('');
    const figs = $$('.fig', line);
    index.innerHTML = looks.map((l, i) => `<li><button type="button" data-go="${i}" aria-label="${esc(l.name)}"><img src="${esc(l.cut[0])}" alt="" width="${Math.round(50 * l.cut[1] / l.cut[2])}" height="50" decoding="async"></button></li>`).join('');
    let G = null, secTop = 0, P = 0, pT = 0, Q = 0, qT = 0, R = 0, rT = 0, cur = -1;
    function layout() {
      const W = stage.clientWidth, H = stage.clientHeight, mob = W < 900, hh = 60;
      if (!mob) G = { W, H, mob, a: .62, frontX: W * .47, vpX: W * .86, floorY: H * .905, horizonY: H * .5, frontH: H * .765 };
      else {
        // The panel under the models keeps one height, the tallest any look needs: the floor never moves.
        const was = cur; look.style.minHeight = '';
        let tall = 0;
        for (let i = 0; i < N; i++) { setLook(i); tall = Math.max(tall, look.offsetHeight); }
        look.style.minHeight = tall + 'px'; setLook(was < 0 ? 0 : was);
        const floor = H - tall - 10; G = { W, H, mob, a: 1.12, frontX: W * .36, vpX: W * .86, floorY: floor, horizonY: hh + (floor - hh) * .36, frontH: (floor - hh - 8) * .95 };
      }
      if (!mob) look.style.minHeight = '';
      if (FIN) family(hh);
      figs.forEach((f, i) => { const w = G.frontH * looks[i].cut[1] / looks[i].cut[2]; f._w = w; f.style.width = w + 'px'; f.style.height = G.frontH + 'px'; });
      const ar = kind() === 'mobile' ? 9 / 16 : 16 / 9;
      const fw = mob ? W * .17 : clamp(W * .15, 150, 250), fh = fw / ar;
      G.film = { x: G.vpX - fw / 2, y: G.horizonY - fh, w: fw, h: fh };
      // The runway: from the door at the far end to the front edge, lit, and dissolving into the distance.
      const nearL = G.frontX - W * (mob ? .5 : .3), nearR = G.frontX + W * (mob ? .5 : .3), farL = G.film.x, farR = G.film.x + fw;
      rwSvg.setAttribute('viewBox', `0 0 ${W} ${H}`);
      if (rwFloor) rwFloor.setAttribute('d', `M${farL},${G.horizonY} L${farR},${G.horizonY} L${nearR},${H} L${nearL},${H} Z`);
      if (rwEdge) rwEdge.setAttribute('d', `M${farL},${G.horizonY} L${nearL},${H} M${farR},${G.horizonY} L${nearR},${H}`);
      $$('.rw-g', root).forEach(g => { g.setAttribute('y1', G.horizonY); g.setAttribute('y2', H); });
      // The hall's light follows the scene: shade at the far end, a pool of light where the front model stands.
      stage.style.setProperty('--hz', G.horizonY.toFixed(0) + 'px'); stage.style.setProperty('--vx', G.vpX.toFixed(0) + 'px');
      stage.style.setProperty('--fx', G.frontX.toFixed(0) + 'px'); stage.style.setProperty('--fy', G.floorY.toFixed(0) + 'px');
      // The house's mark on the back wall, where the film was: the door the line-up walks out of.
      if (backdrop) {
        const bw = Math.min(fh * (mob ? .95 : 1.4), (G.horizonY - hh) * .8);
        backdrop.style.width = bw.toFixed(0) + 'px';
        backdrop.style.transform = `translate3d(${(G.vpX - bw / 2).toFixed(1)}px,${(G.horizonY - bw * 1.02 - fh * .12).toFixed(1)}px,0)`;
      }
      root.style.height = (H * (1 + INTRO + STEP * (N - 1) + FIN + TAIL)) + 'px';
      lastQ = -1;
    }
    places.push(() => { if (G) { secTop = placeOf(root).y; read(atY); render(true); } });
    const END = INTRO + STEP * (N - 1);
    const read = page => { const y = page - secTop; qT = clamp(y / (INTRO * G.H), 0, 1); pT = clamp((y - INTRO * G.H) / (STEP * G.H), 0, N - 1); rT = FIN ? clamp((y / G.H - END - .08) / (FIN - .1), 0, 1) : 0; };
    // Where everyone stands in the finale: side by side, whole, the look that closed the show in the middle.
    function family(hh) {
      const { W, H, mob } = G, per = mob ? 4 : 9, rows = Math.ceil(N / per);
      const x0 = mob ? 6 : look.offsetLeft + look.offsetWidth + 36, x1 = W - (mob ? 6 : 34), y0 = hh + (mob ? 10 : 44), y1 = mob ? G.floorY : H * .84;
      const order = looks.map((l, i) => i).slice(0, N - 1), front = Math.floor(N / rows); order.splice(N - front + Math.floor(front / 2), 0, N - 1);
      const wide = i => looks[i].cut[1] / looks[i].cut[2];
      G.spots = [];
      for (let r = 0, at = 0; r < rows; r++) {
        const n = Math.ceil((N - at) / (rows - r)), row = order.slice(at, at + n); at += n;
        const sum = row.reduce((t, i) => t + wide(i), 0), h = Math.min((x1 - x0) / (sum * (mob ? .94 : .86)), (y1 - y0) / rows * (rows > 1 ? .97 : .74));
        const w = sum * h * (mob ? .94 : .86); let x = (x0 + x1) / 2 - w / 2;
        row.forEach((i, k) => {
          const c = wide(i) * h * (mob ? .94 : .86), deep = rows === 1 && k % 2 ? .93 : 1;
          G.spots[i] = { x: x + c / 2, y: y0 + (r + 1) * (y1 - y0) / rows - (1 - deep) * h * .6, s: h / G.frontH * deep, z: r * 20 + (deep === 1 ? 10 : 0) };
          x += c;
        });
      }
    }
    // Air between the hall and a model: far ones take on the wall's grey, and nobody is see-through.
    const air = h => (h < .015 ? 'none' : `contrast(${((1 - h) / (1 + .84 * h)).toFixed(2)}) brightness(${(1 + .84 * h).toFixed(2)})`);
    function place(i, Qe) {
      const f = figs[i], k = i - P + (1 - Qe) * 7;
      let s, x, y, o, h, step = k * 2, z;
      if (k >= 0) { s = 1 / (1 + G.a * k); x = G.vpX + (G.frontX - G.vpX) * s; y = G.horizonY + (G.floorY - G.horizonY) * s; o = clamp(8 - k, 0, 1); h = .62 * Math.pow(1 - s, 1.6); }
      else { const e = Math.min(-k, 1.3); s = 1 + e * .55; x = G.frontX - e * G.W * (G.mob ? .7 : .36); y = G.floorY + e * G.H * .12; o = clamp(1.1 - e * 1.9, 0, 1); h = 0; }
      z = 200 - Math.round(k * 10);
      if (R > 0 && G.spots) {
        const at = G.spots[i], last = i === N - 1, gap = .34 / N, u = clamp((R - (last ? 0 : i * gap)) / (1 - gap * (N - 1)), 0, 1), v = u * u * (3 - 2 * u);
        if (last) { s = 1 / (1 + (1 / at.s - 1) * v); x = G.frontX + (at.x - G.frontX) * v; y = G.floorY + (at.y - G.floorY) * v; o = 1; h = 0; }
        else {
          // From the door to the spot, at one pace: the nearer, the faster they seem to grow.
          const far = 9; s = 1 / (far + (1 / at.s - far) * v); const t = s / at.s;
          x = G.vpX + (at.x - G.vpX) * t; y = G.horizonY + (at.y - G.horizonY) * t; o = clamp(u * 9, 0, 1); h = .5 * Math.pow(1 - t, 1.6);
        }
        step = v * 6; z = Math.round(100 + s * 60 + v * at.z);
      }
      o *= clamp(Qe * 1.5 - .2, 0, 1);
      if (o < .01) { if (f._on !== false) { f._on = false; f.style.visibility = 'hidden'; } return; }
      // A walk, not a glide: the weight goes from one foot to the other, and comes to rest when the look stands.
      const gait = RM ? 0 : Math.sin(step * Math.PI), lift = Math.abs(gait) * G.frontH * s * .009;
      f.style.transform = `translate3d(${(x - f._w / 2).toFixed(1)}px,${(y - G.frontH - lift).toFixed(1)}px,0) rotate(${(gait * .5).toFixed(3)}deg) scale(${s.toFixed(4)})`;
      f.style.opacity = o.toFixed(3);
      const haze = air(h); if (haze !== f._air) { f._air = haze; f.style.filter = haze; }
      f.style.zIndex = String(z);
      if (!f._on) { f._on = true; f.style.visibility = 'visible'; }
    }
    // The header is light only over the film.
    let isOver = null;
    const over = y => { const o = Q < .45 && y < secTop + G.H; if (o !== isOver) { isOver = o; top.classList.toggle('over', o); } };
    let lastQ = -1;
    function render(force) {
      if (!G) return;
      const Qe = ease(Q);
      if (force || Q !== lastQ) {
        lastQ = Q; const F = G.film;
        film.style.transform = `translate3d(${(F.x * Qe).toFixed(1)}px,${(F.y * Qe).toFixed(1)}px,0)`;
        film.style.width = (G.W + (F.w - G.W) * Qe).toFixed(1) + 'px';
        film.style.height = (G.H + (F.h - G.H) * Qe).toFixed(1) + 'px';
        film.classList.toggle('small', Q > .5);
        // Once the line-up has begun, the film has been seen: it fades out and stops, the pieces stay alone.
        film.style.opacity = clamp((.92 - Q) / .22, 0, 1).toFixed(3);
        film.style.visibility = Q >= .92 ? 'hidden' : 'visible';
        if ((Q >= .92) !== filmGone) { filmGone = Q >= .92; syncFilm(); }
        intro.style.opacity = clamp(1 - Q * 2.6, 0, 1).toFixed(3);
        intro.style.visibility = Q > .4 ? 'hidden' : 'visible';
        rwSvg.style.opacity = clamp(Q * 1.6 - .3, 0, 1).toFixed(3);
        if (backdrop) backdrop.style.opacity = clamp((Q - .72) / .22, 0, 1).toFixed(3);
        const on = Q > .7;
        look.classList.toggle('off', !on); index.classList.toggle('off', !on); if (hint) hint.classList.toggle('off', !on);
        look.inert = !on; index.inert = !on;
      }
      over(atY);
      for (let i = 0; i < N; i++) place(i, Qe);
      if (FIN) { rwEdge.style.opacity = (1 - R).toFixed(3); if (backdrop) backdrop.style.visibility = R > .02 && G.mob ? 'hidden' : 'visible'; }
      const c = R > .4 ? N : clamp(Math.round(P), 0, N - 1);
      if (c !== cur) setLook(c);
    }
    const pieceRow = p => `<li class="piece" data-id="${p.id}"><a class="piece-img" href="${esc(p.url)}" tabindex="-1" aria-hidden="true">${p.img ? `<img src="${esc(p.img[0])}" alt="" width="${p.img[1]}" height="${p.img[2]}">` : ''}</a>
      <div class="piece-info"><a class="piece-name" href="${esc(p.url)}">${esc(p.name)}</a><span class="piece-price">${esc(p.price)}</span>
      ${data.shop && !p.quick ? `<a class="piece-add" href="${esc(p.url)}">${esc(T.view || 'View')}<span class="vh"> ${esc(p.name)}</span></a>` : ''}
      ${data.shop && p.quick ? `<button type="button" class="piece-add" aria-expanded="false" ${p.simple ? 'data-simple="1"' : ''}>${esc(T.add || 'Add to bag')}<span class="vh"> ${esc(p.name)}</span></button>
      <div class="piece-sizes" role="group" aria-label="${esc(T.size || 'Size')}" hidden>${(p.sizes || []).map(s => `<button type="button" data-id="${s.id}" data-attr="${esc(s.attr)}" data-value="${esc(s.value)}"${s.stock ? '' : ' disabled'}>${esc(s.label)}</button>`).join('')}</div>` : ''}</div></li>`;
    function setLook(i) {
      const end = i === N, l = end ? { name: data.title || T.lineup || '', pieces: [] } : looks[i], to = end ? data.link : { url: l.link, text: l.collection + (l.season ? ', ' + l.season : '') };
      cur = i;
      $('.look-no', look).textContent = end ? T.finale || '' : `${pad(i + 1)} / ${pad(N)}`;
      // A new heading each time, so its entrance plays again.
      const was = $('.look-name', look), name = was.cloneNode(false); name.textContent = l.name; was.replaceWith(name);
      $('.pieces', look).innerHTML = l.pieces.length ? l.pieces.map(pieceRow).join('') : (to && to.url ? `<li class="piece-coll"><a class="link" href="${esc(to.url)}">${esc(to.text)}</a></li>` : '');
      $$('button', index).forEach((b, k) => b.setAttribute('aria-current', String(k === i)));
      $('.js-prev', look).disabled = i === 0; $('.js-next', look).disabled = i === (FIN ? N : N - 1);
      if (!look.classList.contains('off') && live) live.textContent = end ? `${T.finale || ''}, ${l.name}` : (T.lookOf || 'Look %1$s of %2$s, %3$s').replace('%1$s', i + 1).replace('%2$s', N).replace('%3$s', l.name);
      look.classList.add('swap');
    }
    let raf = 0, last = 0;
    function tick(t) {
      const dt = clamp(t - last, 1, 64); last = t;
      P += (pT - P) * (RM ? 1 : 1 - Math.exp(-dt * .0075)); Q += (qT - Q) * (RM ? 1 : 1 - Math.exp(-dt * .01)); R += (rT - R) * (RM ? 1 : 1 - Math.exp(-dt * .006));
      if (Math.abs(pT - P) < .0004) P = pT;
      if (Math.abs(qT - Q) < .0004) Q = qT;
      if (Math.abs(rT - R) < .0004) R = rT;
      render(false);
      raf = (P !== pT || Q !== qT || R !== rT) ? requestAnimationFrame(tick) : 0;
    }
    const yOf = i => secTop + G.H * (i >= N ? END + FIN : INTRO + STEP * i);
    const go = i => scrollTo({ top: yOf(clamp(i, 0, FIN ? N : N - 1)), behavior: RM ? 'auto' : 'smooth' });
    let snapT = 0, dragging = false;
    function snap() {
      clearTimeout(snapT);
      snapT = setTimeout(() => {
        if (dragging || !G) return;
        const y = scrollY - secTop;
        if (qT > .3 && qT < 1) return go(0);
        if (FIN && rT > 0 && rT < 1) return go(rT > .3 ? N : N - 1);
        if (y < INTRO * G.H || y > G.H * END) return;
        const r = Math.round(pT); if (Math.abs(pT - r) > .015) go(r);
      }, 180);
    }
    // Below the line-up nothing moves here, so nothing is done.
    onScroll.push((dy, y) => {
      if (!G) return;
      read(y); over(y);
      if ((P !== pT || Q !== qT || R !== rT) && !raf) { last = performance.now() - 16; tick(performance.now()); }
      if (y < secTop + G.H * (INTRO + STEP * N + FIN)) snap(); else clearTimeout(snapT);
    });
    $('.js-prev', look).addEventListener('click', () => go(cur - 1));
    $('.js-next', look).addEventListener('click', () => go(cur + 1));
    index.addEventListener('click', e => { const a = e.target.closest('[data-go]'); if (a) go(+a.dataset.go); });
    addEventListener('keydown', e => {
      if (e.defaultPrevented || $('dialog[open]') || e.target.closest('input, textarea, select')) return;
      if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
      const y = scrollY - secTop; if (y < G.H * .5 || y > G.H * (END + FIN + TAIL)) return;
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
    stage.addEventListener('pointerup', e => {
      if (!dragging || e.pointerId !== pid) return;
      dragging = false; stage.classList.remove('dragging');
      if (moved < 6) { const f = document.elementFromPoint(e.clientX, e.clientY); const fig = f && f.closest('.fig'); if (fig) return go(+fig.dataset.i); }
      snap();
    });
    stage.addEventListener('pointercancel', e => { if (e.pointerId === pid) { dragging = false; stage.classList.remove('dragging'); } });
    line.addEventListener('click', e => { const f = e.target.closest('.fig'); if (f && !FINE) go(+f.dataset.i); });
    onLayout.push(layout);
  }

  // ------------------------------------------------------------ collections: the flight through the archive
  const arch = $('.arch');
  if (arch) flight(arch, json('.keka-arch-data') || []);
  function flight(root, books) {
    const stageEl = $('.arch-stage', root), world = $('.arch-world', root);
    const SP = 2100, PERSP = 900, RATE = 2.4, BOOK0 = 700, FAR = 4300, PAT = [[-.3, -.07], [.3, .09], [-.18, .26]];
    const items = [];
    books.forEach((b, i) => {
      const D = BOOK0 + i * SP, flip = i % 2 ? -1 : 1;
      // One name at a time, above the photographs it belongs to, gone before the next collection comes.
      items.push({ kind: 't', i, D, x: 0, y: -.46 });
      (b.photos || []).forEach((ph, k) => items.push({ kind: 'p', i, D: D + 330 + k * 470, x: PAT[k % 3][0] * flip, y: PAT[k % 3][1], ph }));
    });
    const DEPTH = BOOK0 + books.length * SP + 300;
    world.innerHTML = items.map(it => it.kind === 't'
      ? `<div class="a-item"><p class="a-title">${esc(books[it.i].title)}<small>${esc(books[it.i].season || '')}</small></p></div>`
      : `<div class="a-item"><a class="a-ph" tabindex="-1" href="${esc(books[it.i].url)}" style="--ar:${(+it.ph).toFixed(4)}"></a></div>`).join('');
    const els = $$('.a-item', world), titles = els.filter((el, n) => items[n].kind === 't').map(el => el.firstChild), bar = $('.arch-bar span', root);
    // The photographs wait in a <template>, where nothing loads; each one is hung as the reader draws near, the
    // rest when the page has settled.
    const held = $('.keka-arch-photos', root), shots = held ? $$('img', held.content) : [], frames = [];
    els.forEach((el, n) => { if (items[n].kind === 'p') { const i = shots[frames.length]; frames.push({ el, n, D: items[n].D, node: i && (i.closest('picture') || i) }); } });
    const hang = f => {
      if (!f.node) return;
      f.el.firstChild.append(f.node); f.node = null;
    };
    const near = ahead => frames.forEach(f => { if (f.node && f.D - cam < FAR + ahead) hang(f); });
    let AG = null, topY = 0, cam = 0, camT = 0, raf = 0, last = 0, cur = -1;
    function layout() {
      const W = stageEl.clientWidth, H = stageEl.clientHeight, mob = W < 820;
      AG = { W, H, mob };
      root.style.height = (H + DEPTH / RATE) + 'px';
      frames.forEach(f => { const land = items[f.n].ph > 1; f.w = Math.min(W * (mob ? (land ? .72 : .46) : (land ? .3 : .19)), land ? 560 : 340); f.el.firstChild.style.setProperty('--w', f.w.toFixed(0) + 'px'); });
      titles.forEach(t => { t.style.fontWeight = 500; t.style.fontSize = '100px'; });
      titles.map(t => t.getBoundingClientRect().width || 1).forEach((w, k) => { titles[k].style.fontSize = Math.min(100 * W * .86 / w, W * (mob ? .16 : .11)).toFixed(1) + 'px'; });
    }
    const read = y => { camT = clamp((y - topY) * RATE, 0, DEPTH); };
    places.push(() => { if (AG) { topY = placeOf(root).y; read(atY); cam = camT; draw(); if (topY < atY + winH * 2.5) near(400); } });
    function draw() {
      const { W, H, mob } = AG;
      els.forEach((el, n) => {
        const it = items[n], rel = it.D - cam;
        if (rel > FAR || rel < -PERSP * .5) { if (el._v) { el.style.visibility = 'hidden'; el._v = false; } return; }
        let o = clamp((FAR - rel) / 1800, 0, 1) * clamp((rel + PERSP * .5) / (PERSP * .38), 0, 1);
        if (it.kind === 't') { const k = clamp(1 - rel / 4000, 0, 1), g = 200 + 20 * Math.round(15 * k); if (g !== el._g) { el._g = g; el.firstChild.style.fontWeight = g; } o *= clamp((rel - 380) / 240, 0, 1) * clamp((2050 - rel) / 600, 0, 1); }
        el.style.transform = `translate3d(${(it.x * W * (mob ? .82 : 1)).toFixed(1)}px,${(it.y * H).toFixed(1)}px,${(-rel).toFixed(1)}px)`;
        el.style.opacity = o.toFixed(3);
        if (!el._v) { el.style.visibility = 'visible'; el._v = true; }
      });
      let c = 0; for (let i = 0; i < books.length; i++) if (cam >= BOOK0 + i * SP - 1100) c = i;
      if (c !== cur) setBook(c);
      bar.style.transform = `scaleX(${clamp(cam / (DEPTH - 300), 0, 1).toFixed(4)})`;
    }
    function setBook(i) {
      cur = i; const b = books[i]; if (!b) return;
      $('.arch-n', root).textContent = pad(i + 1);
      $('.js-at', root).textContent = b.title; $('.js-atw', root).textContent = b.where;
      $('.js-open', root).href = b.url;
      $$('.arch-list a', root).forEach((x, k) => x.setAttribute('aria-current', String(k === i)));
    }
    function tick(t) { const dt = clamp(t - last, 1, 64); last = t; cam += (camT - cam) * (RM ? 1 : 1 - Math.exp(-dt * .007)); if (Math.abs(camT - cam) < .5) cam = camT; draw(); raf = cam !== camT ? requestAnimationFrame(tick) : 0; }
    onScroll.push((dy, y) => {
      if (!AG) return;
      read(y); if (cam === camT) return;
      near(5000);
      if (!raf) { last = performance.now() - 16; tick(performance.now()); }
    });
    addEventListener('load', () => { if (thrifty()) return; const next = () => { const f = frames.find(x => x.node); if (f) { hang(f); later(next); } }; setTimeout(() => later(next), 1200); });
    onLayout.push(layout);
  }

  // ------------------------------------------------------------ the lightbox: any photograph opens whole, full screen
  // Stories, lookbooks, pages, WordPress galleries and single images, the piece's photographs. The window is made
  // here, not in the page, so image plugins (WebP <picture> rewriting) cannot change it.
  const LB_ZONES = '.looks, [data-page="article"] article, .lb-head .txt, .block-page, .text-page .entry, .gal, .desc.entry, [data-page="home"] > .wp-block-image, [data-page="home"] > .keka-gallery';
  const LB_SKIP = '.pcard, .ncard, .walk, .cats, .arch, .zoom, .about-hero, .camp-ph, .duo, .soon, .designer, .pillars, .rail, .mate, a.row';
  const fullOf = img => {
    const fig = img.closest('[data-full]');
    if (fig && fig.dataset.full) return fig.dataset.full;
    const a = img.closest('a[href]');
    if (a && /\.(jpe?g|png|webp|gif|avif)(\?|$)/i.test(a.href)) return a.href;
    let best = '', bw = 0;
    const sets = [img.getAttribute('srcset') || ''].concat($$('source', img.parentElement && img.parentElement.tagName === 'PICTURE' ? img.parentElement : document.createElement('i')).map(s => s.getAttribute('srcset') || ''));
    sets.forEach(set => set.split(',').forEach(part => { const [u, w] = part.trim().split(/\s+/); const n = parseInt(w, 10) || 0; if (u && n > bw) { bw = n; best = u; } }));
    return best || img.currentSrc || img.src;
  };
  // The same photograph whatever its size or format: "x-1024x683.jpg", "x-scaled.jpg.webp" and "x.jpg" are one.
  const photoOf = img => fullOf(img).split(/[?#]/)[0].replace(/-(?:\d+x\d+|scaled)(?=(?:\.\w+){1,2}$)/i, '').replace(/\.webp$/i, '');
  const lbImages = zone => $$('img', zone).filter(img => !img.closest(LB_SKIP) && img.naturalWidth !== 1 && !img.closest('.woocommerce-product-gallery__trigger'));
  let lb = null;
  const lightbox = () => {
    if (lb) return lb;
    const el = document.createElement('dialog');
    el.className = 'lightbox';
    el.setAttribute('aria-label', T.photo || 'Photograph');
    el.innerHTML = `<button type="button" class="dlg-close" data-close>${esc(T.close || 'Close')}</button>
      <div class="lbx-stage"><img class="lbx-img" alt="" decoding="async"></div>
      <div class="lbx-bar"><button type="button" class="lbx-prev">${esc(T.prev || 'Previous')}</button><p class="t-xs lbx-at"></p><button type="button" class="lbx-next">${esc(T.next || 'Next')}</button></div>`;
    document.body.appendChild(el);
    const d = Dlg(el, true), img = $('.lbx-img', el);
    let list = [], at = 0;
    const go = k => {
      if (!list.length) return;
      at = (k + list.length) % list.length;
      const src = fullOf(list[at]);
      img.classList.add('loading'); img.onload = () => img.classList.remove('loading'); img.src = src; img.alt = list[at].alt || '';
      $('.lbx-at', el).textContent = list.length > 1 ? `${pad(at + 1)} / ${pad(list.length)}` : '';
      $('.lbx-prev', el).hidden = $('.lbx-next', el).hidden = list.length < 2;
      [at + 1, at - 1].forEach(n => { const nb = list[(n + list.length) % list.length]; if (nb) { const pre = new Image(); pre.src = fullOf(nb); } });
    };
    $('.lbx-prev', el).addEventListener('click', () => go(at - 1));
    $('.lbx-next', el).addEventListener('click', () => go(at + 1));
    el.addEventListener('keydown', e => { if (e.key === 'ArrowLeft') go(at - 1); if (e.key === 'ArrowRight') go(at + 1); });
    $('.lbx-stage', el).addEventListener('click', e => { if (e.target === e.currentTarget) d.close(); });
    let sx = 0, sy = 0;
    el.addEventListener('pointerdown', e => { sx = e.clientX; sy = e.clientY; });
    el.addEventListener('pointerup', e => { const dx = e.clientX - sx, dy = e.clientY - sy; if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.4) go(at + (dx < 0 ? 1 : -1)); });
    lb = { open(items, k) { list = items; go(k); d.open(); } };
    return lb;
  };
  document.addEventListener('click', e => {
    const btn = e.target.closest('.looks button.ph');
    const img = e.target.closest('img') || (btn && $('img', btn));
    const zone = img && img.closest(LB_ZONES);
    if (!zone || img.closest(LB_SKIP)) return;
    const link = img.closest('a[href]');
    // A photograph linked to another page (not to itself or its attachment page) keeps its link.
    if (link && !/\.(jpe?g|png|webp|gif|avif)(\?|$)/i.test(link.href) && !/attachment_id=|\/attachment\/|\/[^/]+\/[^/]+-\d+x\d+\/?$/.test(link.href) && !link.closest('.wp-block-gallery, .keka-gallery, .wp-block-image')) return;
    e.preventDefault();
    // The cover of a story is often one of its photographs too: in the window it stands once, among the others.
    const all = lbImages(zone), cover = all.find(x => x.closest('.art')), twin = cover && all.find(x => x !== cover && photoOf(x) === photoOf(cover));
    const items = twin ? all.filter(x => x !== cover) : all;
    lightbox().open(items, Math.max(0, items.indexOf(twin && img === cover ? twin : img)));
  });
  $$(LB_ZONES).forEach(zone => lbImages(zone).forEach(img => img.classList.add('zoomable')));

  // ------------------------------------------------------------ a lookbook at one glance: large, or all of it small
  $$('.looks-bar').forEach(bar => {
    const looks = bar.nextElementSibling, shots = $$('img', looks), btns = $$('button', bar);
    bar.hidden = false;
    bar.addEventListener('click', e => {
      const b = e.target.closest('button[data-view]'); if (!b || b.getAttribute('aria-pressed') === 'true') return;
      const small = b.dataset.view === 'over';
      btns.forEach(x => x.setAttribute('aria-pressed', String(x === b)));
      // A small frame asks for a small file; the photographs already here stay as they are.
      shots.forEach(i => { i._s = i._s || i.sizes; if (!small) i.sizes = i._s; else if (!i.complete || !i.naturalWidth) i.sizes = '(max-width: 699px) 25vw, 10vw'; });
      $$('.rv', looks).forEach(el => show(el, true));
      looks.classList.toggle('over', small);
      const y = bar.getBoundingClientRect().top - (top ? top.offsetHeight : 0);
      if (y < 0) scrollBy({ top: y, behavior: 'instant' });
      measure();
    });
  });

  // ------------------------------------------------------------ about: the text inks itself in; leave only what matters
  const words = $$('.mani-text .w');
  if (words.length) {
    let at = [], inked = 0;
    places.push(() => { at = words.map(w => placeOf(w).y); });
    // The words lie in reading order: only those between the last line and this one change.
    onScroll.push((dy, y) => {
      const l = y + winH * .68;
      while (inked < words.length && (RM || at[inked] < l)) words[inked++].classList.add('on');
      while (!RM && inked > 0 && at[inked - 1] >= l) words[--inked].classList.remove('on');
    });
  }
  const zoom = $('.zoom');
  if (zoom) {
    const fig = $('.z-fig', zoom), zw = $$('.z-word', zoom), quote = $('.z-quote', zoom), ar = parseFloat(getComputedStyle(fig).getPropertyValue('--ar')) || .6667;
    let figH = 0;
    onLayout.push(() => { figH = innerWidth < 820 ? Math.min(winH * .5, innerWidth * .9 / ar) : Math.min(winH * .76, innerWidth * .9 / ar); fig.style.height = figH + 'px'; });
    let at = { y: 0, h: 1 }, W = 0, sz = [], was = -1;
    places.push(() => { at = placeOf(zoom); W = zoom.clientWidth; sz = zw.map(w => [w.offsetWidth, w.offsetHeight]); was = -1; });
    onScroll.push((dy, y) => {
      const H = winH, g = clamp(W * .024, 16, 36), cy = H * .5;
      const t = RM ? 1 : clamp((y - at.y) / (at.h - H), 0, 1), e = ease(clamp(t / .8, 0, 1));
      if (t === was) return;
      was = t;
      fig.style.transform = `translate(-50%,-50%) scale(${(.3 + .7 * e).toFixed(4)})`;
      const bh = sz[0] ? sz[0][1] : 0, gap = 22, h0 = figH * .3, figW = figH * ar;
      const besides = (W - figW) / 2 - g > Math.max(...sz.map(x => x[0])) + 12;
      zw.forEach((w, k) => {
        const lineW = k < 2 ? sz[0][0] + gap + (sz[1] ? sz[1][0] : 0) : (sz[2] ? sz[2][0] : 0) + gap + (sz[3] ? sz[3][0] : 0);
        const right = k % 2 === 1, low = k > 1;
        const x0 = (W - lineW) / 2 + (right ? sz[k - 1][0] + gap : 0), y0 = low ? cy + h0 / 2 + 20 : cy - h0 / 2 - bh - 20;
        const x1 = right ? W - g - sz[k][0] : g, y1 = besides ? (low ? H - bh - 64 : 104) : (low ? cy + figH / 2 + 14 : Math.max(70, cy - figH / 2 - bh - 14));
        w.style.transform = `translate3d(${(x0 + (x1 - x0) * e).toFixed(1)}px,${(y0 + (y1 - y0) * e).toFixed(1)}px,0)`;
      });
      if (quote) quote.style.opacity = clamp((t - .82) / .12, 0, 1).toFixed(3);
    });
  }

  // ------------------------------------------------------------ the opening curtain, once per visit
  // It is in the page from the first paint (the head already decided whether it shows). It lifts once the logo
  // has drawn and the film is running underneath, so the first thing seen is the film already moving; it never
  // waits longer than the stylesheet's own limit.
  const curtain = $('.curtain');
  if (curtain) {
    if (document.documentElement.classList.contains('keka-seen')) curtain.remove();
    else {
      try { sessionStorage.setItem('keka-curtain', '1'); } catch { /* private mode: it shows each time */ }
      let up = false;
      const lift = () => { if (up) return; up = true; curtain.classList.add('out'); setTimeout(() => curtain.remove(), 1100); };
      filmReady.then(() => setTimeout(lift, Math.max(0, 1700 - performance.now())));
      setTimeout(lift, Math.max(0, 3300 - performance.now()));
    }
  }

  // ------------------------------------------------------------ start
  let lastY = atY, sraf = 0, width = innerWidth;
  const pass = dy => { const y = lastY; onScroll.forEach(f => f(dy, y)); };
  addEventListener('scroll', () => { if (!sraf) sraf = requestAnimationFrame(() => { sraf = 0; const y = atY, dy = y - lastY; lastY = y; pass(dy); }); }, { passive: true });
  const measure = () => { atY = scrollY; winH = innerHeight; places.forEach(f => f()); lastY = atY; pass(0); };
  const relayout = () => { width = innerWidth; onLayout.forEach(f => f()); measure(); };
  relayout();
  watch();
  // A phone changes its height every time its address bar hides: that asks for new measures, not a new layout.
  let rt = 0;
  addEventListener('resize', () => { clearTimeout(rt); rt = setTimeout(() => { if (FINE || innerWidth !== width) relayout(); else measure(); }, 80); });
  if (main && 'ResizeObserver' in window) { let ro = 0; new ResizeObserver(() => { cancelAnimationFrame(ro); ro = requestAnimationFrame(measure); }).observe(main); }
  addEventListener('load', prefetch);
  if (document.fonts) document.fonts.load('500 100px Montserrat').then(relayout, () => {});
})();

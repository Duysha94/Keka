// The look of two stands side by side: the reference version and the working one, on the same content.
//   A=http://localhost:8083 B=http://localhost:8085 node dev/visual.js [out-dir]
//   ONLY=home,trace   some scenes      SCREENS=phone   one screen      BROWSER=firefox|webkit
//   WP_USER=KEKA      the manager's name on both stands (password admin)
//   STORY=/address/   a story to look at; without it the run says that no story was looked at
//   HTML=1            compares what the server sends instead of what the browser draws
// Three things are compared in every state of every page: the picture, pixel by pixel; the place, the size and the
// whole computed style of every element; the words. Whatever differs is a regression until it is explained.
// Nothing is stored in the repository: both versions are drawn by the same browser on the same machine.
const playwright = require('playwright');
const { PNG } = require('pngjs');
const pixelmatch = require('pixelmatch');
const fs = require('node:fs');
const path = require('node:path');

const A = process.env.A || 'http://localhost:8083', B = process.env.B || 'http://localhost:8085';
const user = process.env.WP_USER || 'admin';
const out = process.argv[2] || '.visual';
const list = (name, all) => { const v = (process.env[name] || '').split(',').filter(Boolean); return v.length ? v : all; };
const SCREENS = { desk: { width: 1440, height: 900 }, tablet: { width: 834, height: 1112 }, phone: { width: 390, height: 844 } };
const browserName = process.env.BROWSER || 'chromium';

// ---------------------------------------------------------------- in the page
// Every element with its place and its whole computed style, ::before and ::after too.
const dump = wanted => {
  const SKIP = new Set(['SCRIPT', 'STYLE', 'TEMPLATE', 'NOSCRIPT', 'LINK', 'META', 'TITLE', 'HEAD', 'BR', 'SOURCE', 'DEFS']);
  const same = s => s.replace(/localhost:\d+/g, 'host').replace(/([?&]ver=)[\w.-]+/g, '$1');
  const hash = s => { let a = 0xdeadbeef, b = 0x41c6ce57; for (let i = 0; i < s.length; i++) { const c = s.charCodeAt(i); a = Math.imul(a ^ c, 2654435761); b = Math.imul(b ^ c, 1597334677); } return ((a >>> 0).toString(36) + (b >>> 0).toString(36)); };
  // Custom properties are left out: they come in no fixed order, and what they do is seen in the real ones.
  const names = [...getComputedStyle(document.body)].filter(n => !n.startsWith('--')).sort();
  // How long a block waited for its turn to appear stays written on it and depends on how the browser told of the blocks:
  // one by one or together. It means nothing once the block is there.
  const style = (el, pseudo) => { const there = el.classList.contains('in'); const cs = getComputedStyle(el, pseudo); if (pseudo && (cs.content === 'none' || cs.content === 'normal')) return ''; let s = ''; for (const n of names) if (!there || n !== 'transition-delay') s += n + ':' + cs.getPropertyValue(n) + ';'; return same(s); };
  const res = [], want = wanted && new Set(wanted);
  const walk = (el, at) => {
    if (SKIP.has(el.tagName.toUpperCase()) || el.id === 'wpadminbar') return;
    // What is hidden keeps the place where the last frame left it, and that frame is a matter of chance.
    const r = el.getBoundingClientRect(), gone = getComputedStyle(el).visibility === 'hidden';
    // A pair drifting off the screen stops where the last frame saw it.
    const far = el.closest('.drift') && (r.bottom < -50 || r.top > innerHeight + 50);
    const rect = gone ? 'hidden' : far ? 'off the screen ' + [r.width, r.height].map(Math.round).join(' ') : [r.x + scrollX, r.y + scrollY, r.width, r.height].map(n => Math.round(n * 10) / 10).join(' ');
    const own = [...el.childNodes].filter(n => n.nodeType === 3).map(n => n.textContent.trim()).filter(Boolean).join(' ');
    if (!want || want.has(at)) {
      const s = gone || far ? ['not seen'] : [style(el), style(el, '::before'), style(el, '::after')];
      res.push({ at, name: el.tagName.toLowerCase() + (typeof el.className === 'string' && el.className ? '.' + el.className.trim().split(/\s+/).join('.') : ''), rect, text: same(own), s: want ? s : hash(s.join('|')) });
    }
    // Scripts are no part of the picture, and the regions scripts add for screen readers stand at the end in any order.
    const spoken = c => el === document.body && /(^|\s)voice(\s|$)|a11y-speak-|live_region/.test(c.className); let i = 0;
    for (const c of el.children) if (!SKIP.has(c.tagName.toUpperCase())) walk(c, at + '/' + (spoken(c) ? c.className + c.id : i++));
  };
  walk(document.body, '');
  return res;
};
// Endless movement stands still at its beginning; the film at its first frame.
const calm = async () => {
  document.getAnimations().forEach(a => { try { const t = a.effect && a.effect.getComputedTiming(); if (t && t.iterations === Infinity) { a.pause(); a.currentTime = 0; } } catch { /* a scroll-driven one */ } });
  await Promise.all([...document.querySelectorAll('video')].map(v => { v.pause(); if (v.readyState < 2 || v.currentTime === 0) return 0; return new Promise(r => { v.addEventListener('seeked', () => requestAnimationFrame(() => requestAnimationFrame(r)), { once: true }); setTimeout(r, 3000); v.currentTime = 0; }); }));
};
// Whatever moves once is let come to its end, on the screen or off it.
const settled = () => Promise.race([new Promise(r => setTimeout(r, 4000)), Promise.all(document.getAnimations().filter(a => { const t = a.effect && a.effect.getComputedTiming(); return a.playState === 'running' && t && t.iterations !== Infinity && a.timeline === document.timeline; }).map(a => a.finished.catch(() => 0))).then(() => 0)]);
// A layer keeps the letters as they were smoothed when it was first drawn, somewhere else on the way: drawn anew
// where they stand now, they come out the same each time.
const redraw = async () => {
  const two = () => new Promise(r => requestAnimationFrame(() => requestAnimationFrame(r))), s = document.createElement('style');
  s.textContent = '*{will-change:auto!important}'; document.head.append(s); await two(); s.remove(); await two();
};
// The walk, the flight and the film follow the scroll with a soft delay: wait until nothing of it moves any more.
const rest = () => new Promise(done => {
  const now = () => [...document.querySelectorAll('.fig, .a-item, .film, .z-word, .z-fig, .drift, .peek')].map(e => e.style.cssText).join(); const t0 = Date.now(); let was = now(), same = 0;
  const t = setInterval(() => { const is = now(); same = is === was ? same + 1 : 0; was = is; if (same > 3 || Date.now() - t0 > 6000) { clearInterval(t); done(); } }, 60);
});
const pictures = () => Promise.all([...document.images].filter(i => { const r = i.getBoundingClientRect(); return !i.complete && r.width && r.bottom > -200 && r.top < innerHeight + 200; }).map(i => new Promise(r => { i.addEventListener('load', r, { once: true }); i.addEventListener('error', r, { once: true }); setTimeout(r, 8000); })));

// ---------------------------------------------------------------- one state of one page
// Photographs that take a larger, sharper file than in the approved version on purpose: found stories. Their picture is compared
// by squares of eight pixels, everything about their place and style exactly.
const SHARPER = '.news-grid .ncard img';
async function snap(p, box, name, styles = true) {
  await p.evaluate(() => document.fonts.ready.then(() => 0));
  await p.evaluate(pictures);
  await p.evaluate(rest); await p.evaluate(settled);
  let last = null, shot = null;
  for (let i = 0; i < 20; i++) {
    await p.evaluate(calm);
    if (!i) await p.evaluate(redraw);
    shot = await p.screenshot({ caret: 'hide' });
    if (last && shot.equals(last)) break;
    last = shot; await p.waitForTimeout(120);
  }
  const sharper = await p.evaluate(q => [...document.querySelectorAll(q)].map(i => { const r = i.getBoundingClientRect(), k = devicePixelRatio; return [r.left, r.top, r.right, r.bottom].map(v => Math.round(v * k)); }), SHARPER);
  box.push({ name, shot, sharper, els: styles ? await p.evaluate(dump) : null });
}
const at = (p, y) => p.evaluate(v => { scrollTo({ top: v, behavior: 'instant' }); }, y);
// The whole page once from top to bottom, so everything has come in, then a few places of it.
async function down(p, box, most = 6, from = 0) {
  const { h, vh } = await p.evaluate(() => ({ h: document.documentElement.scrollHeight, vh: innerHeight }));
  for (let y = from; y < h; y += vh * .8) { await at(p, y); await p.waitForTimeout(70); }
  await p.waitForTimeout(900);
  const end = Math.max(0, await p.evaluate(() => document.documentElement.scrollHeight - innerHeight)), n = Math.min(most, Math.ceil((end - from) / vh) + 1);
  for (let k = 0; k < n; k++) { await at(p, n < 2 ? from : Math.round(from + (end - from) * k / (n - 1))); await p.waitForTimeout(120); await snap(p, box, 'part ' + (k + 1) + ' of ' + n, k === 0 || k === n - 1); }
}
// Something is pressed where it stands in the middle of the screen: a click of its own accord scrolls by a hair more or less.
const press = async (p, sel, n = 0) => { const l = p.locator(sel).nth(n); await l.evaluate(e => { const r = e.getBoundingClientRect(); scrollTo({ top: Math.max(0, Math.round(r.top + scrollY + Math.min(r.height, innerHeight) / 2 - innerHeight / 2)), behavior: 'instant' }); }); await p.waitForTimeout(250); await l.click(); };
const plain = { run: (p, box) => down(p, box) };

// ---------------------------------------------------------------- the scenes
const PIECE = process.env.PIECE || '/product/belted-trench/', STORY = process.env.STORY || '', LOOKS = '/collections/keka-ss24/', TRACE = process.env.TRACE || '/collections/trace/';
const scenes = {
  home: { path: '/', async run(p, box) {
    await p.waitForFunction(() => document.querySelector('.film.live'), null, { timeout: 15000 }).catch(() => {}); await p.waitForTimeout(700); await snap(p, box, 'film');
    const m = await p.evaluate(() => { const w = document.querySelector('.walk'), r = w.getBoundingClientRect(); return { top: r.top + scrollY, h: r.height, H: document.querySelector('.stage').clientHeight, n: document.querySelectorAll('.fig').length }; });
    if (m.n) {
      const spots = { 'look 1': 1, 'look 2': 1 + .72, 'look 5': 1 + .72 * 4, 'last look': 1 + .72 * (m.n - 1), finale: 1 + .72 * (m.n - 1) + .95 };
      for (const [name, k] of Object.entries(spots)) { await at(p, m.top + m.H * k); await p.waitForTimeout(1500); await snap(p, box, name); }
    }
    await down(p, box, 7, m.top + m.h);
  } },
  collections: { path: '/collections/', async run(p, box) {
    const m = await p.evaluate(() => { const r = document.querySelector('.arch').getBoundingClientRect(); return { top: r.top + scrollY, h: r.height }; });
    // The photographs of the flight are hung one by one when the browser is free: all of them, then the pictures are taken.
    await p.waitForFunction(() => !document.querySelector('.keka-arch-photos').content.querySelector('img'), null, { timeout: 20000 });
    for (const k of [0, .12, .37, .5, .88]) { await at(p, m.top + (m.h - 900) * k); await p.waitForTimeout(1300); await snap(p, box, 'flight ' + k, k === 0 || k === .37); }
    await down(p, box, 5, m.top + m.h);
  } },
  collection: { path: LOOKS, async run(p, box) { await down(p, box, 4); await at(p, 0); await p.click('.looks-bar [data-view=over]'); await p.waitForTimeout(700); await snap(p, box, 'overview'); } },
  trace: { path: TRACE, run: (p, box) => down(p, box, 5) },
  news: { path: '/news/', run: plain.run },
  story: { path: STORY, run: plain.run },
  about: { path: '/about/', run: (p, box) => down(p, box, 9) },
  contact: { path: '/contact/', async run(p, box) { await p.evaluate(() => document.querySelectorAll('.cf-turnstile, .cf7-cf-turnstile').forEach(x => x.remove())); await down(p, box, 4); } },
  legal: { path: '/privacy-policy/', run: (p, box) => down(p, box, 2) },
  soon: { path: '/shop/', run: plain.run },
  search: { path: '/?s=london', run: (p, box) => down(p, box, 2) },
  nothing: { path: '/?s=zzzzqq', run: (p, box) => snap(p, box, 'nothing found') },
  missing: { path: '/no-such-page/', run: plain.run },
  menu: { path: '/about/', screens: ['tablet', 'phone'], async run(p, box) { if (!await p.isVisible('.menu-btn')) return; await p.click('.menu-btn'); await p.waitForTimeout(700); await snap(p, box, 'open'); } },
  lightbox: { path: LOOKS, async run(p, box) { await press(p, '.looks .ph', 1); await p.waitForSelector('dialog.lightbox[open]'); await p.waitForFunction(() => { const i = document.querySelector('.lbx-img'); return i.complete && i.naturalWidth && !i.classList.contains('loading'); }); await p.waitForTimeout(700); await snap(p, box, 'second photograph'); await p.click('.lbx-next'); await p.waitForFunction(() => !document.querySelector('.lbx-img').classList.contains('loading')); await p.waitForTimeout(500); await snap(p, box, 'third photograph'); } },
  still: { path: '/', motion: 'reduce', async run(p, box) { await p.waitForTimeout(500); await snap(p, box, 'film with reduced motion'); await down(p, box, 4); } },
  focus: { path: '/news/', screens: ['desk'], async run(p, box) { for (let i = 0; i < 4; i++) { await p.keyboard.press('Tab'); await p.waitForTimeout(350); await snap(p, box, 'tab ' + (i + 1)); } } },
  hover: { path: '/', screens: ['desk'], async run(p, box) { await at(p, await p.evaluate(() => { const c = document.querySelector('.cats') || document.querySelector('.foot'); return c.getBoundingClientRect().top + scrollY - 300; })); await p.waitForTimeout(1200); const a = p.locator('.cats a').first(); if (await a.count()) { await a.hover(); await p.waitForTimeout(1200); } await snap(p, box, 'a row of the list'); await p.hover('.top a'); await p.waitForTimeout(600); await snap(p, box, 'a link of the header'); } },
  // the shop, as its manager sees it while it is closed for guests
  shop: { path: '/shop/', as: 'manager', async run(p, box) { await down(p, box, 4); await at(p, 300); await press(p, '.pcard-add'); await p.waitForTimeout(600); await snap(p, box, 'sizes of a card'); } },
  category: { path: '/product-category/trousers/', as: 'manager', run: (p, box) => down(p, box, 3) },
  piece: { path: PIECE, as: 'manager', async run(p, box) { await down(p, box, 4); await at(p, 0); await p.locator('.keka-cart label').nth(1).click(); await p.waitForTimeout(500); await snap(p, box, 'size chosen'); if (await p.locator('.guide-link').count()) { await p.locator('.guide-link').first().click(); await p.waitForTimeout(700); await snap(p, box, 'size guide'); } } },
  bag: { path: PIECE, as: 'manager', alone: true, async run(p, box) {
    await p.evaluate(emptyBag);
    await p.reload(); await p.click('.bag-btn'); await p.waitForTimeout(1200); await snap(p, box, 'empty'); await p.keyboard.press('Escape'); await p.waitForTimeout(500);
    await p.locator('.keka-cart label').nth(1).click(); await p.locator('.single_add_to_cart_button').click(); await p.waitForFunction(() => document.querySelector('.bag-n').textContent === '1'); await p.waitForTimeout(3600);
    await p.click('.bag-btn'); await p.waitForSelector('.bag-list li'); await p.waitForTimeout(900); await snap(p, box, 'one piece'); await p.keyboard.press('Escape'); await p.waitForTimeout(500);
    for (const [name, sel] of [['cart', '.wc-block-cart__submit, .wc-block-cart'], ['checkout', '.wc-block-checkout__form, .wc-block-checkout']]) { await p.goto(new URL(p.url()).origin + '/' + name + '/', { waitUntil: 'load' }); await p.waitForSelector(sel, { timeout: 30000 }).catch(() => {}); await p.waitForTimeout(2500); await snap(p, box, name); await down(p, box, 2); }
  } },
  account: { path: '/my-account/', as: 'manager', run: (p, box) => down(p, box, 2) },
  // the owner's own screens
  settings: { path: '/wp-admin/admin.php?page=keka-settings', as: 'manager', screens: ['desk'], run: (p, box) => snap(p, box, 'settings') },
  setup: { path: '/wp-admin/admin.php?page=keka', as: 'manager', screens: ['desk'], run: (p, box) => snap(p, box, 'setup') },
  texts: { path: '/wp-admin/admin.php?page=keka-texts', as: 'manager', screens: ['desk'], run: (p, box) => snap(p, box, 'texts') },
  editor: { path: '/', as: 'manager', screens: ['desk'], async run(p, box) {
    const id = await p.evaluate(() => (document.body.className.match(/page-id-(\d+)/) || [0, 0])[1]);
    await p.goto(new URL(p.url()).origin + `/wp-admin/post.php?post=${id}&action=edit`, { waitUntil: 'domcontentloaded' });
    const f = p.frameLocator('iframe[name="editor-canvas"]'); await f.locator('.keka-block').first().waitFor({ timeout: 60000 });
    for (let i = 0; i < 60 && await f.locator('.keka-block:not(:has(section))').count(); i++) await p.waitForTimeout(400);
    await p.waitForTimeout(1500);
    const frame = p.frames().find(x => x.name() === 'editor-canvas');
    box.push({ name: 'the home page in the editor', shot: null, els: await frame.evaluate(dump) });
  } },
};

// ---------------------------------------------------------------- the two stands
async function signIn(browser, base) {
  // Two runs that sign in at the same moment take the sign-in from each other (WordPress keeps them in one field).
  for (let i = 0; i < 5; i++) {
    const c = await browser.newContext(); const p = await c.newPage();
    try { await require('./signin.js')(p, base, user, 30000); } catch { /* a press that came to nothing: once more */ }
    await new Promise(r => setTimeout(r, 800 + 400 * Math.random()));
    const in_ = (await c.request.get(base + '/wp-admin/profile.php', { maxRedirects: 0 })).status() === 200, s = await c.storageState(); await c.close();
    if (in_) return s;
  }
  throw new Error('no sign-in at ' + base);
}
async function draw(browser, base, state, scene, screen) {
  const ctx = await browser.newContext({ viewport: SCREENS[screen], storageState: scene.as ? state : undefined, reducedMotion: scene.motion === 'reduce' ? 'reduce' : 'no-preference', locale: 'en-GB', timezoneId: 'Europe/London' });
  await ctx.addInitScript(() => { try { sessionStorage.setItem('keka-curtain', '1'); } catch { /* private mode */ } });
  // Theme 1.3.3 takes the root of a number a hair below zero in the finale of the line-up, and a model may keep a trace
  // of haze, by chance. Here the root is zero, as it was meant, so that the reference is the same each time.
  await ctx.addInitScript(() => { const pow = Math.pow; Math.pow = (a, b) => (a < 0 && a > -1e-9 ? 0 : pow(a, b)); });
  await ctx.addInitScript(() => addEventListener('DOMContentLoaded', () => { const n = document.querySelector('#coming-soon-footer-banner'); if (n) n.remove();
    // The bar of WordPress with the buttons of a dozen plugins takes two lines on a tablet and lies over the header.
    if (document.body && !document.body.classList.contains('wp-admin')) { const s = document.createElement('style'); s.textContent = '#wpadminbar{display:none!important}'; document.head.append(s); } }));
  const p = await ctx.newPage(), box = [], errors = [];
  // WebKit's words for a request of the page's own that was cut short because the page was left.
  const left = e => /cannot load http:\/\/localhost:\d+\/.* due to access control checks/.test(e.message);
  p.on('pageerror', e => left(e) || errors.push((e.stack || e.message).split('\n').slice(0, 2).join(' ').replace(/localhost:\d+/g, 'host')));
  try { await p.goto(base + scene.path, { waitUntil: 'load', timeout: 90000 }); await scene.run(p, box); } catch (e) { errors.push('scene: ' + e.message.split('\n')[0]); }
  return { box, errors, p, ctx };
}

// What the account left in its bag earlier is a number in the header of every page.
const emptyBag = async () => { const { store: api, nonce } = window.KEKA || JSON.parse(document.getElementById('wp-script-module-data-@keka/core').textContent), h = { 'Content-Type': 'application/json', Nonce: nonce }, c = await (await fetch(api + 'cart')).json(); for (const it of c.items || []) await fetch(api + 'cart/remove-item', { method: 'POST', headers: h, body: JSON.stringify({ key: it.key }) }); };
async function bagOut(browser, base, state) { const c = await browser.newContext({ storageState: state }), p = await c.newPage(); await p.goto(base + PIECE); await p.evaluate(emptyBag); await c.close(); }

let bad = 0, states = 0, elements = 0;
/** What differs between a state of the reference and the same state of this version. */
/** The same photograph from another file: the squares have the same colour, so the one is laid over the other. */
function overlay(m, n, [l, t, r, b]) {
  const S = 16, x0 = Math.max(0, l), y0 = Math.max(0, t), x1 = Math.min(m.width, r), y1 = Math.min(m.height, b), mean = (i, X, Y, c) => { let sum = 0, k = 0; for (let y = Y; y < Math.min(Y + S, y1); y++) for (let x = X; x < Math.min(X + S, x1); x++) { sum += i.data[(y * i.width + x) * 4 + c]; k++; } return sum / k; };
  // A square at the edge is a whole one too: a strip one pixel high tells nothing.
  const from = (v, lo, hi) => Math.max(lo, Math.min(v, hi - S));
  for (let j = y0; j < y1; j += S) for (let i = x0; i < x1; i += S) for (const c of [0, 1, 2]) if (Math.abs(mean(m, from(i, x0, x1), from(j, y0, y1), c) - mean(n, from(i, x0, x1), from(j, y0, y1), c)) > 14) return false;
  for (let y = y0; y < y1; y++) m.data.copy(n.data, (y * m.width + x0) * 4, (y * m.width + x0) * 4, (y * m.width + Math.max(x0, x1)) * 4);
  return true;
}
function differ(x, y) {
  const wrong = [], notes = []; let off = [], keep = null;
  if (x.shot && y.shot && !x.shot.equals(y.shot)) {
    const m = PNG.sync.read(x.shot), n = PNG.sync.read(y.shot);
    if (m.width !== n.width || m.height !== n.height) wrong.push(`${x.name}: ${m.width}x${m.height} against ${n.width}x${n.height}`);
    else {
      (x.sharper || []).forEach(box => overlay(m, n, box));
      const d = new PNG({ width: m.width, height: m.height }), count = pixelmatch(m.data, n.data, d.data, m.width, m.height, { threshold: .05 });
      // A handful of pixels is the smoothing of edges in layers that move; places and styles below are exact.
      if (count && count <= 40) notes.push(`${x.name}: ${count} pixels`);
      else if (count) { wrong.push(`${x.name}: ${count} pixels differ`); keep = d; }
    }
  }
  if (x.els && y.els) {
    const there = new Map(y.els.map(e => [e.at, e]));
    if (x.els.length !== y.els.length) wrong.push(`${x.name}: ${x.els.length} elements against ${y.els.length}`);
    off = x.els.filter(e => { const t = there.get(e.at); return !t || t.s !== e.s || t.rect !== e.rect || t.text !== e.text; });
    off.slice(0, 6).forEach(e => { const t = there.get(e.at); wrong.push(`${x.name}: ${e.name} ${!t ? 'is missing' : t.rect !== e.rect ? `stands at ${e.rect} against ${t.rect}` : t.text !== e.text ? `says "${e.text.slice(0, 60)}" against "${t.text.slice(0, 60)}"` : 'has another style'}`); });
    if (off.length > 6) wrong.push(`${x.name}: ${off.length} elements differ in all`);
  }
  return { wrong, notes, off, keep, x, y };
}
/**
 * Frames come when the browser likes, so now and then a state is caught a hair apart. A page that differs is drawn again, by both
 * versions, and a state counts as the same only if both versions have been seen in exactly that state. A real difference never is.
 */
const TRIES = +process.env.TRIES || 4;
async function judge(browser, name, scene, screen, sa, sb) {
  const as = [], bs = [];
  for (let k = 1; ; k++) {
    const [a, b] = await Promise.all([draw(browser, A, sa, scene, screen), draw(browser, B, sb, scene, screen)]); as.push(a); bs.push(b);
    const whole = l => { const t = l.filter(d => !d.errors.some(e => e.startsWith('scene:'))); return t.length ? t : l; }, ua = whole(as), ub = whole(bs), wrong = [], notes = [], known = new Set(as.flatMap(d => d.errors));
    ua[0].errors.forEach(e => wrong.push('reference, script: ' + e)); new Set(bs.flatMap(d => d.errors).filter(e => !e.startsWith('scene:'))).forEach(e => { if (!known.has(e)) wrong.push('this version, script: ' + e); }); ub[0].errors.filter(e => e.startsWith('scene:')).forEach(e => wrong.push('this version, ' + e));
    const n = Math.max(ua[0].box.length, ub[0].box.length); let worst = null;
    if (ua[0].box.length !== ub[0].box.length) wrong.push(`${ua[0].box.length} states against ${ub[0].box.length}`);
    for (let i = 0; i < n; i++) {
      let best = null;
      for (const x of ua) for (const y of ub) if (x.box[i] && y.box[i] && (!best || best.wrong.length)) { const d = differ(x.box[i], y.box[i]); if (!best || d.wrong.length < best.wrong.length) best = d; }
      if (!best) continue;
      wrong.push(...best.wrong); notes.push(...best.notes); if (best.wrong.length) worst = { best, i };
      best.at = i; (wrong.found ||= []).push(best);
    }
    if (wrong.length && k < TRIES) { await Promise.all([a.ctx.close(), b.ctx.close()]); continue; }
    states += n; elements += ua[0].box.reduce((t, x) => t + (x.els ? x.els.length : 0), 0); bad += wrong.length ? 1 : 0;
    for (const d of wrong.found || []) if (d.keep) { const f = path.join(out, `${name}-${d.x.name}`.replace(/[^\w.-]+/g, '_')); fs.writeFileSync(f + '.a.png', d.x.shot); fs.writeFileSync(f + '.b.png', d.y.shot); fs.writeFileSync(f + '.diff.png', PNG.sync.write(d.keep)); }
    // Which properties: asked while both pages still stand in their last state.
    if (worst && worst.best.off.length && worst.i === a.box.length - 1 && !a.p.isClosed()) {
      const ats = worst.best.off.slice(0, 3).map(e => e.at), [u, v] = await Promise.all([a.p.evaluate(dump, ats), b.p.evaluate(dump, ats)]).catch(() => [[], []]);
      u.forEach((e, j) => { if (!v[j]) return; const props = l => new Map(l.join('').split(';').map(t => [t.slice(0, t.indexOf(':')), t.slice(t.indexOf(':') + 1)])), one = props(e.s), two = props(v[j].s), diff = [...one].filter(([p, val]) => two.get(p) !== val).slice(0, 5); if (diff.length) wrong.push(`    ${e.name}: ` + diff.map(([p, val]) => `${p}: ${val.slice(0, 50)} -> ${String(two.get(p)).slice(0, 50)}`).join('; ')); });
    }
    await Promise.all([a.ctx.close(), b.ctx.close()]);
    console.log([`${wrong.length ? 'FAIL' : 'PASS'}  ${name}  (${n} states${k > 1 ? `, drawn ${k} times` : ''}${notes.length ? '; smoothing: ' + notes.join(', ') : ''})`, ...wrong.map(w => '        ' + w)].join('\n'));
    return;
  }
}

// ---------------------------------------------------------------- what the server sends
const PAGES = ['/', '/collections/', LOOKS, TRACE, '/news/', '/news/page/2/', STORY, '/about/', '/contact/', '/privacy-policy/', '/shop/', PIECE, '/product-category/trousers/', '/?s=london', '/?s=zzzzqq', '/no-such-page/', '/sitemap_index.xml', '/keka_collection-sitemap.xml', '/post-sitemap.xml', '/page-sitemap.xml', '/robots.txt', '/feed/', '/wp-json/wp/v2/keka_collection', '/wp-json/wp/v2/keka_look', '/wp-json/wc/store/v1/products', '/wp-json/wp/v2/product'].filter(Boolean);
// What is meant to differ from the approved version in the code of a page and is seen by nobody: taken out of both, and named.
const MEANT = [
  [/^\/\?s=/, 'found stories: the right size of file, the first one fetched at once', t => t.replace(/<a class="ncard rv"[\s\S]*?<\/a>/g, card => card.replace(/ (sizes|loading|fetchpriority|decoding)="[^"]*"/g, ''))],
  [/^\/product\//, 'structured data: the brand of a piece', t => t.replace(/,"brand":\{"@type":"Brand","name":"[^"]*"\}/g, '')],
];
async function html(browser) {
  const [sa, sb] = await Promise.all([signIn(browser, A), signIn(browser, B)]);
  const tidy = require('./tidy.js');
  // How the theme's own script reaches the page has changed (one file, now modules), and its styles have a shorter name: those tags are taken out of both pages,
  // and the words the script is given are compared by themselves.
  const words = t => { const m = t.match(/var KEKA = (\{.*\});/) || t.match(/id="wp-script-module-data-@keka\/core"[^>]*>\s*(\{.*\})\s*</); return m ? JSON.parse(m[1]).text : null; };
  const own = t => t.replace(/<script id="keka-js-extra">[\s\S]*?<\/script>\n?/, '').replace(/<script[^>]* id="keka-js"[^>]*><\/script>\n?/, '').replace(/<script id="wp-importmap"[^>]*>\s*(\{.*\})\s*<\/script>\n?/, (all, map) => (Object.keys(JSON.parse(map).imports).every(k => k.startsWith('@keka/')) ? '' : all))
    .replace(/(themes\/keka\/assets\/css\/\w+)\.min\.css/g, '$1.css').replace(/<script (?:async )?id="@keka\/\w+-js-module"[^>]*><\/script>\n?/g, '').replace(/<link rel="modulepreload"[^>]* id="@keka\/\w+-js-modulepreload">\n?/g, '').replace(/<script id="wp-script-module-data-@keka\/core"[^>]*>[\s\S]*?<\/script>\n?/, '');
  for (const who of ['guest', 'manager']) for (const u of PAGES) {
    const get = async (base, s) => { const c = await browser.newContext({ storageState: who === 'manager' ? s : undefined }); const r = await c.request.get(base + u, { maxRedirects: 0, timeout: 60000 }); const t = { code: r.status(), to: tidy(r.headers().location || ''), robots: r.headers()['x-robots-tag'] || '', text: tidy(await r.text()) }; t.words = words(t.text); t.text = own(t.text); await c.close(); return t; };
    const [x, y] = await Promise.all([get(A, sa), get(B, sb)]), wrong = [], meant = x.text === y.text ? [] : MEANT.filter(([where]) => where.test(u));
    meant.forEach(([, , out]) => { x.text = out(x.text); y.text = out(y.text); });
    for (const k of ['code', 'to', 'robots']) if (x[k] !== y[k]) wrong.push(`${k}: ${x[k]} against ${y[k]}`);
    if (x.words) for (const [k, v] of Object.entries((y.words || {}))) if (k in x.words && x.words[k] !== v) wrong.push(`the script is told ${k}: ${x.words[k]} against ${v}`);
    if (x.words && !y.words) wrong.push('the script is told nothing');
    if (x.text !== y.text) {
      const l = x.text.split('\n'), m = y.text.split('\n'), sl = new Set(l), sm = new Set(m), gone = l.filter(s => !sm.has(s)), came = m.filter(s => !sl.has(s));
      if (gone.length || came.length) { wrong.push(`${gone.length} lines gone, ${came.length} new`); gone.slice(0, 4).forEach((s, i) => { const t = came[i] || ''; let k = 0; while (k < s.length && s[k] === t[k]) k++; wrong.push(`    - …${s.slice(Math.max(0, k - 40), k + 120).trim()}`); wrong.push(`    + …${t.slice(Math.max(0, k - 40), k + 120).trim()}`); }); if (!gone.length) came.slice(0, 4).forEach(s => wrong.push('    + ' + s.slice(0, 160).trim())); }
      else console.log(`      ${u}: the same lines in another order`);
      const f = path.join(out, (who + u).replace(/[^\w.-]+/g, '_')); fs.writeFileSync(f + '.a.txt', x.text); fs.writeFileSync(f + '.b.txt', y.text);
    }
    states++; bad += wrong.length ? 1 : 0;
    console.log(`${wrong.length ? 'FAIL' : 'PASS'}  ${who} ${u}  (${x.code}, ${(x.text.length / 1024).toFixed(0)} KB)${meant.map(([, why]) => `; meant: ${why}`).join('')}`); wrong.forEach(w => console.log('        ' + w));
  }
}

(async () => {
  fs.mkdirSync(out, { recursive: true });
  const t0 = Date.now(), browser = await playwright[browserName].launch();
  if (process.env.HTML) await html(browser);
  else {
    const names = list('ONLY', Object.keys(scenes)).filter(n => scenes[n].path), screens = list('SCREENS', Object.keys(SCREENS));
    const [sa, sb] = names.some(n => scenes[n].as) ? await Promise.all([signIn(browser, A), signIn(browser, B)]) : [];
    if (sa) await Promise.all([bagOut(browser, A, sa), bagOut(browser, B, sb)]);
    const jobs = names.flatMap(n => (scenes[n].screens || Object.keys(SCREENS)).filter(s => screens.includes(s)).map(s => [n, s]));
    const one = ([n, s]) => judge(browser, `${n} ${s}`, scenes[n], s, sa, sb);
    // The bag belongs to the account, not to the page: its scenes go one after another.
    const alone = jobs.filter(j => scenes[j[0]].alone), rest = jobs.filter(j => !scenes[j[0]].alone);
    const hand = async q => { while (q.length) await one(q.shift()); };
    await Promise.all([...Array(+process.env.HANDS || 3)].map(() => hand(rest))); await hand(alone);
  }
  await browser.close();
  if (!STORY) console.log('\nno story was looked at: STORY=/address/');
  console.log(`\n${browserName}: ${states} states, ${elements} elements, ${bad ? bad + ' pages differ' : 'no difference'}, ${((Date.now() - t0) / 1000).toFixed(0)} s`);
  process.exit(bad ? 1 : 0);
})();

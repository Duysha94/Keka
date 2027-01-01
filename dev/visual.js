// The look of two stands side by side: the reference version and the working one, on the same content.
//   A=http://localhost:8083 B=http://localhost:8085 node dev/visual.js [out-dir]
//   ONLY=home,trace   some scenes      SCREENS=phone   one screen      BROWSER=firefox|webkit
//   WP_USER=KEKA      the manager's name on both stands (password admin)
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
  const style = (el, pseudo) => { const cs = getComputedStyle(el, pseudo); if (pseudo && (cs.content === 'none' || cs.content === 'normal')) return ''; let s = ''; for (const n of names) s += n + ':' + cs.getPropertyValue(n) + ';'; return same(s); };
  const res = [], want = wanted && new Set(wanted);
  const walk = (el, at) => {
    if (SKIP.has(el.tagName.toUpperCase()) || el.id === 'wpadminbar') return;
    // What is hidden keeps the place where the last frame left it, and that frame is a matter of chance.
    const r = el.getBoundingClientRect(), gone = getComputedStyle(el).visibility === 'hidden';
    const rect = gone ? 'hidden' : [r.x + scrollX, r.y + scrollY, r.width, r.height].map(n => Math.round(n * 10) / 10).join(' ');
    const own = [...el.childNodes].filter(n => n.nodeType === 3).map(n => n.textContent.trim()).filter(Boolean).join(' ');
    if (!want || want.has(at)) {
      const s = gone ? ['visibility:hidden'] : [style(el), style(el, '::before'), style(el, '::after')];
      res.push({ at, name: el.tagName.toLowerCase() + (typeof el.className === 'string' && el.className ? '.' + el.className.trim().split(/\s+/).join('.') : ''), rect, text: same(own), s: want ? s : hash(s.join('|')) });
    }
    [...el.children].forEach((c, i) => walk(c, at + '/' + i));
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
  box.push({ name, shot, els: styles ? await p.evaluate(dump) : null });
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
  lightbox: { path: LOOKS, async run(p, box) { await p.locator('.looks .ph').nth(1).click(); await p.waitForSelector('dialog.lightbox[open]'); await p.waitForFunction(() => { const i = document.querySelector('.lbx-img'); return i.complete && i.naturalWidth && !i.classList.contains('loading'); }); await p.waitForTimeout(700); await snap(p, box, 'second photograph'); await p.click('.lbx-next'); await p.waitForFunction(() => !document.querySelector('.lbx-img').classList.contains('loading')); await p.waitForTimeout(500); await snap(p, box, 'third photograph'); } },
  still: { path: '/', motion: 'reduce', async run(p, box) { await p.waitForTimeout(500); await snap(p, box, 'film with reduced motion'); await down(p, box, 4); } },
  focus: { path: '/news/', screens: ['desk'], async run(p, box) { for (let i = 0; i < 4; i++) { await p.keyboard.press('Tab'); await p.waitForTimeout(350); await snap(p, box, 'tab ' + (i + 1)); } } },
  hover: { path: '/', screens: ['desk'], async run(p, box) { await at(p, await p.evaluate(() => { const c = document.querySelector('.cats') || document.querySelector('.foot'); return c.getBoundingClientRect().top + scrollY - 300; })); await p.waitForTimeout(1200); const a = p.locator('.cats a').first(); if (await a.count()) { await a.hover(); await p.waitForTimeout(1200); } await snap(p, box, 'a row of the list'); await p.hover('.top a'); await p.waitForTimeout(600); await snap(p, box, 'a link of the header'); } },
  // the shop, as its manager sees it while it is closed for guests
  shop: { path: '/shop/', as: 'manager', async run(p, box) { await down(p, box, 4); await at(p, 300); const c = p.locator('.pcard-add').first(); await c.scrollIntoViewIfNeeded(); await c.click(); await p.waitForTimeout(600); await snap(p, box, 'sizes of a card'); } },
  category: { path: '/product-category/trousers/', as: 'manager', run: (p, box) => down(p, box, 3) },
  piece: { path: PIECE, as: 'manager', async run(p, box) { await down(p, box, 4); await at(p, 0); await p.locator('.keka-cart label').nth(1).click(); await p.waitForTimeout(500); await snap(p, box, 'size chosen'); if (await p.locator('.guide-link').count()) { await p.locator('.guide-link').first().click(); await p.waitForTimeout(700); await snap(p, box, 'size guide'); } } },
  bag: { path: PIECE, as: 'manager', alone: true, async run(p, box) {
    await p.evaluate(async () => { const api = window.KEKA.store, h = { 'Content-Type': 'application/json', Nonce: window.KEKA.nonce }, c = await (await fetch(api + 'cart')).json(); for (const it of c.items || []) await fetch(api + 'cart/remove-item', { method: 'POST', headers: h, body: JSON.stringify({ key: it.key }) }); });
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
    await p.goto(base + '/wp-login.php'); await p.fill('#user_login', user); await p.fill('#user_pass', 'admin'); await p.click('#wp-submit');
    await p.waitForURL(/wp-admin/, { waitUntil: 'commit', timeout: 90000 }); await new Promise(r => setTimeout(r, 800 + 400 * Math.random()));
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
    if (!document.body.classList.contains('wp-admin')) { const s = document.createElement('style'); s.textContent = '#wpadminbar{display:none!important}'; document.head.append(s); } }));
  const p = await ctx.newPage(), box = [], errors = [];
  p.on('pageerror', e => errors.push(e.message));
  try { await p.goto(base + scene.path, { waitUntil: 'load', timeout: 90000 }); await scene.run(p, box); } catch (e) { errors.push('scene: ' + e.message.split('\n')[0]); }
  return { box, errors, p, ctx };
}

const say = [];
let bad = 0, states = 0, elements = 0;
async function compare(name, a, b) {
  const wrong = [], notes = [];
  a.errors.forEach(e => wrong.push('reference, script: ' + e)); b.errors.forEach(e => { if (!a.errors.includes(e)) wrong.push('working, script: ' + e); });
  if (a.box.length !== b.box.length) wrong.push(`${a.box.length} states against ${b.box.length}`);
  for (let i = 0; i < Math.min(a.box.length, b.box.length); i++) {
    const x = a.box[i], y = b.box[i]; states++;
    if (x.shot && y.shot && !x.shot.equals(y.shot)) {
      const m = PNG.sync.read(x.shot), n = PNG.sync.read(y.shot);
      if (m.width !== n.width || m.height !== n.height) wrong.push(`${x.name}: ${m.width}x${m.height} against ${n.width}x${n.height}`);
      else {
        const d = new PNG({ width: m.width, height: m.height }), count = pixelmatch(m.data, n.data, d.data, m.width, m.height, { threshold: .05 });
        // A handful of pixels is the smoothing of edges in layers that move; places and styles below are exact.
        if (count && count <= 40) notes.push(`${x.name}: ${count} pixels`);
        else if (count) { wrong.push(`${x.name}: ${count} pixels differ`); const f = path.join(out, `${name}-${x.name}`.replace(/[^\w.-]+/g, '_')); fs.writeFileSync(f + '.a.png', x.shot); fs.writeFileSync(f + '.b.png', y.shot); fs.writeFileSync(f + '.diff.png', PNG.sync.write(d)); }
      }
    }
    if (x.els && y.els) {
      const there = new Map(y.els.map(e => [e.at, e])); elements += x.els.length;
      if (x.els.length !== y.els.length) wrong.push(`${x.name}: ${x.els.length} elements against ${y.els.length}`);
      const off = x.els.filter(e => { const t = there.get(e.at); return !t || t.s !== e.s || t.rect !== e.rect || t.text !== e.text; });
      off.slice(0, 6).forEach(e => { const t = there.get(e.at); wrong.push(`${x.name}: ${e.name} ${!t ? 'is missing' : t.rect !== e.rect ? `stands at ${e.rect} against ${t.rect}` : t.text !== e.text ? `says "${e.text.slice(0, 60)}" against "${t.text.slice(0, 60)}"` : 'has another style'}`); });
      if (off.length > 6) wrong.push(`${x.name}: ${off.length} elements differ in all`);
      // Which properties: asked again while both pages still stand in their last state.
      if (off.length && i === a.box.length - 1 && !a.p.isClosed()) {
        const ats = off.slice(0, 3).map(e => e.at), [u, v] = await Promise.all([a.p.evaluate(dump, ats), b.p.evaluate(dump, ats)]).catch(() => [[], []]);
        u.forEach((e, k) => { if (!v[k]) return; const props = s => new Map(s.join('').split(';').map(l => [l.slice(0, l.indexOf(':')), l.slice(l.indexOf(':') + 1)])); const s = props(e.s), t = props(v[k].s), diff = [...s].filter(([n, val]) => t.get(n) !== val).slice(0, 5); if (diff.length) wrong.push(`    ${e.name}: ` + diff.map(([n, val]) => `${n}: ${val.slice(0, 50)} -> ${String(t.get(n)).slice(0, 50)}`).join('; ')); });
      }
    }
  }
  bad += wrong.length ? 1 : 0;
  say.push(`${wrong.length ? 'FAIL' : 'PASS'}  ${name}  (${a.box.length} states${notes.length ? '; smoothing: ' + notes.join(', ') : ''})`); wrong.forEach(w => say.push('        ' + w));
  console.log(say.splice(0).join('\n'));
}

// ---------------------------------------------------------------- what the server sends
const PAGES = ['/', '/collections/', LOOKS, TRACE, '/news/', '/news/page/2/', STORY, '/about/', '/contact/', '/privacy-policy/', '/shop/', PIECE, '/product-category/trousers/', '/?s=london', '/?s=zzzzqq', '/no-such-page/', '/sitemap_index.xml', '/keka_collection-sitemap.xml', '/post-sitemap.xml', '/page-sitemap.xml', '/robots.txt', '/feed/', '/wp-json/wp/v2/keka_collection', '/wp-json/wp/v2/keka_look', '/wp-json/wc/store/v1/products', '/wp-json/wp/v2/product'].filter(Boolean);
async function html(browser) {
  const [sa, sb] = await Promise.all([signIn(browser, A), signIn(browser, B)]);
  const tidy = s => s.replace(/localhost(:|%3A)\d+/g, 'host').replace(/([?&](?:#038;|amp;)?ver=)[\w.-]+/g, '$1').replace(/"(nonce|createNonceMiddleware|_wpnonce|wp_rest|[a-z_]*nonce)":"[0-9a-f]{10}"/gi, '"$1":""').replace(/(nonce=|_wpnonce=|_wpnonce" value="|nonce" value="|createNonceMiddleware\( ")[0-9a-f]{10}/g, '$1').replace(/(cf-turnstile-(?:br-)?cf7-|"-cf7-|data-redraw-id=\\?"|quantity_)[0-9a-f]+/g, '$1').replace(/Hit Ratio: [\s\S]*?<\/a>/g, '').replace(/(class="bag-n">)\d+/g, '$1').replace(/<link [^>]*rel='prefetch'[^>]*>/g, '').replace(/<!--[\s\S]*?-->/g, c => (/W3 Total|Redis|Performance optimized|Served from|Generated/i.test(c) ? '' : c)).replace(/(lastBuildDate>)[^<]*/g, '$1').replace(/"validThrough":"[^"]*"/g, '');
  for (const who of ['guest', 'manager']) for (const u of PAGES) {
    const get = async (base, s) => { const c = await browser.newContext({ storageState: who === 'manager' ? s : undefined }); const r = await c.request.get(base + u, { maxRedirects: 0, timeout: 60000 }); const t = { code: r.status(), to: tidy(r.headers().location || ''), robots: r.headers()['x-robots-tag'] || '', text: tidy(await r.text()) }; await c.close(); return t; };
    const [x, y] = await Promise.all([get(A, sa), get(B, sb)]), wrong = [];
    for (const k of ['code', 'to', 'robots']) if (x[k] !== y[k]) wrong.push(`${k}: ${x[k]} against ${y[k]}`);
    if (x.text !== y.text) {
      const l = x.text.split('\n'), m = y.text.split('\n'), sl = new Set(l), sm = new Set(m), gone = l.filter(s => !sm.has(s)), came = m.filter(s => !sl.has(s));
      if (gone.length || came.length) { wrong.push(`${gone.length} lines gone, ${came.length} new`); gone.slice(0, 4).forEach((s, i) => { const t = came[i] || ''; let k = 0; while (k < s.length && s[k] === t[k]) k++; wrong.push(`    - …${s.slice(Math.max(0, k - 40), k + 120).trim()}`); wrong.push(`    + …${t.slice(Math.max(0, k - 40), k + 120).trim()}`); }); if (!gone.length) came.slice(0, 4).forEach(s => wrong.push('    + ' + s.slice(0, 160).trim())); }
      else console.log(`      ${u}: the same lines in another order`);
      const f = path.join(out, (who + u).replace(/[^\w.-]+/g, '_')); fs.writeFileSync(f + '.a.txt', x.text); fs.writeFileSync(f + '.b.txt', y.text);
    }
    states++; bad += wrong.length ? 1 : 0;
    console.log(`${wrong.length ? 'FAIL' : 'PASS'}  ${who} ${u}  (${x.code}, ${(x.text.length / 1024).toFixed(0)} KB)`); wrong.forEach(w => console.log('        ' + w));
  }
}

(async () => {
  fs.mkdirSync(out, { recursive: true });
  const t0 = Date.now(), browser = await playwright[browserName].launch();
  if (process.env.HTML) await html(browser);
  else {
    const names = list('ONLY', Object.keys(scenes)).filter(n => scenes[n].path), screens = list('SCREENS', Object.keys(SCREENS));
    const [sa, sb] = names.some(n => scenes[n].as) ? await Promise.all([signIn(browser, A), signIn(browser, B)]) : [];
    const jobs = names.flatMap(n => (scenes[n].screens || Object.keys(SCREENS)).filter(s => screens.includes(s)).map(s => [n, s]));
    const one = async ([n, s]) => { const [a, b] = await Promise.all([draw(browser, A, sa, scenes[n], s), draw(browser, B, sb, scenes[n], s)]); await compare(`${n} ${s}`, a, b); await Promise.all([a.ctx.close(), b.ctx.close()]); };
    // The bag belongs to the account, not to the page: its scenes go one after another.
    const alone = jobs.filter(j => scenes[j[0]].alone), rest = jobs.filter(j => !scenes[j[0]].alone);
    const hand = async q => { while (q.length) await one(q.shift()); };
    await Promise.all([...Array(+process.env.HANDS || 3)].map(() => hand(rest))); await hand(alone);
  }
  await browser.close();
  console.log(`\n${browserName}: ${states} states, ${elements} elements, ${bad ? bad + ' pages differ' : 'no difference'}, ${((Date.now() - t0) / 1000).toFixed(0)} s`);
  process.exit(bad ? 1 : 0);
})();

// The details of the second audit, one by one, on a filled stand: node dev/e2e-details.js [screenshot-dir]
// WP_URL=http://localhost:8083 WP_USER=KEKA for the rehearsal copy of the live site. The shop is closed for guests;
// what needs an open shop is seen as its manager. Every part has a page of its own, so the parts run side by side.
const { chromium } = require('playwright');
const base = process.env.WP_URL || 'http://localhost:8080';
const user = process.env.WP_USER || 'admin';
const out = process.argv[2] || '';
const only = (process.env.ONLY || '').split(',').filter(Boolean);
const results = [];
const check = (name, ok, note = '') => { results.push([ok ? 'PASS' : 'FAIL', name, note]); };
const PHONE = { width: 390, height: 844 }, DESK = { width: 1440, height: 900 };
let b, state;
const page = async (viewport, admin) => {
  const c = await b.newContext({ viewport, storageState: admin ? state : undefined });
  await c.addInitScript(() => { try { sessionStorage.setItem('keka-curtain', '1'); } catch { /* private mode */ } });
  // WooCommerce's own note to the manager of a closed shop lies over the foot of the page until it is dismissed.
  if (admin) await c.addInitScript(() => addEventListener('DOMContentLoaded', () => { const n = document.querySelector('#coming-soon-footer-banner'); if (n) n.remove(); }));
  const p = await c.newPage(); p.errors = []; p.on('pageerror', e => p.errors.push(e.message));
  return p;
};
const shot = async (p, name) => { if (out) await p.screenshot({ path: `${out}/${name}.png` }); };
const go = (p, path) => p.goto(base + path, { waitUntil: 'load' });
const PIECE = '/product/belted-trench/', LOOKS = '/collections/keka-ss24/';

const empty = p => p.evaluate(async () => { const { store: api, nonce } = window.KEKA || JSON.parse(document.getElementById('wp-script-module-data-@keka/core').textContent), h = { 'Content-Type': 'application/json', Nonce: nonce }, c = await (await fetch(api + 'cart')).json(); for (const it of c.items || []) await fetch(api + 'cart/remove-item', { method: 'POST', headers: h, body: JSON.stringify({ key: it.key }) }); });
const parts = {
  // a phone: the menu holds the focus, the page under it is out of reach
  async menu() {
    const p = await page(PHONE); await go(p, '/about/');
    await p.click('.menu-btn'); await shot(p, 'menu');
    const seen = [];
    for (let i = 0; i < 14; i++) { await p.keyboard.press('Tab'); seen.push(await p.evaluate(() => { const a = document.activeElement; return !a || a === document.body || !!a.closest('.menu, .top'); })); }
    check('Phone menu: the focus never leaves it for the page under it', seen.every(Boolean), seen.filter(x => !x).length + ' times outside');
    await p.keyboard.press('Escape');
    check('Phone menu: Escape closes it and gives the page back', await p.evaluate(() => document.querySelector('.menu').hidden && !document.querySelector('main').inert && document.activeElement.classList.contains('menu-btn')));
  },
  // a photograph is open: the Back button of the phone closes it and stays on the page
  async back() {
    const p = await page(PHONE); await go(p, '/collections/'); await go(p, LOOKS);
    const open = async () => { await p.locator('.looks .ph').nth(2).click(); await p.waitForSelector('dialog.lightbox[open]'); await p.waitForTimeout(500); };
    const shut = () => p.waitForFunction(() => !document.querySelector('dialog.lightbox').open, null, { timeout: 4000 }).then(() => true, () => false);
    await open(); await p.goBack({ waitUntil: 'commit' }).catch(() => {});
    check('Back closes the photograph and stays on the page', await shut() && p.url().endsWith(LOOKS));
    await open(); await p.keyboard.press('Escape'); await shut(); await p.waitForTimeout(300);
    await p.goBack({ waitUntil: 'load' });
    check('  closed another way, it leaves no empty step behind', p.url().endsWith('/collections/'), p.url());
  },
  // each page takes the modules of what stands on it and no other; a press that comes before its module is not lost
  async modules() {
    const want = { '/': 'core rows site walk', '/news/': 'core rows site', '/about/': 'about core site', '/collections/': 'core flight site', [LOOKS]: 'core lookbook site', '/contact/': 'core site' }, wrong = [];
    for (const [path, list] of Object.entries(want)) {
      const p = await page(DESK), got = new Set(); p.on('request', r => { const m = r.url().match(/themes\/keka\/assets\/js\/(?:dev\/)?([a-z]+)\.js/); if (m) got.add(m[1]); });
      await p.goto(base + path, { waitUntil: 'load' }); const now = [...got].filter(m => m !== 'shop' && m !== 'lightbox').sort().join(' ');
      if (now !== list) wrong.push(`${path}: ${now}`);
      await p.context().close();
    }
    check('Each page loads the modules of what stands on it', !wrong.length, wrong.join('; '));
    const press = async (answer, name, good) => {
      const p = await page(DESK); await p.route(/\/lightbox\.js/, answer); await p.goto(base + LOOKS, { waitUntil: 'load' });
      await p.locator('.looks .ph').first().click(); check(name, await good(p).then(() => true, () => false)); await p.context().close();
    };
    await press(async r => { await new Promise(t => setTimeout(t, 1500)); await r.continue(); }, 'A photograph is pressed before its window has come: it opens', p => p.waitForSelector('dialog.lightbox[open]', { timeout: 8000 }));
    await press(r => r.abort(), '  the window never comes: the photograph opens by itself', p => p.waitForURL(/\.(jpe?g|png|webp)$/, { timeout: 8000, waitUntil: 'commit' }));
    // What an author may write into a story (a class, an id, data-full) is never taken for the theme's own data.
    const evil = JSON.stringify({ looks: [{ name: 'x', cut: ['x', 1, '1"><img src=x onerror=window.EVIL=1>'], link: '', collection: '', season: '', pieces: [] }] }).replace(/</g, '&lt;').replace(/"/g, '&quot;');
    const fake = `<div class="keka-walk-data">${evil}</div><div id="wp-script-module-data-@keka/core">{&quot;store&quot;:&quot;https://evil.example/&quot;}</div>`, q = await page(DESK), out = [];
    q.on('request', r => { if (/evil\.example/.test(r.url())) out.push(r.url()); });
    await q.route(url => url.pathname === '/' && !url.search, async r => { const a = await r.fetch(); await r.fulfill({ response: a, body: (await a.text()).replace(/<body[^>]*>/, m => m + fake) }); });
    await q.goto(base + '/', { waitUntil: 'load' }); await q.waitForTimeout(800);
    check('Data written by an author is not taken for the theme\'s own', !out.length && await q.evaluate(() => !window.EVIL && document.querySelectorAll('.fig').length > 1));
    await q.route(/\/lightbox\.js/, r => r.abort()); await q.goto(base + LOOKS, { waitUntil: 'load' });
    await q.evaluate(() => { document.querySelector('.looks figure').dataset.full = 'javascript:window.EVIL=1'; }); await q.locator('.looks .ph').first().click();
    check('  nor is an address that is not one of the web', await q.waitForURL(/\.(jpe?g|png|webp)$/, { timeout: 8000, waitUntil: 'commit' }).then(() => true, () => false)); await q.context().close();
    // Somebody else's script at the end of the page (a spam guard, a counter) never answers: the theme's own does not wait for it.
    const held = await page(PHONE); await held.route(/never\.js/, () => {});
    await held.route(url => url.pathname === '/contact/', async r => { const a = await r.fetch(); await r.fulfill({ response: a, body: (await a.text()).replace('</body>', '<script src="/never.js"></script></body>') }); });
    await held.goto(base + '/contact/', { waitUntil: 'commit' });
    check('A script of somebody else that never answers holds nothing back', await held.waitForFunction(() => window.KEKA_ON && [...document.querySelectorAll('main .rv, main .rv-line')].some(e => e.classList.contains('in')), null, { timeout: 5000 }).then(() => true, () => false)); await held.context().close();
    // Modules come in any order.
    const late = [];
    for (const [path, name, good] of [['/', 'walk', () => document.querySelector('.walk').offsetHeight > innerHeight * 3 && document.querySelectorAll('.fig').length > 1], ['/collections/', 'flight', () => document.querySelector('.arch').offsetHeight > innerHeight * 2], ['/', 'site', () => document.querySelector('.walk').offsetHeight > innerHeight * 3], [LOOKS, 'lookbook', () => !document.querySelector('.looks-bar').hidden]]) {
      const l = await page(DESK), errors = []; l.on('pageerror', e => errors.push(e.message)); await l.route(new RegExp(`/${name}\\.js`), async r => { await new Promise(t => setTimeout(t, 900)); await r.continue(); });
      await l.goto(base + path, { waitUntil: 'load' }); if (!await l.waitForFunction(good, null, { timeout: 5000 }).then(() => true, () => false) || errors.length) late.push(`${name}: ${errors[0] || 'not laid out'}`); await l.context().close();
    }
    check('The modules may come in any order', !late.length, late.join('; '));
    const p = await page(DESK); await p.route(/\/core\.js/, r => r.abort()); await p.goto(base + '/news/', { waitUntil: 'load' }); await p.waitForTimeout(2600);
    check('  no script at all: every block of the page is there', await p.evaluate(() => [...document.querySelectorAll('main .rv, main .rv-line, main .rv-up, main .card')].every(el => getComputedStyle(el).opacity === '1'))); await p.context().close();
  },
  // every photograph of a lookbook at one glance
  async overview() {
    const notes = [];
    for (const [name, v] of [['phone', PHONE], ['computer', DESK]]) {
      const p = await page(v); await go(p, LOOKS);
      const tall = () => p.evaluate(() => document.querySelector('.looks').offsetHeight / innerHeight);
      const was = await tall(); await p.click('.looks-view [data-view="over"]'); await p.waitForTimeout(400); const now = await tall();
      await p.evaluate(() => document.querySelector('.looks-bar').scrollIntoView()); await p.waitForTimeout(900); await shot(p, 'overview-' + name);
      const bent = await p.evaluate(() => [...document.querySelectorAll('.looks .ph')].filter(f => { const r = f.getBoundingClientRect(), ar = +getComputedStyle(f).getPropertyValue('--ar'); return Math.abs(r.width / r.height / ar - 1) > .03; }).length);
      const rows = await p.evaluate(() => { const box = document.querySelector('.looks').getBoundingClientRect(), last = {}; document.querySelectorAll('.looks figure').forEach(f => { const r = f.getBoundingClientRect(); last[Math.round(r.top)] = r.right; }); const ends = Object.values(last); return ends.slice(0, -1).filter(x => box.right - x > 6).length; });
      notes.push(`${name}: ${was.toFixed(1)} → ${now.toFixed(1)} screens`);
      check(`Overview on a ${name}: much shorter, every photograph whole, every row full`, now < was / 3 && !bent && !rows, `${notes.pop()}, bent ${bent}, short rows ${rows}`);
      await p.locator('.looks .ph').last().click();
      check('  a photograph opens from it', await p.waitForSelector('dialog.lightbox[open]', { timeout: 5000 }).then(() => true, () => false));
    }
  },
  // the news on a phone: three cards, then a list
  async news() {
    const p = await page(PHONE); await go(p, '/news/');
    const m = await p.evaluate(() => { const c = [...document.querySelectorAll('.stack .card')]; return { full: c.filter(x => x.offsetHeight > innerHeight * .9).length, rows: c.filter(x => x.offsetHeight < 200).length, all: c.length, tall: document.querySelector('.stack').offsetHeight / innerHeight, head: getComputedStyle(document.querySelector('.stack-h')).display }; });
    check('News on a phone: three stories large, the older ones a list', m.full === 3 && m.rows === m.all - 3 && m.head !== 'none', JSON.stringify(m));
    await p.evaluate(() => { const y = document.querySelector('.stack-h').getBoundingClientRect().top + scrollY; scrollTo(0, y - 60); }); await p.waitForTimeout(900); await shot(p, 'news-list');
    check('  each row can be read and opened', await p.evaluate(() => [...document.querySelectorAll('.card.is-row')].slice(0, 4).every(x => { const r = x.getBoundingClientRect(), a = document.elementFromPoint(r.left + r.width / 2, r.top + r.height / 2); return a && a.closest('.is-row') === x && a.closest('a'); })));
    const d = await page(DESK); await go(d, '/news/');
    check('News on a computer: every story keeps its full-screen card', await d.evaluate(() => [...document.querySelectorAll('.stack .card')].every(x => x.offsetHeight === innerHeight) && getComputedStyle(document.querySelector('.stack-h')).display === 'none'));
  },
  // one name at a time in the flight through the collections
  async flight() {
    for (const [name, v] of [['phone', PHONE], ['computer', DESK]]) {
      const p = await page(v); await go(p, '/collections/');
      const bad = [], total = await p.evaluate(() => document.querySelector('.arch').offsetHeight - innerHeight); let any = 0;
      for (let k = 0; k <= 26; k++) {
        await p.evaluate(y => scrollTo({ top: y, behavior: 'instant' }), total * k / 26); await p.waitForTimeout(420);
        const seen = await p.evaluate(() => [...document.querySelectorAll('.arch-world .a-item')].filter(e => !e.querySelector('.a-ph')).filter(e => +getComputedStyle(e).opacity > .12 && getComputedStyle(e).visibility !== 'hidden' && getComputedStyle(e).display !== 'none').map(e => e.textContent.trim()));
        any += seen.length ? 1 : 0; if (seen.length > 1) bad.push(seen.join('+'));
        if (k === 7) await shot(p, 'flight-' + name);
      }
      check(`Collections on a ${name}: one name at a time`, any > 5 && !bad.length, any + ' views with a name, ' + bad.join(' '));
    }
    // A name takes 86% of the screen at most, however long it is, and after the screen is turned in the middle of the flight.
    // Asked for is 90: the smaller the letters, the more a machine may round them. Measured with its perspective it took 124-166%.
    for (const [name, v] of [['a computer', DESK], ['a phone', PHONE]]) {
      const p = await page(v); await p.route(u => u.pathname === '/collections/', async r => { const a = await r.fetch(); await r.fulfill({ response: a, body: (await a.text()).replace('[{"title":"', '[{"title":"A Long Way Down The Runway ') }); });
      const wide = () => p.evaluate(() => { const W = document.querySelector('.arch').clientWidth, [e] = [...document.querySelectorAll('.a-title')].sort((a, b) => b.offsetWidth - a.offsetWidth); return e ? { part: Math.round(e.offsetWidth / W * 100), name: `${e.firstChild.textContent.slice(0, 30)} ${e.style.fontSize}` } : { part: 999, name: 'no names' }; });
      await go(p, '/collections/'); await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(900); const first = await wide();
      await p.evaluate(() => scrollTo(0, innerHeight * 5)); await p.waitForTimeout(900); await p.setViewportSize({ width: v.height, height: v.width }); await p.waitForTimeout(900); const turned = await wide();
      check(`Flight on ${name}: a long name fits the screen, and after it is turned`, first.part <= 90 && turned.part <= 90, `${first.part}%, ${first.name}; turned ${turned.part}%, ${turned.name}`); await p.context().close();
    }
  },
  // the sign-up: one request, a word while it goes, an answer; without the script an answer too
  async signup() {
    const p = await page(PHONE); await go(p, '/about/'); let asked = 0;
    await p.route('**/keka/v1/subscribe*', async r => { asked++; await new Promise(x => setTimeout(x, 700)); await r.fulfill({ status: 200, contentType: 'application/json', body: '{"ok":true}' }); });
    const f = p.locator('form.notify').first(); await f.scrollIntoViewIfNeeded(); await f.locator('input[type=email]').fill('a@example.com');
    await f.locator('button').evaluate(x => { x.click(); x.click(); x.click(); }); await p.waitForTimeout(150);
    const word = await f.locator('button').textContent(); await p.waitForFunction(() => /./.test(document.querySelector('form.notify .status').textContent), null, { timeout: 5000 });
    check('Sign-up: says it is sending and sends once', asked === 1 && /Sending/i.test(word) && /Thank/i.test(await f.locator('.status').textContent()), `${asked} request, “${word.trim()}”`);
    check('  says what one agrees to, with the privacy policy', await f.locator('.consent a[href*="privacy"]').count() === 1); await shot(p, 'signup');
    const c = await b.newContext({ viewport: PHONE, javaScriptEnabled: false }), n = await c.newPage(); await go(n, '/about/');
    await n.locator('form.notify input[type=email]').first().fill('nojs@example.com'); await n.locator('form.notify button').first().click(); await n.waitForLoadState('load');
    check('Sign-up without the script: an answer on the page, no address in the link', /Thank/i.test(await n.locator('form.notify .status').first().textContent()) && !/example/.test(n.url()), n.url().replace(base, ''));
  },
  // Contact: a link under a topic opens the form with it chosen
  async contact() {
    const p = await page(DESK); await go(p, '/contact/'); const got = [];
    for (const a of await p.locator('a[data-topic]').all()) { await a.click(); await p.waitForTimeout(150); got.push([await a.getAttribute('data-topic'), await p.locator('#enquiry select').inputValue()]); }
    await shot(p, 'contact');
    check('Contact: Press, Collab and Retail choose their subject in the form', got.length === 3 && got.every(x => x[0] === x[1]) && await p.locator('#enquiry .wpcf7-not-valid-tip').count() === 0, got.map(x => x.join('=')).join(', '));
  },
  // small things of the look: contrast, columns, last words, sizes of letters
  async look() {
    const p = await page(DESK); await go(p, '/about/');
    const m = await p.evaluate(() => { const li = [...document.querySelectorAll('.pillars-list li')], top = li.map(x => Math.round(x.getBoundingClientRect().top)), ph = [...document.querySelectorAll('.pillars-ph')].map(x => Math.round(x.getBoundingClientRect().bottom)), box = document.querySelector('.pillars-list').getBoundingClientRect(); return { top, ph, out: Math.max(...[...document.querySelectorAll('.pillars-list *')].map(x => x.getBoundingClientRect().right)) - box.right }; });
    check('About: the three photographs end on one line, inside the margins', new Set(m.top).size === 1 && Math.max(...m.ph) - Math.min(...m.ph) <= 2 && m.out < 1, JSON.stringify(m));
    const grey = await p.evaluate(() => { const lum = s => { const v = s.match(/[\d.]+/g).slice(0, 3).map(x => { const c = x / 255; return c <= .03928 ? c / 12.92 : ((c + .055) / 1.055) ** 2.4; }); return .2126 * v[0] + .7152 * v[1] + .0722 * v[2]; }; return [...document.querySelectorAll('form.notify input[type=email]')].map(i => { let e = i; while (e && /rgba\(0, 0, 0, 0\)/.test(getComputedStyle(e).backgroundColor)) e = e.parentElement; const a = lum(getComputedStyle(i, '::placeholder').color), z = lum(getComputedStyle(e || document.body).backgroundColor); return (Math.max(a, z) + .05) / (Math.min(a, z) + .05); }); });
    check('The hint in the sign-up field can be read (contrast 4.5 and more)', grey.length > 0 && grey.every(x => x >= 4.5), grey.map(x => x.toFixed(1)).join(' '));
    const small = [], ph = await page(PHONE);
    for (const path of ['/', '/about/', '/news/', LOOKS, '/contact/']) { await go(ph, path); const s = await ph.evaluate(() => { const w = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT), bad = new Set(); for (let n; (n = w.nextNode());) { const e = n.parentElement; if (!n.data.trim() || !e.offsetWidth || e.closest('script, style, noscript, .vh, #cookie-notice, #wpadminbar, .cf-turnstile')) continue; const f = parseFloat(getComputedStyle(e).fontSize); if (f < 11) bad.add(`${e.className || e.tagName}:${f}`); } return [...bad]; }); if (s.length) small.push(path + ' ' + s.join(' ')); }
    check('Phone: no letters smaller than 11 px', !small.length, small.join(' | '));
    await go(p, '/?s=zzzzqq'); await shot(p, 'search');
    check('Empty search: a field to try again and ways on', await p.locator('main form[role=search] input').count() === 1 && await p.locator('main .links a').count() >= 2);
    await go(p, '/nothing-here-x/');
    check('Page not found: the same field', await p.locator('main form[role=search] input').count() === 1);
  },
  // the line-up: the finale can be reached, stands inside the screen, and lets the page go on
  async finale() {
    for (const [name, v] of [['phone', PHONE], ['tablet', { width: 834, height: 1112 }], ['computer', DESK]]) {
      const p = await page(v); await go(p, '/'); await p.waitForTimeout(400);
      await p.evaluate(() => scrollTo(0, document.querySelector('.walk').offsetTop + innerHeight * 1.02)); await p.waitForTimeout(1500);
      const one = await p.evaluate(() => { const f = [...document.querySelectorAll('.walk .fig')].map(x => [x.getBoundingClientRect(), +getComputedStyle(x).opacity, x]).filter(x => x[1] > .9).sort((x, y) => y[0].height - x[0].height)[0][0], l = document.querySelector('.look').getBoundingClientRect(); return { foot: Math.round(f.bottom), panel: Math.round(innerWidth < 900 ? l.top : innerHeight), n: document.querySelector('.look-no').textContent }; });
      check(`Line-up on a ${name}: the model in front stands on the floor, feet and all`, one.foot <= one.panel + 1 && /^01/.test(one.n), JSON.stringify(one)); await shot(p, 'walk-' + name);
      await p.evaluate(() => { const w = document.querySelector('.walk'); scrollTo(0, w.offsetTop + w.offsetHeight - innerHeight * 1.36); }); await p.waitForTimeout(3200); await shot(p, 'finale-' + name);
      const all = await p.evaluate(() => { const f = [...document.querySelectorAll('.walk .fig')]; return { n: f.length, seen: f.filter(x => { const r = x.getBoundingClientRect(); return +getComputedStyle(x).opacity > .95 && r.left > -14 && r.right < innerWidth + 14 && r.top > 0 && r.bottom <= innerHeight + 1; }).length, word: document.querySelector('.look-no').textContent }; });
      check(`  the finale: every model on the screen, whole`, all.n > 1 && all.seen === all.n && /finale/i.test(all.word), JSON.stringify(all));
      // A busy machine draws this scroll for 5-8 seconds; it always arrives, so the check waits for it.
      await p.click('.look .js-prev'); await p.waitForFunction(n => new RegExp(`^0?${n} /`).test(document.querySelector('.look-no').textContent), all.n, { timeout: 30000 }).catch(() => {});
      check('  Previous goes back to the last look', new RegExp(`^0?${all.n} /`).test(await p.textContent('.look-no')), await p.textContent('.look-no'));
      check('  no script errors', !p.errors.length, p.errors.join(' | '));
    }
  },
  // the shop's data addresses are closed with the shop
  async closed() {
    const p = await page(DESK), got = [];
    for (const path of ['/wp-json/wc/store/v1/products', '/wp-json/wc/store/products/categories', '/wp-json/wp/v2/product', '/wp-json/wp/v2/product_cat', '/?rest_route=/wc/store/v1/products', '/wp-json/WC/Store/V1/Products', '/wp-json/wc/STORE/products', '/wp-json/WP/v2/Product', '/?rest_route=/Wc/store/v1/Products/']) got.push((await p.request.get(base + path)).status());
    const id = await (await page(DESK, true)).request.get(base + '/wp-json/wc/store/v1/products?per_page=1&type=variable').then(r => r.json()).then(j => j[0].id);
    for (const [path, form] of [['/?wc-ajax=get_variation', 1], ['/wp-admin/admin-ajax.php?action=woocommerce_get_variation', 1], ['/wp-json/wc/ucp/v1/catalog/search', 0], ['/wp-json/wc/ucp/v1/catalog/lookup', 0], ['/wp-json/WC/UCP/v1/catalog/product', 0]]) got.push((await p.request.post(base + path, form ? { form: { product_id: id, attribute_pa_size: 'm' } } : { data: { query: 'trench', id: String(id), ids: [String(id)] } })).status());
    check('Guest: pieces and prices are not given out by the data addresses', got.every(x => x === 403 || x === 404), got.join(' '));
    const s = await (await p.request.get(base + '/wp-json/wp/v2/search?search=trench')).json();
    check('  nor by the search of the site', Array.isArray(s) && !s.some(x => x.subtype === 'product'));
  },
  // pressing twice adds once; a cached total with tax; the focus after a size
  async bag() {
    const p = await page(DESK, true); let asked = 0;
    await go(p, PIECE); await p.route('**/cart/add-item*', async r => { asked++; await new Promise(x => setTimeout(x, 500)); await r.continue(); });
    await p.locator('.keka-cart .size input:not(:disabled)').first().check({ force: true });
    await p.locator('.keka-cart .single_add_to_cart_button').evaluate(x => { x.click(); x.click(); x.click(); }); await p.waitForFunction(() => /Added/.test(document.querySelector('.add-msg').textContent), null, { timeout: 20000 });
    check('Add to bag pressed three times adds one piece', asked === 1, asked + ' requests');
    await go(p, '/shop/'); asked = 0; const card = p.locator('.pcard').nth(2); await card.hover(); await card.locator('.pcard-add').click(); await card.locator('.pcard-sizes button:not(:disabled)').first().click();
    await p.waitForFunction(() => [...document.querySelectorAll('.pcard-add')].some(x => /Added/.test(x.textContent)), null, { timeout: 20000 });
    check('A size on a card: the focus is back on its button, which says Added', await p.evaluate(() => /Added/.test(document.activeElement.textContent) && document.activeElement.classList.contains('pcard-add')));
    check('  it is said aloud', await p.waitForFunction(() => /Added/.test(document.querySelector('.voice').textContent), null, { timeout: 2000 }).then(() => true, () => false)); await p.waitForTimeout(3300);
    check('  and says Add again', /^\s*Add\b(?!ed)/.test(await card.locator('.pcard-add').textContent()));
    // prices with 20% tax, as WooCommerce answers when the shop shows them so
    await p.route('**/wc/store/v1/cart', async r => { const a = await r.fetch(), j = await a.json(); if (j.items) { j.totals.total_items = '345833'; j.totals.total_items_tax = '69167'; j.items = j.items.slice(0, 1).map(i => ({ ...i, quantity: 1, prices: { ...i.prices, price: '415000' } })); } await r.fulfill({ response: a, json: j }); });
    await go(p, '/shop/'); await p.click('.bag-btn'); await p.waitForSelector('#bag .bag-list li');
    check('The total in the bag is the sum of the prices shown, tax and all', /4[ ,.]?150/.test(await p.textContent('.bag-total')), await p.textContent('.bag-total'));
    await go(p, '/cart/'); await p.waitForTimeout(2500); await shot(p, 'cart');
    const words = await p.evaluate(() => document.querySelector('main').innerText); check('The page of the bag says Bag, not Cart', /bag/i.test(words) && !/\bcart\b/i.test(words), (words.match(/.*\bcart\b.*/i) || [''])[0]);
    await p.unroute('**/wc/store/v1/cart'); await go(p, '/cart/'); await p.waitForSelector('.wc-block-cart-item__remove-link');
    for (let i = 0; i < 6 && await p.locator('.wc-block-cart-item__remove-link').count(); i++) { await p.locator('.wc-block-cart-item__remove-link').first().click(); await p.waitForTimeout(1500); }
    check('Emptied on its own page, the bag says so and the number at the top follows', /bag is empty/i.test(await p.evaluate(() => document.querySelector('main').innerText)) && await p.textContent('.bag-n') === '0', await p.textContent('.bag-n'));
    check('  and the words on its buttons can be read', await p.evaluate(() => { const b = [...document.querySelectorAll('main .wp-block-button__link')].filter(x => x.offsetWidth); return b.length > 0 && b.every(x => getComputedStyle(x).color !== getComputedStyle(x).backgroundColor); }));
    await empty(p);
  },
  // the form of a piece is WooCommerce's own under the row of sizes; whatever extensions add to it goes to the bag
  async woo() {
    const p = await page(DESK, true), asked = []; p.on('dialog', d => { asked.push(d.message()); d.dismiss(); });
    await go(p, PIECE); await p.evaluate(() => { window.heard = []; window.jQuery('.variations_form').on('found_variation', (e, v) => window.heard.push(v.variation_id)); document.body.addEventListener('wc-blocks_added_to_cart', () => window.heard.push('bag')); });
    await p.click('.keka-cart .single_add_to_cart_button'); check('No size chosen: the page asks, not a window of the browser', !asked.length && /size/i.test(await p.textContent('.add-msg')), asked.join());
    await p.locator('.keka-cart .size input:not(:disabled)').nth(1).check({ force: true });
    const f = await p.evaluate(() => ({ mine: +document.querySelector('.size input:checked').dataset.id, id: +document.querySelector('.variations_form [name=variation_id]').value, heard: window.heard, list: getComputedStyle(document.querySelector('table.variations')).display }));
    check('A size chosen in the row is chosen in WooCommerce\'s form', f.id === f.mine && f.heard.includes(f.mine) && f.list === 'none', JSON.stringify(f));
    await p.waitForTimeout(400); check('  and no field for a quantity appears', await p.locator('.keka-cart .quantity').isHidden());
    await p.click('.keka-cart .single_add_to_cart_button'); await p.waitForFunction(() => /Added/.test(document.querySelector('.add-msg').textContent), null, { timeout: 20000 });
    check('  and WooCommerce\'s blocks hear of the bag', await p.evaluate(() => window.heard.includes('bag')));
    const n = +(await p.textContent('.bag-n')); await p.evaluate(() => { const i = document.createElement('input'); i.name = 'gift_note'; i.value = 'For Ann'; document.querySelector('.variations_form').append(i); });
    const [sent] = await Promise.all([p.waitForRequest(r => r.method() === 'POST' && /product\//.test(r.url())), p.waitForNavigation({ timeout: 30000 }), p.click('.keka-cart .single_add_to_cart_button')]);
    check('A field an extension adds to the form goes with it', /gift_note/.test(sent.postData()) && +(await p.textContent('.bag-n')) === n + 1, (await p.locator('.panel-in .woocommerce-message, .panel-in .wc-block-components-notice-banner').allTextContents()).join().trim().slice(0, 90));
    if ((await p.goto(base + '/product/test-two-choices/')).status() === 200) {
      await p.selectOption('.wc-form select >> nth=0', { index: 1 }); await p.selectOption('.wc-form select >> nth=1', { index: 1 }); const was = +(await p.textContent('.bag-n'));
      await p.waitForSelector('.wc-form .single_add_to_cart_button:not(.disabled)', { timeout: 15000 }); // WooCommerce opens the button a moment after the choice
      await Promise.all([p.waitForNavigation({ timeout: 30000 }), p.click('.wc-form .single_add_to_cart_button')]); check('A piece with two choices goes to the bag through WooCommerce\'s form', +(await p.textContent('.bag-n')) === was + 1);
      await p.goto(base + '/product/test-simple/'); await p.click('.keka-cart .single_add_to_cart_button'); check('A piece without sizes goes to the bag', await p.waitForFunction(() => /Added/.test(document.querySelector('.add-msg').textContent), null, { timeout: 20000 }).then(() => true, () => false));
      const old = await b.newContext({ storageState: state, viewport: { width: 1280, height: 800 }, javaScriptEnabled: false }), o = await old.newPage(); await o.goto(base + PIECE);
      check('Without scripts WooCommerce\'s own list of sizes shows', await o.locator('table.variations select').isVisible() && !(await o.locator('#keka-sizes').isVisible())); await old.close();
    }
    await p.goto(base + '/wp-admin/admin.php?page=wc-status', { waitUntil: 'domcontentloaded' }); const st = await p.evaluate(() => document.body.innerText);
    check('WooCommerce, Status: no copies of its templates in the theme', !/out of date|themes\/keka\/woocommerce/i.test(st));
    check('  no script errors', !p.errors.length, p.errors.join(' | '));
    await go(p, PIECE); await empty(p);
  },
  // a piece on a phone: the choice is at hand until the button itself is on the screen
  async buy() {
    const p = await page(PHONE, true); await p.addInitScript(() => addEventListener('DOMContentLoaded', () => { const s = document.createElement('style'); s.textContent = '#wpadminbar{display:none!important}'; document.head.append(s); }));
    await go(p, PIECE); await p.waitForTimeout(800); await shot(p, 'piece');
    const on = () => p.evaluate(() => { const r = document.querySelector('.buybar').getBoundingClientRect(); return r.bottom <= innerHeight + 1 && r.top < innerHeight - 20 && !document.querySelector('.buybar').inert; });
    const first = await on(); await p.click('.js-buy'); await p.waitForTimeout(1100);
    const m = await p.evaluate(() => { const r = document.querySelector('#keka-sizes').getBoundingClientRect(); return r.top > 0 && r.bottom < innerHeight; });
    check('Piece on a phone: the line at the bottom leads to the sizes and gives way to the button', first && m && !(await on()), [first, m, await on()].join(' ')); await shot(p, 'piece-sizes');
    check('  nothing wider than the screen', await p.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
    const d = await page(DESK, true); await go(d, PIECE); check('  on a computer there is no such line', await d.evaluate(() => getComputedStyle(document.querySelector('.buybar')).display === 'none'));
    check('  a small cut-out is not blown up', await d.evaluate(() => [...document.querySelectorAll('.gal .pack img')].every(i => i.getBoundingClientRect().width <= +getComputedStyle(i.parentElement).getPropertyValue('--fw') * 1.26 + 1 && i.getBoundingClientRect().width > 100)));
  },
  // the list before the shop opens; the rows of a block, each in its own fields
  async admin() {
    const p = await page(DESK, true); await p.goto(base + '/wp-admin/admin.php?page=keka-settings', { waitUntil: 'domcontentloaded' });
    check('Settings: what is left before the shop opens, with links', await p.locator('.keka-ready li').count() >= 7 && await p.locator('.keka-ready li.is-todo a').count() >= 1, (await p.textContent('.keka-ready-h')).trim());
    await go(p, '/contact/'); const id = await p.evaluate(() => (document.body.className.match(/page-id-(\d+)/) || [])[1]);
    await p.goto(`${base}/wp-admin/post.php?post=${id}&action=edit`, { waitUntil: 'domcontentloaded', timeout: 120000 });
    const block = () => p.evaluate(() => wp.data.select('core/block-editor').getBlocks().find(x => x.name === 'keka/facts'));
    await p.waitForFunction(() => window.wp && wp.data && wp.data.select('core/block-editor') && wp.data.select('core/block-editor').getBlocks().some(x => x.name === 'keka/facts'), null, { timeout: 60000 });
    await p.evaluate(() => wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false));
    const was = (await block()).attributes.rows; await p.evaluate(i => wp.data.dispatch('core/block-editor').selectBlock(i), (await block()).clientId);
    const items = p.locator('.keka-fields .keka-item'); await items.first().waitFor({ timeout: 20000 }); const n = await items.count();
    await p.locator('.keka-items > button').click(); await items.nth(n).locator('input').first().fill('Studio | one'); await items.nth(n).locator('textarea').fill('By appointment.');
    const added = (await block()).attributes.rows; await items.nth(n).getByRole('button', { name: 'Move up' }).click(); const moved = (await block()).attributes.rows.split('\n');
    const canvas = p.frameLocator('iframe[name="editor-canvas"]'); const drawn = await canvas.locator('.keka-block .facts', { hasText: 'By appointment.' }).waitFor({ timeout: 20000 }).then(() => true, () => false); await shot(p, 'editor-rows');
    await items.nth(n - 1).getByRole('button', { name: 'Remove' }).click();
    check('Editor: a list has fields for every item; add, move and remove work and the page shows it', added === was + '\nStudio one | By appointment.' && /^Studio/.test(moved[n - 1]) && drawn && (await block()).attributes.rows === was, `${n} items, drawn ${drawn}`);
  }
};

(async () => {
  b = await chromium.launch();
  const c = await b.newContext(), p = await c.newPage();
  await require('./signin.js')(p, base, user);
  state = await c.storageState(); await c.close();
  const todo = Object.keys(parts).filter(k => !only.length || only.includes(k));
  // These fill and empty the same manager's bag, so they wait for one another.
  let turn = Promise.resolve();
  for (const k of ['bag', 'woo']) { const f = parts[k].bind(parts); parts[k] = () => { const mine = turn.then(f); turn = mine.catch(() => {}); return mine; }; }
  await Promise.all([...Array(5)].map(async () => { for (let k; (k = todo.shift());) { try { await parts[k](); } catch (e) { check(k + ' ran to its end', false, String(e).split('\n')[0].slice(0, 300)); } } }));
  await b.close();
  for (const [s, n, note] of results) console.log(`${s}  ${n}${note ? '  (' + note + ')' : ''}`);
  process.exit(results.some(r => r[0] === 'FAIL') ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });

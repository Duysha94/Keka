// End-to-end checks on a stand (dev/serve.sh must be running): node dev/e2e.js [screenshot-dir]
// WP_URL=http://localhost:8083 WP_USER=KEKA for the rehearsal copy of the live site.
// Admin screens, the block editor, the shop and the bag, the closed shop for guests.
const { chromium } = require('playwright');
const base = process.env.WP_URL || 'http://localhost:8080';
const user = process.env.WP_USER || 'admin';
const out = process.argv[2] || '';
const results = [];
const check = (name, ok, note = '') => { results.push([ok ? 'PASS' : 'FAIL', name, note]); };

(async () => {
  const b = await chromium.launch();
  const ctx = await b.newContext({ viewport: { width: 1440, height: 900 } });
  await ctx.addInitScript(() => { try { sessionStorage.setItem('keka-curtain', '1'); } catch (e) {} });
  const p = await ctx.newPage();
  const errors = [];
  p.on('pageerror', e => errors.push(e.message));
  p.on('console', m => { if (m.type() === 'error' && !/favicon|Failed to load resource/.test(m.text())) errors.push(m.text()); });

  // sign in
  await p.goto(base + '/wp-login.php');
  await p.fill('#user_login', user); await p.fill('#user_pass', 'admin'); await p.click('#wp-submit');
  await p.waitForURL(/wp-admin/, { waitUntil: 'commit', timeout: 90000 });

  // KEKA → Setup and Settings
  await p.goto(base + '/wp-admin/admin.php?page=keka', { waitUntil: 'domcontentloaded', timeout: 90000 });
  check('Setup screen lists the steps', (await p.locator('.keka-steps tbody tr').count()) === 11);
  await p.click('.keka-run-one[data-step="looks"]');
  await p.waitForFunction(() => /Done\./.test(document.querySelector('.keka-log').textContent), null, { timeout: 60000 });
  check('Setup step runs from the screen', /already there/.test(await p.textContent('.keka-log')));
  await p.goto(base + '/wp-admin/admin.php?page=keka-settings', { waitUntil: 'domcontentloaded', timeout: 90000 });
  check('Settings screen shows the shop switch', await p.locator('input[name="keka_settings[shop_open]"]').count() === 1);

  // KEKA → Texts: a word changed there shows on the site, an empty field brings the original back
  await p.goto(base + '/wp-admin/admin.php?page=keka-texts', { waitUntil: 'domcontentloaded', timeout: 90000 });
  await p.fill('#keka-t-bag', 'Basket'); await p.click('#submit');
  await p.waitForLoadState('domcontentloaded');
  await p.goto(base + '/', { waitUntil: 'domcontentloaded' });
  check('Texts: a changed word shows on the site', /Basket/.test(await p.textContent('.bag-btn')));
  await p.goto(base + '/wp-admin/admin.php?page=keka-texts', { waitUntil: 'domcontentloaded', timeout: 90000 });
  await p.fill('#keka-t-bag', ''); await p.click('#submit');
  await p.waitForLoadState('domcontentloaded');
  await p.goto(base + '/', { waitUntil: 'domcontentloaded' });
  check('Texts: an empty field brings the original back', /^\s*Bag/.test(await p.textContent('.bag-btn')));

  // the block editor loads the KEKA blocks
  await p.goto(base + '/', { waitUntil: 'domcontentloaded' });
  const homeId = +(((await p.getAttribute('body', 'class')) || '').match(/page-id-(\d+)/) || [0, 0])[1];
  await p.goto(base + `/wp-admin/post.php?post=${homeId}&action=edit`, { waitUntil: 'domcontentloaded', timeout: 120000 });
  const editor = p.frameLocator('iframe[name="editor-canvas"]');
  await editor.locator('.keka-block-card').first().waitFor({ timeout: 60000 }).catch(() => {});
  const cards = await editor.locator('.keka-block-card').count();
  check('Block editor shows the KEKA blocks of the home page', cards >= 6, cards + ' blocks');
  await p.evaluate(() => { const k = wp.data.select('core/block-editor').getBlocks().filter(x => x.name.startsWith('keka/')); if (k[1]) wp.data.dispatch('core/block-editor').selectBlock(k[1].clientId); });
  await editor.locator('.keka-card-fields').first().waitFor({ timeout: 15000 }).catch(() => {});
  check('A selected KEKA block shows its fields in the page', (await editor.locator('.keka-card-fields input, .keka-card-fields textarea').count()) > 0);
  if (out) await p.screenshot({ path: out + '/editor.png' });

  // shop as a shop manager: product page, size, add to bag (the bag starts empty)
  errors.length = 0;
  await p.goto(base + '/product/belted-trench/');
  await p.evaluate(async () => {
    const api = window.KEKA.store, h = { 'Content-Type': 'application/json', Nonce: window.KEKA.nonce };
    const cart = await (await fetch(api + 'cart')).json();
    for (const it of cart.items || []) await fetch(api + 'cart/remove-item', { method: 'POST', headers: h, body: JSON.stringify({ key: it.key }) });
  });
  await p.reload();
  await p.click('.keka-cart .add-row button');
  check('Adding without a size asks for one', /size/i.test(await p.textContent('.add-msg')));
  await p.click('.size:has(input[value="m"])');
  await p.click('.keka-cart .add-row button');
  await p.waitForFunction(() => /Added/.test(document.querySelector('.add-msg').textContent), null, { timeout: 20000 });
  check('A size goes to the bag from the product page', true, await p.textContent('.add-msg'));
  check('The bag count rises', (await p.textContent('.bag-n')).trim() === '1');

  // quick sizes on a card
  await p.goto(base + '/shop/');
  const card = p.locator('.pcard').nth(1);
  await card.hover(); await card.locator('.pcard-add').click();
  await card.locator('.pcard-sizes button').nth(2).click();
  await p.waitForFunction(() => document.querySelector('.bag-n').textContent.trim() === '2', null, { timeout: 20000 });
  check('A size goes to the bag from a card', true);

  // the bag drawer
  await p.click('.bag-btn');
  await p.waitForSelector('#bag .bag-list li', { timeout: 20000 });
  check('The bag lists two pieces', (await p.locator('#bag .bag-list li').count()) === 2);
  if (out) await p.screenshot({ path: out + '/bag.png' });
  await p.locator('#bag .bag-list li .rm').first().click();
  await p.waitForFunction(() => document.querySelectorAll('#bag .bag-list li').length === 1, null, { timeout: 20000 });
  check('A piece can be removed from the bag', true);
  const checkout = await p.getAttribute('#bag .bag-checkout', 'href');
  await p.keyboard.press('Escape');
  const res = await p.goto(checkout);
  check('Checkout opens', res.status() === 200, checkout);
  if (out) await p.screenshot({ path: out + '/checkout.png' });
  check('No script errors in the shop', errors.length === 0, errors.join(' | '));

  // the line-up: a piece from the walk
  errors.length = 0;
  await p.goto(base + '/');
  await p.evaluate(() => scrollTo(0, document.querySelector('.walk').offsetTop + innerHeight * 1.0)); await p.waitForTimeout(1800);
  await p.locator('.look .piece-add').first().click();
  await p.locator('.look .piece-sizes:not([hidden]) button').first().click();
  await p.waitForFunction(() => /Added/.test(document.querySelector('.look .piece-add').textContent), null, { timeout: 20000 });
  check('A size goes to the bag from the line-up', true);
  check('No script errors on the home page', errors.length === 0, errors.join(' | '));

  // a guest sees no shop while it is closed
  const guest = await b.newContext({ viewport: { width: 1440, height: 900 } });
  const g = await guest.newPage();
  const gerr = [];
  g.on('pageerror', e => gerr.push(e.message));
  await g.goto(base + '/');
  check('Guest: no bag in the header', (await g.locator('.bag-btn').count()) === 0);
  check('The header shows the KEKA logo', (await g.locator('.top .mark svg.mark-logo').count()) === 1);
  // the first seconds: nothing changes colour or pops in; the film runs over its own first frame
  const homeHtml = await (await g.request.get(base + '/')).text();
  check('Home: the header starts light over the film, the curtain is there from the first paint', /<header class="top over"/.test(homeHtml) && /<div class="curtain" aria-hidden="true">/.test(homeHtml) && homeHtml.indexOf('class="curtain"') < homeHtml.indexOf('<header'));
  check('Home: the film starts over its own still, no other picture in its place', /class="film" style="--still:url/.test(homeHtml) && !/<video[^>]*poster=/.test(homeHtml));
  const filmRuns = await g.waitForFunction(() => document.querySelector('.film.live') && !document.querySelector('.film video').paused && !document.querySelector('.curtain'), null, { timeout: 9000 }).then(() => true, () => false);
  check('Home: the film plays and the curtain lifts over it', filmRuns);
  check('Guest: the home page shows the pieces, Coming soon in place of prices', (await g.locator('.rail .pcard').count()) > 0 && (await g.locator('.rail .pcard-soon').count()) === (await g.locator('.rail .pcard').count()) && (await g.locator('.cats li').count()) > 0);
  check('Guest: no prices and nothing to add on the home page', (await g.locator('.woocommerce-Price-amount, .pcard-add').count()) === 0);
  const phone = await (await b.newContext({ viewport: { width: 390, height: 844 } })).newPage();
  const wide = [];
  for (const path of ['/', '/about/', '/collections/', '/news/', '/contact/', '/shop/']) {
    await phone.goto(base + path, { waitUntil: 'load' });
    if (await phone.evaluate(() => document.documentElement.scrollWidth > innerWidth + 1)) wide.push(path);
  }
  check('Phone: no page is wider than the screen', wide.length === 0, wide.join(' '));
  // the film is gone once the line-up has begun
  const walkTop = await g.evaluate(() => document.querySelector('.walk').offsetTop);
  await g.evaluate(v => scrollTo(0, v), walkTop + 900 * 1.3); await g.waitForTimeout(1200);
  check('The film is not shown in the line-up', await g.evaluate(() => getComputedStyle(document.querySelector('.film')).visibility === 'hidden' && document.querySelector('.film video').paused));
  check('The runway: each model has a reflection, the house mark is on the back wall', await g.evaluate(() => { const f = document.querySelectorAll('.walk .fig').length; return f > 0 && document.querySelectorAll('.walk .fig .refl').length === f && +getComputedStyle(document.querySelector('.walk .backdrop')).opacity > .9 && !!document.querySelector('.walk .backdrop svg.bd-logo'); }));
  // a fast scroll never lands on half-drawn or missing parts, and nothing jumped over stays hidden
  const halfDrawn = () => {
    const seen = el => { let o = 1; for (let e = el; e && e.nodeType === 1; e = e.parentElement) { const cs = getComputedStyle(e); if (cs.visibility === 'hidden' || cs.display === 'none') return 0; o *= +cs.opacity; } return o; };
    const bad = [];
    document.querySelectorAll('main h1, main h2, main p, main li, main img, main a, footer p, footer li').forEach(el => {
      const r = el.getBoundingClientRect(); if (r.width < 4 || r.height < 4 || r.bottom < 0 || r.top > innerHeight - 2 || el.closest('.walk, .arch, .zoom, .peek, dialog, .vh, [hidden]')) return;
      if (seen(el) < .98) bad.push(el.tagName.toLowerCase() + '.' + String(el.className).split(' ')[0]);
    });
    document.querySelectorAll('.rv, .rv-line, .rv-up, .card').forEach(el => { const r = el.getBoundingClientRect(); if (r.bottom < 0 && r.height > 0 && !el.classList.contains('in')) bad.push('passed:' + String(el.className).split(' ')[0]); });
    return bad;
  };
  const late = [];
  for (const [ctxp, label] of [[g, 'desktop'], [phone, 'phone']]) {
    for (const path of ['/', '/about/', '/news/', '/collections/']) {
      await ctxp.goto(base + path, { waitUntil: 'load' }); await ctxp.waitForTimeout(500);
      await ctxp.keyboard.press('End'); await ctxp.waitForTimeout(450);
      const bad = await ctxp.evaluate(halfDrawn);
      if (bad.length) late.push(label + ' ' + path + ': ' + bad.slice(0, 5).join(' '));
    }
  }
  check('A jump to the bottom shows everything at once, nothing passed stays hidden', late.length === 0, late.join(' | '));
  // the footer: all of it fits under the header when it is uncovered from under the page, or it scrolls normally
  const trapped = [];
  for (const [vw, vh] of [[1536, 730], [1366, 657], [1280, 600], [390, 844], [844, 390]]) {
    const fp = await (await b.newContext({ viewport: { width: vw, height: vh } })).newPage();
    await fp.goto(base + '/news/', { waitUntil: 'load' }); await fp.keyboard.press('End'); await fp.waitForTimeout(500);
    if (!(await fp.evaluate(() => { const f = document.querySelector('.foot'), hb = document.querySelector('.top').getBoundingClientRect().bottom; return getComputedStyle(f).position !== 'sticky' || f.getBoundingClientRect().top >= hb - 1; }))) trapped.push(vw + 'x' + vh);
    await fp.context().close();
  }
  check('The footer is never trapped under the header', trapped.length === 0, trapped.join(' '));
  const twice = [];
  for (const path of ['/', '/about/', '/news/']) {
    await g.goto(base + path, { waitUntil: 'domcontentloaded' });
    const n = await g.evaluate(() => document.querySelectorAll('form.notify, .notify-plugin').length);
    if (n !== 1) twice.push(path + ' ' + n);
  }
  check('Each page offers the newsletter once: the page’s own, or else the footer’s', twice.length === 0, twice.join(' | '));
  const nojs = await (await b.newContext({ viewport: { width: 1440, height: 900 }, javaScriptEnabled: false })).newPage();
  await nojs.goto(base + '/about/', { waitUntil: 'load' });
  check('Without the script every text and photograph is visible', await nojs.evaluate(() => [...document.querySelectorAll('.rv, .rv-line, .rv-up')].every(el => getComputedStyle(el).opacity === '1' && getComputedStyle(el).clipPath === 'none')));
  // the lightbox: a look and a story photograph open whole, inside the screen
  for (const [path, sel, name] of [['/collections/keka-ss24/', '.looks figure img', 'a look'], ['/keka-presented-trace-at-london-fashion-day-season-7/', '.art-text .keka-gallery img', 'a story photograph']]) {
    await g.goto(base + path, { waitUntil: 'load' });
    const t = g.locator(sel).nth(1); await t.scrollIntoViewIfNeeded(); await g.waitForTimeout(2200); await t.click({ force: true }); await g.waitForTimeout(1800);
    const lb = await g.evaluate(() => { const d = document.querySelector('dialog.lightbox'), i = d && d.querySelector('.lbx-img'); if (!d || !d.open || !i.naturalWidth) return false; const r = i.getBoundingClientRect(); return r.top >= 0 && r.bottom <= innerHeight && Math.abs((r.width / r.height) / (i.naturalWidth / i.naturalHeight) - 1) < .02; });
    await g.keyboard.press('Escape'); await g.waitForTimeout(500);
    check(`Lightbox: ${name} opens whole and closes`, lb && await g.evaluate(() => !document.querySelector('dialog.lightbox').open));
  }
  const shop = await g.goto(base + '/shop/');
  check('Guest: the shop shows the Coming soon page', (await g.locator('main[data-page="coming-soon"]').count()) === 1 && /noindex/.test(await g.content()), 'HTTP ' + shop.status());
  await g.goto(base + '/product/belted-trench/');
  check('Guest: a piece shows the Coming soon page, no price', (await g.locator('main[data-page="coming-soon"]').count()) === 1 && (await g.locator('.price').count()) === 0);
  const add = await g.evaluate(async () => (await fetch('/wp-json/wc/store/v1/cart/add-item', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: 1, quantity: 1 }) })).status);
  check('Guest: the cart refuses pieces while closed', add >= 400, 'HTTP ' + add);
  const sub = await g.evaluate(async () => (await fetch('/wp-json/keka/v1/subscribe', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email: 'test@example.com' }) })).status);
  check('Guest: newsletter sign-up is accepted', sub === 200, 'HTTP ' + sub);
  check('Guest: no script errors', gerr.length === 0, gerr.join(' | '));
  await g.goto(base + '/keka-ss24/');
  check('Old lookbook address leads to the collection', /\/collections\/keka-ss24\/$/.test(g.url()), g.url());
  if (process.env.WP_USER) {
    await g.goto(base + '/lookbook/keka-ss24/');
    check('Old /lookbook/ address leads to the collection', /\/collections\/keka-ss24\/$/.test(g.url()), g.url());
    await g.goto(base + '/lookbooks/');
    check('Old Lookbooks page leads to Collections', /\/collections\/$/.test(g.url()), g.url());
    check('After the update the home film is the light H.264 copy, with its first frame as the still', /data-d="[^"]*keka-film-1080(-\d+)?\.mp4"/.test(homeHtml) && /data-m="[^"]*keka-film-vertical(-\d+)?\.mp4"/.test(homeHtml) && /--still:url\(&quot;[^&]*keka-film-1080(-\d+)?\.jpg/.test(homeHtml));
  }

  await b.close();
  for (const [s, n, note] of results) console.log(`${s}  ${n}${note ? '  (' + note + ')' : ''}`);
  process.exit(results.some(r => r[0] === 'FAIL') ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });

// End-to-end checks on the local stand (dev/serve.sh must be running): node dev/e2e.js [screenshot-dir]
// Admin screens, the block editor, the shop and the bag, the closed shop for guests.
const { chromium } = require('playwright');
const base = process.env.WP_URL || 'http://localhost:8080';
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
  await p.fill('#user_login', 'admin'); await p.fill('#user_pass', 'admin'); await p.click('#wp-submit');
  await p.waitForURL(/wp-admin/, { waitUntil: 'commit', timeout: 90000 });

  // KEKA → Setup and Settings
  await p.goto(base + '/wp-admin/admin.php?page=keka', { waitUntil: 'domcontentloaded', timeout: 90000 });
  check('Setup screen lists the steps', (await p.locator('.keka-steps tbody tr').count()) === 7);
  await p.click('.keka-run-one[data-step="looks"]');
  await p.waitForFunction(() => /Done\./.test(document.querySelector('.keka-log').textContent), null, { timeout: 60000 });
  check('Setup step runs from the screen', /already there/.test(await p.textContent('.keka-log')));
  await p.goto(base + '/wp-admin/admin.php?page=keka-settings', { waitUntil: 'domcontentloaded', timeout: 90000 });
  check('Settings screen shows the shop switch', await p.locator('input[name="keka_settings[shop_open]"]').count() === 1);

  // the block editor loads the KEKA blocks
  const home = await p.evaluate(async () => (await (await fetch('/wp-json/wp/v2/pages?slug=home', { headers: { 'X-WP-Nonce': window.wpApiSettings ? wpApiSettings.nonce : '' } })).json())[0]);
  const homeId = home ? home.id : 0;
  await p.goto(base + `/wp-admin/post.php?post=${homeId}&action=edit`, { waitUntil: 'domcontentloaded', timeout: 120000 });
  const editor = p.frameLocator('iframe[name="editor-canvas"]');
  await editor.locator('.keka-block-card').first().waitFor({ timeout: 60000 }).catch(() => {});
  const cards = await editor.locator('.keka-block-card').count();
  check('Block editor shows the KEKA blocks of the home page', cards >= 6, cards + ' blocks');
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
  check('Guest: no shop in the menu', !(await g.locator('.nav a', { hasText: 'Shop' }).isVisible().catch(() => false)));
  const shop = await g.goto(base + '/shop/');
  check('Guest: the shop leads to the home page', new URL(g.url()).pathname === '/', g.url());
  const add = await g.evaluate(async () => (await fetch('/wp-json/wc/store/v1/cart/add-item', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: 1, quantity: 1 }) })).status);
  check('Guest: the cart refuses pieces while closed', add >= 400, 'HTTP ' + add);
  const sub = await g.evaluate(async () => (await fetch('/wp-json/keka/v1/subscribe', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email: 'test@example.com' }) })).status);
  check('Guest: newsletter sign-up is accepted', sub === 200, 'HTTP ' + sub);
  check('Guest: no script errors', gerr.length === 0, gerr.join(' | '));
  const old = await g.goto(base + '/keka-ss24/');
  check('Old lookbook address leads to the collection', /\/collections\/keka-ss24\/$/.test(g.url()), g.url());

  await b.close();
  for (const [s, n, note] of results) console.log(`${s}  ${n}${note ? '  (' + note + ')' : ''}`);
  process.exit(results.some(r => r[0] === 'FAIL') ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });

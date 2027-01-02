// The shop, open, from the bag to the order, on a stand of its own: node dev/commerce.js [screenshot-dir]
//   WP_URL=http://localhost:8086 WP_DIR=… ONLY=buy,bank,last,own,shut    parts; all of them when nothing is named
//   ONLY=risks    what is still open before the shop is (docs/COMMERCE-RISKS.md): fails until a payment system is chosen and closes it
//
// Sizes, sums, stock, a price changed behind the buyer's back, orders, letters, a pretended bank that refuses, repeats itself or
// calls late, six people after the last piece, what one buyer may see of another, personal data, the shop shut again.
// No money moves and no letter leaves the machine. What it makes and changes is put back at the end.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path');
const ROOT = path.resolve(__dirname, '..'), DIR = process.env.WP_DIR || path.join(ROOT, '.wp'), base = process.env.WP_URL || 'http://localhost:8080', out = process.argv[2] || '';
const only = (process.env.ONLY || '').split(',').filter(Boolean), bank = path.join(DIR, 'site/wp-content/mu-plugins/keka-dev-pay.php');
const wp = (...a) => { const t = execFileSync(path.join(ROOT, 'dev/wp'), ['eval-file', path.join(ROOT, 'dev/commerce.php'), ...a.map(String)], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'] }).trim().split('\n').pop(); try { return JSON.parse(t); } catch { throw new Error(t); } };
// A connection of its own for every question: one kept open is closed by the server while this script waits for WP-CLI.
const fetch = (url, { method = 'GET', headers = {}, body } = {}) => new Promise((done, fail) => {
  const q = require('http').request(url, { method, agent: false, headers: { ...headers, ...(body ? { 'Content-Length': Buffer.byteLength(body) } : {}) } }, r => {
    let t = ''; r.setEncoding('utf8'); r.on('data', c => { t += c; }); r.on('end', () => done({ status: r.statusCode, headers: { get: n => r.headers[n] ?? null }, text: async () => t, json: async () => JSON.parse(t) })); r.on('error', fail);
  });
  q.on('error', fail); q.end(body);
});
let bad = 0;
const ok = (name, good, note = '') => { bad += good ? 0 : 1; console.log(`${good ? 'PASS' : 'FAIL'}  ${name}${note !== '' ? `  (${note})` : ''}`); };
const mine = n => `${n}@keka-check.example`;
const address = n => ({ first_name: 'Ann', last_name: n, address_1: '1 Check Street', city: 'London', postcode: 'SW1A 1AA', country: 'GB', state: '', phone: '', company: '', address_2: '' });
const cents = t => Math.round(parseFloat(String(t).replace(/[^\d.]/g, '')) * 100);

/** A buyer without a browser: the shop's own data address, as the page of the bag and the checkout use it. */
class Buyer {
  constructor(name) { this.name = name; this.token = ''; }
  async ask(method, at, body) {
    const r = await fetch(`${base}/wp-json/wc/store/v1${at}`, { method, headers: { 'Content-Type': 'application/json', ...(this.token ? { 'Cart-Token': this.token } : {}) }, body: body && JSON.stringify(body) });
    this.token = r.headers.get('cart-token') || this.token;
    const d = await r.json().catch(() => ({}));
    return { code: r.status, d, why: d.code || '' };
  }
  async take(id, quantity = 1, variation = []) { if (!this.token) await this.ask('GET', '/cart'); return this.ask('POST', '/cart/add-item', { id, quantity, variation }); }
  async order(pay = 'cod') {
    const a = { ...address(this.name) };
    await this.ask('POST', '/cart/update-customer', { billing_address: { ...a, email: mine(this.name) }, shipping_address: a });
    return this.ask('POST', '/checkout', { billing_address: { ...a, email: mine(this.name) }, shipping_address: a, payment_method: pay });
  }
}

(async () => {
  let it, browser;
  try {
    fs.copyFileSync(path.join(ROOT, 'dev/mu-plugins/keka-dev-pay.php'), bank);
    it = wp('up');
    const seen = new Set(it.mail ? fs.readdirSync(it.mail) : []);
    /** Letters written since the last look. */
    const letters = () => { const now = fs.readdirSync(it.mail).filter(f => !seen.has(f)).sort(); now.forEach(f => seen.add(f)); return now.map(f => ({ f, text: fs.readFileSync(path.join(it.mail, f), 'utf8') })); };
    const to = (all, who) => all.filter(l => l.text.slice(0, 300).includes(`To: ${who}`));
    const size = s => [{ attribute: 'pa_size', value: s }];
    browser = await chromium.launch();
    const person = async () => {
      const c = await browser.newContext({ viewport: { width: 1440, height: 1000 } });
      await c.addInitScript(() => { try { sessionStorage.setItem('keka-curtain', '1'); } catch { /* private mode */ } });
      const p = await c.newPage(); p.setDefaultTimeout(25000); p.errors = []; p.on('pageerror', e => /ViewTransition opt-in/.test(e.message) || p.errors.push(e.message)); return p;
    };
    const fill = async (p, name) => {
      await p.goto(base + it.pages.checkout, { waitUntil: 'load' });
      await p.waitForSelector('#email'); await p.fill('#email', mine(name));
      // An address given before is shown as a card; it opens with Edit.
      const edit = p.locator('.wc-block-components-address-card__edit').first(); await p.waitForSelector('#shipping-first_name, .wc-block-components-address-card__edit', { state: 'attached' });
      if (!await p.locator('#shipping-first_name').isVisible() && await edit.count()) await edit.click();
      for (const [k, v] of Object.entries(address(name))) if (v && k !== 'country') await p.fill('#shipping-' + k, v);
      await p.locator('#shipping-postcode').blur(); await p.waitForSelector('.wc-block-components-shipping-rates-control input[type=radio]');
    };
    const place = async (p, pay, then) => {
      await p.locator(`input[name="radio-control-wc-payment-method-options"][value="${pay}"]`).check({ force: true });
      await p.waitForFunction(() => { const b = document.querySelector('.wc-block-components-checkout-place-order-button'); return b && !b.disabled && b.getAttribute('aria-disabled') !== 'true'; });
      await Promise.all([p.waitForURL(then, { waitUntil: 'load' }), p.click('.wc-block-components-checkout-place-order-button')]);
    };
    const sum = p => p.textContent('.wc-block-components-totals-footer-item .wc-block-components-totals-item__value');

    const parts = {
      async buy() {
        const p = await person();
        await p.goto(base + it.url, { waitUntil: 'load' });
        ok('A piece: the size that is gone is marked, the others are not', await p.evaluate(() => [...document.querySelectorAll('.size')].map(s => +s.classList.contains('is-out')).join('')) === '001');
        // With "Hide out of stock items" on, WooCommerce's form switches the size off; without it the size can be chosen and is refused.
        const off = await p.locator('.size input[value="l"]').isDisabled();
        if (!off) { await p.click('.size:has(input[value="l"])'); await p.click('.keka-cart .single_add_to_cart_button'); await p.waitForTimeout(600); }
        ok('  and does not go to the bag', (await p.textContent('.bag-n')).trim() === '0', off ? 'switched off' : (await p.textContent('.add-msg')).trim());
        await p.click('.size:has(input[value="m"])'); await p.click('.keka-cart .single_add_to_cart_button'); await p.waitForFunction(() => document.querySelector('.bag-n').textContent.trim() === '1');
        await p.click('.size:has(input[value="s"])'); await p.click('.keka-cart .single_add_to_cart_button'); await p.waitForFunction(() => document.querySelector('.bag-n').textContent.trim() === '2');
        await p.click('.bag-btn'); await p.waitForFunction(() => document.querySelectorAll('#bag .bag-list li').length === 2);
        const bag = await p.evaluate(() => document.querySelector('#bag').innerText);
        ok('Two sizes at two prices: each its own, and their sum', /120\.25/.test(bag) && /100\.10/.test(bag) && /220\.35/.test(bag));

        // Behind the buyer's back.
        wp('price', it.s, '95.05');
        await p.goto(base + it.pages.cart, { waitUntil: 'load' }); await p.waitForSelector('.wc-block-cart-items__row');
        await p.waitForFunction(() => /95\.05/.test(document.querySelector('.wc-block-cart-items')?.textContent || ''), null, { timeout: 8000 }).catch(() => {});
        ok('A price changed after the piece went to the bag: the bag takes the new one', /95\.05/.test(await p.textContent('.wc-block-cart-items')) && !/100\.10/.test(await p.textContent('.wc-block-cart-items')));
        const more = p.locator('.wc-block-cart-items__row', { hasText: '95.05' }).locator('.wc-block-components-quantity-selector__button--plus');
        for (let i = 0; i < 6 && await more.isEnabled(); i++) await more.click();
        await p.waitForTimeout(900);
        ok('No more pieces in the bag than there are', await p.locator('.wc-block-cart-items__row', { hasText: 'S' }).first().locator('input').count() > 0 && (await p.evaluate(() => [...document.querySelectorAll('.wc-block-components-quantity-selector__input')].map(i => i.value).sort().join())) === '1,5');
        const less = p.locator('.wc-block-cart-items__row', { hasText: '95.05' }).locator('.wc-block-components-quantity-selector__button--minus');
        for (let i = 0; i < 3; i++) await less.click();
        await p.waitForFunction(() => /310\.35|325\.85/.test(document.querySelector('.wc-block-cart__totals-title, .wp-block-woocommerce-cart-totals-block')?.closest('.wp-block-woocommerce-cart')?.innerText || document.body.innerText));
        ok('The sum follows the number of pieces', true, '2 × 95.05 + 120.25');

        wp('stock', it.m, 0); await fill(p, 'buy');
        const said = async () => p.evaluate(() => document.querySelector('.wp-block-woocommerce-checkout, .wc-block-checkout')?.innerText || '');
        ok('A piece bought by someone else meanwhile: the checkout says so', /out of stock|no longer|not available|not enough/i.test(await said()), (await said()).split('\n').find(l => /stock|no longer|available/i.test(l)) || '');
        wp('stock', it.m, 1); letters();
        await fill(p, 'buy'); await p.waitForFunction(() => /\d/.test(document.querySelector('.wc-block-components-totals-footer-item .wc-block-components-totals-item__value')?.textContent || ''));
        const total = cents(await sum(p));
        ok('Checkout: pieces and delivery add up', total === 2 * 9505 + 12025 + 1550, '$' + total / 100);
        if (out) { await p.screenshot({ path: out + '/checkout.png', fullPage: true }); }
        await place(p, 'cod', /order-received/);
        if (out) await p.screenshot({ path: out + '/order.png', fullPage: true });
        const o = wp('orders', mine('buy'))[0];
        ok('The order is made, in WooCommerce\'s own tables, with the buyer, the address and the sum', o && o.status === 'processing' && o.table === 1 && cents(o.total) === total && o.name === 'Ann' && o.city === 'London' && o.items.length === 2, o && `no. ${o.id}, ${o.total}`);
        ok('  the buyer sees it', (await p.textContent('main')).includes(String(o.id)) && /325\.85/.test(await p.textContent('main')));
        ok('  the pieces are taken from stock', wp('stock', it.s).stock === 3 && wp('stock', it.m).stock === 0);
        ok('  the bag is empty', /^\s*0\s*$/.test(await p.textContent('.bag-n')));
        const post = letters(), his = to(post, mine('buy')), shop = post.filter(l => /new-order/.test(l.f));
        ok('  a letter to the buyer and one to the shop, with the logo and the sum', his.length === 1 && shop.length === 1 && post.every(l => /logo-mail\.png/.test(l.text)) && [...his, ...shop].every(l => /325\.85/.test(l.text) && /Commerce check coat/.test(l.text)), post.map(l => l.f.slice(14)).join(', '));
        if (out) fs.writeFileSync(out + '/letter.html', his[0]?.text || '');
        ok('No script errors on the way', !p.errors.length, p.errors.join('; '));
        // Someone else with the address of the page.
        const q = await person(); await q.goto(base + `${it.pages.checkout}order-received/${o.id}/`, { waitUntil: 'load' });
        ok('The page of the order without its key tells nothing', !/Check Street|325\.85|keka-check/.test(await q.textContent('body')));
        for (const [n, u] of [['bag', it.pages.cart], ['checkout', it.pages.checkout], ['account', it.pages.account], ['order', `${it.pages.checkout}order-received/${o.id}/?key=${o.key}`], ['piece', it.url]]) {
          const h = (await fetch(base + u)).headers.get('cache-control') || '';
          ok(`Nobody keeps a copy of a page: ${n}`, /no-store|no-cache/.test(h) && !/public/.test(h), h);
        }
        wp('price', it.s, '100.10'); wp('stock', it.s, 5); wp('stock', it.m, 1);
      },

      async bank() {
        const p = await person(); await p.goto(base + it.url, { waitUntil: 'load' }); letters();
        const call = async w => (await fetch(await p.getAttribute('#' + w, 'data-call'))).status;
        const add = async () => { await p.goto(base + it.url, { waitUntil: 'load' }); await p.click('.size:has(input[value="m"])'); await p.click('.keka-cart .single_add_to_cart_button'); await p.waitForFunction(() => document.querySelector('.bag-n').textContent.trim() === '1'); };
        await add(); await fill(p, 'bank'); await place(p, 'keka_dev_pay', /keka-bank=/);
        const id = +new URL(p.url()).searchParams.get('keka-bank'); let o = wp('order', id);
        ok('Payment elsewhere: the order waits, no letter goes to the buyer yet', o.status === 'pending' && !to(letters(), mine('bank')).length, o.status);
        const other = new Buyer('other'); const t = await other.take(it.m, 1, size('m')), late = t.code < 300 ? await other.order() : t;
        ok('  its piece is held: nobody else can buy it meanwhile', late.code >= 400, late.why);
        ok('  the bank\'s word without its signature counts for nothing', (await fetch((await p.getAttribute('#paid', 'data-call')).replace(/sign=.{6}/, 'sign=000000'))).status === 403 && wp('order', id).status === 'pending');
        await call('failed'); o = wp('order', id); let post = letters();
        ok('The bank refuses: the order has failed, the shop is told', o.status === 'failed' && post.length > 0, post.map(l => l.f.slice(14)).join(', '));
        await p.click('#failed'); await p.waitForLoadState('load');
        ok('  the buyer can pay again for the same order', /order-pay/.test(p.url()) && await p.locator('#place_order').count() === 1 && /135\.75/.test(await p.textContent('main')));
        ok('  the ways to pay are a plain list, without points', await p.evaluate(() => { const l = document.querySelector('ul.payment_methods'); return !!l && getComputedStyle(l).listStyleType === 'none'; }));
        if (out) await p.screenshot({ path: out + '/pay-again.png', fullPage: true });
        await p.locator('input[name=payment_method][value=keka_dev_pay]').check({ force: true }); const terms = p.locator('#terms'); if (await terms.count()) await terms.check();
        await Promise.all([p.waitForURL(/keka-bank=/), p.click('#place_order')]);
        const told = [await call('paid'), await call('paid'), await call('paid')]; await call('failed'); o = wp('order', id); post = letters();
        ok('The bank says "paid" three times and then "refused": one payment, one letter, stock taken once', o.status === 'processing' && told.every(c => c === 200) && to(post, mine('bank')).length === 1 && wp('stock', it.m).stock === 0, `${o.status}, ${to(post, mine('bank')).length} letter, stock ${wp('stock', it.m).stock}`);
        await p.click('#paid'); await p.waitForLoadState('load');
        ok('  the buyer comes back to the order', /order-received/.test(p.url()) && (await p.textContent('main')).includes(String(id)));
        o = wp('refund', id); post = letters();
        ok('Money given back: the order is refunded, the piece is in stock again, the buyer has a letter', o.status === 'refunded' && wp('stock', it.m).stock === 1 && to(post, mine('bank')).length === 1, `${o.status}, stock ${wp('stock', it.m).stock}, ${post.map(l => l.f.slice(14)).join(', ')}`);

        await add(); await fill(p, 'back'); await place(p, 'keka_dev_pay', /keka-bank=/); const two = +new URL(p.url()).searchParams.get('keka-bank');
        await p.click('#back'); await p.waitForLoadState('load'); let s = wp('stock', it.m);
        ok('The buyer turns back at the bank: the order is cancelled, the piece is free', wp('order', two).status === 'cancelled' && s.stock === 1 && s.held === 0, `stock ${s.stock}, held ${s.held}`);
        const quiet = new Buyer('quiet'); await quiet.take(it.m, 1, size('m')); const left = await quiet.order('keka_dev_pay'), three = left.d.order_id;
        ok('  the next buyer gets it', left.code === 200 && left.d.payment_result?.payment_status === 'success' && wp('stock', it.m).held === 1, `${left.code} ${left.why}`);
        o = wp('cancel-unpaid', three); s = wp('stock', it.m);
        ok('An order nobody paid is cancelled by itself, and the piece is free', o.status === 'cancelled' && s.held === 0 && s.stock === 1, `${o.status}, held ${s.held}`);
        ok('No script errors at the bank and back', !p.errors.length, p.errors.join('; '));
      },

      async last() {
        for (const [round, [n, pay]] of Object.entries([[1, 'cod'], [1, 'keka_dev_pay'], [1, 'cod'], [4, 'cod']])) {
          wp('stock', it.m, n);
          const all = await Promise.all([1, 2, 3, 4, 5, 6].map(async i => { const b = new Buyer(`last-${round}-${i}`); await b.take(it.m, 1, size('m')); return b; }));
          const got = await Promise.all(all.map(b => b.order(pay)));
          const won = got.filter(g => g.code === 200 && g.d.payment_result?.payment_status === 'success').length;
          // Two at the very same moment may be refused although a piece is left: WooCommerce rather sells one too few. They press again.
          let again = 0; for (const [i, g] of got.entries()) if (g.code !== 200 && g.code < 500 && won + again < n) { const t = await all[i].order(pay); if (t.code === 200) again++; }
          const s = wp('stock', it.m), left = s.stock - s.held;
          ok(`Six people at once after ${n === 1 ? 'the last piece' : n + ' pieces'} (${pay === 'cod' ? 'paid on delivery' : 'paid at the bank'}): ${n} bought, the rest are told`, won > 0 && won + again === n && left === 0 && got.every(g => g.code === 200 || (g.code >= 400 && g.code < 500)), `${won} at once${again ? `, ${again} at the second press` : ''}, ${left} left, others: ${[...new Set(got.filter(g => g.code !== 200).map(g => `${g.code} ${g.why}`))].join(', ')}`);
          if (pay !== 'cod') for (const g of got) if (g.code === 200) wp('cancel-unpaid', g.d.order_id);
        }
        wp('stock', it.m, 1);
      },

      async own() {
        const sign = async name => { const p = await person(); await p.goto(base + it.pages.account, { waitUntil: 'load' }); await p.fill('#reg_email', mine(name)); await p.waitForFunction(() => 'zxcvbn' in window); await p.locator('#reg_password').pressSequentially('grey linen 47 quiet Runway!'); await p.waitForSelector('.woocommerce-password-strength'); await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click('[name=register]')]); return p; };
        letters(); const p = await sign('own'), hers = to(letters(), mine('own'));
        ok('An account: made on the site, with a letter in the KEKA look', await p.locator('.woocommerce-MyAccount-navigation').count() === 1 && hers.length === 1 && /logo-mail\.png/.test(hers[0].text));
        const id = await p.evaluate(async ([piece, a, email]) => {
          const at = '/wp-json/wc/store/v1', j = { 'Content-Type': 'application/json' }, c = await fetch(at + '/cart'), h = { ...j, Nonce: c.headers.get('nonce') };
          await fetch(at + '/cart/add-item', { method: 'POST', headers: h, body: JSON.stringify({ id: piece, quantity: 1 }) });
          await fetch(at + '/cart/update-customer', { method: 'POST', headers: h, body: JSON.stringify({ billing_address: { ...a, email }, shipping_address: a }) });
          return (await (await fetch(at + '/checkout', { method: 'POST', headers: h, body: JSON.stringify({ billing_address: { ...a, email }, shipping_address: a, payment_method: 'cod' }) })).json()).order_id;
        }, [it.belt, address('own'), mine('own')]);
        const o = wp('order', id);
        ok('  an order made by a signed-in buyer belongs to the account', o && o.user > 0 && o.status === 'processing', `no. ${id}`);
        await p.goto(base + it.pages.account + 'orders/', { waitUntil: 'load' });
        ok('  it is in the list of orders', (await p.textContent('main')).includes('#' + id));
        if (out) await p.screenshot({ path: out + '/orders.png', fullPage: true });
        const was = p.viewportSize(); await p.setViewportSize({ width: 390, height: 844 });
        const over = await p.evaluate(() => [...document.querySelectorAll('.wc-body *')].filter(e => e.offsetWidth && e.getBoundingClientRect().right > innerWidth + 1).length);
        ok('  on a phone the list of orders stays within the screen', over === 0, over ? `${over} parts beyond the edge` : ''); if (was) await p.setViewportSize(was);
        await p.goto(base + it.pages.account + `view-order/${id}/`, { waitUntil: 'load' });
        ok('  and opens', /Commerce check belt/.test(await p.textContent('main')) && /55\.50/.test(await p.textContent('main')));
        await p.goto(base + it.pages.account + 'edit-address/', { waitUntil: 'load' });
        ok('  the address is remembered', /1 Check Street/.test(await p.textContent('main')));
        const q = await sign('stranger'); await q.goto(base + it.pages.account + `view-order/${id}/`, { waitUntil: 'load' });
        ok('Another account does not see the order', !/Commerce check belt|Check Street|55\.50/.test(await q.textContent('main')), (await q.textContent('main')).trim().replace(/\s+/g, ' ').slice(-60));
        for (const u of [`/wp-json/wc/v3/orders/${id}`, '/wp-json/wc/v3/customers', `/wp-json/wc/store/v1/order/${id}`]) { const r = await fetch(base + u); ok(`Data address without a key: ${u.replace(/\d+$/, '…')}`, r.status >= 400, r.status); }
        const all = wp('privacy', mine('own'), id);
        ok('Personal data: WooCommerce exports the order and the account, and forgets the name when asked to', all.told.includes('woocommerce_orders') && all.order.name !== 'Ann' && all.order.email !== mine('own'), [...new Set(all.told)].join(', '));
      },

      async shut() {
        const b = new Buyer('shut'), had = await b.take(it.belt); await b.ask('GET', '/cart');
        const paid = new Buyer('late'); await paid.take(it.belt); const o = (await paid.order('keka_dev_pay')).d, call = (await (await fetch(o.payment_result.redirect_url)).text()).match(/id="paid"[^>]*data-call="([^"]+)"/)[1].replace(/&#038;|&amp;/g, '&');
        ok('The shop is shut', wp('close') === false && had.code === 201);
        const no = [await b.ask('GET', '/cart'), await b.order(), await new Buyer('new').take(it.belt)];
        ok('  nothing can be ordered, not even from a bag filled before', no.every(r => r.code === 403) && !wp('orders', mine('shut')).some(x => x.status === 'processing'), no.map(r => r.code).join(' '));
        ok('  a payment the bank confirms afterwards still counts', (await fetch(call)).status === 200 && wp('order', o.order_id).status === 'processing');
        const p = await person(); for (const u of [it.url, it.pages.cart, it.pages.checkout]) { await p.goto(base + u, { waitUntil: 'load' }); const t = await p.evaluate(() => document.body.innerText); ok(`  ${u} says Coming soon and names no price`, /coming soon/i.test(t) && !/\$\s?\d|\d\s?\$/.test(t)); }
        wp('open');
      },

      // docs/COMMERCE-RISKS.md. Not part of the usual run: with the pretended bank, which locks nothing, as some payment plugins do,
      // these say FAIL, and that is the risk as it stands. A lock added to KEKA Core has to make them pass; the chosen payment system is
      // tried in the same three ways by hand, in its own test mode.
      async risks() {
        const go = async (who, id, variation = []) => { const b = new Buyer(who); await b.take(id, 1, variation); const o = (await b.order('keka_dev_pay')).d; return { id: o.order_id, call: (await (await fetch(o.payment_result.redirect_url)).text()).match(/id="paid"[^>]*data-call="([^"]+)"/)[1].replace(/&#038;|&amp;/g, '&') }; };
        wp('stock', it.m, 1); const a = await go('risk-first', it.m, size('m')); wp('cancel-unpaid', a.id);
        const b = await go('risk-second', it.m, size('m')); await fetch(b.call); letters();
        ok('The last piece: the first buyer did not pay in time, the second has paid', wp('order', a.id).status === 'cancelled' && wp('order', b.id).status === 'processing' && wp('stock', it.m).stock === 0);
        await fetch(a.call); const late = wp('order', a.id).status, left = wp('stock', it.m).stock, told = to(letters(), mine('risk-first')).length;
        ok('RISK 1  a payment for the cancelled order comes late: it does not become an ordinary paid order', late !== 'processing' && !told, `${late}, letters to the buyer: ${told}`);
        ok('RISK 3  the stock does not go below nought', left >= 0, `stock ${left}`);
        const rounds = 5, seen2 = [];
        for (let k = 1; k <= rounds; k++) { wp('stock', it.belt, 100); const o = await go(`risk-same-${k}`, it.belt); letters(); await Promise.all([1, 2, 3].map(() => fetch(o.call))); seen2.push([100 - wp('stock', it.belt).stock, to(letters(), mine(`risk-same-${k}`)).length]); }
        ok(`RISK 2  three notifications in the same second, ${rounds} orders: each takes one piece and sends one letter`, seen2.every(([n, l]) => n === 1 && l === 1), seen2.map(([n, l]) => `${n} taken, ${l} sent`).join('; '));
        wp('stock', it.m, 1); wp('stock', it.belt, 100);
      },
    };
    for (const [name, run] of Object.entries(parts)) if (only.length ? only.includes(name) : name !== 'risks') try { const t = Date.now(); await run(); console.log(`      ${name}: ${Math.round((Date.now() - t) / 1000)} s`); } catch (e) { ok(`part "${name}" got to its end`, false, e.message.split("\n").slice(0, 4).join(" ") + (e.cause ? " " + e.cause.message : "")); }
  } catch (e) { ok('the stand is ready', false, e.message); } finally {
    if (browser) await browser.close();
    if (it) console.log(wp('down') === 'put back' ? '      the stand is as it was' : '      THE STAND WAS NOT PUT BACK');
    if (fs.existsSync(bank)) fs.unlinkSync(bank);
  }
  console.log(bad ? `${bad} failed` : 'all passed'); process.exit(bad ? 1 : 0);
})();

// What a visitor sees after the owner changes something, through the page cache of the site and a network in front of it.
// Needs a stand with W3 Total Cache keeping pages, dev/mu-plugins/keka-dev-edge.php and dev/edge.mjs in front (docs/CACHE.md).
//
//   NODE_PATH=$(npm root -g) SITE=http://localhost:8085 EDGE=http://localhost:8095 WP='php wp-cli.phar --path=…' node dev/cache-e2e.js [content|shop]
//
// Every change goes through the same form or address the admin uses. After it each page as a visitor gets it is compared,
// whole, with the same page drawn anew. KNOWN=1 only reports (for an older version without the cache engine).
const { chromium } = require('playwright');
const { execSync } = require('child_process');
const tidy = require('./tidy.js');
const SITE = process.env.SITE || 'http://localhost:8085', EDGE = process.env.EDGE || 'http://localhost:8095', user = process.env.WP_USER || 'KEKA', part = process.argv[2] || '';
const option = name => { try { return wp('option get ' + name); } catch { return ''; } };
const wp = cmd => execSync(`${process.env.WP} ${cmd} 2>/dev/null`, { encoding: 'utf8' }).trim();
let bad = 0;
const ok = (name, good, note = '') => { bad += good ? 0 : 1; console.log(`${good ? 'PASS' : 'FAIL'}  ${name}${note ? `  (${note})` : ''}`); };
const wait = ms => new Promise(r => setTimeout(r, ms));
const edge = async (path, data) => (await fetch(EDGE + '/__edge/' + path, data ? { method: 'POST', body: JSON.stringify(data) } : {})).json();
const clean = tidy;
const visit = async u => { const r = await fetch(EDGE + u, { redirect: 'manual' }); return { from: r.headers.get('cf-cache-status'), code: r.status, keep: r.headers.get('cache-control') || '', text: clean(await r.text()) }; };
// W3 Total Cache draws a page anew for this cookie (its own default), whatever it keeps.
const anew = async u => { const r = await fetch(SITE + u, { redirect: 'manual', headers: { cookie: 'wptouch_switch_toggle=1' } }); return { code: r.status, text: clean(await r.text()) }; };
const each = async (list, f) => { const out = []; for (let i = 0; i < list.length; i += 4) out.push(...await Promise.all(list.slice(i, i + 4).map(f))); return out; };
const words = (a, b) => { let i = 0; while (i < a.length && a[i] === b[i]) i++; const cut = t => t.slice(Math.max(0, i - 40), i + 60).replace(/\s+/g, ' ').trim(); return `“${cut(a)}” / “${cut(b)}”`; };

(async () => {
  const browser = await chromium.launch(), ctx = await browser.newContext(), p = await ctx.newPage();
  p.on('dialog', d => d.accept()); p.setDefaultTimeout(15000);
  await require('./signin.js')(p, SITE, user);
  const nonce = await (await ctx.request.get(SITE + '/wp-admin/admin-ajax.php?action=rest-nonce')).text();
  const rest = async (method, path, data) => { const r = await ctx.request.fetch(SITE + '/wp-json' + path, { method, data, headers: { 'X-WP-Nonce': nonce } }); if (!r.ok()) throw new Error(`${method} ${path}: ${r.status()} ${(await r.text()).slice(0, 200)}`); return r.json(); };
  const admin = async (path, fill) => { await p.goto(SITE + '/wp-admin/' + path, { waitUntil: 'load' }); await fill(); };
  const path = u => new URL(u).pathname;
  const colls = (await rest('GET', '/wp/v2/keka_collection?per_page=20&orderby=menu_order&order=asc')).map(c => ({ id: c.id, url: path(c.link), title: c.title.raw || c.title.rendered }));
  const posts = (await rest('GET', '/wp/v2/posts?per_page=20')).map(c => ({ id: c.id, url: path(c.link) }));
  const guide = { home: '/', list: '/collections/', news: '/news/', news2: '/news/page/2/', about: '/about/', contact: '/contact/' };
  const pages = [...Object.values(guide), ...colls.slice(0, 4).map(c => c.url), colls.at(-1).url, posts[0].url, posts.at(-1).url];

  /** Fill every cache, change something, compare every page; `same` must still come from the network. */
  const test = async (name, change, { same = [], more = [], first = true } = {}) => {
    // What an earlier change left for half a minute later is done now, or it would count as this change's work.
    if (same.length) try { wp('cron event run keka_cache_again'); } catch { /* nothing waits */ }
    const all = [...pages, ...more], from = (await edge('log')).log.length;
    await each(all, visit); await each(all, visit);
    await change();
    for (let i = 0; i < 40 && (await edge('log')).log.length === from; i++) await wait(150);
    await wait(first ? 400 : 100);
    const old = [], lost = [];
    await each(all, async u => { const a = await visit(u), b = await anew(u); if (a.code !== b.code || a.text !== b.text) old.push(`${u}: ${a.code !== b.code ? `${a.code} / ${b.code}` : words(a.text, b.text)}`); if (same.includes(u) && a.from !== 'HIT') lost.push(u); });
    const asked = (await edge('log')).log.slice(from), n = asked.some(x => x.purge_everything) ? 'everything' : `${new Set(asked.flatMap(x => x.files || [])).size} pages`;
    ok(name, !old.length && !lost.length, old.length ? `old: ${old.length} of ${all.length}: ${old.slice(0, 3).join('; ')}` : lost.length ? `refreshed without need: ${lost.join(' ')}` : `${all.length} pages true, ${n} refreshed`);
  };
  const submit = async sel => { await Promise.all([p.waitForNavigation({ waitUntil: 'load' }), p.click(sel)]); };

  if (part !== 'shop') {
    const insta = '#keka-instagram'; let was;
    await test('KEKA Settings: another Instagram address', () => admin('admin.php?page=keka-settings', async () => { was = await p.inputValue(insta); await p.fill(insta, 'https://www.instagram.com/keka_check/'); await submit('#submit'); }));
    await admin('admin.php?page=keka-settings', async () => { await p.fill(insta, was); await submit('#submit'); });
    const field = '#wpbody-content form input[type=text], #wpbody-content form textarea';
    await test('KEKA Texts: every word of the first screen', () => admin('admin.php?page=keka-texts', async () => { await p.locator(field).first().fill('Checked word'); await submit('#submit'); }));
    await admin('admin.php?page=keka-texts', async () => { await p.locator(field).first().fill(''); await submit('#submit'); });
    await test('Menu: a label', () => admin('nav-menus.php?action=edit&menu=' + wp('menu list --fields=term_id,locations --format=csv').split('\n').find(l => /primary/.test(l)).split(',')[0], async () => { await p.locator('.item-edit').first().click(); const l = p.locator('.edit-menu-item-title').first(); was = await l.inputValue(); await l.fill('Checked'); await submit('.menu-save:visible'); }));
    await p.locator('.item-edit').first().click(); await p.locator('.edit-menu-item-title').first().fill(was); await submit('.menu-save:visible');
    const c = colls[1];
    await test('Collection: its name, as the editor saves it', () => rest('POST', `/wp/v2/keka_collection/${c.id}`, { title: c.title + ' X' }), { same: [guide.news, guide.news2, guide.about, guide.contact, posts.at(-1).url] });
    await rest('POST', `/wp/v2/keka_collection/${c.id}`, { title: c.title });
    // The block editor: the text goes through REST, the fields under it through a second request of their own.
    const editor = (id, fill) => admin(`post.php?post=${id}&action=edit`, async () => {
      await p.waitForSelector('.editor-post-publish-button, .editor-post-save-draft'); await p.keyboard.press('Escape'); await fill();
      await Promise.all([p.waitForResponse(r => r.url().includes('meta-box-loader') && r.request().method() === 'POST'), p.locator('.editor-post-publish-button').click()]);
    });
    const set = v => p.evaluate(x => { const f = document.querySelector('input[name=keka_gallery]'), old = f.value; f.value = x ?? old.split(',').reverse().join(','); return old; }, v);
    let g;
    await test('  its photographs in another order, in the editor', () => editor(c.id, async () => { g = await set(); }), { same: [guide.news, guide.about, colls[2].url, posts[0].url] });
    await editor(c.id, () => set(g));
    g = g.split(',');
    await test('  the words of a photograph, on its own screen', () => admin(`post.php?post=${g[0]}&action=edit`, async () => { was = await p.inputValue('#attachment_alt'); await p.fill('#attachment_alt', 'Checked photograph'); await submit('#publish'); }), { same: [guide.news, guide.about, colls[0].url] });
    await p.fill('#attachment_alt', was); await submit('#publish');
    let story;
    await test('A story is published', async () => { story = await rest('POST', '/wp/v2/posts', { title: 'Cache check', content: 'Words', status: 'publish' }); }, { same: [guide.list, guide.about, colls[0].url] });
    await test('  and put into the bin from the list', () => admin('edit.php', async () => { await p.locator(`#post-${story.id}`).hover(); await submit(`#post-${story.id} .submitdelete`); }), { same: [guide.list, guide.about], more: [path(story.link)] });
    await rest('DELETE', `/wp/v2/posts/${story.id}?force=true`);
    await test('An address that led nowhere becomes a collection', async () => { story = await rest('POST', '/wp/v2/keka_collection', { title: 'Cache nowhere', slug: 'cache-nowhere', status: 'publish' }); }, { more: ['/collections/cache-nowhere/'] });
    await rest('DELETE', `/wp/v2/keka_collection/${story.id}?force=true`);
    await edge('mode', { down: true });
    await rest('POST', `/wp/v2/keka_collection/${c.id}`, { title: c.title + ' Y' }); await wait(1500);
    await edge('mode', { down: false });
    await rest('POST', `/wp/v2/keka_collection/${c.id}`, { title: c.title }); await wait(300);
    await edge('mode', { down: true }); await each(pages, visit);
    await rest('POST', `/wp/v2/keka_collection/${c.id}`, { title: c.title + ' Z' }); await wait(1500);
    const late = await visit(c.url), due = wp('cron event list --hook=keka_cache_again --format=count');
    await edge('mode', { down: false }); wp('cron event run keka_cache_again');
    ok('The network was down: asked again later', !late.text.includes(c.title + ' Z') && due === '1' && (await visit(c.url)).text.includes(c.title + ' Z'));
    await rest('POST', `/wp/v2/keka_collection/${c.id}`, { title: c.title });
    // Site Health asks for the cleared pages as a visitor does: it must tell a network that forgets from one that only says so.
    const health = async () => { const h = await rest('GET', '/keka/v1/health/forgotten'); return { ok: h.status === 'good', say: h.label + ' ' + h.description.replace(/<[^>]+>/g, ' ') }; };
    await each(pages, visit); await wait(1100);
    await rest('POST', `/wp/v2/keka_collection/${c.id}`, { title: c.title + ' F' }); await wait(1200);
    const kept = await health(); ok('Site Health confirms that the network forgot the old pages', kept.ok && /as a visitor sees it/.test(kept.say), kept.say.slice(0, 200));
    await each(pages, visit); await wait(1100); await edge('mode', { deaf: true });
    await rest('POST', `/wp/v2/keka_collection/${c.id}`, { title: c.title + ' G' }); await wait(1200);
    const deaf = await health(); ok('  and notices one that says so and keeps them', !deaf.ok && /still gives old pages/.test(deaf.say), deaf.say.slice(0, 200));
    await edge('mode', {}); await edge('purge', { purge_everything: true });
    await rest('POST', `/wp/v2/keka_collection/${c.id}`, { title: c.title });
  }

  if (part !== 'content') {
    const shopOn = on => admin('admin.php?page=keka-settings', async () => { await p.locator('input[type=checkbox][name="keka_settings[shop_open]"]').setChecked(on); await submit('#submit'); });
    const products = await rest('GET', '/wc/v3/products?per_page=50&status=publish&type=variable'), worn = JSON.parse(wp('post meta get ' + wp('post list --post_type=keka_look --orderby=menu_order --order=asc --posts_per_page=1 --field=ID') + ' keka_products --format=json'));
    const P = products.find(x => x.id === Number(worn[0])) || products[0], V = (await rest('GET', `/wc/v3/products/${P.id}/variations`))[0], url = path(P.permalink);
    const cat = path((await rest('GET', `/wp/v2/product_cat/${P.categories[0].id}`)).link), more = ['/shop/', url, cat], same = [guide.news, guide.about, guide.list, posts[0].url];
    // The private link of WooCommerce: whoever has it sees the closed shop, and nobody after them does.
    const before = ['woocommerce_private_link', 'woocommerce_share_key'].map(n => [n, option(n)]); wp('option update woocommerce_private_link yes'); wp('option update woocommerce_share_key keka-check'); await edge('purge', { purge_everything: true });
    { const friend = await browser.newContext(), f = await friend.newPage(), seen = []; await f.goto(EDGE + '/shop/?woo-share=keka-check', { waitUntil: 'commit' });
      for (const u of ['/', ...more]) { const r = await friend.request.get(EDGE + u); seen.push(r.headers()['cf-cache-status'] === 'DYNAMIC' && /woocommerce-Price-amount/.test(await r.text())); }
      const after = await each(['/', ...more], visit); await friend.close();
      ok('Private link: its visitor sees the shop, the next visitor does not', seen.every(Boolean) && after.every(r => !/woocommerce-Price-amount/.test(r.text)), seen.join(' ')); }
    for (const [n, v] of before) wp(v ? `option update ${n} '${v}'` : `option delete ${n}`);
    await test('The shop opens (KEKA Settings)', () => shopOn(true), { more });
    for (const u of ['/', ...more]) { const r = await fetch(SITE + u), again = await (await fetch(SITE + u)).text(); ok(`  ${u}: with prices, kept neither by the site nor by a browser`, /no-cache/.test(r.headers.get('cache-control')) && /private/.test(r.headers.get('cache-control')) && /Page Caching using Disk: Enhanced \(/.test(again), r.headers.get('cache-control')); }
    { const r = await fetch(SITE + '/about/'); await r.text(); ok('  a page without prices is kept as before', /max-age=3600, public/.test((await fetch(SITE + '/about/')).headers.get('cache-control'))); }
    const sizes = async fill => { await admin(`post.php?post=${P.id}&action=edit`, async () => { await p.click('.variations_tab a'); await p.waitForSelector('.woocommerce_variation'); await p.locator('.woocommerce_variation').first().locator('h3').click(); await fill(p.locator('.woocommerce_variation').first()); await Promise.all([p.waitForResponse(r => r.request().postData()?.includes('woocommerce_save_variations')), p.click('.save-variation-changes')]); }); };
    let price;
    await test('Price of one size, in the product form', () => sizes(async v => { const f = v.locator('input[name^="variable_regular_price"]'); price = await f.inputValue(); await f.fill('1234'); await f.dispatchEvent('change'); }), { more, same });
    ok('  a visitor sees it on the page of the piece', (await visit(url)).text.includes('1,234'));
    await sizes(async v => { const f = v.locator('input[name^="variable_regular_price"]'); await f.fill(price); await f.dispatchEvent('change'); });
    await test('The product form, button Update', () => admin(`post.php?post=${P.id}&action=edit`, async () => { await p.fill('#title', P.name + ' X'); await submit('#publish'); }), { more, same });
    await p.fill('#title', P.name); await submit('#publish');
    await test('Quick edit in the list: sold out', () => admin('edit.php?post_type=product&s=' + encodeURIComponent(P.name), async () => { await p.locator(`#post-${P.id}`).hover(); await p.click(`#post-${P.id} .editinline`); await p.selectOption('.inline-edit-product select[name=_stock_status]', 'outofstock'); await Promise.all([p.waitForResponse(r => r.request().postData()?.includes('action=inline-save')), p.click('.inline-edit-save .save')]); }), { more, same });
    await rest('PUT', `/wc/v3/products/${P.id}/variations/${V.id}`, { stock_status: 'instock', manage_stock: true, stock_quantity: 1 });
    for (const v of (await rest('GET', `/wc/v3/products/${P.id}/variations?per_page=50`)).slice(1)) await rest('PUT', `/wc/v3/products/${P.id}/variations/${v.id}`, { stock_status: 'instock' });
    wp('option update woocommerce_cod_settings \'{"enabled":"yes","title":"Cash on delivery"}\' --format=json');
    const buy = async id => {
      const guest = await browser.newContext(), api = EDGE + '/wp-json/wc/store/v1/', h = { Nonce: (await guest.request.get(api + 'cart')).headers()['nonce'] };
      await guest.request.post(api + 'cart/add-item', { headers: h, data: { id, quantity: 1 } });
      const a = { first_name: 'Check', last_name: 'Check', address_1: '1 Street', city: 'London', postcode: 'SW1A 1AA', country: 'GB', email: 'check@example.com', phone: '02000000000' };
      const r = await guest.request.post(api + 'checkout', { headers: h, data: { billing_address: a, shipping_address: a, payment_method: 'cod' } }), j = await r.json(); await guest.close(); return j;
    };
    let order;
    await test('A visitor buys the last one', async () => { order = await buy(V.id); }, { more, same });
    const left = await rest('GET', `/wc/v3/products/${P.id}/variations/${V.id}`); ok('  the order is made, nothing is left', Boolean(order.order_id) && left.stock_quantity === 0 && left.stock_status === 'outofstock', order.message || `order ${order.order_id}`);
    if (order.order_id) await rest('DELETE', `/wc/v3/orders/${order.order_id}?force=true`);
    await rest('PUT', `/wc/v3/products/${P.id}/variations/${V.id}`, { manage_stock: V.manage_stock === true, stock_quantity: V.stock_quantity, stock_status: V.stock_status, regular_price: V.regular_price });
    // Visitors keep asking for the page while the price changes: whatever was on its way must not stay.
    let go = true, seen = 0; const crowd = Promise.all([1, 2, 3].map(async () => { while (go) { await visit(url); seen++; } }));
    await rest('PUT', `/wc/v3/products/${P.id}/variations/${V.id}`, { regular_price: '4321' }); await wait(1200); go = false; await crowd;
    wp('cron event run keka_cache_again'); { const a = (await visit(url)).text, b = (await anew(url)).text; ok('A price changes under a crowd of visitors', a === b && a.includes('4,321'), `${seen} visits meanwhile${a === b ? '' : `; ${words(a, b)}`}`); }
    await rest('PUT', `/wc/v3/products/${P.id}/variations/${V.id}`, { regular_price: V.regular_price });
    await test('The shop closes', () => shopOn(false), { more });
    ok('  no price anywhere for visitors', (await each(['/', ...more], visit)).every(r => !/woocommerce-Price-amount|£\s?\d/.test(r.text)));
  }
  await browser.close();
  console.log(bad ? `${bad} failed` : 'all passed'); process.exit(bad && !process.env.KNOWN ? 1 : 0);
})().catch(e => { console.error(e); process.exit(1); });

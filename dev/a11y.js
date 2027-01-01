// Accessibility with axe-core (WCAG 2.2 A and AA) on every kind of page, phone and computer, and on the owner's own screens:
//   node dev/a11y.js      WP_URL=… WP_USER=… STORY=/an-address/ as for dev/e2e.js
// Each page is scrolled to its end first, so that everything that appears has appeared. What is drawn by others
// (WordPress, WooCommerce) is listed, but only what KEKA draws fails the check.
const { chromium } = require('playwright');
const { source } = require('axe-core');
const base = process.env.WP_URL || 'http://localhost:8080', user = process.env.WP_USER || 'admin', story = process.env.STORY || '/test-gallery/';
const guest = ['/', '/collections/', '/collections/keka-ss24/', '/news/', story, '/about/', '/contact/', '/privacy-policy/', '/shop/', '/?s=london', '/no-such-page/'];
const owner = ['/shop/', '/product-category/trousers/', '/product/belted-trench/', '/my-account/', '/wp-admin/admin.php?page=keka-settings', '/wp-admin/admin.php?page=keka-texts', '/wp-admin/admin.php?page=keka'];
const SCREENS = { phone: { width: 390, height: 844 }, desk: { width: 1440, height: 900 } };
// Parts KEKA does not draw.
const others = /wpadminbar|collapse-button|wp-admin-bar|adminmenu|wpfooter|screen-meta|woocommerce-layout|coming-soon-footer|wc-block|notice|update-nag/;
// Waits for the owner's word: the state words on the setup screen have a contrast of 4.45 and 4.27 instead of 4.5, and colours are not
// changed without asking.
const waits = /^color-contrast .*(keka-state|\.todo)/;
let bad = 0;
(async () => {
  const b = await chromium.launch(), c = await b.newContext(), p = await c.newPage();
  await p.goto(base + '/wp-login.php'); await p.fill('#user_login', user); await p.fill('#user_pass', 'admin'); await p.click('#wp-submit'); await p.waitForURL(/wp-admin/, { waitUntil: 'commit', timeout: 60000 }); await p.waitForTimeout(800);
  const state = await c.storageState(); await c.close();
  const jobs = Object.keys(SCREENS).flatMap(s => [...guest.map(u => [u, s, false]), ...owner.filter(u => s === 'desk' || !u.includes('wp-admin')).map(u => [u, s, true])]);
  const one = async ([u, s, as]) => {
    const x = await b.newContext({ viewport: SCREENS[s], storageState: as ? state : undefined, reducedMotion: 'reduce' }), q = await x.newPage();
    await q.addInitScript(() => { try { sessionStorage.setItem('keka-curtain', '1'); } catch { /* private mode */ } });
    await q.goto(base + u, { waitUntil: 'load' });
    await q.evaluate(async () => { for (let y = 0; y < document.documentElement.scrollHeight; y += innerHeight / 2) { scrollTo(0, y); await new Promise(r => setTimeout(r, 60)); } scrollTo(0, 0); await new Promise(r => setTimeout(r, 500)); });
    await q.evaluate(source);
    const r = await q.evaluate(async () => { const a = await window.axe.run(document, { runOnly: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'], resultTypes: ['violations'] }); return a.violations.map(v => ({ id: v.id, impact: v.impact, help: v.help, nodes: v.nodes.map(n => ({ at: n.target.flat().join(' '), html: n.html.slice(0, 140), why: (n.any[0] || n.all[0] || n.none[0] || {}).message || '' })) })); });
    const own = [], not = [], wait = [];
    for (const v of r) for (const n of v.nodes) { const t = `${v.id} (${v.impact}): ${n.at} — ${n.why}`; (others.test(n.at + n.html) ? not : waits.test(t) ? wait : own).push(t); }
    bad += own.length ? 1 : 0;
    console.log(`${own.length ? 'FAIL' : 'PASS'}  ${as ? 'owner ' : ''}${u} ${s}${not.length ? `  (not KEKA's: ${[...new Set(not.map(t => t.split(' ')[0]))].join(', ')})` : ''}${wait.length ? `  (${wait.length} wait for the owner)` : ''}`);
    for (const t of own.slice(0, 8)) console.log('        ' + t);
    await x.close();
  };
  const hand = async () => { while (jobs.length) await one(jobs.shift()); };
  await Promise.all([hand(), hand(), hand()]);
  await b.close(); console.log(bad ? `${bad} pages with something to fix` : 'all passed'); process.exit(bad ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });

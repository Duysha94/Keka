// Does anything pile up while a visitor stays on a page: handlers, elements, memory? The same gestures 5 times and then 25 more.
//   WP_URL=http://localhost:8085 node dev/leaks.js
const { chromium, devices } = require('playwright');
const base = process.env.WP_URL || 'http://localhost:8080'; let bad = 0;
const scroll = async p => { const h = await p.evaluate(() => document.documentElement.scrollHeight); for (let y = 0; y <= h; y += 900) { await p.evaluate(v => scrollTo(0, v), y); await p.waitForTimeout(12); } await p.evaluate(() => scrollTo(0, 0)); };
const viewer = sel => async p => { const i = p.locator(sel).first(); await i.scrollIntoViewIfNeeded(); await i.click(); await p.waitForSelector('dialog.lightbox[open]'); for (let k = 0; k < 3; k++) await p.keyboard.press('ArrowRight'); await p.keyboard.press('Escape'); await p.waitForFunction(() => !document.querySelector('dialog.lightbox')?.open); };
const menu = async p => { await p.click('.menu-btn'); await p.waitForTimeout(60); await p.keyboard.press('Escape'); await p.waitForTimeout(60); };
const turn = async p => { const v = p.viewportSize(); await p.setViewportSize({ width: v.height, height: v.width }); await p.waitForTimeout(80); await p.setViewportSize(v); await p.waitForTimeout(80); };
(async () => {
  const b = await chromium.launch({ args: ['--js-flags=--expose-gc'] });
  const run = async (who, set, url, name, act) => {
    const c = await b.newContext({ ...set, defaultBrowserType: undefined }); await c.addInitScript(() => { try { sessionStorage.setItem('keka-curtain', '1'); } catch { /* private */ } });
    const p = await c.newPage(), s = await c.newCDPSession(p); await s.send('Performance.enable'); await p.goto(base + url, { waitUntil: 'load' }); await scroll(p); await p.waitForTimeout(1500);
    // A photograph that is still on its way, or is not there, gets elements from Chromium when its answer comes: not while counting.
    const answered = () => p.evaluate(() => [...document.images].filter(i => i.complete).length);
    for (let was = -1, is = await answered(), n = 0; is !== was && n < 20; n++) { was = is; await p.waitForTimeout(1500); is = await answered(); }
    const now = async () => { await p.waitForTimeout(300); for (let i = 0; i < 3; i++) await s.send('HeapProfiler.collectGarbage'); const m = Object.fromEntries((await s.send('Performance.getMetrics')).metrics.map(x => [x.name, x.value])); return { handlers: m.JSEventListeners, nodes: m.Nodes, kb: Math.round(m.JSHeapUsedSize / 1024) }; };
    // Chromium itself adds and drops some 27 elements of its own; 25 gestures that leave two each would be 50.
    for (let i = 0; i < 5; i++) await act(p); const a = await now(); for (let i = 0; i < 25; i++) await act(p); const z = await now();
    const good = z.handlers <= a.handlers && z.nodes < a.nodes + 50 && z.kb <= a.kb + 150; bad += good ? 0 : 1;
    console.log(`${good ? 'PASS' : 'FAIL'}  ${who}, ${url}: ${name}  (after 5 times and after 30: handlers ${a.handlers}/${z.handlers}, elements ${a.nodes}/${z.nodes}, memory of scripts ${a.kb}/${z.kb} KB)`); await c.close();
  };
  const phone = devices['Pixel 7'], desk = { viewport: { width: 1440, height: 900 } }, story = process.env.STORY || await (async () => { const p = await b.newPage(); await p.goto(base + '/news/'); const u = await p.evaluate(() => { return new URL(document.querySelector('main a.btn[aria-hidden]').href).pathname; }); await p.close(); return u; })(), coll = process.env.COLL || '/collections/trace/';
  const jobs = [['phone', phone, '/', 'scrolled through', scroll], ['computer', desk, '/', 'scrolled through', scroll], ['phone', phone, '/', 'the menu', menu], ['phone', phone, '/', 'turned on its side and back', turn], ['phone', phone, coll, 'the viewer', viewer('main .looks img, main .look img, main figure img')], ['computer', desk, coll, 'the viewer', viewer('main .looks img, main .look img, main figure img')], ['phone', phone, story, 'the viewer', viewer('main article figure img')], ['computer', desk, '/about/', 'scrolled through', scroll]];
  const hands = [0, 1, 2].map(async () => { while (jobs.length) { const j = jobs.shift(); try { await run(...j); } catch (e) { bad++; console.log('FAIL ', j[0], j[2], j[3], e.message.split('\n')[0]); } } }); await Promise.all(hands);
  await b.close(); console.log(bad ? `${bad} failed` : 'all passed'); process.exit(bad ? 1 : 0);
})();

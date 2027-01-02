// Lighthouse on a stand, phone and computer, several times each, the median against the budget of the platform
// (docs/TESTING.md):   node dev/lighthouse.js [out.json]
//   WP_URL=… RUNS=3 ONLY=phone PAGES=/,/news/ ; REFERENCE=http://localhost:8083 measures the approved version beside it, by turns,
//   and fails if this one is slower or heavier. A rented machine is no phone: the numbers compare versions, they promise nothing.
const fs = require('fs');
const base = process.env.WP_URL || 'http://localhost:8080', ref = process.env.REFERENCE || '', runs = +process.env.RUNS || 3, out = process.argv[2] || '';
const pages = (process.env.PAGES || `/,/collections/,/collections/keka-ss24/,/news/,${process.env.STORY || '/test-gallery/'},/about/,/contact/,/shop/`).split(',');
const kinds = (process.env.ONLY || 'phone,desk').split(',');
const mid = a => a.slice().sort((x, y) => x - y)[Math.floor(a.length / 2)];
// The closed shop asks not to be indexed, so its SEO mark is low on purpose.
const BUDGET = { LCP: 2500, CLS: 0.1, TBT: 200, accessibility: 95, 'best-practices': 95, seo: 90 };
(async () => {
  const { default: lighthouse, desktopConfig } = await import('lighthouse'), launcher = await import('chrome-launcher');
  const chrome = await launcher.launch({ chromePath: process.env.CHROME_PATH || require('playwright').chromium.executablePath(), chromeFlags: ['--headless=new', '--no-sandbox', '--disable-dev-shm-usage', ...(base.startsWith('https://localhost') ? ['--ignore-certificate-errors'] : [])] });
  const ask = async (site, path, kind) => {
    const { lhr } = await lighthouse(site + path, { port: chrome.port, logLevel: 'error', output: 'json' }, kind === 'desk' ? desktopConfig : undefined), a = lhr.audits, v = id => a[id]?.numericValue ?? 0;
    // The window for photographs comes when the page is idle, before the end of a run or after it: it is weighed on its own below.
    const bytes = type => a['network-requests'].details.items.filter(i => (i.resourceType || '').toLowerCase() === type && !/\/lightbox\.js/.test(i.url)).reduce((n, i) => n + (i.transferSize || 0), 0);
    return { ...Object.fromEntries(Object.entries(lhr.categories).map(([k, c]) => [k, Math.round(c.score * 100)])), LCP: v('largest-contentful-paint'), seen: a.metrics.details.items[0].observedLargestContentfulPaint || 0, FCP: v('first-contentful-paint'), TBT: v('total-blocking-time'), CLS: v('cumulative-layout-shift'), script: bytes('script'), style: bytes('stylesheet'), failed: a['errors-in-console']?.score === 0 ? a['errors-in-console'].details.items.map(i => i.description).slice(0, 2) : [] };
  };
  const sum = list => { const o = {}; for (const k of Object.keys(list[0])) o[k] = k === 'failed' ? list[0].failed : mid(list.map(x => x[k])); return o; };
  // What is beyond the budget or worse than in the approved version, and what was beyond the budget already there.
  const weigh = (now, was, path) => {
    const n = sum(now), w = was.length ? sum(was) : null, wrong = [];
    for (const [k, v] of Object.entries(BUDGET)) if (!(k === 'seo' && path === '/shop/') && (k === k.toUpperCase() ? n[k] > v : n[k] < v)) wrong.push(`${k} ${+n[k].toFixed(3)} (budget ${v}${w ? `, approved version ${+w[k].toFixed(3)}` : ''})`);
    // The figure for a slow line is reckoned, and it jumps by half a second when the largest thing is drawn in the second frame
    // and not in the first. So later is what is later both reckoned and really seen.
    const later = w && n.LCP > w.LCP * 1.15 + 300 && n.seen > w.seen * 1.1 + 20;
    // Beyond the budget already in the approved version: a debt, not a regression.
    const debt = w ? wrong.filter(t => { const k = t.split(' ')[0]; return k === 'LCP' ? w.LCP > BUDGET.LCP && !later : k === k.toUpperCase() ? n[k] <= w[k] * 1.1 + 0.001 : n[k] >= w[k]; }) : [], fresh = wrong.filter(t => !debt.includes(t));
    if (w) {
      if (later) fresh.push(`LCP ${Math.round(w.LCP)} → ${Math.round(n.LCP)} ms`);
      for (const k of ['script', 'style']) if (n[k] > w[k] * 1.02 + 200) fresh.push(`${k} ${w[k]} → ${n[k]} bytes`);
      if (n.performance < w.performance - 4) fresh.push(`performance ${w.performance} → ${n.performance}`);
    }
    return [n, w, fresh, debt];
  };
  const all = {}; let bad = 0;
  const weight = async site => { const at = (await (await fetch(site + pages[0])).text()).match(/"@keka\/lightbox":"([^"]+)"/); return at ? (await (await fetch(at[1].replaceAll('\\/', '/'))).arrayBuffer()).byteLength : 0; };
  { const n = await weight(base), w = ref ? await weight(ref) : n, ok = n > 0 && n <= w * 1.02 + 200; bad += ok ? 0 : 1; console.log(`${ok ? 'PASS' : 'FAIL'}  the window for photographs, loaded when the page is idle: ${n} bytes${ref ? ` (was ${w})` : ''}`); }
  for (const kind of kinds) for (const path of pages) {
    const now = [], was = [];
    for (const s of [base, ref]) if (s) await fetch(s + path).then(r => r.text());
    const measure = async () => { for (let i = 0; i < runs; i++) { now.push(await ask(base, path, kind)); if (ref) was.push(await ask(ref, path, kind)); } };
    await measure(); let [n, w, fresh, debt] = weigh(now, was, path);
    // A machine has its moods: what looks slower is measured twice as many times more before it is called so.
    if (fresh.length) { await measure(); await measure(); [n, w, fresh, debt] = weigh(now, was, path); }
    bad += fresh.length ? 1 : 0; all[`${kind} ${path}`] = { now: n, approved: w };
    console.log(`${fresh.length ? 'FAIL' : 'PASS'}  ${kind} ${path}  performance ${n.performance}${w ? ` (was ${w.performance})` : ''}, accessibility ${n.accessibility}, practices ${n['best-practices']}, seo ${n.seo}; LCP ${(n.LCP / 1000).toFixed(1)} s${w ? ` (was ${(w.LCP / 1000).toFixed(1)})` : ''}, TBT ${Math.round(n.TBT)} ms, CLS ${n.CLS.toFixed(3)}; script ${(n.script / 1024).toFixed(0)} KB, style ${(n.style / 1024).toFixed(0)} KB`);
    for (const t of fresh) console.log('        ' + t); for (const t of debt) console.log('        still over the budget, as before: ' + t); for (const t of n.failed) console.log('        console: ' + t.slice(0, 160));
  }
  if (out) fs.writeFileSync(out, JSON.stringify(all, null, 1));
  await chrome.kill(); process.exit(bad ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });

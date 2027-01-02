// Low windows: a laptop with its text enlarged, a small phone, a phone lying on its side. Everything a story says stays on its
// card, a collection's name stays under the heading of the page, and every name is really drawn. Nothing is written anywhere.
//   WP_URL=http://localhost:8085 BROWSER=chromium|firefox|webkit node dev/low.js [directory for pictures of what went wrong]
const pw = require('playwright'), { PNG } = require('pngjs'), { mkdirSync, writeFileSync } = require('fs'), out = process.argv[2] || '';
const base = (process.env.WP_URL || 'http://localhost:8080').replace(/\/$/, ''), browser = process.env.BROWSER || 'chromium';
const CARDS = [[1521, 727], [1366, 650], [1280, 600], [900, 600], [1440, 900], [390, 664], [375, 547], [390, 844], [844, 390]];
const NAMES = [[1521, 727], [1280, 600], [1440, 900], [390, 664]], DRAWN = [[390, 664, 3], [390, 844, 2], [390, 844, 1], [1521, 727, 1.25]];
let bad = 0; const ok = (what, is, more = '') => { bad += is ? 0 : 1; console.log(`${is ? 'PASS' : 'FAIL'}  ${browser}, ${what}${more ? `  (${more})` : ''}`); };

(async () => {
  const b = await pw[browser].launch();
  const open = async (path, [width, height], css = '', deviceScaleFactor = 1) => {
    const c = await b.newContext({ viewport: { width, height }, deviceScaleFactor }); await c.addInitScript(() => { try { sessionStorage.setItem('keka-curtain', '1'); } catch { /* private mode */ } });
    const p = await c.newPage(); p.setDefaultTimeout(30000);
    // A site may have short names only: the first is made a long one.
    if (path === '/collections/') await p.route(u => u.pathname === path, async r => { const a = await r.fetch(); await r.fulfill({ response: a, body: (await a.text()).replace('[{"title":"', '[{"title":"Fall-Winter ') }); });
    await p.goto(base + path, { waitUntil: 'load' });
    if (css) await p.addStyleTag({ content: css });
    await p.waitForFunction(() => window.KEKA_ON, null, { timeout: 15000 }); await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(700); return p;
  };
  // A few at a time: a crowded machine draws late.
  const each = async (jobs, run) => { const wait = [...jobs]; await Promise.all([0, 1, 2].map(async () => { while (wait.length) await run(wait.shift()); })); };

  await each(['/news/', '/'].flatMap(path => CARDS.map(size => [path, size])), async ([path, size]) => {
    const p = await open(path, size);
    // Where things lie in the card itself, whatever moves or shrinks it on the way.
    const all = await p.evaluate(() => [...document.querySelectorAll('.stack .card')].filter(c => c.offsetHeight && !(c.classList.contains('is-row') && innerWidth < 900)).map(c => {
      const box = c.querySelector('.card-in'), low = e => { let y = e.offsetHeight; for (let n = e; n && n !== box; n = n.offsetParent) y += n.offsetTop; return y; };
      const words = [...c.querySelectorAll('.card-text > *')].filter(e => e.offsetHeight), photo = c.querySelector('.card-ph img');
      return { words: Math.round(low(words.at(-1)) - box.offsetHeight), photo: photo ? Math.round(low(photo) - box.offsetHeight) : -1, tall: c.offsetHeight - innerHeight, held: Math.round(-parseFloat(getComputedStyle(c).top)) };
    }));
    const past = all.filter(c => c.words > 0 || c.photo > 0), lost = all.filter(c => c.tall !== c.held);
    ok(`${size.join('×')} ${path}  every story and its button stay on the card`, all.length > 0 && !past.length, past.length ? `${past.length} of ${all.length} run over, by ${Math.max(...past.flatMap(c => [c.words, c.photo]))} px` : `${all.length} stories`);
    ok(`${size.join('×')} ${path}  a taller card is read to its end before the next covers it`, !lost.length, all.some(c => c.tall) ? `up to ${Math.max(...all.map(c => c.tall))} px taller` : 'each is one screen');
    await p.context().close();
  });

  await each(NAMES, async size => {
    const p = await open('/collections/', size, '.a-ph { visibility: hidden !important; }');
    const near = await p.evaluate(async () => {
      const foot = Math.max(...[...document.querySelector('.arch-head').children].map(e => e.getBoundingClientRect().bottom)), names = [...document.querySelectorAll('.a-title')], end = document.querySelector('.arch').offsetHeight - innerHeight; let least = [999, 'no names'];
      for (let y = 0; y <= end; y += Math.max(40, end / 160)) {
        scrollTo({ top: y, behavior: 'instant' }); for (let k = 0; k < 4; k++) await new Promise(r => requestAnimationFrame(r));
        // The top of the capitals, while the name is well seen.
        for (const e of names) { const it = e.parentElement; if (it.style.visibility === 'hidden' || +it.style.opacity < .25) continue; const q = e.getBoundingClientRect(), gap = Math.round(q.top + q.height * .15 * parseFloat(e.style.fontSize) / e.offsetHeight - foot); if (gap < least[0]) least = [gap, e.firstChild.textContent]; }
      }
      return least;
    });
    ok(`${size.join('×')} /collections/  no name flies over the heading`, near[0] >= -14 && near[0] < 999, `nearest ${near[0]} px, ${near[1]}`);
    await p.context().close();
  });

  // Does a picture taken by this browser show depth at all? A square twice as far as the eye has to come out half the size.
  // WebKit on Linux draws its pictures flat, whatever the page: there the names are judged by their places alone.
  const deep = await (async () => {
    const c = await b.newContext({ viewport: { width: 200, height: 200 } }), p = await c.newPage();
    await p.setContent('<body style="margin:0"><div style="width:200px;height:200px;perspective:900px;perspective-origin:0 0"><div style="width:100px;height:100px;background:#000;transform-origin:0 0;transform:translateZ(-900px)"></div></div>');
    const img = PNG.sync.read(await p.screenshot()), at = (x, y) => img.data[(y * img.width + x) * 4]; await c.close(); return at(25, 25) < 50 && at(75, 25) > 200;
  })();
  if (!deep) console.log(`N/A   ${browser}, /collections/  every name is drawn whole  (this browser's pictures leave out the depth of any page: look at a real device)`);

  // The same flight under a header nothing can hide behind: as much of every name has to be seen in both, on dense screens too.
  if (deep) await each(DRAWN, async ([width, height, dense]) => {
    const inks = await Promise.all(['', '.top { background: rgb(255 255 255 / .99) !important; }'].map(async css => {
      const p = await open('/collections/', [width, height], '.a-ph { visibility: hidden !important; }' + css, dense), out = [], names = await p.evaluate(() => [...document.querySelectorAll('.a-title')].map(e => e.firstChild.textContent));
      for (let k = 0; k < names.length; k++) {
        await p.evaluate(v => scrollTo({ top: v, behavior: 'instant' }), (700 + k * 2100 - 900) / 2.4);
        // Seen once it hangs still: on the way it is smaller and lighter.
        await p.evaluate(async n => { const it = document.querySelectorAll('.a-title')[n].parentElement; let was = '', still = 0; for (let t = 0; t < 400 && still < 12; t++) { await new Promise(r => requestAnimationFrame(r)); still = it.style.transform === was && it.style.visibility !== 'hidden' ? still + 1 : 0; was = it.style.transform; } }, k); await p.waitForTimeout(150);
        const q = await p.evaluate(n => { const r = document.querySelectorAll('.a-title')[n].getBoundingClientRect(); return [r.left, r.top, r.right, r.bottom].map(x => Math.round(x * devicePixelRatio)); }, k), file = await p.screenshot(), img = PNG.sync.read(file); let ink = 0;
        for (let y = Math.max(0, q[1]); y < Math.min(img.height, q[3]); y++) for (let x = Math.max(0, q[0]); x < Math.min(img.width, q[2]); x++) if (img.data[(y * img.width + x) * 4] < 150) ink++;
        out.push({ name: names[k], ink, file });
      }
      await p.context().close(); return out;
    }));
    const part = inks[1].map(({ name, ink }, k) => ({ name, of: ink, part: ink ? Math.round(inks[0][k].ink / ink * 100) : 0, k })), gone = part.filter(x => x.part < 90);
    if (out && gone.length) { mkdirSync(out, { recursive: true }); for (const side of [0, 1]) writeFileSync(`${out}/low-${width}x${height}-${side ? 'clear' : 'real'}.png`, inks[side][gone[0].k].file); }
    ok(`${width}×${height}, density ${dense}, /collections/  every name is drawn whole`, part.length > 0 && !gone.length, gone.length ? gone.map(x => `${x.name.slice(0, 24)} ${x.part}% of ${x.of}`).join(', ') : `${part.length} names`);
  });
  await b.close(); console.log(bad ? `${bad} failed` : 'all passed'); process.exit(bad ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });

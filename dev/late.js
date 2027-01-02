// The styles come after the scripts, or not at all: the page has to end up the same. Nothing is written anywhere.
//   WP_URL=http://localhost:8085 BROWSER=chromium|firefox|webkit node dev/late.js
const pw = require('playwright');
const base = (process.env.WP_URL || 'http://localhost:8080').replace(/\/$/, ''), browser = process.env.BROWSER || 'chromium', LATE = 1200;
let bad = 0; const ok = (what, is, more = '') => { bad += is ? 0 : 1; console.log(`${is ? 'PASS' : 'FAIL'}  ${what}${more ? `  (${more})` : ''}`); };

(async () => {
  const b = await pw[browser].launch();
  /** Open a page with the theme's styles in time (0), late, or refused (-1), and say how it stands. */
  const open = async (path, [width, height], wait) => {
    const c = await b.newContext({ viewport: { width, height } }); await c.addInitScript(() => { try { sessionStorage.setItem('keka-curtain', '1'); } catch { /* private mode */ } });
    const p = await c.newPage(), errors = []; p.setDefaultTimeout(30000); p.on('pageerror', e => errors.push(e.message));
    // From a page without a form: left early, a form complains of its own request, and not of the styles.
    await p.goto(base + (path === '/about/' ? '/news/' : '/about/'), { waitUntil: 'load' });
    if (wait) await p.route(/\/themes\/keka\/assets\/css\/.*\.css/, async r => { if (wait < 0) return r.abort(); await new Promise(t => setTimeout(t, wait)); return r.continue(); });
    // By a link, as a visitor does: only so does the browser draw the one page into the other.
    await Promise.all([p.waitForURL(u => u.pathname === path, { waitUntil: 'load' }), p.evaluate(to => { const a = document.createElement('a'); a.href = to; document.body.append(a); a.click(); }, path)]);
    await p.waitForFunction(() => window.KEKA_ON, null, { timeout: 15000 }).catch(() => {}); await p.evaluate(() => document.fonts.ready); await p.waitForTimeout(700);
    const at = await p.evaluate(() => ({ on: !!window.KEKA_ON, high: document.documentElement.scrollHeight, foot: document.querySelector('.foot').className, names: [...document.querySelectorAll('.a-title')].map(e => e.style.fontSize).join(' ') }));
    await c.close(); return { ...at, errors: errors.join(' | ') };
  };
  for (const [screen, size] of [['computer', [1440, 900]], ['phone', [390, 844]]]) await Promise.all(['/collections/', '/news/', '/about/'].map(async path => {
    const was = await open(path, size, 0), late = await open(path, size, LATE), none = await open(path, size, -1);
    // A name is measured in the weight it has at that moment, so its size differs by a few hundredths from one load to the next.
    const near = late.names.split(' ').length === was.names.split(' ').length && late.names.split(' ').every((n, k) => Math.abs(parseFloat(n) / parseFloat(was.names.split(' ')[k]) - 1) < .06);
    if (was.names) ok(`${browser}, ${screen} ${path}  styles late: names of their size`, near, near ? '' : `${late.names.slice(0, 60)}, should be ${was.names.slice(0, 60)}`);
    for (const [k, word] of [['foot', 'the footer lies as it should'], ['high', 'as tall']]) if (was[k]) ok(`${browser}, ${screen} ${path}  styles late: ${word}`, late[k] === was[k], late[k] === was[k] ? '' : `${String(late[k]).slice(0, 60)}, should be ${String(was[k]).slice(0, 60)}`);
    ok(`${browser}, ${screen} ${path}  styles late: no errors, one page drawn into the other`, !late.errors && !was.errors, late.errors || was.errors);
    ok(`${browser}, ${screen} ${path}  no styles at all: the scripts start all the same`, none.on);
  }));
  await b.close(); console.log(bad ? `${bad} failed` : 'all passed'); process.exit(bad ? 1 : 0);
})().catch(e => { console.error(e); process.exit(2); });

// What happens to a photograph after it is uploaded: every file on the disk, before and after, by its checksum.
//   WP_URL=http://localhost:8096 WP_DIR=… node dev/media.js [report.json]
//   ONLY=rules,upload,editor,pages,admin,icon,work,old    parts; all of them when nothing is named
//
// The photographs go in as they do in life: through the media library, through the address the block editor uses, through the
// block editor itself, and through the setup's own function. Then pages are opened, the viewer, letters, posts are saved, background
// jobs run. Without an image optimiser nothing but the uploaded file may exist, and it may not differ by one byte. With EWWW the
// files it makes by its own settings are listed, and nobody else may make any.
const { chromium, devices } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), os = require('os'), path = require('path'), crypto = require('crypto');
const ROOT = path.resolve(__dirname, '..'), DIR = process.env.WP_DIR || path.join(ROOT, '.wp'), base = process.env.WP_URL || 'http://localhost:8080', user = process.env.WP_USER || 'admin';
const only = (process.env.ONLY || '').split(',').filter(Boolean), part = n => !only.length || only.includes(n);
const UP = fs.realpathSync(path.join(DIR, 'site/wp-content/uploads'));
const wp = (...a) => JSON.parse(execFileSync(path.join(ROOT, 'dev/wp'), ['eval-file', path.join(ROOT, 'dev/media.php'), ...a.map(String)], { encoding: 'utf8', stdio: ['ignore', 'pipe', 'inherit'], maxBuffer: 1 << 26 }).trim().split('\n').pop());
let bad = 0;
const ok = (name, good, note = '') => { bad += good ? 0 : 1; console.log(`${good ? 'PASS' : 'FAIL'}  ${name}${note !== '' ? `  (${note})` : ''}`); };
const sums = new Map();
/** The checksum of a file, reckoned again only when the file system says it was touched (the time of change cannot be set by hand). */
const sum = f => { const t = fs.statSync(f), k = `${f}|${t.ino}|${t.size}|${t.ctimeMs}`; if (!sums.has(k)) sums.set(k, crypto.createHash('sha256').update(fs.readFileSync(f)).digest('hex')); return sums.get(k); };
/** Every picture of the library on the disk: { path: checksum }. */
const disk = () => Object.fromEntries(fs.readdirSync(UP, { recursive: true, withFileTypes: true }).filter(f => f.isFile() && /^\d{4}(\/|$)/.test(path.relative(UP, f.parentPath)) ).map(f => { const at = path.join(f.parentPath, f.name); return [path.relative(UP, at), sum(at)]; }));
const fresh = (was, now) => Object.keys(now).filter(f => !(f in was));
const other = (was, now) => Object.keys(was).filter(f => now[f] !== was[f]);
const sleep = ms => new Promise(r => setTimeout(r, ms));
const report = { uploads: [] };

(async () => {
  const shots = wp('make', path.join(os.tmpdir(), 'keka-media-photographs'));
  let rules = wp('rules'); const ewww = rules.optimiser;
  console.log(`PHP ${rules.php}, ${rules.editor}, ${ewww ? 'EWWW on, with the settings it has' : 'no image optimiser'}${rules.yoast ? `, Yoast ${rules.yoast}` : ''}`);
  const start = disk(), made = [], posts = [];
  const browser = await chromium.launch();
  try {
    const admin = await browser.newContext({ viewport: { width: 1440, height: 1000 } }), p = await admin.newPage(); p.setDefaultTimeout(60000);
    await require('./signin.js')(p, base, user);
    rules = report.rules = wp('rules'); // After the first look at the admin: an update does its one-time changes there.
    /** The optimiser works on in the background: wait until nothing waits for it, and call the site's cron as its visitors do. */
    const settle = async () => { for (let k = 0; ewww && k < 40 && wp('idle'); k++) { await admin.request.get(`${base}/wp-cron.php?doing_wp_cron`).catch(() => {}); await sleep(700); } if (ewww) await sleep(1500); };

    // The two ways a file goes in: the media library's own address, and the one the block editor uses.
    await p.goto(`${base}/wp-admin/media-new.php`, { waitUntil: 'domcontentloaded' });
    const keys = await p.evaluate(() => ({ upload: window.wpUploaderInit?.multipart_params?._wpnonce || document.querySelector('#_wpnonce')?.value, rest: window.wpApiSettings?.nonce }));
    if (!keys.rest) keys.rest = await p.evaluate(u => fetch(`${u}/wp-admin/admin-ajax.php?action=rest-nonce`).then(r => r.text()), base);
    const ways = {
      library: async (name, mimeType, buffer) => (await (await admin.request.post(`${base}/wp-admin/async-upload.php`, { headers: { Referer: `${base}/wp-admin/upload.php` }, multipart: { action: 'upload-attachment', _wpnonce: keys.upload, name, 'async-upload': { name, mimeType, buffer } } })).json()).data?.id,
      editor: async (name, mimeType, buffer) => (await (await admin.request.post(`${base}/wp-json/wp/v2/media`, { headers: { 'X-WP-Nonce': keys.rest, Referer: `${base}/wp-admin/post-new.php` }, multipart: { file: { name, mimeType, buffer } } })).json()).id,
    };

    if (part('rules')) {
      const s = rules.set;
      ok('Settings → Media: thumbnail 0 × 0 not cropped, medium 0 × 0, large 2560 × 2560', !s.thumbnail_size_w && !s.thumbnail_size_h && !s.thumbnail_crop && !s.medium_size_w && !s.medium_size_h && s.large_size_w === 2560 && s.large_size_h === 2560, JSON.stringify(s));
      ok('No size is made of an upload, whoever registered it', !rules.made.length, rules.made.join(' '));
      ok('WordPress does not scale a large photograph down (-scaled)', !rules.large, String(rules.large));
      ok('The browser does not make copies before the upload', !rules.browser);
    }

    if (part('upload')) {
      const kinds = { jpg: 'image/jpeg', png: 'image/png', webp: 'image/webp', avif: 'image/avif', gif: 'image/gif' };
      const before = disk(), sent = [];
      for (const [way, send] of Object.entries(ways)) for (const s of shots) {
        const name = `keka-check-${way}-${s.name}.${s.kind}`, id = await send(name, kinds[s.kind], fs.readFileSync(s.file));
        if (!id) { ok(`${way}: ${s.name} is taken`, false); continue; }
        made.push(id); sent.push({ way, s, id, stem: name.replace(/\.\w+$/, '') });
      }
      await settle();
      const now = disk(), all = fresh(before, now), records = wp('record', ...sent.map(x => x.id));
      for (const [k, { way, s, id, stem }] of sent.entries()) {
        const r = records[k], own = sum(s.file), files = all.filter(f => new RegExp(`/${stem}(?:\\.|-(?:\\d|scaled|rotated|e\\d))`).test(f)), main = path.relative(UP, fs.realpathSync(r.path));
        const entry = { way, name: s.name, seen: `${s.w}×${s.h}`, held: s.held, id, record: `${r.w}×${r.h}`, main: path.basename(main), untouched: now[main] === own, size: [fs.statSync(s.file).size, fs.statSync(r.path).size], files: files.map(f => ({ at: f, file: path.basename(f), bytes: fs.statSync(path.join(UP, f)).size, own: now[f] === own })), copies: r.copies, library: r.library };
        report.uploads.push(entry);
        const extra = files.filter(f => f !== main && !(ewww && /\.(webp|avif)$/.test(f) && files.includes(f.replace(/\.(webp|avif)$/, ''))));
        const notes = entry.files.map(f => f.file.replace(`keka-check-${way}-`, '')).join(' ');
        // The one file WordPress itself may add: the photograph the right way up, when neither camera nor optimiser has turned it.
        const right = s.held !== 1 && extra.length === 1 && r.original && extra[0].endsWith('/' + r.original) && now[extra[0]] === own && /-rotated\.jpg$/.test(main);
        const by = entry.untouched || right ? 'the upload itself is untouched' : `EWWW: ${entry.size[0]} → ${entry.size[1]} bytes, ${r.w}×${r.h}`;
        ok(`${way}, ${s.name}: ${right ? 'the file as it was, and WordPress\'s own turned one' : 'one file'}`, (!extra.length || right) && !r.copies.length, ewww ? `${notes}; ${by}` : notes);
        if (!ewww) ok('  not one byte of it is changed', right || entry.untouched);
        ok('  its record has the size it is seen at, and no answer leads to a missing or bent picture', !r.missing.length && !r.bent.length && Math.abs(r.w / r.h / (s.w / s.h) - 1) < 0.01, [...r.missing, ...r.bent, `${r.w}×${r.h}`].join('; '));
      }
      ok('Every new file belongs to one of the uploads, and the rest of the library is as it was', !other(before, now).length && all.length === report.uploads.reduce((n, u) => n + u.files.length, 0), other(before, now).join(' '));
      // Seen in a browser: the dark band is on top, whatever file the page gives out.
      const look = await (await browser.newContext()).newPage(); await look.goto(base + '/robots.txt');
      for (const u of report.uploads) for (const f of u.files) {
        const at = `${base}/wp-content/uploads/${f.at}`;
        const got = await look.evaluate(async src => { const i = new Image(); i.src = src; await i.decode(); const c = document.createElement('canvas'); c.width = 64; c.height = 64; const x = c.getContext('2d'); x.drawImage(i, 0, 0, 64, 64); const v = (a, b) => { const d = x.getImageData(a, b, 1, 1).data; return d[0] + d[1] + d[2]; }; return { w: i.naturalWidth, h: i.naturalHeight, up: v(40, 2) < 200 && v(40, 30) > 300 }; }, at).catch(e => ({ up: false, e: e.message }));
        f.up = got.up; f.seen = `${got.w}×${got.h}`;
      }
      const lying = report.uploads.flatMap(u => u.files.filter(f => !f.up).map(f => f.file));
      ok('In a browser every file is the right way up', !lying.length, lying.join(' '));
    }

    if (part('editor')) {
      // The block editor itself, as the owner works: a picture block, a file chosen from the computer.
      const was = disk(), asked = [];
      p.on('request', r => { if (r.method() === 'POST' && /\/media/.test(r.url())) asked.push(new URL(r.url()).pathname + new URL(r.url()).search); });
      await p.goto(`${base}/wp-admin/post-new.php`, { waitUntil: 'load' });
      await p.waitForFunction(() => window.wp?.data?.select('core/editor')?.getCurrentPostId?.());
      await p.evaluate(() => { wp.data.dispatch('core/preferences').set('core/edit-post', 'welcomeGuide', false); wp.data.dispatch('core/block-editor').insertBlocks(wp.blocks.createBlock('core/image')); });
      const own = path.join(path.dirname(shots[0].file), 'keka-check-block.jpg'); fs.copyFileSync(shots[0].file, own);
      const frame = await p.waitForSelector('iframe[name="editor-canvas"]', { timeout: 20000 }).then(h => h.contentFrame(), () => p.mainFrame());
      const button = frame.getByRole('button', { name: 'Upload', exact: true }).first(); await button.waitFor();
      const [choose] = await Promise.all([p.waitForEvent('filechooser'), button.click()]); await choose.setFiles(own);
      const id = await p.waitForFunction(() => { const b = wp.data.select('core/block-editor').getBlocks().find(x => x.name === 'core/image'); return b?.attributes?.id && !String(b.attributes.url).startsWith('blob:') ? b.attributes.id : 0; }, null, { timeout: 90000 }).then(h => h.jsonValue());
      made.push(id); await sleep(2500); await settle();
      const now = disk(), files = fresh(was, now), [r] = wp('record', id);
      report.editor = { files, asked, record: r };
      ok('The block editor: one file, sent once, as it was chosen', files.filter(f => !(ewww && f.endsWith('.webp'))).length === 1 && !asked.some(a => /sideload|finalize/.test(a)) && (ewww || now[files[0]] === sum(own)), `${files.map(f => path.basename(f)).join(' ')}; ${asked.join(' ')}`);
      await p.evaluate(() => { wp.data.dispatch('core/editor').resetEditorBlocks([]); });
    }

    if (part('pages')) {
      const ids = made.length ? made.slice(0, 6) : (() => { throw new Error('pages need the part upload'); })();
      const was = disk(), at = wp('place', ...ids); posts.push(...at.ids); report.pages = [];
      for (const [who, set] of Object.entries({ phone: { ...devices['Pixel 7'] }, computer: { viewport: { width: 1440, height: 900 } } })) {
        for (const [name, url] of Object.entries(at).filter(([k]) => k !== 'ids')) {
          const signed = name === 'piece'; // The shop is closed: only the owner sees a piece.
          const c = signed ? await browser.newContext({ ...set, storageState: await admin.storageState() }) : await browser.newContext(set);
          await c.addInitScript(() => { try { sessionStorage.setItem('keka-curtain', '1'); } catch { /* private */ } });
          const q = await c.newPage(), failed = []; let bytes = 0, n = 0;
          q.on('response', async r => { if (/\/uploads\/.*\.(jpe?g|png|webp|avif|gif)/i.test(r.url())) { if (r.status() >= 400) failed.push(r.url()); n++; bytes += Number(r.headers()['content-length'] || 0); } });
          await q.goto(url, { waitUntil: 'load' });
          await q.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += innerHeight * 0.7) { scrollTo(0, y); await new Promise(r => setTimeout(r, 120)); } });
          await q.waitForLoadState('networkidle').catch(() => {});
          const pics = await q.evaluate(() => [...document.images].filter(i => /uploads/.test(i.currentSrc || i.src) && i.getBoundingClientRect().width > 1).map(i => { const r = i.getBoundingClientRect(), f = getComputedStyle(i).objectFit, aside = r.left >= innerWidth || r.right <= 0; return { src: (i.currentSrc || i.src).split('/').pop(), done: (i.complete && i.naturalWidth > 0) || aside, bent: i.complete && i.naturalHeight && i.offsetHeight && f !== 'contain' ? Math.abs(i.offsetWidth / i.offsetHeight / (i.naturalWidth / i.naturalHeight) - 1) > 0.03 : false, fit: f }; }));
          const wrong = pics.filter(x => !x.done || x.bent || x.fit === 'cover');
          ok(`${who}, ${name}: ${pics.length} photographs, all there, whole, in their own proportions`, pics.length > 0 && !failed.length && !wrong.length, [...failed, ...wrong.slice(0, 3).map(x => JSON.stringify(x))].join(' '));
          report.pages.push({ who, name, photographs: pics.length, requests: n, kb: Math.round(bytes / 1024) });
          if (name === 'story') {
            await q.locator('figure[data-full]').nth(1).scrollIntoViewIfNeeded(); await q.locator('figure[data-full]').nth(1).click();
            const open = await q.waitForFunction(() => { const d = document.querySelector('dialog.lightbox[open]'); const i = d && [...d.querySelectorAll('img')].find(x => x.complete && x.naturalWidth > 0 && x.getBoundingClientRect().width > 50); return i ? { w: i.naturalWidth, h: i.naturalHeight, src: i.currentSrc.split('/').pop() } : false; }, null, { timeout: 20000 }).then(h => h.jsonValue()).catch(() => null);
            ok(`  ${who}: the viewer opens the photograph whole`, !!open, JSON.stringify(open));
          }
          if (who === 'computer' && name !== 'home' && name !== 'news') {
            const head = await q.evaluate(() => ({ og: [...document.querySelectorAll('meta[property="og:image"]')].map(m => m.content), ow: document.querySelector('meta[property="og:image:width"]')?.content, ld: [...document.querySelectorAll('script[type="application/ld+json"]')].map(s => s.textContent).join(' ').match(/https?:[^"]+?\.(?:jpe?g|png|webp)/g) || [] }));
            const there = async u => (await c.request.get(u.replace(/\\\//g, '/'))).status() === 200;
            const all = [...head.og, ...new Set(head.ld)]; const gone = []; for (const u of all) if (!await there(u)) gone.push(u);
            if (rules.yoast) ok(`  ${name}: a picture for social networks and in the structured data, and it exists`, head.og.length > 0 && !gone.length, `${head.og.map(u => u.split('/').pop()).join(' ')} ${head.ow || ''}; data ${[...new Set(head.ld)].length}; ${gone.join(' ')}`);
          }
          await c.close();
        }
      }
      await settle();
      // Every address of a photograph, wherever it is told: pages, the REST API, the shop's own, feeds, sitemaps.
      const told = {}, [story, , , piece] = at.ids;
      for (const u of [at.story, at.collection, at.piece, at.news, at.home, `${base}/wp-json/wp/v2/posts/${story}?_embed`, `${base}/wp-json/wp/v2/media/${ids[0]}`, `${base}/wp-json/wp/v2/media?per_page=20`, `${base}/wp-json/wc/store/v1/products/${piece}`, `${base}/feed/`, `${base}/post-sitemap.xml`, `${base}/keka_collection-sitemap.xml`]) {
        const t = (await (await admin.request.get(u)).text()).replace(/\\\//g, '/').replace(/&quot;|&#0?34;/g, '"');
        for (const m of t.matchAll(/https?:\/\/[^"'\s<>,)\\]+\/uploads\/[^"'\s<>,)\\]+\.(?:jpe?g|png|webp|gif)/g)) (told[m[0]] ||= new Set()).add(new URL(u).pathname);
      }
      const dead = []; for (const u of Object.keys(told)) if ((await admin.request.head(u)).status() !== 200) dead.push(`${u.split('/').pop()} in ${[...told[u]].join(' ')}`);
      ok('No address of a photograph leads nowhere: pages, REST API, Store API, feed, sitemaps', !dead.length && Object.keys(told).length > 20, `${Object.keys(told).length} addresses${dead.length ? `; dead: ${dead.slice(0, 6).join('; ')}` : ''}`);
      const where = new Set(Object.entries(told).filter(([u]) => /keka-check/.test(u)).flatMap(([, w]) => [...w]));
      ok('  and the new ones are told everywhere they should be', ['/wp-json/wc/store/v1/products/', '/wp-json/wp/v2/posts/', '/wp-json/wp/v2/media/', ...(rules.yoast ? ['/post-sitemap.xml', '/keka_collection-sitemap.xml'] : [])].every(x => [...where].some(w => w.startsWith(x))), [...where].join(' '));
      const now = disk();
      ok('Pages, galleries, the card of a piece and the viewer made no file and changed none', !fresh(was, now).length && !other(was, now).length, [...fresh(was, now), ...other(was, now)].join(' '));
    }

    if (part('admin') && made.length) {
      // The owner's screens: the optimiser's WebP in the small frame if it is there, and the photograph itself for everything else.
      const was = disk(), before = wp('record', ...made);
      await p.goto(`${base}/wp-admin/upload.php?mode=grid`, { waitUntil: 'load' });
      await p.waitForFunction(() => [...document.querySelectorAll('.attachments .thumbnail img')].filter(i => i.complete && i.naturalWidth).length > 5);
      const grid = await p.evaluate(ids => ids.map(id => { const i = document.querySelector(`.attachment[data-id="${id}"] .thumbnail img`), a = window.wp.media.attachment(id).attributes; return { src: (i?.getAttribute('src') || '').split('/').pop(), lazy: i?.loading, url: a.url.split('/').pop(), full: (a.sizes?.full?.url || '').split('/').pop() }; }), made.slice(0, 6));
      ok(`The media library shows them, loaded as they are scrolled to${ewww ? ', by the WebP of EWWW' : ''}`, grid.every(g => g.src && g.lazy === 'lazy' && (!ewww || /\.webp$/.test(g.src))), grid.map(g => g.src).join(' '));
      ok('  and gives the photograph itself to be inserted', grid.every(g => g.url === g.full && (/\.webp$/.test(g.url) ? !/\.\w+\.webp$/.test(g.url) : true)), grid.map(g => g.url).join(' '));
      for (const u of ['upload.php?mode=list', `upload.php?item=${made[0]}`, `post.php?post=${made[0]}&action=edit`, 'edit.php', 'edit.php?post_type=keka_look', 'edit.php?post_type=product']) await p.goto(`${base}/wp-admin/${u}`, { waitUntil: 'load' });
      await settle();
      const now = disk(), after = wp('record', ...made);
      ok('  and these screens made no file, changed none and no record', !fresh(was, now).length && !other(was, now).length && JSON.stringify(before) === JSON.stringify(after), [...fresh(was, now), ...other(was, now)].join(' '));
    }

    if (part('icon')) {
      const id = made[0] || await ways.library('keka-check-icon.jpg', 'image/jpeg', fs.readFileSync(shots.find(s => s.name === 'square').file)); if (!made.includes(id)) made.push(id);
      await settle();
      const was = disk(), icon = wp('icon', id); made.push(icon.id); await settle();
      const now = disk(), extra = fresh(was, now).filter(f => !(ewww && f.endsWith('.webp'))).map(f => path.basename(f)).sort();
      ok('The site icon, which is not a photograph, has its squares and no others', [32, 180, 192, 270].every(n => extra.some(f => f.includes(`-${n}x${n}.`))) && extra.every(f => /^cropped-keka-check[\w-]*?(-(\d+)x\2)?\.jpg$/.test(f)) && !other(was, now).length, extra.join(' '));
      ok('  and the site names them', [32, 180, 192, 270].every((n, k) => icon.urls[k].includes(`-${n}x${n}.`)), icon.urls.join(' '));
      const papers = wp('papers'); made.push(...papers.map(x => x.id).filter(Boolean));
      ok('A document and a film are taken as they are', papers.every(x => x.same), JSON.stringify(papers));
    }

    if (part('work') && made.length) {
      const was = disk(), before = wp('record', ...made);
      wp('work', ...made); await settle();
      const now = disk(), after = wp('record', ...made);
      ok('Saving, background jobs, "regenerate" of WooCommerce and WordPress made no file and changed none', !fresh(was, now).length && !other(was, now).length, [...fresh(was, now), ...other(was, now)].join(' '));
      ok('  and the records are the same', JSON.stringify(before.map(r => [r.url, r.w, r.h, r.copies])) === JSON.stringify(after.map(r => [r.url, r.w, r.h, r.copies])));
    }

    if (part('old')) {
      const id = wp('old'); made.push(id);
      const was = disk(), [a] = wp('record', id);
      ok('A photograph from before: its copies are there and are used', a.copies.length >= 4 && !a.missing.length && !a.bent.length && /-1024x/.test(a.answers.large) && /-300x/.test(a.answers.medium), JSON.stringify(a.answers));
      wp('work', id);
      const now = disk(), [b] = wp('record', id);
      ok('  after "regenerate" and the background jobs: no copy lost, none added, none changed', !fresh(was, now).filter(f => !(ewww && f.endsWith('.webp'))).length && !other(was, now).length && JSON.stringify(a.copies) === JSON.stringify(b.copies), [...fresh(was, now), ...other(was, now), b.copies.join(' ')].join(' '));
      // The owner turns it over in the library's own editor, then takes that back.
      await p.goto(`${base}/wp-admin/post.php?post=${id}&action=edit`, { waitUntil: 'domcontentloaded' });
      const nonce = (await p.content()).match(new RegExp(`imageEdit\\.open\\( ?${id}, (?:&quot;|")([0-9a-f]+)`))?.[1];
      const act = f => admin.request.post(`${base}/wp-admin/admin-ajax.php`, { form: { action: 'image-editor', _ajax_nonce: nonce, postid: String(id), ...f } }).then(r => r.text());
      const said = await act({ do: 'save', target: 'all', context: 'edit-attachment', history: JSON.stringify([{ f: 1 }]) });
      const then = disk(), [c] = wp('record', id), extra = fresh(was, then).filter(f => !(ewww && f.endsWith('.webp')));
      ok('  turned over in the library: one new file, the owner\'s, and none of the former copies shown for it', extra.length === 1 && !c.copies.length && !c.missing.length && !other(was, then).length, `${extra.map(f => path.basename(f)).join(' ')}; ${c.copies.join(' ')}; ${said.slice(0, 90)}`);
      await act({ do: 'restore', target: 'all', context: 'edit-attachment' });
      const [d] = wp('record', id);
      ok('  taken back: the photograph and its former copies', d.url === a.url && JSON.stringify([...d.copies].sort()) === JSON.stringify([...a.copies].sort()) && !other(was, disk()).length, d.copies.join(' '));
      fresh(was, disk()).forEach(f => { if (/keka-check-old-e\d+/.test(f)) fs.unlinkSync(path.join(UP, f)); });
    }
  } catch (e) { ok('The checks ran to the end', false, e.stack.split('\n').slice(0, 3).join(' ')); }
  await browser.close();
  const all = [...posts, ...made].filter(Boolean); if (all.length && !process.env.KEEP) wp('away', ...all);
  if (!process.env.KEEP) { const end = disk(); ok('The library is as it was before the checks', !other(start, end).length && !fresh(start, end).length, [...other(start, end), ...fresh(start, end)].slice(0, 5).join(' ')); }
  if (process.argv[2]) fs.writeFileSync(process.argv[2], JSON.stringify(report, null, 1));
  console.log(bad ? `${bad} failed` : 'All passed'); process.exit(bad ? 1 : 0);
})();

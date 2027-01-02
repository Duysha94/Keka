// An update as the owner does it: the archives are uploaded in the admin over the version that is there, everything kept on the
// site is compared before and after, then back to the earlier version, then forward again.
//   node dev/update.js OLD_DIR NEW_DIR        folders with keka-<version>.zip and keka-core-<version>.zip
//   WP_URL=… WP_DIR=… WP_USER=admin           a stand with the earlier version in real folders (dev/update.sh makes one)
//
// What a new version may change is written below, by name; anything else that changes is a failure.
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path'), crypto = require('crypto'), signin = require('./signin.js');
const ROOT = path.resolve(__dirname, '..'), base = process.env.WP_URL || 'http://localhost:8080', user = process.env.WP_USER || 'admin';
const zips = dir => { const f = n => { const z = fs.readdirSync(dir).filter(x => n.test(x)).sort(); return path.resolve(dir, z[z.length - 1]); }; return { plugin: f(/^keka-core-[\d.]+\.zip$/), theme: f(/^keka-[\d.]+\.zip$/) }; };
const old = zips(process.argv[2]), fresh = zips(process.argv[3]), version = z => path.basename(z).match(/-([\d.]+)\.zip$/)[1];
const run = (...a) => execFileSync(path.join(ROOT, 'dev/wp'), a, { encoding: 'utf8', maxBuffer: 1 << 28, stdio: ['ignore', 'pipe', 'ignore'] }).trim();
const picture = () => JSON.parse(run('eval-file', path.join(ROOT, 'dev/update.php'), 'picture').split('\n').pop());
const media = (...a) => JSON.parse(run('eval-file', path.join(ROOT, 'dev/media.php'), ...a.map(String)).split('\n').pop());
/** Photographs added under each version: their records, and every file of theirs by its checksum. Versions before 1.3.0 gave copies
 * the former theme had cropped; gone back to, they do so again, and only what they did not do before counts. */
const shots = {}, shot = word => { shots[word] = { id: media('one', word) }; look(word); };
const look = word => { const [r] = media('record', shots[word].id), at = path.dirname(fs.realpathSync(r.path)); const files = Object.fromEntries(fs.readdirSync(at).filter(f => f.startsWith(`keka-check-${word}`) && !/\.webp$/.test(f)).sort().map(f => [f, crypto.createHash('sha256').update(fs.readFileSync(path.join(at, f))).digest('hex')])); const was = shots[word].seen; shots[word].seen ||= JSON.stringify([r.url, r.w, r.h, [...r.copies].sort(), files]); shots[word].copies = r.copies.length; const why = [...r.missing, ...r.bent].join(' '); shots[word].why ??= why; return { whole: !why || why === shots[word].why, same: !was || was === JSON.stringify([r.url, r.w, r.h, [...r.copies].sort(), files]), why }; };
const looked = when => { const all = Object.keys(shots).map(w => [w, look(w)]); ok(`Photographs added so far are whole, with the same address and the same files, ${when}`, all.every(([, l]) => l.whole && l.same), all.map(([w, l]) => `${w}: ${shots[w].copies} copies${l.same ? '' : ', CHANGED'} ${l.why}`).join('; ')); };
const edit = word => JSON.parse(run('eval-file', path.join(ROOT, 'dev/update.php'), 'edit', word).split('\n').pop());
let bad = 0;
const ok = (name, good, note = '') => { bad += good ? 0 : 1; console.log(`${good ? 'PASS' : 'FAIL'}  ${name}${note !== '' ? `  (${note})` : ''}`); };

// KEKA's own notes of what it has done, and what other plugins write down by themselves when any plugin is updated.
const MAY = [
  /^option:(keka_core_version|keka_fixes|keka_subscribers|keka_subscribers_table|keka_cache_[a-z_]+|keka_photo_sizes[a-z_]*|keka_media_before)$/, /^table:.*keka_subscribers$/,
  /^option:(theme_switched|woocommerce_(queue|maybe|admin|onboarding|task|marketplace|tracker|feature|remote|store_id|newly|inbox|version|db|block|sales|downloads|refund|email_imp|attribute_lookup|custom_orders|blockpatterns)[a-z_]*|wc_[a-z_]+|action_scheduler[a-z_-]*|wpseo[a-z_]*|yoast[a-z_]*|w3tc[a-z_]*|ewww[a-z_]*|dbclnr[a-z_]*|redis[a-z_]*|database_cleaner[a-z_]*|pgc_sgb[a-z_]*|widget_[a-z_]+|sidebars_widgets|nonce_[a-z]+|_site_[a-z_]+|site_icon|cookie_notice[a-z_]*|mailpoet[a-z_]*|elementor[a-z_]*|_elementor[a-z_]*)$/,
  /^(usermeta):\d+:(community-events-location|dismissed_wp_pointers|wp_(user-settings|user-settings-time|dashboard_quick_press_last_post_id|persisted_preferences)|woocommerce_[a-z_]+|_yoast.*|wp_yoast_notifications|last_update|wc_last_active)$/,
  /^postmeta:\d+:(_wp_(old_slug|old_date|trash.*)|_encloseme|_pingme)$/, /^option:(jetpack_options|recovery_keys|finished_updating_comment_type|as_has_wp_comment_logs)$/, /^post:\d+:attachment:/, /^postmeta:\d+:_wp_(attached_file|attachment_(metadata|context))$/, // the uploaded archive, for a moment
  /^file:.*keka-check-\w+(-\d+x\d+)?\.jpg\.webp$/, // EWWW goes on with the test photographs in the background
];
// What the one-time fixes of plugin 1.3.0 to 1.4.1 do to a site that comes from 1.2.0, each told to the owner in a notice: the
// light film, WordPress's standard sizes, "Bag" and its empty line, tags of collections, the contact form, a draft size guide.
const FIXED = [/^option:(thumbnail|medium|medium_large|large)_(size_w|size_h|crop)$/, /^option:(keka_settings|keka_old_media|woocommerce_thumbnail_[a-z_]+|woocommerce_single_image_width)$/, /^post:\d+:page:\w+: new$/, /^postmeta:\d+:_keka_page: new$/, /^post:\d+:page:(post_title|post_content)$/, /^post:\d+:revision:\w+: new$/, /^postmeta:\d+:keka_tag/, /^file:.*: new$/];
// Plugin 1.6.0: Settings → Media once more, nothing is made beside an upload.
const SIZES = [/^option:(thumbnail|medium|medium_large|large)_(size_w|size_h|crop)$/, /^option:keka_old_media$/];
const changes = (a, b, may) => { const out = []; for (const k of new Set([...Object.keys(a), ...Object.keys(b)])) if (a[k] !== b[k] && !may.some(r => r.test(k) || (a[k] === undefined && r.test(`${k}: new`)))) out.push(`${k}: ${a[k] === undefined ? '(none)' : String(a[k]).slice(0, 60)} -> ${b[k] === undefined ? '(gone)' : String(b[k]).slice(0, 60)}`); return out; };
const same = (name, a, b, may) => { const c = changes(a, b, may); ok(name, c.length === 0, c.length ? `${c.length}:\n      ${c.slice(0, 14).join('\n      ')}` : `${Object.keys(a).length} things compared`); };

const ask = url => new Promise((done, fail) => { const q = require('http').get(url, { agent: false }, r => { let t = ''; r.setEncoding('utf8'); r.on('data', c => { t += c; }); r.on('end', () => done({ code: r.statusCode, to: r.headers.location || '', t })); }); q.on('error', fail); });
// The little server of PHP drops a connection once in a while, which is no answer of the site: asked again, and it is said so.
const get = async (url, left = 2) => { try { return await ask(url); } catch (e) { if (!left || !/ECONNRESET|socket hang up/.test(e.message)) throw e; console.log(`      ${e.message}, asked again: ${url}`); await new Promise(t => setTimeout(t, 500)); return get(url, left - 1); } };
const many = async (list, f) => { const left = [...list], out = {}; await Promise.all([0, 1, 2, 3].map(async () => { while (left.length) { const u = left.shift(); out[u] = await f(u); } })); return out; };
/** What a search engine knows of every address: the answer, the title, the description, the canonical address, the sharing card. */
const search = async () => {
  const urls = new Set(['/', '/nope-at-all/']), index = (await get(`${base}/sitemap_index.xml`)).code === 200 ? '/sitemap_index.xml' : '/wp-sitemap.xml';
  const maps = [...(await get(base + index)).t.matchAll(/<loc>([^<]+\.xml)<\/loc>/g)].map(m => new URL(m[1]).pathname);
  for (const m of maps) for (const l of (await get(base + m)).t.matchAll(/<url>\s*<loc>([^<]+)<\/loc>/g)) urls.add(new URL(l[1]).pathname);
  let moved = {}; try { moved = JSON.parse(run('option', 'get', 'keka_redirects', '--format=json')); } catch { /* a site made from nothing has none */ }
  for (const o of Object.keys(moved)) urls.add(`/${o}/`);
  return many(urls, async u => {
    const r = await get(base + u), one = re => (r.t.match(re) || ['', ''])[1];
    return [r.code, r.to.replace(base, ''), one(/<title>([^<]*)/), ...['description', 'robots'].map(n => one(new RegExp(`<meta name=['"]${n}['"] content=['"]([^'"]*)`))), one(/<link rel="canonical" href="([^"]*)/), ...['title', 'description', 'url', 'image', 'type'].map(n => one(new RegExp(`<meta property="og:${n}" content="([^"]*)`)))].join(' | ');
  });
};
const compare = (name, a, b) => { const d = Object.keys({ ...a, ...b }).filter(u => a[u] !== b[u]); ok(name, d.length === 0, d.length ? `${d.length}:\n      ${d.slice(0, 6).map(u => `${u}\n        was ${a[u]}\n        now ${b[u]}`).join('\n      ')}` : `${Object.keys(a).length} addresses`); };

(async () => {
  const browser = await chromium.launch(), p = await (await browser.newContext({ viewport: { width: 1280, height: 900 } })).newPage(); p.setDefaultTimeout(90000);
  const stands = async what => { const r = await many(['/', '/news/', '/collections/', '/shop/', '/about/', '/?s=keka'], u => get(base + u)); const b = Object.entries(r).filter(([, x]) => x.code !== 200 || /critical error/i.test(x.t)).map(([u, x]) => `${u} ${x.code}`); ok(`  ${what}: every page opens`, b.length === 0, b.join(', ')); };
  const upload = async (kind, file) => {
    await p.goto(`${base}/wp-admin/${kind}-install.php?tab=upload${kind === 'theme' ? '&upload' : ''}`, { waitUntil: 'load' });
    if (!await p.locator(`#${kind}zip`).isVisible()) await p.click('.upload-view-toggle');
    await p.setInputFiles(`#${kind}zip`, file); await p.click(`#install-${kind}-submit`); await p.waitForLoadState('load');
    await p.click('a.update-from-upload-overwrite'); await p.waitForLoadState('load');
    const t = await p.locator('.wrap').innerText(); if (!/updated successfully|downgraded successfully|installed successfully|downgrad/i.test(t)) throw new Error(`${path.basename(file)}: ${t.slice(0, 400)}`);
  };
  const install = async z => {
    // The plugin first, as docs/INSTALL.md says; for a moment the two belong to different versions, and the site has to stand.
    await upload('plugin', z.plugin); await stands(`Core ${version(z.plugin)} beside the other theme`); await upload('theme', z.theme);
    await p.goto(`${base}/wp-admin/index.php`, { waitUntil: 'load' }); await p.goto(`${base}/wp-admin/index.php`, { waitUntil: 'load' });
    ok(`  installed: ${version(z.theme)} / ${version(z.plugin)}`, run('theme', 'get', 'keka', '--field=version') === version(z.theme) && run('plugin', 'get', 'keka-core', '--field=version') === version(z.plugin));
    try { run('cache', 'flush'); } catch { /* no cache */ }
  };
  const sign = async who => { const r = await p.evaluate(async ([u, e]) => { const x = await fetch(u, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email: e }) }); return x.status; }, [`${base}/wp-json/keka/v1/subscribe`, `${who}@keka-update.example`]); ok(`  ${who} signs up for the newsletter`, r === 200, r); };
  const person = who => 'person:' + require('crypto').createHash('md5').update(`${who}@keka-update.example`).digest('hex');

  await signin(p, base, user); await p.goto(`${base}/wp-admin/index.php`, { waitUntil: 'load' });
  const from = [run('theme', 'get', 'keka', '--field=version'), run('plugin', 'get', 'keka-core', '--field=version')]; console.log(`from ${from.join(' / ')}`);
  ok('The earlier version is the one in its archive', from[0] === version(old.theme) && from[1] === version(old.plugin));
  const first = edit('first'); shot('first'); await sign('first'); const was = picture(), seo = await search();

  console.log(`forward to ${version(fresh.theme)} / ${version(fresh.plugin)}`);
  await install(fresh); await stands('the new version'); const now = picture();
  const before = v => version(old.plugin).localeCompare(v, 'en', { numeric: true }) < 0;
  const gap = [...MAY, ...(before('1.4.1') ? FIXED : []), ...(before('1.6.0') ? SIZES : [])];
  if (gap.length > MAY.length) console.log(`      the one-time fixes on the way:\n      ${changes(was, now, MAY).filter(c => !/:revision:/.test(c)).join('\n      ').replaceAll(': (none) ->', ': new ->')}`);
  same('Everything the owner and the buyers left is as it was', was, now, gap); compare('Search engines see the same', seo, await search());
  ok('Nobody is lost from the newsletter', Object.keys(was).filter(k => k.startsWith('person:')).every(k => now[k]), Object.keys(now).filter(k => k.startsWith('person:')).length);

  console.log('life goes on, then back to the earlier version');
  looked('after the update'); shot('second'); ok('  and the new one has no copies', !shots.second.copies, shots.second.copies);
  const second = edit('second'); await sign('second'); const lived = picture();
  await install(old); await stands('the earlier version again'); const back = picture();
  same('Going back loses nothing: orders, edits, photographs', lived, back, MAY);
  ok('  the order made under the new version is there', JSON.parse(run('wc', 'shop_order', 'get', String(second.order), `--user=${user}`, '--format=json')).total === String(second.total), second.total);
  await sign('third'); shot('third'); looked('after going back');

  console.log('forward again');
  await install(fresh); await stands('the new version again'); const last = picture();
  same('And forward again', back, last, [...MAY, /^person:/, /^file:.*keka-check-third/]); looked('and forward again');
  ok('Everybody is on one list: before the update, under it, and after going back', ['first', 'second', 'third'].every(w => last[person(w)]) && Object.keys(back).filter(k => k.startsWith('person:')).every(k => last[k]), Object.keys(last).filter(k => k.startsWith('person:')).length);
  ok('The first order too', Number(JSON.parse(run('wc', 'shop_order', 'get', String(first.order), `--user=${user}`, '--format=json')).total) === Number(first.total), first.total);
  await p.goto(`${base}/wp-admin/admin.php?page=keka-settings`, { waitUntil: 'load' }); ok('KEKA → Settings opens, with the owner\'s address in it', await p.inputValue('#keka-instagram') === 'https://www.instagram.com/keka-second/');
  await browser.close(); console.log(bad ? `${bad} failed` : 'all passed'); process.exit(bad ? 1 : 0);
})().catch(e => { console.error(e.message.slice(0, 900)); process.exit(1); });

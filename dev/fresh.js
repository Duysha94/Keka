// The archives on a site that has never seen KEKA, as the owner installs them: uploaded in the admin, the plugin switched on, every
// step of KEKA → Setup run with its button (dev/fresh.sh makes the site).
//   WP_URL=… WP_DIR=… node dev/fresh.js DIST      a folder with keka-<version>.zip and keka-core-<version>.zip
const { chromium } = require('playwright');
const { execFileSync } = require('child_process');
const fs = require('fs'), path = require('path'), crypto = require('crypto');
const base = process.env.WP_URL || 'http://localhost:8080', dir = process.argv[2], site = path.join(process.env.WP_DIR, 'site/wp-content');
const last = n => path.resolve(dir, fs.readdirSync(dir).filter(f => n.test(f)).sort().pop()), zip = { plugin: last(/^keka-core-[\d.]+\.zip$/), theme: last(/^keka-[\d.]+\.zip$/) };
let bad = 0;
const ok = (name, good, note = '') => { bad += good ? 0 : 1; console.log(`${good ? 'PASS' : 'FAIL'}  ${name}${note !== '' ? `  (${note})` : ''}`); };
/** Every file of an archive by its checksum, against the folder WordPress made of it. */
const same = (archive, folder) => {
  const list = execFileSync('unzip', ['-Z1', archive], { encoding: 'utf8' }).split('\n').filter(f => f && !f.endsWith('/')), sum = b => crypto.createHash('sha256').update(b).digest('hex');
  const wrong = list.filter(f => { const at = path.join(folder, f); return !fs.existsSync(at) || sum(fs.readFileSync(at)) !== sum(execFileSync('unzip', ['-p', archive, f], { maxBuffer: 1 << 28 })); });
  const more = fs.readdirSync(path.join(folder, list[0].split('/')[0]), { recursive: true, withFileTypes: true }).filter(f => f.isFile()).length - list.length;
  return [!wrong.length && !more, `${list.length} files${wrong.length ? `, different: ${wrong.slice(0, 5).join(' ')}` : ''}${more ? `, ${more} more` : ''}`];
};
(async () => {
  const browser = await chromium.launch(), page = await (await browser.newContext({ viewport: { width: 1280, height: 900 } })).newPage(), errors = [];
  page.setDefaultTimeout(90000); page.on('pageerror', e => errors.push(e.message));
  await require('./signin.js')(page, base, 'admin');
  const upload = async (screen, field, button, file) => { await page.goto(`${base}/wp-admin/${screen}`); if (screen.startsWith('theme')) await page.click('.upload-view-toggle'); await page.setInputFiles(field, file); await Promise.all([page.waitForNavigation(), page.click(button)]); return page.locator('.wrap').innerText(); };
  ok('The plugin is installed from its archive', /installed successfully/i.test(await upload('plugin-install.php?tab=upload', '#pluginzip', '#install-plugin-submit', zip.plugin)), path.basename(zip.plugin));
  await Promise.all([page.waitForNavigation(), page.click('a.button-primary[href*="action=activate"]')]);
  ok('The theme is installed from its archive', /installed successfully/i.test(await upload('theme-install.php', '#themezip', '#install-theme-submit', zip.theme)), path.basename(zip.theme));
  ok('On the disk is what is in the archive: plugin', ...same(zip.plugin, path.join(site, 'plugins')));
  ok('On the disk is what is in the archive: theme', ...same(zip.theme, path.join(site, 'themes')));

  await page.goto(`${base}/wp-admin/admin.php?page=keka`); const t = Date.now();
  await page.getByRole('button', { name: /run all/i }).click();
  await page.waitForFunction(() => /Done\.|Stopped/.test(document.querySelector('.keka-log').textContent), null, { timeout: 400000 });
  const log = await page.locator('.keka-log').innerText();
  // The stand is shut off from the internet: photographs of the live site cannot be fetched, and the setup says so and goes on.
  const wrong = log.split('\n').filter(l => /Stopped|could not|failed|error/i.test(l) && !/User has blocked requests/.test(l));
  ok('KEKA → Setup: every step is done', /Done\./.test(log) && !wrong.length, `${Math.round((Date.now() - t) / 1000)} s${wrong.length ? `: ${wrong.slice(0, 5).join(' | ')}` : ''}`);

  const guest = await (await browser.newContext({ viewport: { width: 1280, height: 900 } })).newPage(); guest.on('pageerror', e => errors.push(e.message));
  for (const u of ['/', '/collections/', '/about/', '/news/', '/contact/', '/shop/']) {
    const r = await guest.goto(base + u, { waitUntil: 'load' });
    const broken = await guest.evaluate(() => [...document.images].filter(i => i.complete && !i.naturalWidth && i.currentSrc).map(i => i.currentSrc));
    ok(`${u} opens in the theme`, r.status() === 200 && !broken.length && await guest.locator('link[href*="/themes/keka/"]').count() > 0, `${r.status()}, ${(await guest.title()).slice(0, 60)}${broken.length ? `, broken: ${broken.join(' ')}` : ''}`);
  }
  // The icon of the site is not a photograph: WordPress makes small squares of it.
  const copies = fs.readdirSync(path.join(site, 'uploads'), { recursive: true }).map(String).filter(f => /-(\d+)x(\d+)\.(jpe?g|png|webp|avif)$|-scaled\./.test(f) && !/-(\d+)x\1\.\w+$/.test(f) && !f.startsWith('woocommerce-placeholder'));
  ok('No copies of photographs beside them', !copies.length, copies.slice(0, 6).join(' '));
  ok('No errors of the script', !errors.length, errors.slice(0, 3).join(' | '));
  console.log(bad ? `${bad} failed` : 'all passed'); await browser.close(); process.exit(bad ? 1 : 0);
})();

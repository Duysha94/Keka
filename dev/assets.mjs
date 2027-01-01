// What the theme and the plugin send to a browser, made from its sources in src: js (TypeScript), css and design (the values).
//   npm run build   write the scripts and styles, compressed, and every copy of the design's values
//   npm run check   fail when one of them is not what its source gives, or when one is left without a source
//   npm run dev     write readable scripts with source maps and readable styles to assets/js/dev and assets/css/dev (not in
//                   git, not in the archive); a site with SCRIPT_DEBUG uses them when they are there
import { build } from 'esbuild';
import { mkdir, readFile, readdir, writeFile } from 'node:fs/promises';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';
import { design } from './design.mjs';

const root = dirname(dirname(fileURLToPath(import.meta.url))), src = resolve(root, 'src'), out = resolve(root, 'themes/keka/assets'), core = resolve(root, 'plugins/keka-core');
const check = process.argv.includes('--check'), dev = process.argv.includes('--dev');
// The browsers that read import maps and everything else the theme needs.
const target = ['chrome111', 'safari16.4', 'firefox113'];
const look = await design(root), made = new Map(), wrong = [];

/** A file is written, or compared with what stands there. */
async function give(file, text) {
  made.set(file, text);
  if (check) { if (await readFile(file, 'utf8').catch(() => '') !== text) wrong.push(`${file.slice(root.length + 1)}: run "npm run build"`); return; }
  await mkdir(dirname(file), { recursive: true }); await writeFile(file, text);
}

// The copies of the design's values. First of all: the scripts below are made with them.
await give(resolve(src, 'js/core/tokens.ts'), look.ts);
await give(resolve(root, 'themes/keka/inc/tokens.php'), look.php);
await give(resolve(core, 'src/Design.php'), look.core);
await give(resolve(root, 'themes/keka/theme.json'), look.theme(await readFile(resolve(root, 'themes/keka/theme.json'), 'utf8')));

/** Each of these is a file of its own; WordPress gives a page the ones its blocks ask for (inc/scripts.php). */
const MODULES = ['core', 'site', 'walk', 'flight', 'rows', 'about', 'lookbook', 'shop', 'lightbox'];

/** A module that another one imports stays outside it: the browser finds it by its name in WordPress's import map. */
const apart = {
  name: 'apart',
  setup(b) {
    b.onResolve({ filter: /^\./ }, a => {
      const name = MODULES.find(m => resolve(a.resolveDir, a.path) === resolve(src, 'js', m));
      return name && a.kind !== 'entry-point' ? { path: '@keka/' + name, external: true } : undefined;
    });
  },
};
/** The styles take the values and the widths of the screen. */
const styled = inline => ({
  name: 'styled',
  setup(b) {
    b.onResolve({ filter: /^design-tokens$/ }, () => ({ path: 'design-tokens', namespace: 'design' }));
    b.onResolve({ filter: /^\.\.\/fonts\// }, a => ({ path: a.path, external: true }));
    b.onLoad({ filter: /.*/, namespace: 'design' }, () => ({ contents: look.css, loader: 'css' }));
    b.onLoad({ filter: /\.css$/ }, async a => {
      const file = a.path.slice(root.length + 1), text = look.widths(await readFile(a.path, 'utf8'), file);
      return { contents: look.inline(text, inline), loader: 'css' };
    });
  },
});

const common = { bundle: true, target, minify: !dev, legalComments: 'none', charset: 'utf8', write: false, logLevel: 'warning' };
const [scripts, styles, admin] = await Promise.all([
  build({ ...common, entryPoints: MODULES.map(m => resolve(src, 'js', m + '.ts')), outdir: resolve(out, dev ? 'js/dev' : 'js'), plugins: [apart], format: 'esm', sourcemap: dev ? 'inline' : false }),
  build({ ...common, charset: 'ascii', entryPoints: { site: resolve(src, 'css/site.css'), shop: resolve(src, 'css/woocommerce.css'), editor: resolve(src, 'css/editor.css') }, outdir: resolve(out, dev ? 'css/dev' : 'css'), plugins: [styled(false)] }),
  dev ? { outputFiles: [] } : build({ ...common, entryPoints: [resolve(src, 'css/admin.css'), resolve(src, 'css/blocks.css')], outdir: resolve(core, 'assets'), plugins: [styled(true)] }),
]);
for (const f of [scripts, styles, admin].flatMap(r => r.outputFiles)) await give(f.path, f.text);

if (check) for (const dir of ['js', 'css']) for (const f of await readdir(resolve(out, dir))) if (f !== 'dev' && !made.has(resolve(out, dir, f))) wrong.push(`themes/keka/assets/${dir}/${f}: nothing makes this file`);
if (!check) for (const [file, text] of made) console.log(`${file.slice(root.length + 1)}  ${Buffer.byteLength(text)} B`);
wrong.forEach(w => console.error(w));
process.exit(wrong.length ? 1 : 0);

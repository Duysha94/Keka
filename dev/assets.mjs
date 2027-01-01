// What the theme sends to a browser, made from its sources: src/js (TypeScript) and assets/css.
//   npm run build   write assets/js/*.js and assets/css/*.min.css, compressed
//   npm run check   fail when one of them is not what its source gives, or when one is left without a source
//   npm run dev     write readable scripts with source maps to assets/js/dev (not in git, not in the archive); a site with
//                   SCRIPT_DEBUG uses them when they are there
import { build, transform } from 'esbuild';
import { mkdir, readFile, readdir, writeFile } from 'node:fs/promises';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = dirname(dirname(fileURLToPath(import.meta.url))), src = resolve(root, 'src/js'), out = resolve(root, 'themes/keka/assets');
const check = process.argv.includes('--check'), dev = process.argv.includes('--dev');
// The browsers that read import maps and everything else the theme needs.
const target = ['chrome111', 'safari16.4', 'firefox113'];

/** Each of these is a file of its own; WordPress gives a page the ones its blocks ask for (inc/scripts.php). */
const MODULES = ['core', 'site', 'walk', 'flight', 'rows', 'about', 'lookbook', 'shop', 'lightbox'];

/** A module that another one imports stays outside it: the browser finds it by its name in WordPress's import map. */
const apart = {
  name: 'apart',
  setup(b) {
    b.onResolve({ filter: /^\./ }, a => {
      const name = MODULES.find(m => resolve(a.resolveDir, a.path) === resolve(src, m));
      return name && a.kind !== 'entry-point' ? { path: '@keka/' + name, external: true } : undefined;
    });
  },
};

const made = new Map();
const scripts = await build({
  entryPoints: MODULES.map(m => resolve(src, m + '.ts')), outdir: resolve(out, dev ? 'js/dev' : 'js'), plugins: [apart],
  bundle: true, format: 'esm', target, minify: !dev, sourcemap: dev ? 'inline' : false, legalComments: 'none', charset: 'utf8', write: false, logLevel: 'warning',
});
for (const f of scripts.outputFiles) made.set(f.path, f.text);
if (!dev) for (const name of ['site', 'shop']) {
  const { code } = await transform(await readFile(resolve(out, `css/${name}.css`), 'utf8'), { loader: 'css', minify: true, target, legalComments: 'none' });
  made.set(resolve(out, `css/${name}.min.css`), code);
}

let wrong = 0;
if (check) {
  for (const [file, text] of made) if (await readFile(file, 'utf8').catch(() => '') !== text) { wrong++; console.error(`${file.slice(root.length + 1)}: run "npm run build"`); }
  for (const f of await readdir(resolve(out, 'js'))) if (f !== 'dev' && !made.has(resolve(out, 'js', f))) { wrong++; console.error(`themes/keka/assets/js/${f}: nothing makes this file`); }
} else {
  for (const [file, text] of made) { await mkdir(dirname(file), { recursive: true }); await writeFile(file, text); console.log(`${file.slice(root.length + 1)}  ${Buffer.byteLength(text)} B`); }
}
process.exit(wrong ? 1 : 0);

// The theme's compressed styles and script.
//   npm run build   write *.min.css and *.min.js next to their sources
//   npm run check   fail when a compressed file is older than its source
import { transform } from 'esbuild';
import { readFile, writeFile } from 'node:fs/promises';

const dir = new URL('../themes/keka/assets/', import.meta.url);
const files = ['css/site.css', 'css/shop.css', 'js/site.js'];
const check = process.argv.includes('--check');
let stale = 0;

for (const file of files) {
  const source = await readFile(new URL(file, dir), 'utf8');
  const loader = file.endsWith('.css') ? 'css' : 'js';
  const { code } = await transform(source, { loader, minify: true, target: ['chrome111', 'safari16.4', 'firefox113'], legalComments: 'none' });
  const out = new URL(file.replace(/\.(css|js)$/, '.min.$1'), dir);
  if (check) {
    const now = await readFile(out, 'utf8').catch(() => '');
    if (now !== code) { stale++; console.error(`${file}: run "npm run build"`); }
  } else {
    await writeFile(out, code);
    console.log(`${file} ${source.length} -> ${code.length}`);
  }
}
process.exit(stale ? 1 : 0);

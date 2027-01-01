// The design in one place: src/design/tokens.json. From it come the custom properties and the screen widths of the styles,
// the numbers the scripts use, the colours of the letters, and what the editor offers (theme.json).
// "npm run build" writes them; "npm run check" fails when somebody has changed a copy by hand.
import { readFile } from 'node:fs/promises';

const note = 'Made from src/design/tokens.json by "npm run build". Change it there.';
const rows = o => { const wide = Math.max(...Object.keys(o).map(k => k.length)) + 2; return Object.entries(o).map(([k, v]) => `\t${`'${k}'`.padEnd(wide)} => '${v}',`).join('\n'); };
const upper = s => s.replace(/-/g, '_').toUpperCase();

export async function design(root) {
  const t = JSON.parse(await readFile(`${root}/src/design/tokens.json`, 'utf8')), [a, b] = t.upright;
  const values = { ...t.colour, ...t.type, ...t.space, ...t.motion };
  const plain = v => v.replace(/var\(--([\w-]+)\)/g, (all, k) => (k in values ? plain(values[k]) : all));
  // What half the page is drawn with stays a custom property; the rest is put in place while building, so it costs nothing.
  const live = new Set(t.properties);
  const media = { upright: `(max-aspect-ratio: ${a}/${b})`, lying: `(min-aspect-ratio: ${a}/${b})` };
  for (const [k, w] of Object.entries(t.width)) { media[`below-${k}`] = `(max-width: ${w - 1}px)`; media[`from-${k}`] = `(min-width: ${w}px)`; }

  return {
    /** :root of the site. */
    css: `:root {\n${[...live].map(k => `  --${k}: ${values[k]};`).join('\n')}\n  color-scheme: light;\n}\n`,
    /** "@media (--below-desk)" with the width in it. */
    widths: (css, file) => css.replace(/@media[^{]*/g, m => m.replace(/\(--([\w-]+)\)/g, (all, k) => { if (!(k in media)) throw new Error(`${file}: no screen is called "${k}"`); return media[k]; })),
    /** A value's name becomes the value: on the site where it is no property, in the admin (it has no :root of ours) always. */
    inline: (css, all) => css.replace(/var\(--([\w-]+)\)/g, (word, k) => (k in values && (all || !live.has(k)) ? (all ? plain(values[k]) : values[k]) : word)),
    ts: `// ${note}\n/** Widths of the screen, in pixels, where the layout changes. */\n${Object.entries(t.width).map(([k, w]) => `export const ${upper(k)} = ${w};`).join('\n')}\n/** A screen this much higher than wide shows the film made for phones. */\nexport const UPRIGHT = ${b} / ${a};\n`,
    php: `<?php
/**
 * The design's values for PHP: the colours of the letters, the screens in "sizes" and in preloads.
 * ${note}
 *
 * @package KEKA
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

const KEKA_COLOURS = array(
${rows(t.colour)}
);

const KEKA_SCREENS = array(
${rows(media)}
);
`,
    /** The colours the setup gives WooCommerce's letters. */
    core: `<?php
/**
 * The colours of KEKA for the settings of other plugins.
 * ${note}
 *
 * @package Keka\\Core
 */

declare( strict_types=1 );

namespace Keka\\Core;

defined( 'ABSPATH' ) || exit;

/** The values of the house. */
final class Design {
${['ink', 'paper', 'grey', 'wash'].map(k => `\tpublic const string ${upper(k).padEnd(5)} = '${t.colour[k]}';`).join('\n')}
}
`,
    /** The palette, the type and the widths the editor offers. */
    theme(text) {
      const j = JSON.parse(text), family = t.type.font.replace(/^'(\w+)'/, '$1'), name = s => s[0].toUpperCase() + s.slice(1);
      j.settings.color.palette = t.editor.palette.map(slug => ({ slug, name: name(slug), color: t.colour[slug] }));
      j.settings.typography.fontFamilies[0].fontFamily = family;
      j.settings.typography.fontSizes = Object.entries(t.editor.sizes).map(([slug, size]) => ({ slug, name: name(slug), size }));
      j.settings.layout = { contentSize: t.space.measure, wideSize: t.editor.wide };
      j.styles.typography.fontSize = t.editor.sizes.medium;
      j.styles.color = { background: t.colour.paper, text: t.colour.ink };
      return JSON.stringify(j, null, '\t') + '\n';
    },
  };
}

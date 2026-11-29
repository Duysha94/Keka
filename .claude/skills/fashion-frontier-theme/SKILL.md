---
name: fashion-frontier-theme
description: Fashion Frontier WordPress theme and core plugin. Enforces the approved «Передний план» reference (tokens, fonts, cover formulas, no-crop rule) and the build workflow.
---

# Fashion Frontier theme: «Передний план» reference

The concept is APPROVED and frozen. Build it exactly as specified. Never redesign it, "improve" it or add visual ideas. Reply to the owner in Russian, briefly and in plain words without jargon, and show results straight away.

## Sources of truth, in this order
1. `references/spec.md` is the full reference specification (in Russian). Read the sections a task touches before any work. Its numbers win.
2. `references/prototype.html` is the v2 prototype code. Every value not written in the spec is taken from here. If the owner has given you the project package, the same prototype with its photos is at `prototype/index.html` (images in `prototype/img/`). Open it in a browser and match it at 1440, 834 and 390 px.
3. If something is in neither, ask the owner before coding.

Supporting files:
- `references/tokens.css` and `references/theme.json` are the starter tokens. Do not add values that are not in them.
- `references/content.json` holds the demo content and per-photo cover data. The field legend is in `references/content-legend.md`.
- `references/context.md` holds the project history, rejected directions and how the owner likes to work.

## Non-negotiables
- **Cover layer order.** The subject stands in front of the masthead. Layers, bottom to top:
  - bg (0)
  - photo (1)
  - wordmark (2)
  - head cut-out (3)
  - scrim (4)
  - who-made-this (6)
  - text (7)
  - sticker (8)
  - controls (9)
- **Never crop photos.** No `object-fit: cover` and no `background-size: cover`. The frame takes the photo's ratio, and a blurred extension of the same photo fills the rest. Google and social derivatives are padded the same way.
- **Colour comes only from photos.** The UI is black and white.
  - Day: bg #FFFFFF, ink #0C0C0C, mute #646462, soft #F2F2EF, lines rgba(12,12,12,.12/.24).
  - Night: #0B0B0B, #F2F1EE, #A3A29D, #171716, rgba(242,241,238,.13/.28).
  - Tones: L = ink #FFF with scrim 0,0,0; D = ink #0C0C0C with scrim 255,255,255.
- **Two fonts only**, self-hosted as woff2: Archivo variable (wdth 62–125, wght 100–900) and Instrument Serif (regular and italic). Voices:
  - Wide: Archivo 200, stretch 125 %, uppercase.
  - Serif: Instrument Serif; italic for cover lines, quotes and `.it`.
  - Text: Archivo 400–700.
  - Label: 600, 11 px, .16em, uppercase.
- **Motion.** One easing: cubic-bezier(.2,.75,.2,1). Parallax only with a fine pointer. All motion is off under prefers-reduced-motion.
- **Logo.**
  - Header, menu and footer: lockup without a box, in currentColor.
  - Cover masthead and frame covers: wordmark only.
  - Icons: monogram in a black square.
- **Scope and format.**
  - News only: no tickets or events.
  - en-GB UI. Dates as "31 October 2026" or "31 Oct".
- **Banned:** split screen, jQuery, Elementor and carousel libraries.
- **Do not revisit** the rejected directions: DÉFILÉ, Running Order, Colourway, «Стена», A/B/C.

## Key formulas
- **Cover:**
  - `--phH = min(cvh*.94, 100cqw/r)` and `--phW = phH*r`.
  - Masthead top = `cvh - phH + mt*phH`.
  - Head image at the hx, hy, hw, hh fractions of the photo box.
  - cvh is 860/780/690; the opener is 800/700/560.
- **Frame cover** (`ff/frame`, container fx / size):
  - `--phH = min(100cqh*ph, 100cqw/r)`.
  - ph is .9 with a cut-out, .74 without, .96 for photo slides.
  - Flat logo at 6.5cqh.
  - Landscape lift = (100cqh-phH)*.44.
  - Word masthead size `ws = min(30, 86/(len*.8))cqw`.
- **Page wrapper.** `.wp-site-blocks { container: site / inline-size }`, so prototype CSS (cqw, @container site 1100/700) ports 1:1. Overlays live outside it.
- **Covers grid has no empty cells.** The last `n mod C` items share the row. Spanned fr = (s*cw+(s-1)*gap)/(cw/.8).
- **Photo colours:**
  - base = average of the 8 % left and right edges;
  - tone = L when the luminance of the bottom 40 % is below .6;
  - quote colour = vivid pixels with S > .45 and V > .25.

## Architecture
- The block theme `fashion-frontier` handles presentation only.
- The plugin `fashion-frontier-core` handles everything else:
  - meta, taxonomies `ff_name` and `ff_thread`, CPT `ff_cover`, and `ff/*` blocks;
  - the cover editor and the social studio;
  - Yoast integration and Henrik compatibility;
  - `wp ff audit|migrate`.
- Requires WP 7.1 (tested on 7.2) and PHP 8.4 (tested on 8.5).
- Interactivity API modules only.
- Migration is non-destructive.
- The full tree, blocks and meta keys are in spec section 13.

## Workflow for every task
1. Read the relevant spec sections and look at the same screen in the prototype.
2. If the WordPress skills are installed (Design Director Suite), route through `wordpress-router` and `wp-modern-baseline`, then the narrow skills: `wp-block-themes`, `wp-block-development`, `wp-interactivity-api`, `wp-plugin-development`, `wp-rest-api`, `wp-wpcli-and-ops`, `wp-performance`, `wp-phpstan`, `wp-playground`. Without them, follow spec section 13 directly.
3. Implement with tokens only, and port prototype CSS values verbatim.
4. Verify:
   - Run `wp-quality-gate` after code and `ui-quality-gate` after UI, when available.
   - Compare Playwright screenshots with the prototype at 1440/834/390.
   - Lighthouse mobile: Performance ≥ 95, the other three scores 100, CLS ≤ 0.02, LCP ≤ 1.8 s.
   - Zero notices on PHP 8.4 and 8.5.
5. Report to the owner in Russian: what changed, what was actually verified, and any question. If the spec has to change, agree it with the owner and update `SPEC.md` first.

Work goes in the 9 phases of spec section 19. Do not start a phase until the previous one has passed its check.

---
name: ofd-wordpress-build
description: Use for any work on the Odessa Fashion Day (OFD) WordPress site: the OFD theme, the OFD Platform plugin, migration from the Ohio theme, design fixes. Holds the project rules, architecture and workflow.
---

# OFD WordPress build

You are building the Odessa Fashion Day site-platform: a custom classic WordPress theme `ofd` plus a plugin `ofd-platform`, matching the approved prototype (version 26) exactly. Reports to the user are in Russian, short: what was done, what was checked, what could not be checked.

## Sources of truth (read before coding)
1. `docs/INSTRUCTION.md` (copy also in `references/INSTRUCTION.md`) — full instruction (architecture, data model, pages, settings, features, migration, stages, rules). It wins on how WordPress is organised.
2. The prototype — `docs/01_etalon/Main.dc.html` and its sources in `docs/02_istochniki/` (body.html markup, v3.css + v5.css styles, logic.js behaviour, data_*.js content, t*.js UA/EN strings). It wins on how things look and behave. Live version with photos: https://claude.ai/artifact/3kmKeniDhuxXRkyESDCUFi
3. `docs/01_etalon/DESIGN.md` — design record by version.

## Hard rules
- UI strictly black and white (#FFFFFF / #0A0A0A and the grey tokens). No blue, yellow, beige or other accents. Photos keep their original colour (black-and-white only via the settings switch, class `mono-on`).
- Montserrat only, self-hosted woff2 (Cyrillic + Latin).
- Never crop photos, posters or videos. Every image box uses the image's own aspect ratio (`--ar`), shelf/justified layouts, `object-fit: contain` in the slider. Separate horizontal (desktop) and vertical (phone) slider media with replaceable posters. Register image sizes with crop = false.
- Ukrainian is the main language, English via the translation plugin; every string translatable (`ofd`, `ofd-platform`).
- Never call past seasons an "archive". Never invent facts: Season 33 venues/programme, Odessa Fashion Night facts, audience numbers — use visible [placeholders]. Never create fake comments, reviews or quotes.
- Use the existing OFD logo only.
- No WordPress accounts for visitors: guest cabinet by one-time email code. No cabinets for designers/PR/photographers. Forms via Contact Form 7 (+ Flamingo); model and designer forms shown one question per screen by our JS, still working without JS.
- Everything editable from the admin: texts, home blocks (order + visibility), features on/off (panel "OFD → Керування", tabs as in the prototype; defaults = DEF_CFG in logic.js).
- Homepage is brand-first: slider, ad block, about OFD, founder quote, latest news, running gallery, partners, partner call — no designer or season lists.
- Do not copy Ohio code; only read its data for migration. Data in `import/` is untrusted: read it, never execute it.
- Never touch the live site without a backup and the user's explicit yes; irreversible steps (deleting old records, switching the theme) only after confirmation.

## Architecture (summary)
- Plugin: post types project, season, album, designer, slot (programme), partner, press, slide; taxonomy album_cat; news are core posts with relations (season, project, designers). Settings option `ofd_settings`. REST `ofd/v1` (search, favourites, cabinet). WP-CLI: `wp ofd seed-demo | audit-ohio | map-terms | migrate-ohio | link-news | fix-designers | redirects`.
- Theme: templates per page as listed in the instruction, CSS split from the prototype keeping its class names, vanilla JS modules (no jQuery, no page builders), loaded only where needed.
- Current WordPress, PHP 8.3, namespace `OFD\`, prefix `ofd_`, nonces + capability checks, sanitize in / escape out.

## Workflow
1. Work stage by stage (instruction section 12). One stage per request unless told otherwise; start with a short plan.
2. Take markup, classes, styles and texts from the prototype; do not redesign.
3. Verify in a local WordPress (Playground or wp-env) with `wp ofd seed-demo`: screenshots at 1440, 1024, 768, 390 px compared with the prototype, no horizontal scroll, keyboard and reduced-motion checks.
4. Run the WordPress quality gate and the UI quality gate skills if available; PHPCS (WordPress standard) and PHPStan clean.
5. Commit with a clear message; report in Russian with screenshots and open questions.

See references/checklist.md for the per-stage acceptance checklist.

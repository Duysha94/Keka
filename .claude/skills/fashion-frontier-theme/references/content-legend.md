# content.json: what each field means

All reference content and per-photo values of the «Передний план» v2 prototype, taken from its code (`prototype/index.html`). Use it as demo content for the theme, as fixtures for tests and screenshot comparison, and as the source of the exact cover numbers for the six cut-out photos. Image files live in `prototype/img/`.

**Ratio rule.** Everywhere, `r` / `ratio` = width ÷ height of the original photo. Frames take this ratio; photos are never cropped.

## images
`{ key: { file, ratio, alt } }`: every photo used in galleries, lookbooks and covers, with its exact alt text.

## depth
These are the six photos with a hand-made head cut-out, so the subject stands in front of the masthead. In WordPress they become the attachment data (`ff_cutout_id`, `ff_cutout_box`, `ff_tone`, `ff_base`) plus cover fields.

| Field | Meaning | WordPress |
| --- | --- | --- |
| `img` | the photo | featured image |
| `r` | photo ratio | from attachment metadata |
| `head` | transparent PNG of the head/upper body (cut by hand), same pixel size as the photo | `ff_cutout_id` |
| `hb` | `[hx, hy, hw, hh]`: cut-out box as fractions of the photo frame | `ff_cutout_box` |
| `mt` | masthead top as a fraction of photo height (0–0.3) | `ff_mt` |
| `tone` | `l` = light ink on a dark photo, `d` = dark ink on a light photo | `ff_tone` |
| `base` | blurred-extension base colour (average of the 8 % left and right edges) | `ff_base` |
| `word` | the single masthead word for this photo in social and frame covers | `ff_opener_word` |
| `ws` | masthead word size, a CSS clamp() expression | `ff_opener_word_size` |
| `alt` | alt text | attachment alt |
| `tags` | "Who made this" dots: `k` role, `v` name, `x`/`y` fractions of the photo, `s` label side `l`/`r` | `ff_tags` |

## stories
There are 10 demo stories, keyed by slug. Their text comes from the live articles linked in `url`.

| Field | Meaning | WordPress |
| --- | --- | --- |
| `cat` | section | category |
| `date`, `short` | "18 October 2026", "18 Oct" (en-GB formats) | post date |
| `img`, `r` | lead photo and its ratio | featured image |
| `depth` | key into `depth`: opener with cut-out | `ff_opener = depth` |
| `tone`, `base` | for stories without a cut-out | `ff_tone`, `ff_base` |
| `qc`, `qi` | quote-band colour and its ink (vivid colour from the photo) | `ff_qc`, `ff_qi` |
| `title`, `titleHtml` | headline; `<em>` marks the italic accent words | post title |
| `dek` | standfirst | excerpt |
| `credit` | photographer line under the opener | from `ff_credits` |
| `cred` | credits row `[role, name]`; "Words" = author | `ff_credits` |
| `made` | full "made by" team list for the end of the story | `ff_credits` |
| `so` | cover line for social formats: `w` wide words + `it` italic words | `ff_cover_line` |
| `pics` | keys into `images` for social carousel / extra frames | `ff_social_images` |
| `ht` | hashtags | `ff_hashtags` |
| `facts` | "In short" panel, up to 4 `[label, value]` | `ff_facts` |
| `pq` | pull quote `[quote, name, role]` | `ff_pull_quote` |
| `blocks` | body, in order: `p` paragraph, `h` subheading, `q` quote band, `note` side note, `wide` wide image, `gal` gallery, `looks` lookbook, `more` related link | core blocks + `ff/*` blocks |
| `url` | the live article on fashionfrontier.uk | — |

## Lists
- `order`: home and News order (newest first). `upNext`: "Up next" chain. `weekInFive`: the "Week in five minutes" pick. `days`: day groups for the Index view.
- `nav`: the six sections (WordPress menu "Primary"). `menu`: overlay menu entries: section, subtitle, preview photo (`d` = depth key), linked story, preview paragraph.
- `threads`: story threads (taxonomy `ff_thread`). `names`: "Names A–Z" entries (taxonomy `ff_name`) with role, context, photo and the story they link to.
- `covers`: the three "Cover of the week" slots (post type `ff_cover`): label, depth photo, main line (`w` + `it` + paragraph), three cover lines (`n` number + text), circular badge, credit line.
- `socialFormats`: Post 1080×1350, Story 1080×1920, Reel 9:16 10 s, Carousel 5 × 4:5, Link card 1200×630.
- `coverEditorPhotos`: photos offered in the cover editor demo.

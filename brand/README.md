# KEKA, brand site (multi-page concept)

- `index.html`: the home page. Full-screen runway film, the walking line-up with shoppable pieces, the TRACE campaign, new in, shop by piece, Tudor, news, sign-up.
- `shop.html`: all pieces with category and collection filters (`shop.html#outerwear`, `#tailoring`, `#trousers`, `#tops`, `#trace`, `#tudor`).
- `product.html#<piece>`: one piece: packshot, the look, the runway photo, colour, unisex sizes, add to bag, complete the look.
- `lookbooks.html`: a flight through nine collections, then each collection as a row of runway photographs. `lookbook.html#<id>`: every look of one collection, with a full-screen viewer.
- `about.html`: the statement inks itself in as you read; "Leave only what matters" (the photograph grows, the words move to the corners); the shows. `news.html`: every story a full-screen card laid over the last. `article.html#<id>`.

The shop is a preview for the team. To hide it everywhere (nav, bag, prices, add buttons, shop pages), set
`SHOP_OPEN = false` at the top of `src/site.js` and rebuild. Prices are samples.

The manner of a fashion house: photographs lead and are always shown whole, type is small and wide-spaced, the logo sits in the middle, buttons are plain rectangles, motion is a slow fade. One family, Montserrat. White and black; colour only from the photographs.

Build: `python3 tools/make_data.py && python3 tools/build.py` → `dist/` (open `dist/index.html`).

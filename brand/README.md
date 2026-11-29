# KEKA, brand site (multi-page concept)

- `index.html`: the home page. Full-screen runway film, the walking line-up with shoppable pieces, the TRACE campaign, new in, shop by piece, Tudor, news, sign-up.
- `shop.html`: all pieces with category and collection filters (`shop.html#outerwear`, `#tailoring`, `#trousers`, `#tops`, `#trace`, `#tudor`).
- `product.html#<piece>`: one piece: packshot, the look, the runway photo, colour, unisex sizes, add to bag, complete the look.
- `lookbooks.html`: a 3D flight through nine lookbooks, then all of them as a grid. `lookbook.html#<id>`: one lookbook.
- `about.html`, `news.html`, `article.html#<id>`.

The shop is a preview for the team. To hide it everywhere (nav, bag, prices, add buttons, shop pages), set
`SHOP_OPEN = false` at the top of `src/site.js` and rebuild. Prices are samples.

One family, Montserrat. White and black; colour only from the photographs; photographs always shown whole.

Build: `python3 tools/make_data.py && python3 tools/build.py` → `dist/` (open `dist/index.html`).

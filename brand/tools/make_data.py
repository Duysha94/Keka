"""Build brand/src/data.js: lookbooks and news (from tilt/src/data.js), the eight runway looks and the shop."""
import json, pathlib
root = pathlib.Path(__file__).resolve().parent.parent
s = (root.parent / 'tilt/src/data.js').read_text()
data = json.loads(s[s.index('{'):s.rindex('}') + 1])
cut = json.loads((root / 'media/cut/dims.json').read_text())
piece = json.loads((root / 'media/piece/dims.json').read_text())

# look id, collection, book id, look name, two pieces: (name, sample price GBP, category, colour, description)
LOOKS = [
    ('photo-209', 'TRACE', 'trace', 'Belted trench, wide trouser', [
        ('Belted Trench', 890, 'outerwear', 'Oxblood', 'A long trench cut wide through the body and closed with a buckled belt. In TRACE the trench is the key piece.'),
        ('Wide Trouser', 360, 'trousers', 'Black', 'Full-length trousers with a wide, straight leg that falls over the shoe.')]),
    ('photo-216', 'TRACE', 'trace', 'Ivory wrap jacket, tartan trouser', [
        ('Ivory Wrap Jacket', 620, 'tailoring', 'Ivory', 'A soft-shouldered jacket that wraps across the body, with flap pockets at the chest.'),
        ('Tartan Wide Trouser', 390, 'trousers', 'Green tartan', 'Wide tartan trousers with a long, easy line to the floor.')]),
    ('photo-226', 'TRACE', 'trace', 'Tartan, doubled', [
        ('Tartan Double-Breasted Jacket', 640, 'tailoring', 'Green tartan', 'A double-breasted tartan jacket with strapped cuffs, worn open over a shirt.'),
        ('Tartan Trouser', 380, 'trousers', 'Green tartan', 'Wide tartan trousers cut to be worn with the double-breasted jacket.')]),
    ('photo-223', 'TRACE', 'trace', 'Cropped jacket, pinstripe', [
        ('Cropped Jacket', 560, 'tailoring', 'Burgundy', 'A jacket cut short above the waist, with a wide collar and strapped cuffs.'),
        ('Pinstripe Pleated Trouser', 380, 'trousers', 'Navy pinstripe', 'Pleated pinstripe trousers with a high waist and a full leg.')]),
    ('photo-225', 'TRACE', 'trace', 'The long coat', [
        ('Double-Breasted Coat', 980, 'outerwear', 'Tobacco', 'A long double-breasted coat with a wide lapel and strapped cuffs.'),
        ('Tapered Trouser', 340, 'trousers', 'Black', 'Trousers gathered towards the hem, worn under the long coat.')]),
    ('DSC02700', 'Tudor', 'tudor', 'Corset and ruff', [
        ('Corset with Organza Ruff', 420, 'tops', 'Ivory', 'A structured corset worn with an organza ruff and cuffs, after Tudor portraiture.'),
        ('Pleated Wide Trouser', 360, 'trousers', 'Brown', 'High-waisted pleated trousers with a deep, wide leg.')]),
    ('photo-210', 'TRACE', 'trace', 'Knit over pinstripe', [
        ('Oversized Knit', 340, 'tops', 'Petrol', 'An oversized jumper with long sleeves and a low, dropped shoulder.'),
        ('Pinstripe Culotte', 320, 'trousers', 'Navy pinstripe', 'Cropped pinstripe trousers that stop above the ankle.')]),
    ('photo-212', 'TRACE', 'trace', 'Check on check', [
        ('Check Belted Jacket', 640, 'tailoring', 'Green check', 'A check jacket with a wide collar and a belted waist.'),
        ('Check Wide Trouser', 380, 'trousers', 'Green check', 'Wide check trousers to match the belted jacket.')]),
]
data['cats'] = [['outerwear', 'Outerwear'], ['tailoring', 'Tailoring'], ['trousers', 'Trousers'], ['tops', 'Tops and knitwear']]
data['looks'], data['products'] = [], []
for i, c, book, n, ps in LOOKS:
    season = '2026' if c == 'TRACE' else 'AW25-26'
    keys = []
    for k, (pn, pp, cat, col, desc) in enumerate(ps):
        key = f'{i}-{k}'; keys.append(key)
        data['products'].append({'key': key, 'name': pn, 'price': pp, 'cat': cat, 'colour': col, 'desc': desc,
                                 'coll': c, 'season': season, 'book': book, 'look': i, 'lookName': n,
                                 'img': [f'media/piece/{key}.webp', *piece[key]], 'cut': [f'media/cut/{i}.webp', *cut[i]],
                                 'photo': f'media/photos/{i}.jpg'})
    data['looks'].append({'id': i, 'coll': c, 'season': season, 'book': book, 'name': n,
                          'cut': [f'media/cut/{i}.webp', *cut[i]], 'pieces': keys})
(root / 'src/data.js').write_text('window.KEKA_DATA = ' + json.dumps(data, ensure_ascii=False) + ';\n')
print(len(data['looks']), 'looks,', len(data['products']), 'products,', len(data['books']), 'books,', len(data['news']), 'news')

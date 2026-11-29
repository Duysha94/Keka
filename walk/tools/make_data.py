"""Build walk/src/data.js: lookbooks and news from tilt/src/data.js, plus the eight runway looks."""
import json, pathlib
root = pathlib.Path(__file__).resolve().parent.parent
s = (root.parent / 'tilt/src/data.js').read_text()
data = json.loads(s[s.index('{'):s.rindex('}') + 1])
cut = json.loads((root / 'media/cut/dims.json').read_text())
piece = json.loads((root / 'media/piece/dims.json').read_text())
# id, collection, look name, two pieces (name, sample price in GBP)
LOOKS = [
    ('photo-209', 'TRACE', 'Belted trench, wide trouser', [('Belted Trench', 890), ('Wide Trouser', 360)]),
    ('photo-216', 'TRACE', 'Ivory wrap jacket, tartan trouser', [('Ivory Wrap Jacket', 620), ('Tartan Wide Trouser', 390)]),
    ('photo-226', 'TRACE', 'Tartan, doubled', [('Tartan Double-Breasted Jacket', 640), ('Tartan Trouser', 380)]),
    ('photo-223', 'TRACE', 'Cropped jacket, pinstripe', [('Cropped Jacket', 560), ('Pinstripe Pleated Trouser', 380)]),
    ('photo-225', 'TRACE', 'The long coat', [('Double-Breasted Coat', 980), ('Tapered Trouser', 340)]),
    ('DSC02700', 'Tudor', 'Corset and ruff', [('Corset with Organza Ruff', 420), ('Pleated Wide Trouser', 360)]),
    ('photo-210', 'TRACE', 'Knit over pinstripe', [('Oversized Knit', 340), ('Pinstripe Culotte', 320)]),
    ('photo-212', 'TRACE', 'Check on check', [('Check Belted Jacket', 640), ('Check Wide Trouser', 380)]),
]
data['looks'] = [{
    'id': i, 'coll': c, 'season': '2026' if c == 'TRACE' else 'AW25-26', 'name': n,
    'cut': [f'media/cut/{i}.webp', *cut[i]],
    'pieces': [{'key': f'{i}-{k}', 'name': pn, 'price': pp, 'img': [f'media/piece/{i}-{k}.webp', *piece[f'{i}-{k}']]} for k, (pn, pp) in enumerate(ps)],
} for i, c, n, ps in LOOKS]
(root / 'src/data.js').write_text('window.KEKA_DATA = ' + json.dumps(data, ensure_ascii=False) + ';\n')
print(len(data['looks']), 'looks,', len(data['books']), 'books,', len(data['news']), 'news')

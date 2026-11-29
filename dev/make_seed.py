"""Build plugins/keka-core/data/seed.json from the approved prototype's data.

Every photograph carries two addresses: `file` (the local copy under concepts/media, used on the dev stand)
and `url` (where it already lives on keka.design, so the live site reuses its own media library).
Cut-outs, packshots and the line-up film are new and ship inside the plugin (data/media/).
"""
import json, pathlib, re, shutil, sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
SCRATCH_LB = ROOT / 'dev/data'               # origins.tsv: lookbook copy -> its address on keka.design
ALL_IMAGES = ROOT / 'dev/data/all_images.txt'  # every image address found on keka.design
s = (ROOT / 'brand/src/data.js').read_text()
data = json.loads(s[s.index('{'):s.rindex('}') + 1])

origins = dict(line.split('\t') for line in (SCRATCH_LB / 'origins.tsv').read_text().split('\n') if '\t' in line)
by_name = {}
for u in ALL_IMAGES.read_text().split():
    by_name.setdefault(u.rsplit('/', 1)[1], u)


def media(path):
    """media/photos/x.jpg or media/lookbooks/slug/nn.jpg -> {file, url}"""
    rel = path.split('media/', 1)[1]
    if rel.startswith('lookbooks/'):
        url = origins.get(rel.split('lookbooks/', 1)[1], '')
    else:
        url = by_name.get(rel.rsplit('/', 1)[1], '')
    return {'file': rel, 'url': url}


books = []
for i, b in enumerate(data['books']):
    first = b['photos'][0][0].split('media/', 1)[1]
    legacy = first.split('/')[1] if first.startswith('lookbooks/') else ''  # the old lookbook page slug on keka.design
    books.append({'slug': b['id'], 'title': b['title'], 'season': b['season'], 'place': '' if b['where'] == 'Lookbook' else b['where'],
                  'kind': 'lookbook' if b['where'] == 'Lookbook' else 'runway', 'text': b['text'], 'order': i,
                  'legacy': legacy, 'postSlug': legacy or b['id'],
                  'photos': [dict(media(p[0]), w=p[1], h=p[2]) for p in b['photos']]})

products = []
for p in data['products']:
    products.append({'sku': 'KEKA-' + p['key'].upper(), 'key': p['key'], 'name': p['name'], 'price': p['price'], 'cat': p['cat'],
                     'colour': p['colour'], 'desc': p['desc'], 'collection': p['book'], 'look': p['look'],
                     'packshot': 'piece/' + p['key'] + '.webp', 'cut': 'cut/' + p['look'] + '.webp',
                     'photo': media(p['photo'])})

looks = [{'key': l['id'], 'name': l['name'], 'collection': l['book'], 'cut': 'cut/' + l['id'] + '.webp',
          'skus': ['KEKA-' + k.upper() for k in l['pieces']]} for l in data['looks']]

news = []
for n in data['news']:
    slug = n['url'].rstrip('/').rsplit('/', 1)[1]
    news.append({'slug': slug, 'title': n['title'], 'date': n['date'], 'label': n['label'], 'body': n['body'], 'cover': media(n['cover']), 'source': n['url']})

seed = {'version': 1, 'cats': [{'slug': c[0], 'name': c[1]} for c in data['cats']],
        'collections': books, 'products': products, 'looks': looks, 'news': news,
        'film': {'desktop': 'film/lineup-desktop.mp4', 'mobile': 'film/lineup-mobile.mp4',
                 'posterDesktop': 'film/lineup-desktop.jpg', 'posterMobile': 'film/lineup-mobile.jpg'},
        'photos': {k: media('media/photos/' + k + '.jpg') for k in ['photo-229', 'photo-209', 'photo-223', 'DSC02744', 'DSC02700', 'DSC02726', 'photo-212']}}
missing = [m for b in books for m in b['photos'] if not m['url']] + [p['photo'] for p in products if not p['photo']['url']] + [n['cover'] for n in news if not n['cover']['url']]
out = ROOT / 'plugins/keka-core/data'
(out / 'media').mkdir(parents=True, exist_ok=True)
(out / 'seed.json').write_text(json.dumps(seed, ensure_ascii=False, indent=1))
# bundled media: the new cut-outs, packshots and the film
src = ROOT / 'concepts/media'
for sub in ('cut', 'piece'):
    (out / 'media' / sub).mkdir(exist_ok=True)
    for f in (src / sub).glob('*.webp'):
        shutil.copyfile(f, out / 'media' / sub / f.name)
(out / 'media/film').mkdir(exist_ok=True)
for f in ('lineup-desktop.mp4', 'lineup-mobile.mp4', 'lineup-desktop.jpg', 'lineup-mobile.jpg'):
    shutil.copyfile(src / f, out / 'media/film' / f)
print(len(books), 'collections,', len(products), 'products,', len(looks), 'looks,', len(news), 'news; photos without a live address:', len(missing))

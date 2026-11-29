"""Build src/data.js (lookbooks and news) from the material downloaded from keka.design."""
import json, re, sys
from PIL import Image

LB, PG, M = sys.argv[1], sys.argv[2], sys.argv[3]
lbj = json.load(open(LB))
dims = json.load(open(M + '/lookbooks/dims.json'))


def text_of(slug, title):
    lines = [l for l in lbj[slug]['text'] if not l.startswith(('Discover new', 'I agree'))]
    return f"{title} {' '.join(lines[:3])}"


def photos(slug):
    return [[f'media/lookbooks/{slug}/{f}', w, h] for f, w, h in dims[slug]]


def local(names):
    out = []
    for n in names:
        im = Image.open(f'{M}/photos/{n}.jpg')
        out.append([f'media/photos/{n}.jpg', im.width, im.height])
    return out


def article(fn):
    t = open(f'{PG}/{fn}.txt', encoding='utf-8').read().split('\n')
    start = next(k for k, l in enumerate(t) if re.search(r'Comments?\b', l) and 'Share' in l)
    paras = []
    for l in t[start + 1:]:
        if l.startswith(('Share on', 'Photo:', 'AW25-26', 'Post navigation')):
            break
        if len(l) > 60:
            paras.append(re.sub(r'\s+', ' ', l).replace(' ,', ',').replace(' .', '.').strip())
    return paras


books = [
    dict(id='trace', title='TRACE', season='2026', where='London Fashion Day, Season 7',
         photos=local(['photo-229', 'photo-209', 'photo-223', 'photo-226', 'photo-212', 'photo-210', 'photo-225', 'photo-216', 'photo-224', 'photo-220']),
         text='TRACE is built around form, clarity of line and the quiet presence of memory. Classic tailoring meets softer volumes, pleating and light layers. The trench coat is the key piece, reinterpreted from structured fabrics to matte organza.'),
    dict(id='tudor', title='Tudor', season='AW25-26', where='London Fashion Day, Season 5',
         photos=local(['DSC02744', 'DSC02700', 'DSC02596', 'DSC02620', 'DSC02672', 'DSC02726', 'DSC02656', 'DSC02678', 'DSC02600', 'DSC02665']),
         text='A study of Tudor tailoring and its decorative details, reinterpreted in contemporary silhouettes. Only natural fabrics, wool, cotton and organza, with removable collars made for KEKA by Mason Sophy G.'),
    dict(id='ss24', title='SS24', season='Menswear', where='Lookbook', photos=photos('keka-ss24'), text=text_of('keka-ss24', 'SS24')),
    dict(id='ss18', title='SS18', season='2018', where='Lookbook', photos=photos('keka-ss18'), text=text_of('keka-ss18', 'SS18')),
    dict(id='cruise', title='Cruise', season='Runway', where='Lookbook', photos=photos('keka-cruise'), text=text_of('keka-cruise', 'Cruise')),
    dict(id='fw1617', title='Fall-Winter 16/17', season='2016', where='Lookbook', photos=photos('keka-fall-winter-16-17'), text=text_of('keka-fall-winter-16-17', 'Fall-Winter 16/17')),
    dict(id='pugs', title='Pugs', season='SS16', where='Lookbook', photos=photos('pugs-ss16'), text=text_of('pugs-ss16', 'Pugs SS16')),
    dict(id='moon', title='To the Moon', season='FW15/16', where='Lookbook', photos=photos('keka-to-the-moon-fw15-16'), text=text_of('keka-to-the-moon-fw15-16', 'To the Moon FW15/16')),
    dict(id='fw1415', title='Fall-Winter 14/15', season='2014', where='Lookbook', photos=photos('fall-winter-14-15'), text=text_of('fall-winter-14-15', 'Fall-Winter 14/15')),
]
news = [
    dict(id='trace-lfd7', title='KEKA presented TRACE at London Fashion Day Season 7', date='2026-05-01', label='1 May 2026', cover='media/photos/photo-229.jpg',
         url='https://keka.design/keka-presented-trace-at-london-fashion-day-season-7/', body=article('keka-presented-trace-at-london-fashion-day-season-7')),
    dict(id='harbin', title='KEKA at Harbin Fashion Week, the first visit to China', date='2026-01', label='January 2026', cover='media/photos/photo-212.jpg',
         url='https://keka.design/keka-at-harbin-fashion-week-first-visit-to-china-and-a-new-international-chapter/', body=article('keka-at-harbin-fashion-week-first-visit-to-china-and-a-new-international-chapter')),
    dict(id='tudor-lfd5', title='KEKA brings Tudor-inspired fashion to life at London Fashion Day', date='2025-04', label='April 2025', cover='media/photos/DSC02700.jpg',
         url='https://keka.design/keka-brings-tudor-inspired-fashion-to-life-at-london-fashion-day/', body=article('keka-brings-tudor-inspired-fashion-to-life-at-london-fashion-day')),
    dict(id='mens-lfd3', title="KEKA unveils its debut men's collection at London Fashion Day", date='2024-04-20', label='20 April 2024', cover='media/photos/IMG_3801.jpg',
         url='https://keka.design/keka-brand-unveils-debut-mens-collection-at-london-fashion-day/', body=article('keka-brand-unveils-debut-mens-collection-at-london-fashion-day')),
]
js = 'window.KEKA_DATA = ' + json.dumps({'books': books, 'news': news}, ensure_ascii=False) + ';\n'
js = js.replace('—', ', ').replace('–', '-')
open('src/data.js', 'w').write(js)
for n in news:
    print(n['id'], len(n['body']), n['body'][0][:80])
for b in books:
    print(b['id'], len(b['photos']), b['text'][:70])

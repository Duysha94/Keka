"""Build the KEKA brand site.

dist/                     every page as a full HTML document, assets/ beside them, media/ linked. Open dist/index.html.
<art_dir> (optional arg)  the same pages for the Artifact: index.html becomes a body fragment (home.html),
                          other pages stay full documents, and the home link is "./".
"""
import pathlib, re, shutil, sys
root = pathlib.Path(__file__).resolve().parent.parent
src = root / 'src'
FONTS = ('<link rel="preconnect" href="https://fonts.googleapis.com">\n<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>\n'
         '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap">\n')
header = (src / 'partials/header.html').read_text()
footer = (src / 'partials/footer.html').read_text()


def pages():
    for f in sorted((src / 'pages').glob('*.html')):
        text = f.read_text()
        m = re.match(r'<!--page\|(\w+)\|([^|]*)\|([^|]*)-->\n', text)
        yield f.name, m.group(2), m.group(3), text[m.end():]


def head(title, desc):
    return (f'<title>{title}</title>\n<meta name="description" content="{desc}">\n'
            '<meta name="claude:viewport-fit-sides" content="cover">\n' + FONTS +
            '<link rel="stylesheet" href="assets/site.css">\n')


def body(content, home):
    html = header + content + footer + '<script src="assets/data.js"></script>\n<script src="assets/site.js"></script>\n'
    return html.replace('{{home}}', home)


def doc(title, desc, content, home):
    return ('<!doctype html>\n<html lang="en">\n<head>\n<meta charset="utf-8">\n'
            '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">\n'
            + head(title, desc) + '</head>\n<body>\n' + body(content, home) + '</body>\n</html>\n')


def assets(out):
    (out / 'assets').mkdir(parents=True, exist_ok=True)
    for name in ('site.css', 'site.js', 'data.js'):
        shutil.copyfile(src / name, out / 'assets' / name)


dist = root / 'dist'
assets(dist)
link = dist / 'media'
if not link.exists():
    link.symlink_to('../media')
for name, title, desc, content in pages():
    (dist / name).write_text(doc(title, desc, content, 'index.html'))

if len(sys.argv) > 1:
    art = pathlib.Path(sys.argv[1])
    assets(art)
    for name, title, desc, content in pages():
        if name == 'index.html':
            (art / 'home.html').write_text(head(title, desc) + body(content, './'))
        else:
            (art / name).write_text(doc(title, desc, content, './'))
print('built', len(list(dist.glob('*.html'))), 'pages')

// Any photograph opens whole, full screen: stories, lookbooks, pages, WordPress galleries and single images, the piece's
// photographs. Here it is only known which; the window itself (lightbox.ts) comes when the page has settled, or with the press.
import { $, $$, from, later, thrifty } from '../core';

const ZONES = '.looks, [data-page="article"] article, .lb-head .txt, .block-page, .text-page .entry, .gal, .desc.entry, [data-page="home"] > .wp-block-image, [data-page="home"] > .keka-gallery';
const SKIP = '.pcard, .ncard, .walk, .cats, .arch, .zoom, .about-hero, .camp-ph, .duo, .soon, .designer, .pillars, .rail, .mate, a.row';
const PHOTO = /\.(jpe?g|png|webp|gif|avif)(\?|$)/i;

/** An address of the web and nothing else: in the text of a story "data-full" can hold anything. */
const safe = (url: string): string => { try { const u = new URL(url, location.href); return /^https?:$/.test(u.protocol) ? u.href : ''; } catch { return ''; } };
/** The largest file of a photograph the page knows of. */
const fullOf = (img: HTMLImageElement): string => {
  const full = safe(img.closest<HTMLElement>('[data-full]')?.dataset.full || 'about:blank'), href = safe(img.closest<HTMLAnchorElement>('a[href]')?.href ?? 'about:blank');
  if (full) return full;
  if (PHOTO.test(href)) return href;
  let best = '', most = 0;
  const picture = img.parentElement?.tagName === 'PICTURE' ? $$('source', img.parentElement) : [];
  [img, ...picture].forEach(el => (el.getAttribute('srcset') ?? '').split(',').forEach(part => { const [u, w] = part.trim().split(/\s+/), n = parseInt(w ?? '', 10) || 0; if (u && n > most) { most = n; best = u; } }));
  return best || img.currentSrc || img.src;
};
// The same photograph whatever its size or format: "x-1024x683.jpg", "x-scaled.jpg.webp" and "x.jpg" are one.
const photoOf = (img: HTMLImageElement): string => (fullOf(img).split(/[?#]/)[0] ?? '').replace(/-(?:\d+x\d+|scaled)(?=(?:\.\w+){1,2}$)/i, '').replace(/\.webp$/i, '');
const imagesOf = (zone: Element): HTMLImageElement[] => $$<HTMLImageElement>('img', zone).filter(img => !img.closest(SKIP) && img.naturalWidth !== 1 && !img.closest('.woocommerce-product-gallery__trigger'));
const fetchWindow = (): Promise<typeof import('../lightbox')> => import('../lightbox');

export function zoomable(): void {
  const all = $$(ZONES).flatMap(imagesOf);
  all.forEach(img => img.classList.add('zoomable'));
  if (all.length) {
    const ahead = (): void => { fetchWindow().catch(() => {}); };
    addEventListener('load', () => { if (!thrifty()) setTimeout(() => later(ahead), 1200); });
    // A finger or the pointer comes down a moment before the click: time enough to ask for the window.
    document.addEventListener('pointerdown', e => { if (from(e, '.zoomable')) ahead(); }, { passive: true });
  }
  document.addEventListener('click', e => {
    const btn = from(e, '.looks button.ph'), img = from<HTMLImageElement>(e, 'img') ?? (btn && $<HTMLImageElement>('img', btn)), zone = img?.closest(ZONES);
    if (!img || !zone || img.closest(SKIP)) return;
    const link = img.closest<HTMLAnchorElement>('a[href]');
    // A photograph linked to another page (not to itself or its attachment page) keeps its link.
    if (link && !PHOTO.test(link.href) && !/attachment_id=|\/attachment\/|\/[^/]+\/[^/]+-\d+x\d+\/?$/.test(link.href) && !link.closest('.wp-block-gallery, .keka-gallery, .wp-block-image')) return;
    e.preventDefault();
    // The cover of a story is often one of its photographs too: in the window it stands once, among the others.
    const here = imagesOf(zone), cover = here.find(x => x.closest('.art')), twin = cover && here.find(x => x !== cover && photoOf(x) === photoOf(cover));
    const items = twin ? here.filter(x => x !== cover) : here, k = Math.max(0, items.indexOf(twin && img === cover ? twin : img));
    // Should the window not come (the line is gone), the photograph still opens, by itself.
    fetchWindow().then(w => w.open(items, k, fullOf), () => { location.href = fullOf(img); });
  });
}

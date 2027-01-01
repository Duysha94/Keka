/* KEKA: the bag, quick sizes and the page of a piece. The shop itself is WooCommerce; this talks to it through its Store API.
   Only on the pages of an open shop. */
import { $, RM, T, busy, config, dialog, each, esc, from, join, later, menu, name, need, press } from './core';

// What this script reads of the Store API's answers.
interface Money { currency_minor_unit?: number; currency_prefix?: string; currency_suffix?: string; currency_thousand_separator?: string; currency_decimal_separator?: string }
interface Line { key: string; name: string; permalink: string; quantity: number; images?: { src: string; thumbnail?: string }[]; variation?: { value: string }[]; prices: Money & { price: string } }
interface Bag { items_count?: number; items?: Line[]; totals?: Money }

const btn = $('.bag-btn'), number = $('.bag-n'), drawer = dialog($<HTMLDialogElement>('#bag'));
let nonce = config.nonce;

async function store(path: string, body?: object, again = false): Promise<Bag> {
  const res = await fetch(config.store + path, {
    method: body ? 'POST' : 'GET', credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', ...(nonce ? { Nonce: nonce } : {}) },
    ...(body ? { body: JSON.stringify(body) } : {}),
  });
  const key = res.headers.get('Nonce'); if (key) nonce = key;
  const data = await res.json().catch(() => ({})) as Bag & { code?: string; message?: string };
  // A page from the cache carries an old key; the answer brings a fresh one, so ask once more with it.
  if (!res.ok && body && key && !again && /nonce/.test(data.code ?? '')) return store(path, body, true);
  if (!res.ok) throw new Error(data.message || res.statusText);
  return data;
}
const money = (minor: number, t: Money): string => {
  const u = t.currency_minor_unit ?? 0, [i = '0', d] = (minor / Math.pow(10, u)).toFixed(u).split('.');
  return (t.currency_prefix ?? '') + i.replace(/\B(?=(\d{3})+(?!\d))/g, t.currency_thousand_separator || ',') + (d ? (t.currency_decimal_separator || '.') + d : '') + (t.currency_suffix ?? '');
};
const count = (bag: Bag): void => { if (number) number.textContent = String(bag.items_count ?? 0); };
const bump = (): void => { if (!btn) return; btn.classList.remove('bump'); void btn.offsetWidth; btn.classList.add('bump'); };
// WooCommerce's own blocks and extensions hear that the bag has changed.
const tell = (what: string): void => { document.body.dispatchEvent(new CustomEvent(`wc-blocks_${what}_cart`, { bubbles: true, cancelable: true })); };
async function add(id: string | undefined, attribute = '', value = '', quantity = 1): Promise<void> {
  count(await store('cart/add-item', { id: Number(id), quantity: quantity || 1, ...(attribute ? { variation: [{ attribute, value }] } : {}) }));
  bump(); tell('added_to');
}

// ------------------------------------------------------------ the bag
if (btn && drawer && config.store) {
  const el = drawer.el, list = need('.bag-list', el), leaving = new WeakSet<Element>();
  const line = (it: Line): string => {
    const one = it.images?.[0], size = (it.variation ?? []).map(v => esc(v.value)).join(', '), link = esc(it.permalink), title = esc(it.name), many = it.quantity > 1 ? `× ${it.quantity}` : '';
    return `<li data-key="${esc(it.key)}"><a class="ph" href="${link}" tabindex="-1" aria-hidden="true">${one ? `<img src="${esc(one.thumbnail || one.src)}" alt="" loading="lazy">` : ''}</a><div><a href="${link}"><b>${title}</b></a><span>${size ? `${esc(T.size)} ${size}${many && ' ' + many}` : many}</span><br><span>${esc(money(Number(it.prices.price) * it.quantity, it.prices))}</span></div><button type="button" class="rm">${esc(T.remove)}<span class="vh"> ${title}</span></button></li>`;
  };
  const draw = (bag: Bag): void => {
    const items = bag.items ?? [];
    list.innerHTML = items.map(line).join('');
    need('.bag-empty', el).hidden = items.length > 0;
    need('.bag-sum', el).hidden = need('.bag-checkout', el).hidden = items.length === 0;
    // The sum of the lines above, in the prices shown there (with tax where the shop shows prices with tax).
    if (bag.totals) need('.bag-total', el).textContent = money(items.reduce((sum, it) => sum + Number(it.prices.price) * it.quantity, 0), bag.totals);
    count(bag);
  };
  // The number in a cached page is somebody else's: with something in the bag, ask the shop.
  if (/(^|;\s*)woocommerce_items_in_cart=[1-9]/.test(document.cookie)) addEventListener('load', () => later(() => { store('cart').then(count, () => {}); }));
  btn.addEventListener('click', async () => { menu.close(); drawer.open(); try { draw(await store('cart')); } catch { /* the drawer still opens */ } });
  list.addEventListener('click', async e => {
    const li = from(e, '.rm')?.closest('li'); if (!li || leaving.has(li)) return;
    leaving.add(li);
    try { draw(await store('cart/remove-item', { key: li.dataset.key })); tell('removed_from'); need('.dlg-close', el).focus(); } catch { leaving.delete(li); }
  });
}

// On the pages of the bag and the checkout WooCommerce changes the bag itself: the number at the top follows.
if (document.body.matches('.woocommerce-cart, .woocommerce-checkout')) addEventListener('load', () => {
  const data = window.wp?.data, bag = data?.select('wc/store/cart');
  if (data && bag?.getCartData) data.subscribe(() => { const n = String(bag.getCartData?.().itemsCount ?? 0); if (number && bag.hasFinishedResolution('getCartData') && number.textContent !== n) number.textContent = n; });
});

// ------------------------------------------------------------ quick sizes, on the cards and in the line-up
// Add opens the sizes, a size goes to the bag. The focus comes back to Add, which says what was added.
document.addEventListener('click', e => {
  const open = from(e, 'button.pcard-add, button.piece-add');
  if (open) {
    const { simple } = open.dataset;
    if (simple) { if (config.store) void press(open, () => add(simple === '1' ? open.closest<HTMLElement>('[data-id]')?.dataset.id : simple), T.added); return; }
    const sizes = open.nextElementSibling as HTMLElement, show = sizes.hidden;
    sizes.hidden = !show; open.setAttribute('aria-expanded', String(show));
    if (show) $('button:not(:disabled)', sizes)?.focus({ preventScroll: true });
    return;
  }
  const size = from(e, '.pcard-sizes button, .piece-sizes button'), box = size?.parentElement, back = box?.previousElementSibling as HTMLElement | null | undefined;
  if (!size || !box || !back || !config.store || busy(back)) return;
  box.hidden = true; back.setAttribute('aria-expanded', 'false'); back.focus({ preventScroll: true });
  void press(back, () => add(size.dataset.id, size.dataset.attr, size.dataset.value), `${T.added}, ${size.textContent}`);
});

// ------------------------------------------------------------ the page of a piece
// The product form is WooCommerce's own; the row of sizes lies over its list, and the two are kept together, so WooCommerce's
// script and its extensions know what is chosen. The size goes to the bag without leaving the page.
if (config.store) each<HTMLFormElement>('.keka-cart form.cart', form => {
  const msg = need('.add-msg', form), main = need<HTMLButtonElement>('.single_add_to_cart_button', form), bar = $('.buybar'), buy = bar && $('.js-buy', bar);
  const SIZE = 'input[name=keka_size]', sized = $(SIZE, form), list = $<HTMLSelectElement>('table.variations select', form), one = (): HTMLInputElement | null => $(SIZE + ':checked', form);
  const own = main.textContent;
  // What stands in the way of the bag: no size, or one that is sold out.
  const stop = (): string => { const r = one(); return sized && !r ? T.choose : r && 'out' in r.dataset ? T.sold : ''; };
  const word = (): void => { const no = stop(); name(main, no && one() ? no : own); name(buy, no || T.add); };
  const ask = (): void => $(SIZE + ':not(:disabled)', form)?.focus({ preventScroll: true });
  const put = (): Promise<void> => {
    // An extension has put a field of its own into the form: the whole form goes the ordinary way, with it.
    if ([...new FormData(form).keys()].some(k => !/^(attribute_|keka_size$|add-to-cart$|product_id$|variation_id$|quantity$)/.test(k))) { HTMLFormElement.prototype.submit.call(form); return new Promise(() => {}); }
    const r = one(), n = Number($<HTMLInputElement>('[name=quantity]', form)?.value ?? 1);
    return r ? add(r.dataset.id, r.dataset.attr?.replace(/^attribute_/, ''), r.value, n) : add(main.value, '', '', n);
  };
  form.noValidate = true;
  form.addEventListener('change', e => {
    const r = from<HTMLInputElement>(e, SIZE); if (!r) return;
    msg.textContent = ''; word();
    if (list) { list.value = r.value; list.dispatchEvent(new Event('change', { bubbles: true })); }
  });
  // The line at the bottom of a phone: there while neither the button itself nor the footer is on the screen.
  if (bar && buy && 'IntersectionObserver' in window) {
    const seen = new Set<Element>(), eye = new IntersectionObserver(es => { es.forEach(en => (en.isIntersecting ? seen.add(en.target) : seen.delete(en.target))); const on = !seen.size; bar.classList.toggle('on', on); bar.inert = !on; });
    [main, $('.foot')].forEach(el => { if (el) eye.observe(el); });
    word();
    buy.addEventListener('click', () => {
      if (!stop()) { void press(buy, put, T.added); return; }
      $('#keka-sizes', form)?.scrollIntoView({ block: 'center', behavior: RM ? 'auto' : 'smooth' }); ask();
    });
  }
  // Before WooCommerce's script, which answers a press without a size with the browser's own alert.
  form.addEventListener('click', async e => {
    if (!from(e, '.single_add_to_cart_button')) return;
    e.preventDefault(); e.stopPropagation();
    if (busy(main)) return;
    const no = stop(), r = one();
    if (no) { msg.textContent = no; if (!r) ask(); return; }
    try {
      await press(main, put, '');
      msg.textContent = `${T.added}${r ? `, ${T.size} ${r.nextElementSibling?.textContent ?? ''}` : ''}.`;
    } catch (err) { msg.textContent = (err instanceof Error && err.message) || T.error; }
  }, true);
});

// The size guide opens over the piece; without the script its link leads to the page.
const guide = dialog($<HTMLDialogElement>('#size-guide'), true);
if (guide) document.addEventListener('click', e => { if (from(e, '.guide-link')) { e.preventDefault(); guide.open(); } });

// On a phone the photographs of a piece are a strip to be moved sideways; with a keyboard it is moved by the arrows.
each('.gal', strip => join({ layout() { if (strip.scrollWidth > strip.clientWidth + 1) strip.tabIndex = 0; else strip.removeAttribute('tabindex'); } }));

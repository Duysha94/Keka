import { styled } from './styles';

// Small helpers. `need` is for markup the same module or template has just written: its absence is a mistake, not a case.
type Root = ParentNode;
export const $ = <E extends Element = HTMLElement>(s: string, r: Root = document): E | null => r.querySelector<E>(s);
export const $$ = <E extends Element = HTMLElement>(s: string, r: Root = document): E[] => [...r.querySelectorAll<E>(s)];
export const need = <E extends Element = HTMLElement>(s: string, r: Root = document): E => { const el = r.querySelector<E>(s); if (!el) throw new Error(`KEKA: no ${s}`); return el; };
export const esc = (s: unknown): string => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c] ?? c);
/** The element an event comes from, if it lies inside what the selector names. */
export const from = <E extends Element = HTMLElement>(e: Event, s: string): E | null => (e.target instanceof Element ? e.target.closest<E>(s) : null);

const begun = new WeakMap<Element, Set<string>>();
/** Start a part on each of its elements, once for each, however often the page is gone through. */
export function each<E extends Element = HTMLElement>(s: string, start: (el: E) => void): void {
  styled(() => $$<E>(s).forEach(el => {
    const done = begun.get(el) ?? new Set<string>();
    if (done.has(s)) return;
    begun.set(el, done.add(s)); start(el);
  }));
}

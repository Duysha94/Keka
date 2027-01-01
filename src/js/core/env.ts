// What the server tells the script (inc/scripts.php), and what the device is like.

/** Words the script says itself; each is edited in KEKA → Texts. */
export interface Words {
  added: string; add: string; remove: string; size: string; choose: string; sold: string; error: string; sending: string;
  thanks: string; bademail: string; pause: string; play: string; finale: string; lineup: string; close: string; prev: string;
  next: string; photo: string; view: string; lookOf: string;
}
interface Config { store: string; nonce: string; subscribe: string; text: Partial<Words> }

/** JSON the theme has written into the page; null if it is not there or cannot be read. Only a script element counts: in the
    text of a story anyone may give a paragraph the same class or id, a script only an administrator can put there. */
export function json<T>(selector: string, root: ParentNode = document): T | null {
  const el = [...root.querySelectorAll(selector)].find(x => x instanceof HTMLScriptElement && x.type === 'application/json');
  try { return el ? JSON.parse(el.textContent) as T : null; } catch { return null; }
}

const given = json<Partial<Config>>('#wp-script-module-data-\\@keka\\/core') ?? {};
const spare: Words = {
  added: 'Added', add: 'Add to bag', remove: 'Remove', size: 'Size', choose: 'Choose a size', sold: 'Sold out', error: 'Error',
  sending: 'Sending', thanks: '', bademail: '', pause: 'Pause', play: 'Play', finale: '', lineup: '', close: 'Close', prev: 'Previous',
  next: 'Next', photo: 'Photograph', view: 'View', lookOf: 'Look %1$s of %2$s, %3$s',
};
export const config = { store: given.store ?? '', nonce: given.nonce ?? '', subscribe: given.subscribe ?? '' };
export const T: Words = { ...spare, ...Object.fromEntries(Object.entries(given.text ?? {}).filter(([, v]) => v)) };

/** Reduced motion is asked for. */
export const RM = matchMedia('(prefers-reduced-motion: reduce)').matches;
/** A mouse or a trackpad, not a finger. */
export const FINE = matchMedia('(hover: hover) and (pointer: fine)').matches;
/** The data saver is on, or the line is very slow: nothing is fetched ahead. */
export const thrifty = (): boolean => { const c = navigator.connection; return !!c && (!!c.saveData || /(^|-)2g$/.test(c.effectiveType ?? '')); };
/** When the browser has nothing better to do. */
export const later = (f: () => void): void => { if ('requestIdleCallback' in window) requestIdleCallback(f, { timeout: 900 }); else setTimeout(f, 250); };

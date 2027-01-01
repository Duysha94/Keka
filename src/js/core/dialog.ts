// A window over the page. With back, the Back button of a phone closes it and stays on the page.
import { RM } from './env';
import { $, from } from './dom';

export interface Dialog { el: HTMLDialogElement; open(): void; close(): void }

export function dialog(el: HTMLDialogElement | null, back = false): Dialog | null {
  if (!el) return null;
  let opener: Element | null = null, step = false;
  const shut = (gone: boolean): void => {
    if (!el.open || el.classList.contains('is-closing')) return;
    if (step) { step = false; if (!gone) history.back(); }
    const done = (): void => { el.close(); document.body.classList.remove('lock'); if (opener instanceof HTMLElement || opener instanceof SVGElement) opener.focus({ preventScroll: true }); };
    if (RM) { done(); return; }
    el.classList.add('is-closing'); setTimeout(() => { el.classList.remove('is-closing'); done(); }, 300);
  };
  const close = (): void => shut(false);
  el.addEventListener('cancel', e => { e.preventDefault(); close(); });
  el.addEventListener('click', e => { if (from(e, '[data-close]') || e.target === el) close(); });
  if (back) addEventListener('popstate', () => { if (step) shut(true); });
  return {
    el, close,
    open() {
      opener = document.activeElement;
      if (!el.open) { el.showModal(); document.body.classList.add('lock'); if (back) { step = true; history.pushState({ keka: 'window' }, ''); } }
      $('.dlg-close', el)?.focus({ preventScroll: true });
    },
  };
}

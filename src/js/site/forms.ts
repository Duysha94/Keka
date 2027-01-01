// The newsletter field (when no plugin form is set), and links that choose the subject of a form.
import { $, $$, FINE, T, busy, config, from, need, press } from '../core';

export function newsletter(f: HTMLFormElement): void {
  const email = need<HTMLInputElement>('input[type=email]', f), out = need('.status', f), btn = need('button[type=submit]', f);
  const tell = (words: string, state: 'ok' | 'error'): void => { out.textContent = words; out.dataset.state = state; };
  f.addEventListener('submit', async e => {
    e.preventDefault();
    if (busy(btn)) return;
    if (!email.checkValidity()) { tell(T.bademail, 'error'); email.focus(); return; }
    out.textContent = '';
    try {
      await press(btn, async () => {
        const res = await fetch(config.subscribe, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ email: email.value, website: $<HTMLInputElement>('[name=website]', f)?.value ?? '' }) });
        if (!res.ok) throw new Error();
      }, '', T.sending);
      tell(T.thanks, 'ok'); email.value = '';
    } catch { tell(T.error, 'error'); }
  });
}

export function topics(): void {
  document.addEventListener('click', e => {
    const topic = from(e, 'a[data-topic]')?.dataset.topic, box = topic ? $('#enquiry') : null; if (!box) return;
    const same = (o: HTMLOptionElement): boolean => o.value === topic || o.text === topic;
    const list = $$<HTMLSelectElement>('select', box).find(s => [...s.options].some(same)), option = list && [...list.options].find(same); if (!option) return;
    // No "change" is sent: Contact Form 7 answers it by marking the empty fields above in red.
    list.value = option.value;
    // On a phone the field is left alone: the keyboard would cover the form before it is read.
    if (FINE) setTimeout(() => { $$<HTMLInputElement>('input:not([type=hidden]), textarea', box).find(i => i.offsetWidth && !i.value)?.focus({ preventScroll: true }); }, 60);
  });
}

// One press, one answer. What a button has done is said aloud to those who do not see it.
import { T } from './env';

const voice = document.createElement('p');
voice.className = 'vh voice'; voice.setAttribute('role', 'status'); document.body.append(voice);
const say = (words: string): void => { voice.textContent = ''; setTimeout(() => { voice.textContent = words; }, 60); };

interface State { word: string; busy: boolean; back: number }
const states = new WeakMap<Element, State>();
const wordOf = (btn: Element): ChildNode => { const n = btn.firstChild; if (!n) throw new Error('KEKA: a button without a word'); return n; };
const stateOf = (btn: Element): State => { let s = states.get(btn); if (!s) { s = { word: wordOf(btn).textContent ?? '', busy: false, back: 0 }; states.set(btn, s); } return s; };
export const busy = (btn: Element): boolean => states.get(btn)?.busy ?? false;

/** Give a button another word of its own, unless it is saying an answer just now. */
export function name(btn: Element | null, word: string): void {
  if (!btn) return;
  const s = stateOf(btn);
  if (s.busy) return;
  s.word = word; clearTimeout(s.back); wordOf(btn).textContent = word;
}

/** While the answer is on its way the button takes no second press; then it tells the result and, after three seconds, says its
 *  own word again. Without a word for the result the trouble is passed on to whoever pressed. */
export function press(btn: Element, job: () => Promise<unknown>, done: string, wait = ''): Promise<void> {
  const s = stateOf(btn), word = wordOf(btn);
  if (s.busy) return Promise.resolve();
  s.busy = true; clearTimeout(s.back);
  btn.setAttribute('aria-busy', 'true'); if (wait) word.textContent = wait;
  const end = (words: string): void => { s.busy = false; btn.removeAttribute('aria-busy'); word.textContent = words || s.word; if (words) { say(words); s.back = setTimeout(() => { word.textContent = s.word; }, 3000); } };
  return job().then(() => end(done), (err: unknown) => { end(done ? T.error : ''); if (!done) throw err; });
}

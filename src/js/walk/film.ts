// The film. The page asked for it while it was being read (video[data-k]); here it only changes when the screen turns. It
// shows itself once its first frame is really drawn, over the same frame as a still. With the data saver on, or reduced
// motion, the still stays and the film is fetched by its Play button.
import { RM, T, film as ready, need } from '../core';
import { UPRIGHT } from '../core/tokens';
import type { Films } from './data';

export interface Film { el: HTMLElement; kind(): 'mobile' | 'desktop'; seen(gone: boolean): void }

export function film(root: Element, files: Films): Film {
  const el = need('.film', root), video = need<HTMLVideoElement>('video', el), btn = need('.film-btn', el);
  const kind = (): 'mobile' | 'desktop' => (innerHeight > innerWidth * UPRIGHT && files.mobile ? 'mobile' : 'desktop');
  let wanted = !RM && !navigator.connection?.saveData, now = video.dataset.k ?? '', gone = false;

  const shown = (): void => { if (!el.classList.contains('live')) el.classList.add('live'); ready.now(); };
  const onFrame = (): void => { if ('requestVideoFrameCallback' in video) video.requestVideoFrameCallback(shown); else shown(); };
  video.addEventListener('playing', onFrame);
  video.addEventListener('timeupdate', () => { if (video.currentTime > 0) shown(); });
  video.addEventListener('error', ready.now);
  if (!video.paused && video.readyState > 2) onFrame();

  const sync = (): void => {
    if (wanted && !gone && video.src) video.play().catch(() => {}); else video.pause();
    btn.setAttribute('aria-pressed', String(!wanted)); btn.textContent = wanted ? T.pause : T.play;
  };
  const pick = (): void => {
    const k = kind();
    if (k !== now && (wanted || now)) {
      now = k;
      const src = files[k];
      if (src) { video.src = src; video.preload = 'auto'; }
    }
    if (!video.getAttribute('src')) ready.now();
    sync();
  };
  btn.addEventListener('click', () => { wanted = !wanted; pick(); });
  addEventListener('resize', pick);
  pick();
  return { el, kind, seen(is) { if (is !== gone) { gone = is; sync(); } } };
}

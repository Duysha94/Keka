// The scripts may come before the styles. Nothing is painted until the styles are here, but everything can be measured already,
// and wrongly: names of half their size, a footer that seems too tall. So whatever belongs to the page waits for the theme's
// styles, in the order it came. If they never come, the page goes on without them.
const sheets = [...document.querySelectorAll<HTMLLinkElement>('#keka-css, #keka-shop-css')];
const waiting: (() => void)[] = [];
let here = document.readyState === 'complete' || sheets.every(link => link.sheet);

export function styled(run: () => void): void {
  if (here) run(); else waiting.push(run);
}

if (!here) {
  // One part that fails does not stop the others.
  const go = (): void => { here = true; waiting.splice(0).forEach(run => { try { run(); } catch (e) { reportError(e); } }); };
  void Promise.all(sheets.filter(link => !link.sheet).map(link => new Promise(done => { link.addEventListener('load', done); link.addEventListener('error', done); }))).then(go);
  // One that failed before this file came tells nobody; the end of the loading does.
  document.addEventListener('readystatechange', () => { if (document.readyState === 'complete') go(); });
}

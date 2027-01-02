/* KEKA. On every page, and last of all: the parts of this page (walk, flight, rows…) have joined by now, so it can start. A part
   whose file comes later than this one is laid out as it joins. */
import { $, each, film, start, styled, watchReveals } from './core';
import { header } from './site/header';
import { photographs } from './site/photographs';
import { foot, runningLine } from './site/foot';
import { newsletter, topics } from './site/forms';
import { zoomable } from './site/zoomable';
import { curtain } from './site/curtain';

styled(() => {
  each('.top', header);
  each('.marq-in', runningLine);
  each('.foot', foot);
  each('form.notify:not(.find)', newsletter);
  topics();
  zoomable();
  if (!$('.walk')) film.now();
  each('.curtain', curtain);
  start();
  watchReveals();
  photographs();
  window.KEKA_ON = true;
});

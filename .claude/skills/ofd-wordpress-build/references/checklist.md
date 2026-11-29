# Acceptance checklist (every stage)

- [ ] Matches the prototype at 1440, 1024, 768, 390 px (side-by-side screenshots).
- [ ] No horizontal scroll at any width, no overlapping text (check header at 1361–1560 px).
- [ ] No photo, poster or video is cropped.
- [ ] UI black and white only; photos in original colour.
- [ ] All strings translatable; English page has no Ukrainian UI strings.
- [ ] Focus visible, dialogs close with Escape and return focus, contrast ≥ 4.5:1, touch targets ≥ 40 px.
- [ ] prefers-reduced-motion: no motion, slider paused, gallery strip scrollable by hand.
- [ ] Nonces, capability checks, sanitize/escape in every handler; rate limits on forms and cabinet codes.
- [ ] PHPCS (WordPress) and PHPStan clean; no PHP notices with WP_DEBUG on.
- [ ] Settings from "OFD → Керування" affect the page; defaults equal DEF_CFG.
- [ ] Nothing invented (facts, comments, quotes); placeholders in [brackets].
- [ ] Commit + short Russian report: done / checked / not checked / questions.

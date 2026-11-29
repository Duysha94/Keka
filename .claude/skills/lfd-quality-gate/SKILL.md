---
name: lfd-quality-gate
description: "Use at the START and END of any London Fashion Day change. Routes changed files to the checks that must run, and defines when work may be called DONE. Orchestration only - it contains no WordPress, design or security knowledge of its own, and defers to the upstream skills it names."
---

# LFD quality gate

This skill decides **which checks apply** and **when work is done**. It deliberately holds no
domain knowledge: every rule about WordPress, design, accessibility or security lives in the
upstream skills named below, and duplicating them here would create a second source of truth that
drifts.

## The one entry point

```bash
./tools/qa/verify.sh          # a normal change
./tools/qa/verify.sh --full   # before release or route activation
```

Run it. Do not describe what it would say.

## Three statuses, and they are not interchangeable

| | |
|---|---|
| **PASS** | the check ran and succeeded |
| **FAIL** | the check ran and found something |
| **BLOCKED** | the check could not run — with the exact reason |

**BLOCKED is not PASS.** If a tool is unavailable, say so and say why. Never substitute your own
reasoning for a check a tool could have performed objectively.

## Routing by what changed

| Changed | Must run |
|---|---|
| any PHP | `wordpress-router` → `php -l` → PHPCS → PHPCompatibilityWP → PHPStan → `tests/php` |
| REST, auth, capabilities, admin | `wp-rest-api`, `wp-abilities-api`, `security-guidance`; permission + privacy tests; `claude-security` before activation |
| CSS, HTML, components | `frontend-design-review`; Playwright; axe; visual regression across 1440/1180/834/390/320 |
| JavaScript | ESLint; browser tests; no uncaught console errors; keyboard and reduced-motion tests if behaviour changed |
| theme architecture, `theme.json`, templates | `wp-project-triage`, `wp-block-themes`; Theme Check; real WordPress integration |
| plugin code | `wp-plugin-development`; Plugin Check |
| release packaging | `./tools/qa/verify.sh --full`, including release ZIP verification |

After any meaningful subsystem: `/code-review`, plus the `pr-review-toolkit` agents —
`code-reviewer`, `pr-test-analyzer`, `silent-failure-hunter`; add `type-design-analyzer` when
schema, types or the domain model changed, and `comment-analyzer` when docs or comments did.
A review must read the **actual diff**. An implementation summary is not a review.

Large new subsystems use `feature-dev`. A small CSS fix does not.

## Two standing constraints

**Approved design is the source of truth.** `frontend-design` and `frontend-design-review` are
reviewers and implementation assistants on already-approved surfaces — Header, Homepage, Gallery,
News. They review fidelity to the approved LFD implementation. They do not propose a new visual
concept for those surfaces, and neither generic design guidance nor a design skill's aesthetic
preference overrides an approved capture. On genuinely unresolved surfaces they may design.

**Visual baselines are never updated silently.** A screenshot baseline changes only when the
visual change was actually approved, as its own deliberate act. A baseline refreshed to make a
red test green is a regression that reports success.

## Precedence when rules conflict

1. Project LFD rules — `CLAUDE.md`, `AGENTS.md`, `docs/architecture-boundaries.md`
2. Official WordPress guidance — the `wp-*` skills
3. Official Anthropic and Microsoft tooling
4. Verified community skills
5. Generic model judgement

## Definition of done

A subsystem is DONE only when every applicable gate is PASS. One applicable FAIL means not done.
A BLOCKED gate means the work is unverified in that dimension, and that must be stated plainly
rather than rounded up.

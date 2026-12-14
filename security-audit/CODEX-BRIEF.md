# Reviewer brief: independent, read-only audit of the TourBook release candidate

Entry point for the reviewer. Everything you need is in this package; you do not need our conversation. Version and commit: `COMMIT.txt` (plugin 1.3.80, debrief-v36, commit hashes inside).

## Rules (read-only)
- Do not merge, push, open or comment on pull requests, or change any branch, especially `main`. Work on the unzipped package.
- No credentials are provided or needed. If you find a credential or personal data in code, docs or history, report it; do not use it. The private data repo `app-data` and the live website are out of reach and out of scope.
- Do not fix anything and do not run a new development pass: report only.
- Never dismiss a user-reported bug solely because the source code looks correct or the existing tests pass. Attempt to reproduce the actual user experience first. If you cannot reproduce it from the package, list it as Inferred with what you would need.

## Read in this order
1. `AGENTS.md` (rules, commands, links) and this brief.
2. `HANDOVER.md`: release candidate and repository-vs-production differences, system overview verified against the code, security handover, test inventory, **known issues**, deployment and rollback.
3. `docs/invariants.md`: the rules every change must preserve, each with its enforcement point. Check whether the code really enforces them.
4. `SECURITY-AUDIT.md` (first audit, plugin 1.3.44), `SECURITY-LIMITATIONS.md` (accepted risks), `TEST-RESULTS.md`, `STYLE_GUIDE.md`, `CLAUDE.md`, `docs/`, `CHANGELOG.md`.
Source: `source/` (repository tree and `tourbook-1.3.80.zip`). Tests: `tests/`. Raw outputs: `artifacts/`.

## Scope: audit everything relevant
1. Security: XSS, injection, CSP, credentials, sync, photo and GPX handling, the `photo-ack` route, admin-post actions (capability, nonce), escaping, Elementor layout edits.
2. Privacy: private fields never public (`tourbook_debrief_public()`), GPS trimming, photo metadata, data sent to swisstopo, Overpass, Nolio.
3. Correctness and data integrity: merge and sync (`schema.js mergeTours`), import and re-import, multi-day stages, passes, FIT parsing, activity counting, anything that loses or corrupts data.
4. Design consistency against `STYLE_GUIDE.md`: Gutenberg editor, Elementor, published page, phone. Compare the CSS (`tourbook.css`, `tourbook-editor.css`, `tourbook-tokens.css`) and the pattern markup (`includes/clean-page.php`, `patterns/`) with the guide.
5. Accessibility: headings, alt text, contrast (for example `#6B6B6B` on white), keyboard and focus, touch targets.
6. SEO and structured data (`includes/seo.php`, `docs/seo.md`).
7. Performance (assets, fonts, images, scripts, maps).
8. Backward compatibility of existing single-day and Elementor-based tours.
9. Documentation accuracy: every claim in `CLAUDE.md`, `docs/`, runbook, changelog, style guide against the code.
10. Tests: what they prove and miss; gaps; misleading checks.
11. Maintainability: fragile selectors, duplication, dead code, load order.
12. Deployment, rotation, recovery and hosting assumptions (`HANDOVER.md` section 8, `docs/runbook.md`, `docs/hosting.md`).

## Out of scope (accepted or intentional)
The accepted risks in `SECURITY-LIMITATIONS.md` (do not repeat them unless worse than described); WordPress core, Elementor and theme code; hosting, DNS, denial of service; Strava (deliberately unused). Styling values are the owner's decision: report inconsistencies and options, not a new design.

## What can be checked from the package and what cannot
Static: code, markup, CSS, tests, docs. Needs a live WordPress or browser: real rendering in Gutenberg, Elementor and the published page, Imagick, Safari, real GitHub/Nolio/swisstopo/Overpass, hosting. Say when you could not verify something; never present a guess as a finding.

## Tests
Commands and results: `AGENTS.md` and `HANDOVER.md` section 6. Run on the reviewed state: schema 102, browser 80, browser-extra 56, plugin plain-php 44 / 40 / 20 / 4, all passing; `php -l` clean. The WordPress-based suites were **not** run here (no WordPress); if you can provide WordPress 6.2+, run them and say so.

## Report format
One Markdown file, a summary table first, ranked by severity. Per finding: **Severity** (Critical, High, Medium, Low, Info), **Category** (scope item 1-12), **Location** (`path:line` at the reviewed commit), **Evidence or reproduction** (steps, snippet or failing test with synthetic data; for style the rule and the guide value it contradicts), **Impact**, a one or two line **suggested fix**, and **Verified** or **Inferred**. List what you reviewed and what you did not. Also state your overall view of whether the release candidate is fit to enter maintenance mode, and what you would require first.

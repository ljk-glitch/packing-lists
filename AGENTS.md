# AGENTS.md (for Codex and other review agents)

Personal mountain-documentation ecosystem: static apps (this repo, GitHub Pages), WordPress plugin `tourbook-wp/tourbook/`, private data repo `ljk-glitch/app-data` (not here). Owner: Loris. Detail lives in the linked files; do not expect it here.

## Your role in the audit
Read-only. Do not merge, push, open or comment on pull requests, or change `main`. Report findings as described in `security-audit/CODEX-BRIEF-*.md`. Rank them and mark each Verified or Inferred.

## Rules that must hold
- Full list with enforcement points: [docs/invariants.md](docs/invariants.md). Project rules: [CLAUDE.md](CLAUDE.md).
- Private debrief fields never become public; only `tourbook_debrief_public()` (`includes/import.php`) crosses. Imported tours stay drafts.
- Nolio is the data source; never Strava data. No credentials, tokens or real records in code, tests, docs or logs.
- Styling values come from [STYLE_GUIDE.md](STYLE_GUIDE.md); a review reports inconsistencies, it does not invent values.
- Never dismiss a user-reported bug solely because the source code looks correct or the existing tests pass. Attempt to reproduce the actual user experience first.
- Statements are tagged Implemented / Planned / Unverified. Hosting facts that cannot be seen are Unverified.

## Security boundaries
Browser-stored sync token on a shared origin, CSP, private repo check, photo inbox, importer allowlist, admin-post actions: [security-audit/SECURITY-LIMITATIONS.md](security-audit/SECURITY-LIMITATIONS.md), [docs/security.md](docs/security.md), [docs/privacy.md](docs/privacy.md).

## Test commands (repository root)
```sh
node tests/schema.test.js
node tests/browser.test.js           # Playwright + Chromium + exiftool
node tests/browser-extra.test.js
php tourbook-wp/tests/clean-page-checks.php
php tourbook-wp/tests/cycling-checks.php
php tourbook-wp/tests/multiday-checks.php
php tourbook-wp/tests/photo-ack-checks.php
find tourbook-wp/tourbook -name '*.php' -exec php -l {} \;
```
Suites that need a real WordPress (`security-checks.php`, `privacy-checks.php`, `webp-checks.php`, `wp-handoff-checks.php`, `seo-fixtures.php`) and what was and was not run: [security-audit/TEST-RESULTS.md](security-audit/TEST-RESULTS.md). Do not edit tests to make them pass.

## Where to read
Overview, release candidate, known issues, deployment: [security-audit/HANDOVER.md](security-audit/HANDOVER.md). Architecture: [docs/architecture.md](docs/architecture.md). Plugin: [docs/tourbook-plugin.md](docs/tourbook-plugin.md). Debrief app: [docs/debrief-app.md](docs/debrief-app.md). Data formats: [docs/data-formats.md](docs/data-formats.md). Runbook: [docs/runbook.md](docs/runbook.md). Hosting (mostly unverified): [docs/hosting.md](docs/hosting.md). History: [CHANGELOG.md](CHANGELOG.md).

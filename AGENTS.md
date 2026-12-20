# AGENTS.md

Instructions for any AI agent or developer (provider-neutral). Owner: Loris. Personal mountain-documentation ecosystem for loriskaufmann.ch: static apps (this repo, served by GitHub Pages), the WordPress plugin `tourbook-wp/tourbook/`, and the private **data** repo `ljk-glitch/app-data` (user data only, never code or docs about its content). Start with [docs/README.md](docs/README.md); do not expect detail here.

## Where things are
| Need | File |
|---|---|
| What is planned, implemented, deployed, verified (with evidence) | [docs/CURRENT_STATE.md](docs/CURRENT_STATE.md) |
| Components, data flow app-data → WordPress, contracts | [docs/architecture.md](docs/architecture.md), [docs/data-formats.md](docs/data-formats.md) |
| Local setup, tests, release, rollback, backups, rotation | [docs/OPERATIONS.md](docs/OPERATIONS.md), [docs/runbook.md](docs/runbook.md) |
| Decisions and rationale | [docs/decisions.md](docs/decisions.md) |
| Open items, owner checks, next steps | [docs/HANDOFF.md](docs/HANDOFF.md) |
| Invariants (rules every change must keep) | [docs/invariants.md](docs/invariants.md) |
| Plugin / debrief app / other apps | [docs/tourbook-plugin.md](docs/tourbook-plugin.md), [docs/debrief-app.md](docs/debrief-app.md), [docs/other-apps.md](docs/other-apps.md) |
| Security, privacy, hosting (mostly unverified), SEO, design | [docs/security.md](docs/security.md), [docs/privacy.md](docs/privacy.md), [docs/hosting.md](docs/hosting.md), [docs/seo.md](docs/seo.md), [docs/design-system.md](docs/design-system.md), [STYLE_GUIDE.md](STYLE_GUIDE.md) |
| Tests and limitations | [tests/README.md](tests/README.md), [security-audit/TEST-RESULTS.md](security-audit/TEST-RESULTS.md), security-audit/SECURITY-LIMITATIONS.md (private, see [security-audit/README.md](security-audit/README.md)) |
| Public tools (separate-origin copy of Packing Lists and Gel Lab) | [docs/public-tools.md](docs/public-tools.md) |
| Plans, history | [docs/roadmap.md](docs/roadmap.md), [CHANGELOG.md](CHANGELOG.md) |

Names are case-sensitive in Git but macOS treats `Architecture.md` and `architecture.md` as the same file: never add a file whose name differs only by case.

## Rules
1. **Docs and changelog in the same PR** as any change to architecture, data models, APIs, security, configuration or workflows. Update the matching file in `docs/` and `CHANGELOG.md`; link instead of copying.
2. Tag statements Implemented / Planned / Unverified (and "Open PR" for unmerged work); live-site facts that Git cannot show are **owner-reported** or **Unverified**. Never state hosting facts you cannot see.
3. Privacy: debrief private fields (partners, group, decisions, reasons, story, lessons) never become public. The importer allowlist is `tourbook_debrief_public()` ([data-formats.md](docs/data-formats.md)). Ski tours are shown untrimmed by Loris's choice; summer tracks are trimmed.
4. Secrets: no tokens, keys, WordPress credentials, private configuration or real debrief data in code, tests, docs, PRs or chat. Plugin tokens live in `wp-config.php` (`TOURBOOK_GITHUB_TOKEN`, `TOURBOOK_NOLIO_TOKEN`), read-only. See [docs/security.md](docs/security.md).
5. Never use Strava data. Tracks come from Nolio.
6. Apps are static, no build (the only script is `scripts/build-public.js`, which derives the public copy of Packing Lists and Gel Lab; never fork their code, see [docs/public-tools.md](docs/public-tools.md)). Debrief uses separate modules; the personal apps share `sync.js`. Bump the app's `sw.js` cache name; each app deletes only its own cache prefix. New app: [docs/other-apps.md](docs/other-apps.md).
7. Plugin: bump the version in `tourbook.php` and `readme.txt`, rebuild CSS and zip ([docs/runbook.md](docs/runbook.md)). Design: content 640 px, wide 850 px, lowercase headings, no nav bar, no Instagram feed, make things editable in widgets.
8. **Merging to `main` publishes the apps: never merge without Loris's explicit go-ahead.** Agents have no access to WordPress, Plesk or DNS and must not deploy or change the live site, hosting or DNS.
9. **Always name versions.** Every file or zip handed over carries its version in the name (`tourbook-1.3.92.zip`, never `tourbook.zip`); every hand-off message states the version. Lint every PHP file of the final zip. Keep [STYLE_GUIDE.md](STYLE_GUIDE.md) in step with the CSS; no new styling decisions without Loris's approval. Unknown values (colour, size, spacing): ask or read from his data, never guess.
10. **Data before fixes on the live site.** For a live bug first make it observable (version line, editor badge, Elementor layout overview, console output, error log, screenshots), ask Loris for that data, then fix. A shipped guess is marked **Unverified**. See [runbook](docs/runbook.md#debugging-the-live-site).
11. **Reproduce before dismissing.** Never dismiss a user-reported bug because the code looks correct or tests pass. If it cannot be reproduced here (no WordPress, no device), say so and ask for observable data; do not conclude "works as designed".
12. Repo is public (GitHub Pages serves the root): no private infrastructure details, credentials or personal data. Never enter a new credential into an old app version.
13. **Releases.** Every plugin zip handed over is load-tested (installed in a disposable WordPress, not only `php -l`): a lost `require` line once broke 1.3.64 to 1.3.73. Released zips and audit evidence are archived as GitHub Release assets with SHA256 sums in a private release repo (see [OPERATIONS.md](docs/OPERATIONS.md)), never in this repo.

## Test commands (repository root)
```sh
node tests/schema.test.js
node tests/stabilization.test.js
node tests/browser.test.js            # Playwright Chromium + exiftool
node tests/browser-extra.test.js
for t in clean-page clean-title cycling design multiday photo-ack; do php tourbook-wp/tests/$t-checks.php; done
node tourbook-wp/tests/intro.test.js; node tourbook-wp/tests/title.test.js
find tourbook-wp/tourbook -name '*.php' -exec php -l {} \;
```
Suites that need a disposable WordPress (`security-checks`, `privacy-checks`, `webp-checks`, `wp-handoff-checks`, `stabilization-checks`, `legacy-init-checks`, `gallery.test.js`) and what was and was not run: [docs/OPERATIONS.md](docs/OPERATIONS.md#tests), [security-audit/TEST-RESULTS.md](security-audit/TEST-RESULTS.md). Several PHP tests delete data: disposable WordPress only. Do not edit tests to make them pass.

## Process
Branch from `main`, change the smallest thing, run the relevant tests, update docs and changelog, open a PR, wait for approval. Do not refactor unrelated code or add features that do not solve a real problem. Keep progress reports short.

## Review agents (Codex-style audits)
Read-only: do not merge, push, open or comment on pull requests. Report ranked findings, each marked Verified or Inferred (audit material is private, see [security-audit/README.md](security-audit/README.md)); ask Loris for it.

## Follow-up reminders (Todoist)

If you have the Todoist connector, set follow-up reminders yourself whenever a conversation involves a later check-in (for example a follow-up 7 days after a mail). Search first to avoid duplicates, link back to the PR, doc or thread, never put secrets or mail contents in a task, never complete or delete tasks, and tell Loris in one line what you set. The full rule is [`AGENTS.md` section 9 in personal-systems-docs](https://github.com/ljk-glitch/personal-systems-docs/blob/main/AGENTS.md#9-follow-up-reminders-todoist) (PR 29 until merged).

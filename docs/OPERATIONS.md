# Operations

Short front page. Step-by-step procedures are in [runbook.md](runbook.md); do not duplicate them here. Anything on the live server (WordPress, Plesk, DNS) is done by Loris, not by an agent.

## Local setup
- Apps: static files, no build. Serve the repo root with any static server (`python3 -m http.server`) and open `/debrief/`, `/apps/` etc. Needs HTTPS or localhost for service workers.
- Plugin: PHP 8.x. `tourbook-wp/tourbook/` is the plugin folder. Several PHP tests need a **disposable** WordPress at `/tmp/wp` (they delete posts, files, options); never point them at a real site. Setup and replay: security-audit/1.3.81/EVIDENCE-README.md (private, see [security-audit/README.md](../security-audit/README.md)).

## Tests
Commands: [AGENTS.md](../AGENTS.md#test-commands-repository-root). Run on 2026-12-14 at `33db4fb` in a Linux sandbox (Node 22, PHP 8.3):

| Suite | Result |
|---|---|
| `tests/schema.test.js`, `tests/stabilization.test.js` | pass |
| `php -l` on every plugin PHP file | clean |
| `clean-page`, `clean-title`, `cycling`, `design`, `multiday`, `photo-ack` checks (plain PHP) | pass |
| `tourbook-wp/tests/intro.test.js`, `title.test.js` | pass |
| `tests/browser.test.js` | first checks pass; run did not finish here (needs `exiftool` and the Nolio host, blocked in this sandbox): **not verified** |
| `tests/browser-extra.test.js` | **not run** |
| `stabilization-checks`, `legacy-init-checks`, `gallery.test.js`, `security`/`privacy`/`webp`/`wp-handoff` checks | **not run**: need a disposable WordPress |
| Results of the Codex audit and earlier runs | [security-audit/TEST-RESULTS.md](../security-audit/TEST-RESULTS.md) |

There is no CI. Run the relevant suites before proposing a merge.

## Release
- Apps: merge to `main` publishes via GitHub Pages; needs Loris's explicit go-ahead. Bump the app's `sw.js` cache name. After release close old tabs, open the app online, check the version, then test offline ([runbook](runbook.md#change-process-all-code)).
- Plugin: bump version (`tourbook.php`, `readme.txt`), rebuild CSS and zip, lint every PHP file of the zip, name the zip with its version, keep a copy in the project files; Loris uploads it ([runbook](runbook.md#release-and-install-the-plugin)).

## Rollback
- Plugin: reinstall the previous `tourbook-<version>.zip` (see [CURRENT_STATE](CURRENT_STATE.md#versions) for which are safe). Take a hosting backup first.
- Apps: revert the merge on `main`; users reload online. Never clear Safari website data (loses tours); on a stuck cache use Cmd+Option+R on Mac ([runbook](runbook.md#debrief-app-stuck-on-an-old-version)).

## Backups
- Debrief: JSON export from the app (Data tab); the private `app-data` repo keeps a Git history of each sync file.
- WordPress: full backup = database + uploads + plugin + `wp-config.php` ([runbook](runbook.md#back-up-and-restore)). Backup schedule and restore tests on the host: **Unverified**.
- Release zips and evidence archives are **not in Git** (git-ignored); they live in the project files. They are archived in the private release repo `ljk-glitch/tour-book-releases` (Release assets plus SHA256 sums, README lists versions and evidence). **Implemented:** repo with README (v1.3.79, v1.3.80, v1.3.81, v1.3.92 listed); **Unverified:** the release assets are uploaded by the owner with a prepared script, because agent sessions cannot create releases. Debrief exports are never archived there (personal data).

## Credentials
Rotation procedure: [runbook](runbook.md#rotate-tokens). Rotation dates are tracked privately, not in this repo.

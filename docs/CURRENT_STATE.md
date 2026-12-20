# Current state

Snapshot **2026-12-15** (after `main` `a0d8187`, PR 70). Single place for "what is true now"; detail lives in the linked files. Tags: see [README](README.md#status-legend). **Owner-reported** = Loris said so in the project chat; Git cannot show it. Update this file in every PR that changes a version or deployment fact.

## Versions

| Item | State | Evidence |
|---|---|---|
| Plugin on `main` | **1.3.92** (Implemented, merged) | `tourbook.php` header and `readme.txt` Stable tag; PR 66 and 68 merged into `33db4fb` |
| Plugin on the live site | **1.3.92, owner-reported live, 14 Dec 2026** (Unverified from Git) | Loris installed `tourbook-1.3.92.zip` (file in the project files, git-ignored) |
| Debrief app | `debrief-v38` (PR 70, races in the Nolio browser; Implemented, merged) | `debrief/sw.js` `CACHE`; the live Pages site served `debrief-v38` and plugin 1.3.92 files when checked 2026-12-15 (Verified) |
| Previous plugin versions kept for rollback | 1.3.91 and earlier zips, notably `tourbook-1.3.82.zip`, `-1.3.81.zip`, `-1.3.80.zip` | project files (git-ignored); 1.3.80 is safe to go back to because option `tourbook_copied_pages_fixed_2` is present (owner-reported). Do not downgrade past 1.3.80 |
| 1.3.81 release | Codex-audited candidate (652 assertions, PR 63), merged; installed live then smoke-tested by Loris 14 Dec 2026 (owner-reported) | security-audit/1.3.81/README.md (private, see [security-audit/README.md](../security-audit/README.md)), owner checklist (private, see [security-audit/README.md](../security-audit/README.md)) |
| Open pull requests | public tools build (Packing Lists and Gel Lab, separate origin; not deployed, see [public-tools.md](public-tools.md)); otherwise none known for code (check GitHub; this file may lag) | |

## Planned / implemented / deployed / verified

| Area | Implemented | Deployed | Verified |
|---|---|---|---|
| Debrief app, Packing Lists, Gel Lab, Race Notes, `/apps/`, `/sync/` | yes | GitHub Pages from `main` (Unverified from here) | `schema`, `stabilization`, `browser*` tests (see [OPERATIONS](OPERATIONS.md#tests)) |
| Plugin import from `app-data` (allowlist, drafts only), photo inbox, GPX/topo, clean page, patterns, intro widget, SEO | yes | live 1.3.92, owner-reported | plain-PHP and Node suites pass locally; WordPress-dependent suites last run in the Codex audit, not re-run for 1.3.82-1.3.92 |
| Owner acceptance checks R01-R06, A14 | A14 needed a fix: races failed in the Nolio browser (competitions have no `start_city`), fixed as `debrief-v38` (PR 70) | n/a | all passed, owner-reported 14-15 Dec 2026 (R02: no public copy; A14: fewer than 100 competitions, totals match, races shown after the fix) |
| Automated backups with restore tests, tour export independent of WordPress | **Planned** ([roadmap](roadmap.md)) | | |
| CI | none. Tests run by hand | | |
| Hosting, DNS, PHP handler, cron, backups on the server | **Unverified** ([hosting.md](hosting.md)) | | |

## Facts reported by the owner (installed state, 14 Dec 2026, versions only)
WordPress 7.2, theme Ipsum 1.0, Elementor and Pro 4.4.3, PHP 8.2 fpm, MariaDB 10.6, Imagick present, no opcode cache, Wordfence, Classic Editor. No staging copy; 1.3.81 was tested on the live site after a hosting backup and a Debrief JSON export. Private infrastructure paths are deliberately not recorded in this public repo.

## Known issues
- Gutenberg picker lacks the XS size (workaround `tb-date` / `tb-t-xs`; accepted by Loris).
- Tours that lost their "built with Elementor" mark show no title via the front-end Elementor link; opening Elementor from the block editor restores it (owner-observed, not a regression).
- Older documents still describe past states as "Open PR" in historical changelog entries; the status in this file wins.

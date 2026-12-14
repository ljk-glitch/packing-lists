# CLAUDE.md

Personal mountain-documentation ecosystem for loriskaufmann.ch. Static apps (this repo, GitHub Pages) + WordPress plugin `tourbook-wp/tourbook/` + private data repo `ljk-glitch/app-data`. Start at [docs/README.md](docs/README.md).

## Rules

1. **Docs and changelog in the same PR** as any change to architecture, data models, APIs, security, configuration or workflows. Update the matching file in `docs/` and `CHANGELOG.md`; link from here instead of copying.
2. Mark statements as Implemented / Planned / Unverified (and "Open PR" for unmerged work). Never state hosting facts you cannot see.
3. Privacy: debrief private fields (partners, group, decisions, reasons, story, lessons) must never become public. The importer allowlist is `tourbook_debrief_public()`; see [docs/data-formats.md](docs/data-formats.md). Ski tours are shown untrimmed by Loris's choice; summer tracks are trimmed.
4. Secrets: no tokens, keys or real debrief data in code, tests, docs, PRs or chat. Plugin tokens go in `wp-config.php` (`TOURBOOK_GITHUB_TOKEN`, `TOURBOOK_NOLIO_TOKEN`), read-only. See [docs/security.md](docs/security.md).
5. Never use Strava data. Tracks come from Nolio.
6. Apps are static and require no build. Debrief uses separate modules and the personal apps share sync.js. Bump the app's `sw.js` cache name; each app deletes only its own cache prefix. New app: see [docs/other-apps.md](docs/other-apps.md).
7. Plugin: bump version in `tourbook.php` and `readme.txt`, rebuild CSS and zip ([docs/runbook.md](docs/runbook.md)). Design: content 640 px, wide 850 px, lowercase headings, no nav bar, no Instagram feed, make things editable in widgets.
8. Merging to `main` publishes the apps: wait for Loris's explicit go-ahead. Claude has no access to WordPress, Plesk or DNS.
9. Released baseline on `main`: debrief `debrief-v36`, plugin 1.3.81 / `debrief-v37` (Codex-audited, PR 63), **installed on the live site and smoke-tested by Loris on 2026-12-14 (owner-confirmed; the remaining owner checks are open)**; before it 1.3.80 (PR 60, 61). Plugin 1.3.82 (tour title on the clean page, title block styling, topo colour per activity) approved and installed by Loris 2026-12-14 (owner-reported). **Open PR, not installed:** plugin 1.3.86 (pre-loaded intro text window and strip lines in topo colour, PR 68, stacked on PR 66) and 1.3.83 (logo and title block in one section in the built-in design). Earlier 1.3.81 notes (local verification only, [checklist](docs/release-1.3.81-owner-checklist.md), [record](security-audit/1.3.81/README.md)). Rollback pair: `tourbook-1.3.82.zip` (live) and `tourbook-1.3.81.zip` (previous). `tourbook-1.3.80.zip` is also kept (going back to it is safe: flag `tourbook_copied_pages_fixed_2` present, owner-reported); all in the project files. Codex's 1.3.80 snapshot is byte-identical to `main` `dbfa260` (verified). Public repo: no private infrastructure details, credentials or personal data in docs. Credentials rotated every six months (last 9 Dec 2026, next about 9 Jun 2027, [docs/security.md](docs/security.md)); never enter a new credential into an old app version. Test evidence and accepted risks: [security-audit/](security-audit/); current operational contract: [docs/stabilization.md](docs/stabilization.md).

10. **Always name versions.** Every file or zip handed over carries its version in the name (`tourbook-1.3.52.zip`, never `tourbook.zip`), and every hand-off message states the version. Lint every PHP file of the final zip before handing it over ([docs/runbook.md](docs/runbook.md)). Styling values: keep [STYLE_GUIDE.md](STYLE_GUIDE.md) in step with the CSS; no new styling decisions without Loris's approval.

11. **Data before fixes on the live site.** Claude cannot see WordPress, so for a bug there: first make the problem observable (version line, editor badge, Elementor layout overview, console output, error log, screenshots), ask Loris for that data, then fix. No speculative fixes shipped as if they were solutions; if a guess is shipped, say so and mark it **Unverified**. See [docs/runbook.md](docs/runbook.md#debugging-the-live-site).

12. **Reproduce before dismissing.** Never dismiss a user-reported bug solely because the source code looks correct or the existing tests pass. Attempt to reproduce the actual user experience first. If it cannot be reproduced here (no WordPress, no device), say so and ask for observable data (rule 11); do not conclude "works as designed".

## Where things are

| Need | File |
|---|---|
| Components and diagrams | [docs/architecture.md](docs/architecture.md) |
| Plugin internals | [docs/tourbook-plugin.md](docs/tourbook-plugin.md) |
| Debrief app | [docs/debrief-app.md](docs/debrief-app.md) |
| Hosting (mostly unverified) | [docs/hosting.md](docs/hosting.md) |
| Operations | [docs/runbook.md](docs/runbook.md) |
| Design, privacy, SEO | [docs/design-system.md](docs/design-system.md), [docs/privacy.md](docs/privacy.md), [docs/seo.md](docs/seo.md) |
| Tests and limitations | [security-audit/TEST-RESULTS.md](security-audit/TEST-RESULTS.md), [security-audit/SECURITY-LIMITATIONS.md](security-audit/SECURITY-LIMITATIONS.md), [tests/README.md](tests/README.md) |
| Exact style values (confirmed vs unresolved) | [STYLE_GUIDE.md](STYLE_GUIDE.md) |
| Invariants (rules every change must keep) | [docs/invariants.md](docs/invariants.md) |
| Release handover for the independent audit | [security-audit/HANDOVER.md](security-audit/HANDOVER.md), [AGENTS.md](AGENTS.md) |
| Plans and rationale | [docs/roadmap.md](docs/roadmap.md), [docs/decisions.md](docs/decisions.md) |

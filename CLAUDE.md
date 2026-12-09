# CLAUDE.md

Personal mountain-documentation ecosystem for loriskaufmann.ch. Static apps (this repo, GitHub Pages) + WordPress plugin `tourbook-wp/tourbook/` + private data repo `ljk-glitch/app-data`. Start at [docs/README.md](docs/README.md).

## Rules

1. **Docs and changelog in the same PR** as any change to architecture, data models, APIs, security, configuration or workflows. Update the matching file in `docs/` and `CHANGELOG.md`; link from here instead of copying.
2. Mark statements as Implemented / Open PR / Planned / Unverified. Never state hosting facts you cannot see.
3. Privacy: debrief private fields (partners, group, decisions, reasons, story, lessons) must never become public. The importer allowlist is `tourbook_debrief_public()`; see [docs/data-formats.md](docs/data-formats.md). Ski tours are shown untrimmed by Loris's choice; summer tracks are trimmed.
4. Secrets: no tokens, keys or real debrief data in code, tests, docs, PRs or chat. Plugin tokens go in `wp-config.php` (`TOURBOOK_GITHUB_TOKEN`, `TOURBOOK_NOLIO_TOKEN`), read-only. See [docs/security.md](docs/security.md).
5. Never use Strava data. Tracks come from Nolio.
6. Apps: single-file, no build. Bump the app's `sw.js` cache name; each app deletes only its own cache prefix. New app: see [docs/other-apps.md](docs/other-apps.md).
7. Plugin: bump version in `tourbook.php` and `readme.txt`, rebuild CSS and zip ([docs/runbook.md](docs/runbook.md)). Design: content 640 px, wide 850 px, lowercase headings, no nav bar, no Instagram feed, make things editable in widgets.
8. Merging to `main` publishes the apps: wait for Loris's explicit go-ahead. Claude has no access to WordPress, Plesk or DNS.
9. Open PRs 32 and 33 (unmerged; 33 = safety disclaimer, plugin 1.3.45). Public repo: no private infrastructure details, credentials or personal data in docs. Credential rotation every six months is planned ([docs/security.md](docs/security.md)). Open PR 32 (debrief security hardening) is unmerged; check `docs/` "Open PR" notes before touching sync, debrief, photos or the photo REST route.

## Where things are

| Need | File |
|---|---|
| Components and diagrams | [docs/architecture.md](docs/architecture.md) |
| Plugin internals | [docs/tourbook-plugin.md](docs/tourbook-plugin.md) |
| Debrief app | [docs/debrief-app.md](docs/debrief-app.md) |
| Hosting (mostly unverified) | [docs/hosting.md](docs/hosting.md) |
| Operations | [docs/runbook.md](docs/runbook.md) |
| Design, privacy, SEO | [docs/design-system.md](docs/design-system.md), [docs/privacy.md](docs/privacy.md), [docs/seo.md](docs/seo.md) |
| Plans and rationale | [docs/roadmap.md](docs/roadmap.md), [docs/decisions.md](docs/decisions.md) |

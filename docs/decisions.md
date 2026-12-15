# Architectural decisions

Short records: decision, rationale, trade-off. Dates are 2026 unless noted. Status tags: see [README](README.md#status-legend).

| # | Decision | Why | Trade-off |
|---|---|---|---|
| 1 | Tour book is a **WordPress plugin**, not a theme (Dec 5) | Survives theme changes; the site already runs WordPress + Elementor | Depends on WordPress/Elementor behaviour; Elementor tested only against a stub in the cloud |
| 2 | Apps are **static, single-file, no build**, hosted on GitHub Pages, used offline | Zero server cost, works as iPhone bookmark, easy for any agent to edit | Large files, no module reuse, no CI/tests on `main`; Safari may clear storage |
| 3 | **Code is public, data is private**: separate private repo `app-data` | The apps are served from a public repo through Pages; user data must not be public | Token on every device and readable by scripts on the shared origin; the cloud copy is treated as untrusted |
| 4 | **Local-first** with GitHub as sync/backup (one JSON file per app; Git history as versions) | Works offline, no own backend, free versioning | Merge is per record with tombstones for tours; other apps merge per key |
| 5 | **Tracks come from Nolio, never Strava** (Dec 7) | Strava API terms restrict showing data to others | Needs Nolio; watch logs ski tours as XC, owner re-labels |
| 6 | Importer is an **allowlist**; imports are **drafts only** (Dec 8, "automatic import" chosen) | Private reflections can never leak by accident; owner reviews | Raw file still reaches PHP memory; owner must publish manually |
| 7 | Plugin **pulls** from GitHub with a **read-only token** (no push endpoint from the app) | Smaller attack surface, no inbound endpoint, works on restricted hosting | Latency (daily/hourly WP-cron); depends on cron and outbound HTTPS |
| 8 | Token in `wp-config.php` constant preferred over DB option | Keeps the secret out of backups of the database and the admin UI | Needs file access to the host |
| 9 | **Private full track in the database, public GPX derived** from privacy-cut points; summer tracks trimmed (200 m + private places), **ski tours untrimmed** (owner's choice) | Protects home/parking while keeping ski routes useful | Ski start points are public by choice |
| 10 | Photos re-encoded on the phone, location stripped again on the server, fail closed | Two independent barriers against GPS leaks | Imagick path untested in cloud; plain-PHP fallback |
| 11 | Photos travel through a **`photo-inbox` branch** of the private repo | No new service or endpoint | Photo bytes live in Git (history stays until the branch is deleted) |
| 12 | **Maps: Leaflet bundled, swisstopo tiles in CH, OpenTopoMap elsewhere** | No CDN, best Swiss map, no API key | Visitor IP reaches tile providers ([privacy.md](privacy.md)) |
| 13 | WP-cron, background jobs, **no external calls during page views**; no own page cache | Robust on shared hosting, fast pages | Cron reliability and caching are host-dependent (Unverified) |
| 14 | Peak pages and `/tours/` archive **off by default** | Thin/duplicate pages; privacy of names and places | Less indexable content; switchable |
| 15 | Own SEO module that goes silent when another SEO plugin is active | Automatic titles/JSON-LD without per-report work, no duplicates | Another plugin takes over entirely |
| 16 | Design: 640/850 px boxed, bundled Space Grotesk, no nav bar, everything editable ([design-system.md](design-system.md)) | Editorial calm, low maintenance | Fewer features by design |
| 17 | Safety disclaimer rendered at template level, one line, not stored in posts (released in 1.3.45) | Applies to every present and future report, editable via a filter | Wording change needs code or a filter |
| 18 | Docs and changelog ship in the same PR as every change | Keeps the docs trustworthy for agents and maintainers | Slightly larger PRs |
| 19 | Independent Analytics, twelve-month retention; Plausible/Umami dropped | Owner's choice, data stays in own database | Settings Unverified ([privacy.md](privacy.md)) |
| 20 | `AGENTS.md` is the single provider-neutral entry point; `CLAUDE.md` only points to it (Dec 14) | Independent of any one AI provider; rules live in one place | Older docs that cite `CLAUDE.md` rule numbers were updated |
| 21 | Two-layer documentation: this repo and `app-data` stay authoritative for technical detail; the central docs repo holds only a short summary, links and versions (Dec 14) | No duplicated detail that can drift | A summary can lag; it links here |
| 22 | Doc file names never differ only by case; new overview files are `CURRENT_STATE.md`, `OPERATIONS.md`, `HANDOFF.md`, detail stays in the lowercase files (Dec 14) | macOS treats `Architecture.md` and `architecture.md` as one file | Mixed naming style in `docs/` |
| 23 | `app-data` stays a data repo: docs there are a README and pointers only, never data content (Dec 14) | The importer and sync read fixed file names; nothing else may collide | Technical docs live in this public repo |
| 24 | Release zips, audit evidence and (after owner review) clean mockups are archived in a **private release repo** as GitHub Release assets with SHA256 sums, not as commits (Dec 15) | Project no longer depends on the AI project's file folder; Git stays small | Releases are created by the owner or a script (agent sessions cannot create releases). Debrief recovery exports hold personal data and are never archived in Git |

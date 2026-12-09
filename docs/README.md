# Documentation index: loriskaufmann.ch ecosystem

Audience: the owner (Loris), future AI coding agents, and a human developer who has to maintain or migrate the system.
Written 2026-12-09 from the code on `main` of `ljk-glitch/packing-lists` (plugin 1.3.43) and the data in `ljk-glitch/app-data`.

## Status legend (used in every document)

| Tag | Meaning |
|---|---|
| **Implemented** | Found in the code on `main` and read during this documentation pass. |
| **Open PR** | Exists in an unmerged pull request. Not live. Described separately. |
| **Planned** | Wished for (roadmap, memory notes) but not found in code. |
| **Unverified** | Cannot be inspected from the repositories (hosting, DNS, live settings). Needs a manual check. See [hosting.md](hosting.md#manual-verification-checklist). |

Nothing was run against the live site or server. All live-site statements come from the repositories or from notes the project kept; they are marked Unverified where relevant.

## Documents

| File | Content |
|---|---|
| [architecture.md](architecture.md) | Components, data flows, trust boundaries, credential flows, publication and photo pipelines (Mermaid). |
| [tourbook-plugin.md](tourbook-plugin.md) | WordPress plugin: files, post type, meta, widgets, shortcodes, cron, import, GPX, photos, SEO, caching. |
| [data-formats.md](data-formats.md) | Debrief JSON, cloud-sync file, importer allowlist, synthetic examples. |
| [debrief-app.md](debrief-app.md) | Tour Debrief web app: storage, Nolio, FIT/GPX, summits, sync, photos, backup. |
| [other-apps.md](other-apps.md) | Packing Lists, Gel Lab, Race Notes, app launcher, shared cloud sync. |
| [hosting.md](hosting.md) | Hosting, domains, DNS, HTTPS, PHP, cron, redirects, backups, deployment, manual checklist. |
| [design-system.md](design-system.md) | Typography, colours, widths, spacing, responsive behaviour, credits (photography credit is a placeholder). |
| [privacy.md](privacy.md) | External services, data transfers, analytics and retention, privacy-policy upkeep. |
| [seo.md](seo.md) | Search Console, sitemap, structured-data validation, Lighthouse baseline (placeholder). |
| [roadmap.md](roadmap.md) | Planned ideas, separated from implemented features. |
| [decisions.md](decisions.md) | Architectural decisions, rationale, trade-offs. |
| [security.md](security.md) | Threat model, public vs private data, credentials, tokens, rotation, shared hosting, incident response. |
| [runbook.md](runbook.md) | Step-by-step operations: deploy, release the plugin, rotate tokens, restore, migrate. |
| [../CHANGELOG.md](../CHANGELOG.md) | Changes by date. Update it in the same PR as any change. |
| [../CLAUDE.md](../CLAUDE.md) | Short rules for AI agents, links here. |
| `../DATA-TRANSFERS.md` | **Open PR 32 only.** Every external data transfer of the apps. |

## Open pull requests at the time of writing

- **PR 32 "Tour Debrief security hardening"** (unmerged). Changes: debrief split into `app.js` + `schema.js`, CSP, Nolio key device-only, sync treats the cloud copy as untrusted, per-record tour merge with tombstones, photo acknowledgement via `photo-ack` instead of public `photo-ids`, plugin 1.3.44, tests in `tests/`. Differences from `main` are marked **Open PR** in each document. App and plugin must be deployed together.
- **PR 33 "Tour book 1.3.45: safety disclaimer and dated conditions"** (unmerged). Adds the mountain-safety disclaimer line and dated "Avalanche danger/Conditions on <date>" labels. Marked **Open PR** in [tourbook-plugin.md](tourbook-plugin.md#mountain-safety-disclaimer).

## Known gaps in this documentation

- Hosting facts are Unverified (the server is operated by a third party; the owner has no repository access to it).
- Visitor analytics: Independent Analytics (WordPress plugin, twelve-month retention) per the owner; not in the repositories, so its settings are Unverified. The earlier Plausible/Umami idea is superseded.
- The original brief ended mid-sentence in the security section ("Shared…"). Shared hosting risks are covered in [security.md](security.md#shared-hosting-risks); if other items were intended, add them there.

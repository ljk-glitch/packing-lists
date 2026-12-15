# Documentation index: loriskaufmann.ch ecosystem

**Current state:** [CURRENT_STATE.md](CURRENT_STATE.md) (plugin 1.3.92, `debrief-v38`; plugin live status owner-reported 14 Dec 2026). [Changes, data contracts and recovery](stabilization.md) (1.3.81 notes). Historical handover material, planned work and observations do not establish the deployed version or source commit.

Audience: the owner (Loris), future AI coding agents, and a human developer who has to maintain or migrate the system.
Historical overview written 2026-12-09 from the author's account of `main` of `ljk-glitch/packing-lists`: security hardening (PR 32, merge `3d05387`) and safety disclaimer (PR 33, merge `f5aa20d`), plugin **1.3.45**, debrief service worker `debrief-v21`. The tour import and the photo import to WordPress were confirmed working end to end by the owner on 2026-12-09.

## Status legend (used in every document)

| Tag | Meaning |
|---|---|
| **Implemented** | Found in the code on `main` and read during this documentation pass. |
| **Open PR** | Exists in an unmerged pull request. Not live. (None known for code as of 2026-12-14; older changelog entries keep the tag they had when written.) |
| **merged** | In `main`. For the apps that means published (GitHub Pages); for the plugin it means built into the zip, whether Loris installed it on the live site is **Unverified** unless stated. |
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
| [design-system.md](design-system.md) | Typography, colours, widths, spacing, responsive behaviour, credits (photo credits are a manual process, nothing owed). |
| [privacy.md](privacy.md) | External services, data transfers, analytics and retention, privacy-policy upkeep. |
| [seo.md](seo.md) | Search Console, sitemap, structured-data validation, Lighthouse (optional, not measured). |
| [roadmap.md](roadmap.md) | Planned ideas, separated from implemented features. |
| [decisions.md](decisions.md) | Architectural decisions, rationale, trade-offs. |
| [security.md](security.md) | Public summary: public vs private data, credential storage, permissions, rotation. Full version private. |
| [invariants.md](invariants.md) | The 25 rules every change must preserve, with where each is enforced. |
| [runbook.md](runbook.md) | Step-by-step operations: deploy, release the plugin, rotate tokens, restore, migrate. |
| [../CHANGELOG.md](../CHANGELOG.md) | Changes by date. Update it in the same PR as any change. |
| [../AGENTS.md](../AGENTS.md) | Provider-neutral rules and entry point for agents and developers (`CLAUDE.md` only points to it). |
| [CURRENT_STATE.md](CURRENT_STATE.md), [OPERATIONS.md](OPERATIONS.md), [HANDOFF.md](HANDOFF.md) | What is true now with evidence, how to test/release/roll back, open items. |
| `../DATA-TRANSFERS.md` | Every external data transfer of the apps. |
| [../security-audit/](../security-audit/README.md) | **Test results** and architecture note (public). Audit record, handover and accepted-risk list moved to a private location. |
| `../tests/README.md` | How to run the app tests. |

## Released changes since the first version of these docs

- **PR 32 (released)**: debrief split into `app.js` + `schema.js`, CSP, Nolio key device-only (`nolio.key`), cloud copy treated as untrusted, record-level tour merge with tombstones, repo-privacy re-check, photo acknowledgement via `photo-ack` (plugin 1.3.44), size limits, tests. See [security.md](security.md) and [../security-audit/](../security-audit/).
- **PR 33 (released)**: one-line safety disclaimer and dated conditions (plugin 1.3.45). See [tourbook-plugin.md](tourbook-plugin.md#mountain-safety-disclaimer).
- Still open: this documentation PR only.

## Known gaps in this documentation

- Hosting facts are Unverified (the server is operated by a third party; the owner has no repository access to it).
- Test coverage limits (WebKit/iOS, Imagick, HEIC, real GitHub/Nolio, Elementor, live site) are in ../security-audit/SECURITY-LIMITATIONS.md (private, see [security-audit/README.md](../security-audit/README.md)).
- Visitor analytics: Independent Analytics (WordPress plugin, twelve-month retention) per the owner; not in the repositories, so its settings are Unverified. The earlier Plausible/Umami idea is superseded.
- The original brief ended mid-sentence in the security section ("Shared…"). Shared hosting risks are covered in the private full security notes; if other items were intended, add them there.

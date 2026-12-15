# Handoff

For the next agent or developer. Read [AGENTS.md](../AGENTS.md), then [CURRENT_STATE.md](CURRENT_STATE.md). Written 2026-12-14.

## Mode
The project is in a stable operational baseline heading into maintenance. Prefer reliability and simplicity; make the smallest change; no new features unless they solve a real problem. Merge and deploy only with Loris's explicit go-ahead.

## Open items
1. Owner acceptance checks **R06** and **A14** (owner checklist (private, see [security-audit/README.md](../security-audit/README.md))): pending.
2. Private-content cleanup of this public repo (move audit evidence and personal notes out; trim `security.md`): proposed in a separate follow-up, **not done**; needs Loris's approval.
3. Historical changelog entries tagged "Open PR" that were merged long ago: left as history; [CURRENT_STATE](CURRENT_STATE.md) is authoritative.
4. A private repo for release zips and evidence archives: planned later.
5. Scheduled owner tasks (dates kept in Loris's reminders, not here): credential rotation (six-monthly) and a repeat of owner checks R01, R02, R05 when the public tools are split off.

## Orientation
- Data path: phone apps → private `app-data` (read-only token on the server) → plugin importer (allowlist, drafts) → WordPress/Elementor. See [architecture.md](architecture.md#0-map-and-contracts).
- Design and style values: [STYLE_GUIDE.md](../STYLE_GUIDE.md); do not invent values.
- Live-site bugs: collect observable data first ([runbook](runbook.md#debugging-the-live-site)).

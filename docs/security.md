# Security (public summary)

Short public version. The full threat model, shared-hosting risks, hardening checklist, dependency notes and incident-response steps are kept privately (not in this repo). Rules every change must keep: [invariants.md](invariants.md). Privacy: [privacy.md](privacy.md). Known limits of the tests: [../security-audit/TEST-RESULTS.md](../security-audit/TEST-RESULTS.md).

## Public versus private data
- **Private forever**: partners, group, gut feeling, decisions, reasons, human factors, outcome, story, hindsight, lessons, signs, aspects, Nolio ids, full raw track.
- **Public after Loris publishes**: allowlisted fields ([data-formats.md](data-formats.md#4-importer-public-field-allowlist)), his written report, selected photos, privacy-cut GPX/map line, summits, season totals from Nolio (numbers only).
- Enforced in code by `tourbook_debrief_public()`. Do not add a field without updating the allowlist, the tests and this documentation.
- The public GitHub Pages site contains only code. Never put real data or secrets in this repo or in test fixtures.

## Credentials (where they live, never their values)
| Credential | Stored |
|---|---|
| GitHub sync token (phone) | device browser storage only, never synced |
| GitHub token (plugin) | `TOURBOOK_GITHUB_TOKEN` in `wp-config.php` (fallback: database option) |
| Nolio token | `TOURBOOK_NOLIO_TOKEN` in `wp-config.php` (fallback: database option); in the app device-only |
| Dropbox tokens (Race Notes) | device-only |

Tokens go only as `Authorization: Bearer` over HTTPS and never into a URL, log, screenshot, issue, PR or doc.

## Permissions
- Fine-grained GitHub tokens only, repository `ljk-glitch/app-data` only. Phone token: Contents read and write. **Plugin token: Contents read-only**, never write; never a classic token; never reuse the phone token on the server.
- Nolio: personal access token with `real:read` only.
- WordPress plugin: read-only on `app-data`. Agents: no access to WordPress, hosting or DNS, and no real data or secrets in outputs.

## Rotation
Review and rotate all credentials **every six months** (earlier where a token expires sooner). Replace and verify normal access before retiring a working token; for suspected exposure revoke first. Procedure: [runbook.md](runbook.md#rotate-tokens). Dates are tracked privately.

## Controls in the plugin (Implemented)
Capability checks (`manage_options`, `edit_post`, `manage_categories`), escaped output, nonces on admin actions, importer allowlist, drafts only, location data stripped from photos, no external calls during page views. Details: [tourbook-plugin.md](tourbook-plugin.md), [invariants.md](invariants.md).

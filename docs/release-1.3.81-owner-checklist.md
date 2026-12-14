# Owner checklist · Tour Book 1.3.81

> Status note (2026-12-14): 1.3.81 was installed on the live site and smoke-tested (owner-reported); checks R01-R05 passed, R06 and A14 are open. Current state: [CURRENT_STATE.md](CURRENT_STATE.md). The notes below are the pre-install record.

> Integration notes (2026-12-14, Implemented/verified in the repository only; nothing here was verified on the live site):
> - The 1.3.80 baseline Codex audited equals `main` at `dbfa260` (121 of 121 files match `security-audit/1.3.81/manifests/baseline.sha256`). The first item of section 1 therefore needs only the *installed* version and manifest from you.
> - Rollback pair: `tourbook-1.3.80.zip` (live; **owner-confirmed** by Loris 2026-12-14) and `tourbook-1.3.79.zip` (previous). Installed file manifest still to be recorded. Per section 5, do not downgrade without rehearsing: older code may run the destructive init that 1.3.81 retired.
> - Installer: `tourbook-1.3.81.zip` only (project files `tourbook-wp/`, SHA-256 in `security-audit/1.3.81/manifests/plugin.sha256`).

# Owner checklist · Tour Book 1.3.81

**Hold production promotion until these checks are signed off.** Use redacted version, checksum and test evidence. Never send credentials or personal records with this package. Record reviewer, date, exact revision, environment and pass or fail for each section.

## 1. Establish the real starting point

- [ ] Provide a trusted clean checkout or Git bundle with the full relevant history and branch refs, the intended main revision and the tree that produced the supplied 1.3.80 package. Explain the archive comment and the abbreviated revisions listed in the report. Compare file hashes against `baseline.sha256`. Review every difference before applying candidate changes. A repository URL or version label alone cannot prove equality.
- [ ] Record actual installed plugin version and a file manifest, the live personal static asset manifest and worker versions, deployment source and scope, and any local modifications. Identify the previous known-good matching plugin ZIP and static release by full revision and digest. Include required theme, Elementor Free/Pro, WordPress, PHP, image engine, database type and version.
- [ ] Confirm the private data repository, browser origin, hosting allowlist and separate public application boundary. No unrelated scripts should share personal storage. Verify the **actual** public Packing Lists and Gel Lab deployment separately, including service workers, storage and network requests. This release does not contain that independent build.
- [ ] Check browser token scope on the private data repository, server read-only access, Nolio read-only scope and expiry dates. Verify private storage of config and backups. Record verification dates only. Rotate before actual expiry or the six-month review, whichever is earlier. If exposure is suspected revoke promptly and investigate.

## 2. Freeze, back up and prove the restore

- [ ] Pause editing, cron imports and sync. Keep old devices offline. Inspect queued photos and the inbox **before** any auto-upload resumes. Remove truly private material from the transfer workflow while preserving originals privately.
- [ ] Preserve independent per-device data. Export active tours, Packing, Gel Lab and Race Notes with recordings. Capture private browser profiles where possible, drafts, recently removed records, tombstones, pending media and local-only audio. Record counts, representative IDs and checksums. Preserve current data repository revisions including inbox history privately.
- [ ] Take a consistent database snapshot and file backup including uploads and variants, private config, theme, plugins, layout templates, generated styles, permalink and hosting settings. Protect backups separately from the public web root. Record the previous deployment and hash both rollback artifacts.
- [ ] Boot a separate restored installation with mail, live credentials, analytics, remote sync and cron disabled. Verify database integrity, known record IDs, report and revision hashes, media, routes, clean-layout metadata and plugin versions. Rehearse the rollback below. Abort if the old plugin could run a destructive initialization on the restored state.
- [ ] For an individual legacy repair, identify the exact affected versions against a verified backup, review the proposed change with the owner and get explicit confirmation. This update performs no automatic copied-page repair.

## 3. Stage the pair

- [ ] Verify the release checksums using `shasum -a 256 -c SHA256SUMS` in the extracted release directory. Extract source to an empty directory. Compare candidate and installed file manifests privately. Keep reference archives, test fixtures, evidence, docs, exports and secrets off public hosts.
- [ ] In the isolated staging installation replace the plugin with **tourbook-1.3.81.zip** through the normal WordPress plugin upload process. Confirm the folder remains `tourbook/` and the plugin reports 1.3.81. Do not install the entire release or source ZIP.
- [ ] Update the personal static files as one reviewed set including shared `sync.js`, all dependent scripts, icons, manifests, regions and workers. Preserve origin, base paths and data keys. Never publish the full development tree indiscriminately. Keep all automatic imports off during comparison.
- [ ] Validate the steps below in staging against the actual database and theme stack. Only the owner can authorize a production window. After approval repeat the backup and version checks first, install the same verified pair in the same order, refresh caches and run read-only production comparisons. Use synthetic data in a controlled private test area for write and publication tests.

## 4. Smoke test before reopening

- [ ] Open updated clients online with old tabs closed. Confirm `packing-v11`, `debrief-v37`, `gel-lab-v8`, `race-notes-v7` and `apps-hub-v5` are active. Wait for activation and restart offline. Do not clear site storage. Verify the same IDs, drafts, templates, edited ingredients and race selections after reopening.
- [ ] On two separate updated profiles exercise create, delayed sync, edit, delete and deliberate restore with synthetic records. Compare actual local and cloud text, IDs, histories and deletion markers after restart. Follow `docs/stabilization.md` for older backups. Check iPhone recording playback before and after a full backup restore, including the actual codec. Confirm GitHub text sync excludes audio.
- [ ] Compare Nolio totals to known reference intervals and distinct workouts. Check overlaps, winter sport mappings, date boundaries, competition results around the 100-entry boundary and whether a next page is supported. Treat the first-page warning as incomplete. Confirm the previous total remains visible during a failed refresh.
- [ ] Check a solo-to-journey conversion, a mixed non-winter trip, supplementary-only rejection, stage identities, route gaps and a later track. Review existing mixed or unknown categories, manual overrides, unmarked partial drafts and previously flattened tracks individually. Avoid automatic re-import over edited material.
- [ ] Verify all imported posts remain drafts and a second run creates no duplicates. Confirm the current trim distance and private places. Inspect first and last points, intermediate home stops, map lines, elevation and actual GPX bytes. Verify no timestamps or private fields in public HTML, REST, sitemap or metadata. Confirm a generated owned GPX disappears on unpublish. Check separate library copies and caches independently.
- [ ] Confirm each photo is approved for direct public access. Inspect actual attachments and derivatives with a metadata reader, verify duplicate-free retry, exact source acknowledgement and queue cleanup. Test known synthetic file URLs anonymously. A draft can expose photos and a newly uploaded GPX. Keep private photos outside WordPress and use Debrief import for untrimmed tracks.
- [ ] Compare classic, Gutenberg, old and new Elementor reports including saved revisions, layout JSON, galleries, footers and page settings. Check headings and main landmarks in the actual theme, branding, paragraph and day spacing, label contrast, keyboard focus, swipe, screen reader and no phone overflow. Use the Day label style where XS is absent. Verify an editor save with Pro on staging.
- [ ] Verify redirects, canonical URLs, index settings, protected tours, privacy settings, cache invalidation, logging, background media checks, cron timing, backups, retention and current legal pages. Resume one client and one importer at a time. Compare actual results after the first scheduled run before closing the change.

## 5. Roll back on any unexplained difference

1. Stop publication, imports and sync. Keep clients offline. Capture the failing state privately including post-upgrade edits, timestamps, IDs, checksums and affected assets.
2. Choose the previously rehearsed matching plugin and static release. **Do not blindly downgrade to the audit baseline.** Older code can replace reports and delete revisions on initialization when its flag is absent. Validate that exact rollback state in isolation before the first request. Keep maintenance mode in place if it is unsafe.
3. Restore the matched database, uploads, plugins, theme, config and static files from the verified backup. If new records exist, reconcile them separately before reopening. Retain both data versions. Never reset the remote file or erase browser stores as a routine rollback.
4. Restore the prior worker scripts on their original scopes, allow update and activation, then verify active versions and cache behavior. Recheck stored records and offline access before allowing sync. Test restored routes, private uploads, layouts and media checksums.
5. Reopen only after the owner accepts the comparison. Reconnect a single verified client first. Confirm that a second client sees identical records. Record the incident and keep the backup and failed state until data reconciliation is complete.

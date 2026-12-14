# Tour Book · Phase B remediation and Phase C verification

**14 December 2026 · Recommended release 1.3.81 · Hold production promotion**

The local candidate is ready for owner staging. I found no remaining high-severity failure in the approved synthetic reproductions. Maintenance mode still depends on proving source and rollback identity, reviewing legacy media and routes, and completing target-device and production acceptance. No live site, real repository, private records or credentials were accessed. No Git commit, push, merge, deployment or change to the independent public tools was made.

## What to use

- **tourbook-1.3.81.zip** is the installable WordPress plugin. It contains only `tourbook/` and its 46 files.
- **Tour-Book-1.3.81-source.zip** contains the complete 129-file personal project, tests, fixtures, changelog and updated documentation. Extract into an empty directory. It is a development snapshot. Do not publish the whole archive.
- **Tour-Book-1.3.81-evidence.zip** contains the run ledger, before and after screenshots, comparison page, manifests, review diff, scripts and isolated environment recipe. Extract before opening `comparison.html`.
- **CLOSURE-1.3.81.md** accounts for A01–A22 and R01–R06. **OWNER-1.3.81.md** lists release prerequisites, backup, staged upgrade, smoke tests and rollback. See also `docs/stabilization.md` in the source.
- **reference/** preserves the original audit package, brief and complete Phase A record. Keep these as evidence. They include superseded software. Never use the older plugin as an unverified downgrade.
- **SHA256SUMS** verifies the extracted handover. Compare trusted hashes independently when establishing authenticity.

## Decisions and evidence

I applied the approved changes in an isolated copy of the supplied source. Existing field names, record IDs, private data allowlist, manual publication, the shared sync model, Nolio source, tokens, fonts, theme templates, Elementor layouts and visual guide remain in place. The changes need no new production dependency. New files are documentation, tests and synthetic fixtures. No automatic legacy repair was substituted.

### Data integrity and recovery

A late save now forces a fresh merge if network work used an earlier snapshot. Tests held both a write and an unchanged-version read while the user saved. After reload the same ID and content existed on the device and in the private-repository mock. Quota failures retained original records, drafts and recovery sources. The 450,562-character damaged input kept its final record. Incomplete Race Notes documents no longer emptied text stores. Test evidence compares actual record and audio contents.

An older imported record can still lose to a more recent deletion. That is the existing conflict policy. The verified recovery sequence explicitly restores the chosen history item, retains displaced content and checks the restored ID, text and deletion state after restarting two profiles. Browser storage remains finite. Writes spanning keys are checked and rolled back on reported errors. Independent storage engines, simultaneous tabs, hardware failure and interruption during a write do not provide the guarantees of a single transactional database. Preserve private exports, update devices first and avoid simultaneous writers.

The retired WordPress initialization code previously replaced content and removed revisions. The classic report, revision and custom block now survive separate boots with the flag set and unset. An upgrade from the supplied 1.3.80 plugin to the candidate preserved the fixture hashes. This change cannot recover records already deleted by an older installation.

### Activities, geometry and media

The solo workout moved into its own stage with its track, keeping both IDs and the combined 22 km. Where a historical sport cannot be recovered reliably it stays unknown. Mixed and ambiguous staged sources use the existing non-winter journey default, with backpack as the WordPress category for a mixed non-ride journey. The configured trim was 200 m in the fixture. The nearest public GPX point measured 209.1 m from the two tested endpoints. A known winter control retained its classification. Existing public routes are not rewritten.

The disconnected GPX previously measured 115.51 km. The candidate emitted two segments, two route lines and 8.26 km, compared with 8.265 km in Gel Lab. The sum of separately rounded legs is 8.27 km. A partial draft recovered the missing 80 points while retaining its first 80. Only drafts with trusted matching provenance are eligible for this completion. Older unmarked drafts and previously flattened tracks require review.

The limit check reached the WordPress database. An intermediate run accepted the 21,500 m value at import but cleared it in shared metadata sanitization. That failure is retained in the evidence. The final field sanitizer supports 5,000 km and 50,000 m, including subsequent saves, while the original solo Debrief import bounds remain 1,000 km and 20,000 m. A second boot confirmed 1,200 km and 21,500 m on the saved staged tour. Ambiguous old journeys pause local processing instead of silently changing the source. Review and resolve them on a copy.

Repeated training pages now stop with an error after two reads in the reproduction. Resumed overlapping pages count each ID once and preserve the last complete totals on a subsequent error. The historical competitions path indicates incomplete results for a full first response, a more-pages indication or a retrieval failure. No unsupported competition cursor or date contract was added. Real service behavior remains an owner check.

Audio import kept the exact synthetic WAV bytes through a restart under the original CSP. The race, note and audio transaction also rejected a malformed import. Gel Lab retained changed recipes, ingredients and the current recipe. No separate public app was created.

### Media policy and corrected tests

A direct anonymous request returned the exact bytes of a draft image and a prefiltered, unattached GPX with full coordinates on the loopback server. These are intended warnings about the accepted storage boundary. Approval for publication of a report is distinct from approval to transfer its files. The photo queue can resume automatically. Manual GPX uploads and independent library copies can contradict private-route handling even if the final generated GPX is trimmed. Keep private photos outside WordPress and use the private Debrief route path for original tracks.

The previous test expectations confused a segment marker with a timestamp and treated all tagged inputs as automatically rejected. The corrected checks inspect file bytes, coordinates, metadata, acknowledgements and actual attachment IDs. With Imagick, IDs 6 and 7 remained 6 and 7 on retry. Without Imagick, the tagged input was refused, and ID 6 remained 6. Distinct fingerprints matched the accepted source bytes. The corrupted input was rejected. ExifTool detected GPS, camera and original date fields on the tagged fixture and none of those fields on the seven verified output files, including derivatives. Both corrected test runners exited 1 for deliberate negative controls.

### Offline and visual verification

All five workers preserved the correct cached bytes through a server error and offline restart. Unknown scripts did not receive the navigation shell. A same-origin upgrade retained the exact v36 tour and the unrelated Packing cache through v37 activation and restart. Wait for activation before testing offline. A preliminary harness that reloaded during the transition timed out. The final upgrade test waits for control and activation.

At 1,440 and 390 px the standalone narrative used News Cycle at 18 and 15 px. Day label line height changed from 19.25 to 15.4 px. Sampled stats and fact labels reached 5.19 to 1. The legacy text widget remained Roboto. Keyboard and pointer paths opened the named gallery, kept Tab inside and restored focus. Synthetic swipe events retained image navigation. The local fixture needed the actual empty gallery block and a background image check, now explicit in the replay. The legacy editor saved a synthetic change and retained the original narrative, one stats section and one map. Clean-layout tests confirmed conditional backup and retention of intervening edits.

The standalone fixture still had one main landmark and no H1. The Elementor fixtures had two H1s and no main landmark under the tested theme. Per the Phase A recommendation, the real theme and Pro templates need inspection before any heading change. No second visible title was introduced. Gutenberg still registered XS while omitting it in the visible picker. The Day label style remains the workaround.

## Verification ledger

| Test group | Passing assertions |
|---|---:|
| Schema, original browser and extended browser | 102 + 80 + 56 |
| Stabilization browser, gallery and worker upgrade | 22 + 4 + 1 |
| Clean page, cycling, multiday and photo acknowledgement | 44 + 40 + 20 + 4 |
| WP security, privacy, WebP and handoff with Imagick | 51 + 28 + 15 + 36 |
| WP stabilization, restart and both legacy flag states | 21 + 2 + 2 |
| WP security and handoff on a second PHP build without Imagick | 51 + 35 |
| SEO on loopback WordPress | 38 |
| **Total PASS lines across these runs** | **652** |

These are passing assertions across configurations, including repeated checks. All listed final runners exited zero. The two expected negative controls, independent observations, eight pattern comparisons, file inspections and restore comparisons are separate. The restored site boot matched report and layout hashes, route counts and GPX bytes, attachment hashes and import identities. This is a local restore rehearsal. It does not prove recovery of the production database.

The environment used WordPress 7.2 with Ipsum 1.0, SQLite Database Integration 3.2.1, SQLite 3.43.2 in the main PHP CLI, Elementor Free 4.4.3, PHP 8.3.0 with and without Imagick, Chromium 151 and Playwright 1.62.1. PHP checks ran against disposable SQLite installations with synthetic records. The plugin's existing WordPress compatibility declaration remains unchanged. Host MySQL/MariaDB, Elementor Pro, actual theme, live service behavior, background timing, mobile Safari, device audio and public deployment isolation remain unverified. For reproduction see the evidence README.

## Release integrity and decision

The preserved baseline comprises 121 source files, 46 corresponding plugin files and 70 package files. All 237 extracted entries and both input downloads matched their original hashes after the work. In the candidate, 43 files changed, eight were added and none were removed. Review covered every changed path, including separately regenerated minified CSS and fixture digests. Syntax checks passed for 34 PHP files, 21 JS files and five inline scripts across six HTML entries. The visual guide, token CSS, vendor files, fonts and existing CSP meta values were unchanged. All plugin paths and bytes match the source subtree and both the installed and restored plugin directories.

| Artifact | SHA-256 |
|---|---|
| Original package | `0047609653b3ce8d2a29d6d4159c5e03cb8d81740b1cbc1c6fc7cd8b21c46374` |
| Original nested source | `c4a484dc6c93b65f8ded12739c6d393f4b268c8f1f205b5c9477517a8e1dea6c` |
| Original nested plugin | `2611c759acfe0417c2658f72850dfe4be1776210d4f46e35ca8187c36510bbea` |
| Candidate source | `781ce6890facb3c6982a28d90058773bc105100e99f04a898b8ad9c680931887` |
| Candidate plugin | `d973adbca9b98e53f23ad8a17ea0f0d347bedd6a48a4c249b166bd9577404ac7` |

The package label gives `0c2e189`. Its COMMIT file describes main `bbf0193` plus documentation. The source ZIP comment is `821878ee7ee5918c48b5dea4e9d7e2a0de4bb11d`. Earlier test notes identify `5ccdbc8` over `85f0f1d`. No Git history was supplied to establish the relationships. The handover's live 1.3.79 claim is unverified. Local hashes establish byte identity only. The owner checklist names the checkout, prior plugin and static assets, deployment records and verified backup needed to close A16.

**Recommendation.** Retain 1.3.81 as the candidate version. Hold stable designation pending A16, owner smoke checks, accepted-risk conditions and the deployment-specific checks in the checklist. Retain the competition warning until the live contract is confirmed. No further open-ended audit is proposed.

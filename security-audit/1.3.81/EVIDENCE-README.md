# Evidence and repeatable test environment · 1.3.81

The local verification used synthetic records under macOS arm64. This archive includes test code, logs, input and candidate manifests, generated fixtures and screenshots. WordPress binaries, dependency trees, authentication state, browser profiles, databases, real tokens and production content are excluded. Keep this archive offline. `comparison.html` opens local images side by side after extraction. `before/` preserves selected prior observations. The separately enclosed Phase A package contains the complete earlier record.

## Evidence map

- `logs/checks.log` has the exact PASS-line breakdown and syntax, CSP, minification, version and parity checks. `web-exits.txt` and `ui-exits.txt` contain runner and exit status. `wp-exits.txt` adds columns for passed and failed assertions. The two negative controls are separate and expected to exit 1.
- `logs/review.diff` is for reading. Generated CSS and binary or data fixtures are represented by digests. Use the source ZIP for the complete files. `diff-files.txt` and the three SHA-256 manifests cover the before and after inventory. The inputs log checks 237 preserved files plus the two original downloads.
- `logs/stabilization.log` is the executable browser regression suite. `extra.log`, `repeat.log` and `recovery.log` are observations, including intentionally failed operations. A null solo track after conversion means the data moved to the first stage. See `repeat.log` for that actual track. The old backup losing to a cloud deletion is deliberate. Verify the subsequent explicit restoration in the two-profile regression. The raw WAV evidence represents synthetic silence.
- `wp-stabilization.log` and `wp-stabilization-reload.log` include real WP metadata and repeated page handling. `pre-final-field-check.log` records the intermediate failure that prompted the shared metadata correction. `integration.log` uses the browser-produced mixed journey and compares all eight unchanged pattern files. `pre-upload.log` and `draft-media.log` exercise a real prefilter and writing to public uploads on loopback, with direct file access. This does not test an authenticated HTTP upload through a production server.
- `wp-wp-handoff.log` and `plain-wp-handoff.log` compare sorted attachment IDs and source acknowledgements with and without Imagick. `exif.log` is independently derived using ExifTool and the recorded output digests. PHP privacy checks also call the lossless plain strip routines directly.
- `upgrade-before.log` and `upgrade-after.log` record plugin version, post ID and SHA-256 hashes of raw content, Elementor JSON and private route, followed by photo IDs. Legacy flag checks use two separate boots per state. The earlier source version was installed only on disposable data.
- `before-restore.log` and `after-restore.log` record site versions, post count, then label, status, raw content hash, layout hash, presence of the edit marker, raw point count and GPX digest. Photo hashes and seen IDs follow. A new boot is compared with the original. `layout.log` is a separate layout that actually changes on clean toggle. The already compatible layout in `fixtures.log` needs no backup. `edit.log` refers solely to the synthetic local post.
- Browser measurement arrays in `front.log`, `builder.log` and `old.log` are family, size, weight, line height, tracking, colour, transform, width, height and y. `contrast.log` contains sampled backgrounds, painted foregrounds and ratios. The blocked map network leaves the fallback sketch. Static tests and editor runs use Chromium. The simulated swipe uses touch events. No actual phone, screen reader or external platform was tested.

## Repeat the local run

Use a disposable Mac environment and a fresh empty working directory. Never use a production install. Supplied WordPress checks intentionally delete fixture posts, attachments and options. Do not share the temporary paths with any other test. Review scripts first and keep port 8080 free. The harness binds to loopback, disables live WP HTTP after local mocks, disables cron and mail, and blocks off-host browser traffic. Never paste credentials. Store network packages separately from the source release.

1. Copy `replay/` contents into that working directory. Copy in the two candidate ZIPs and the original `security-audit-package-1.3.80-0c2e189.zip` from the reference directory. Check the release checksums first.
2. Install prerequisites only in the disposable environment. This run used Node 24.24.0, Playwright 1.62.1 and Chromium headless shell 151.0.7922.34, Python 3.12.16 and Pillow 13.0.0, ExifTool 12.57, SQLite CLI, curl, unzip, bash, Apple Clang 17 and the macOS SDK. The PHP CLI from the bulk distribution has Imagick. `plain.sh` builds a separate PHP 8.3.0 CLI with no Imagick or GD from the verified source tarball. No WordPress plugin code is changed to select the second branch.
3. With project-local dependencies available, fetch or supply these exact test dependencies. The setup checks recorded SHA-256 digests. The PHP source digest was also matched to the PHP distribution release index. The local harness used a loopback proxy exclusion and a single-process Chromium launch for this host.

```sh
mkdir -p tmp logs
source env.sh
npm install --no-save playwright@1.62.1
./node_modules/.bin/playwright install chromium --only-shell
python3 -m venv .venv
source .venv/bin/activate
python3 -m pip install Pillow==13.0.0
curl -fsSL https://wordpress.org/wordpress-7.2.zip -o wp.zip
curl -fsSL https://downloads.wordpress.org/plugin/elementor.4.4.3.zip -o elem.zip
curl -fsSL https://downloads.wordpress.org/plugin/sqlite-database-integration.3.2.1.zip -o sqlite.zip
curl -fsSL https://dl.static-php.dev/static-php-cli/bulk/php-8.3.0-cli-macos-aarch64.tar.gz -o php.tgz
curl -fsSL https://www.php.net/distributions/php-8.3.0.tar.gz -o php-src.tar.gz
bash replay-setup.sh
```

4. Confirm `/tmp/wp` and the four fixture paths are symlinks to this specific test directory. The setup refuses existing paths and creates an isolated SQLite snapshot. The previous plugin is installed only between fixture creation and the candidate upgrade. A complete gallery block and explicit image checks are required for the keyboard fixture because cron is disabled.

```sh
bash webtests.sh
node worker-upgrade.cjs >logs/worker-upgrade.log
bash wptests.sh
python3 check-media.py >logs/exif.log
bash uitests.sh
python3 releasecheck.py >logs/checks.log
cat logs/{web,wp,ui}-exits.txt logs/negative.log logs/checks.log
python3 cleanup.py
```

5. If interrupted, stop the local fixture server and run `python3 cleanup.py` from the same directory. It only unlinks matching test symlinks and removes the generated login file. Start future full replays from a fresh directory. The expected counts refer to this environment. Timing, synthetic IDs, attachment suffixes, SHA values on newly encoded images and fixtures generated by a different runtime can vary. Check assertion messages, screen captures and data equality directly. Some original suites use a fixed December 2026 uploads path and date-sensitive fake tokens. Update only disposable fixture paths or synthetic dates if a future runtime requires it.

For an offline rebuild, unpack the source to `run/` in a separate directory and run `python3 pack.py run --source` with the supplied script. The packer sorts paths and uses fixed ZIP metadata. A different zlib can change the compressed hash. Compare decompressed per-file manifests. With the original snapshot and a verified clean checkout available, compare every source path before transferring the reviewed differences.

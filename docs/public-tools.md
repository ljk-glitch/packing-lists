# Public tools (Packing Lists and Gel Lab for friends)

Status: **Implemented and deployed** (PR 75 merged 2026-12-20; live at https://ljk-app.github.io/). Build script and tests verified locally. Owner-reported 2026-12-20: R01 (shared origin), R02 (public copies), R05 (keys/no sync) and an offline/export-import check passed on the live site. Organisation `ljk-app`, repo `ljk-app.github.io` (Unverified from Git: created by Loris, not visible from this repo).

## What it is
A second, public copy of Packing Lists and Gel Lab on a different origin (`https://ljk-app.github.io/`). It is generated from this repo; there is no second codebase. Personal apps and URLs (`ljk-glitch.github.io/packing-lists/`) are unchanged.

Public layout: `/` landing, `/packing/`, `/gels/`. Each app has its own service-worker scope and cache prefix. Data stays in the visitor's browser; manual export/import works as in the personal apps.

## How it is built
`node scripts/build-public.js <outdir>` (plain Node, no dependencies) copies an explicit allowlist and applies these transforms only:
- `sync.js` script tag -> `sync-local.js` (`public-site/sync-local.js`, about 25 lines, writes to localStorage only; both apps save through `Sync.commit`);
- "All apps" hub link -> "All tools" link to the landing page;
- `https://api.github.com` removed from the CSP `connect-src`;
- sync entries removed from the service-worker file lists.

The script fails if the output contains any non-allowlisted file or forbidden string (sync code, `api.github.com`, `app-data`, `apps/`, token, owner name, Puglia, debrief). Default content (the former "Puglia" race and note) was neutralised in the source (decision by Loris, 2026-12-20): the Gel Lab default race is now "Example race". Devices that already saved data keep it.

## How changes reach both deployments
1. Change Packing Lists or Gel Lab once, here. Bump the app's `sw.js` cache name. Merge needs Loris's go.
2. The personal site updates when the merge lands on `main`.
3. The public site updates only when the workflow in the public repo runs (manual "Run workflow", plus a weekly schedule). It checks out this public repo, builds, deploys. The template is `public-site/deploy-pages.yml`.
4. If an edit adds a new file or sync reference to either app, the build fails loudly; update the allowlist in `scripts/build-public.js` deliberately.

## Security notes
- Separate origin: public tools cannot read the personal origin's localStorage, IndexedDB or caches.
- No credentials: the public repo has no secrets; the workflow requests only `contents: read` and Pages deploy permissions.
- This repo is itself public, so the personal app interface stays publicly readable; this change does not alter that.
- Only generated output may be pushed to the public repo, never this repo's docs, audit package or releases.

## Manual steps (Loris)
1. Create a GitHub organisation (Loris chose `ljk-app`; check it is free).
2. Create a public repo `ljk-app.github.io` in it; copy `public-site/deploy-pages.yml` to `.github/workflows/deploy.yml`.
3. Repo Settings > Pages > Source: GitHub Actions. Actions allowed; no secrets.
4. Add the new repo to the Claude project (optional, for later maintenance).
5. Run the workflow, then redo owner checks R01 (shared origin), R02 (no private copies), R05 (no keys or sync) on the public site.

## Tests
`node tests/public-build.test.js` builds, serves over a separate origin and checks: no `/sync/`, landing links, defaults without personal content, local saving, separate service-worker scopes, offline reload, only the local origin contacted. Personal sync is covered by the unchanged `tests/browser.test.js`.

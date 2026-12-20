# Privacy

Review the [media transfer rules](stabilization.md#transfer-boundaries) before queuing files. Direct links, derivative images, backups and CDN caches need independent review. The owner must verify production retention and the public policy.

How personal data is handled. Technical controls are in [security.md](security.md) and the field allowlist in [data-formats.md](data-formats.md); this file does not repeat them. It is documentation, not legal advice. Status tags: see [README](README.md#status-legend).

## Whose data

- **Owner records** stay in the browser or selected private services until transferred. WordPress reports need manual publication. Files in uploads may already be public by direct URL, including on drafts.
- **Third parties** appearing in debriefs (partners, group): never published; the importer drops those fields and a name check can hold a report that contains names.
- **Website visitors**: IP addresses and usage statistics via the analytics plugin and via the map-tile services their browser contacts.

## External services and transfers

| Service | Data sent | By whom | Purpose |
|---|---|---|---|
| GitHub (API, Pages) | Phone: app data files and re-encoded photos (to a private repo). Server: read requests with a read-only token. Pages serves code only. | Phone, server | Sync, import |
| Nolio | Workout queries with a read-only token; the server sends none of the site visitors' data | Phone, server | Tracks, totals |
| swisstopo (tiles, geo.admin.ch) | Visitor browser requests map tiles (visitor IP and tile area visible); phone requests peak lookups with track coordinates | Visitor browser, phone | Maps, summit detection |
| OpenTopoMap / OSM, Overpass mirrors | Tiles outside Switzerland. Overpass receives bounding boxes for fallback summit search and pass windows including Swiss windows | Visitor browser for tiles, owner browser for lookups | Maps, pass and summit search |
| Dropbox (Race Notes only) | Audio recordings the owner chooses to back up | Phone | Backup |
| Google Search Console | Receives nothing from the site except crawl access; reports search data to the owner | Google | SEO |
| Independent Analytics | Stored by the WordPress plugin in the site's own database | Server | Visitor statistics |
| Fonts, scripts | Space Grotesk, News Cycle, Roboto (latin, variable) and Leaflet are bundled, no CDN. Roboto and any Elementor assets are loaded by the site (**Unverified** whether from the host or Google) | | |

The apps' own list of transfers is [../DATA-TRANSFERS.md](../DATA-TRANSFERS.md).

## Public tools (Open PR, not deployed)

The planned public copy of Packing Lists and Gel Lab stores data only in each visitor's browser, has no sync, account, analytics or external requests, and ships neutral default content. See [public-tools.md](public-tools.md).

## Visitor analytics (Reported by owner)

**Independent Analytics** (WordPress plugin, installed by the owner). **Retention: twelve months**, older data deleted. Settings (IP handling, cookies, excluded roles, dashboard access) are not in the repositories: **Unverified**; confirm them with the checklist in [hosting.md](hosting.md#manual-verification-checklist). The Tour Book plugin adds no tracking. Plausible/Umami, once on the roadmap, are superseded by this choice.

## Privacy policy maintenance

The Impressum and Datenschutz pages are WordPress pages written by hand by the owner (**Unverified** content). Keep them in step with this file. Review them whenever one of these changes: analytics plugin or its settings, a map or tile provider, a new external script or embed, newsletter (planned), share-graph/UTM links (planned), hosting provider, or the retention period. Checklist:

- [ ] Names the hosting provider/operator and where logs are kept.
- [ ] Describes analytics, what is stored, the twelve-month retention and how to object.
- [ ] Mentions that map tiles are loaded from swisstopo and OpenTopoMap/OSM (visitor IP reaches them).
- [ ] States whether cookies are set.
- [ ] Contact for access/deletion requests.
- [ ] Reviewed date, repeated with the six-month credential routine ([security.md](security.md#rotation)).

## Retention and deletion

| Data | Retention |
|---|---|
| Analytics | 12 months |
| Debriefs, cloud copy | until the owner deletes them; Git history of the private repo keeps older versions |
| Photos in the inbox | A confirmation permits removal from the current tree. Git history and other copies can persist. Deleting a branch gives no assurance of erasure. |
| WordPress drafts/uploads/backups | until deleted; backup retention **Unverified** |

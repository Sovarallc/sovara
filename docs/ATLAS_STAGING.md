# Sovara World Atlas Bridge: Owner-controlled import

**Status:** a staged geographical bridge is available in the development branch. It is NOT a deployed procedural map system. The live world remains as it was until deployment and an explicit owner publish.

## What to deploy

This branch adds `sovara_private/map_bridge.php` and `sovara_private/views/map_bridge.php`, modifies the router and administrative World Atlas view, and adds tests. Both PHP files belong in the **private sibling directory** next to `public_html`, **not inside the website's public document root**.

Do not create a `sovara_private` directory inside Hostinger's `public_html`. Back up your application and map file before deploying. This release requires **no new SQL migration**, but the PHP application must have filesystem permission to create `sovara_private/atlas_revisions` and update `public_html/assets/map/world.geojson`.

## Owner workflow

1. Open the **Azgaar fork** and export **Download Sovara GeoJSON**. Save the original editable Azgaar `.map` separately.
2. In **Central Administration → World Atlas**, upload the generated GeoJSON. This stores a draft only in `sovara_private/atlas_revisions/draft.geojson`.
3. Review the world preview and choose exactly **one imported source country**.
4. Choose the corresponding **existing Sovara database nation** from the dropdown. Source map state IDs are never treated as game nation IDs.
5. Choose **Append** to add a new nation, or select the exact already published region to replace. To replace a region, type `REPLACE` and provide the owner password. To update the founding kingdom, select its matching existing region, not Append.
6. The server validates the latest map and draft fingerprints, creates a timestamped private backup and atomically updates only that chosen region. Other published regions remain.
7. If necessary, select a previous revision, type `RESTORE` and supply the owner password. Restore also creates a backup of the current live map.

## Rules and limitations

- Source geometry must be a fictional XY GeoJSON `FeatureCollection` of 1–500 polygon/multipolygon regions under 2 MB. Each closed ring needs area, with <=25,000 vertices per region and <=150,000 total.
- We preserve multipart islands. Advanced coastline intersection checking, holes and shared topological boundaries are not yet guaranteed. Do not treat it as production geospatial simulation.
- The **original map** is untouched by uploading a draft. Publication is owner-only, CSRF-protected and requires a fresh password.
- Existing nation identities remain in the database. A selected draft shape gets its nation `id`, capital, governance and acres from that database.
- The selected region can be explicitly replaced with a backup; it cannot overwrite an already linked **different** nation's region.
- Current Atlas still uses an SVG frontend. Generated terrain generation, automatic new land, economy synchronization and direct live editing in Azgaar remain future work.
- Public background artwork upload is independent and still immediate. It should be used cautiously when map extent/layout changes.
- The shared website Studio source editor can still edit `world.geojson`; use the Atlas workflow instead for safer revisioning.

Do not merge or deploy without PHP lint and `tests/atlas-smoke.php` succeeding.

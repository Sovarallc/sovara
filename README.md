# SOVARA — Hostinger Founding Site

**Version:** 1.0 founding-site starter · **Platform:** PHP 8.2+ / MySQL 8 or MariaDB · **Hosting target:** Hostinger hPanel (PHP hosting)

A functional development shell for SOVARA: Empire of the Globe, with a navy-and-gold interface, founding monarchy, citizen accounts, owner administration, a Website Studio for page/theme/media/source editing, official dispatches, and a custom XY GeoJSON World Atlas. It is designed to let the founder develop the original map independently and connect it through the owner control panel.

This is **not** the completed multiplayer simulation. Country sales, payment processing, automated terrain generation, live economy, elections, combat, email verification/password reset, and the 3D world are not yet implemented. Nation proposals are administrative requests only, and registrations default to CLOSED. The public privacy and terms pages are clearly marked drafts and must be finalized before launch.

## Quick start

1. Read **docs/INSTALLATION.md**.
2. Create a Hostinger MySQL database and database user.
3. Upload `public_html/` to your website's `public_html` folder.
4. Upload `sovara_private/` alongside (not inside) `public_html/`.
5. Copy `sovara_private/config.example.php` to `sovara_private/config.php`, and fill in database details.
6. Generate a **new private** installation key on your own system with `php tools/generate-install-key.php` before uploading, or create `sovara_private/INSTALL_KEY.txt` outside the webroot with a securely generated random key. This file is **never committed to GitHub**.
7. Visit `https://your-domain.example/install.php`, using that private installation key.
8. Sign in as the owner. You can open **Central Administration** from the sidebar.

### Owner Website Studio

After installation, open **Central Administration → Website Studio** to create or edit pages, change selected colors, upload graphics, or edit selected existing source files with owner-password confirmation, backups, and rollback. Read **docs/SITE_STUDIO.md** before editing PHP on a live host. The code editor does not provide unlimited file-system access, does not sync edits back to GitHub, and does not automatically create gameplay modules.

### Primary routes

- `index.php?r=home` — landing
- `index.php?r=world` — interactive fictional World Atlas (SVG + GeoJSON)
- `index.php?r=nations` — nation directory
- `index.php?r=government` — founding government
- `index.php?r=establish` — nation proposal intake (no charge)
- `index.php?r=admin` — owner control panel

### Map file

`public_html/assets/map/world.geojson` is **starter placeholder geography**, not the final Sovara map. Replace it via **Central Administration → World Map** with original geographical data and optionally upload a matching PNG/JPEG/WebP map artwork (FeatureCollection, Polygon/MultiPolygon, fictional local XY coordinates, up to 500 features and 2MB). The map viewer is in `public_html/assets/js/world-map.js`. Detailed instructions are in `docs/MAP_INTEGRATION.md`.

### Logo

`public_html/assets/img/sovara-mark.svg` is a temporary standalone emblem that follows the established navy/gold visual direction. Upload the existing official branding using **Central Administration → Branding** (PNG or WebP).

### Change control and backups

Keep the repository private if possible; when public, source code is visible to everyone. Commit only non-secret source code; never commit `config.php`, `installed.lock`, `INSTALL_KEY.txt`, player data exports, or payment/SMTP secrets. Keep protected backups of the database before releases and map updates. Owner tools can edit designated source code on the live host; back up and test source changes before publishing, and reconcile hosting changes back to GitHub manually.

**There is no claim of production readiness or payment/security audit.** Further hardening, privacy/legal reviews, spam protection, and recovery procedures are required before opening public accounts or processing money.

### Current repository scope

This repository contains the SOVARA PHP/Hostinger **website shell**, not a fork or modified build of Azgaar. The Azgaar-derived World Editor and secure country/province permission system are subsequent milestones. Do not represent the starter GeoJSON atlas as a complete Azgaar integration.

### Sovara Command Center (development branch)

The new owner-only Command Center adds a dedicated administrative sidebar, real dashboards, nation directory, moderation reports, searchable player controls, and runtime diagnostics. Read `docs/COMMAND_CENTER.md` before deployment. Do not use the unrelated imported root-level admin panel templates as Sovara application routes. For an existing installation apply migration `docs/MIGRATIONS/003_COMMAND_CENTER.sql` first.

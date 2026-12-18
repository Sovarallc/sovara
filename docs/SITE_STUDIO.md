# Sovara Website Studio: owner editing from the browser

The owner account can visit **Central Administration → Website Studio** after the Hostinger installation is complete. It is not available to nation owners, governors, regular administrators or citizens.

## Features available now

**Pages & Content:** Create and edit public text pages, publish/unpublish them, and optionally add them to the sidebar navigation. Slugs `about`, `guide`, `privacy`, `terms`, and `safety` replace the corresponding built-in placeholder page when a published custom page exists. New pages use `index.php?r=page&slug=your-page`. HTML is escaped. This is a text editor, not a drag-and-drop page builder.

**Theme Editor:** Adjust five base CSS colors without editing files. Some legacy decorative gradients and other colors are still embedded in the stylesheet, so this is not yet a complete visual builder.

**Media Library:** Upload PNG/JPEG/WebP images up to 3 MB. Images live under `public_html/assets/uploads/` and are named using random identifiers. The upload directory forbids executable source files in the Apache configuration. Use the displayed paths in future content modules.

**Developer Files:** Edit selected existing PHP templates, the application router, CSS/JS, and GeoJSON files. Add new CSS/JS files and PHP modules under `sovara_private/modules/`. To connect a new file, edit the appropriate layout or router to load it. A newly created module does nothing until deliberately included. Full access to system credentials, installation keys, PHP bootstrap, installer, arbitrary file paths, or database content is intentionally not provided.

### Developer Files security rules

- Access requires the authenticated **owner** session. Every source creation, save or rollback asks for the account password again and uses the normal CSRF token.
- Current file SHA-256 must match the value loaded into the editor. Stale changes are refused.
- For changes to existing files, the system saves a private backup outside the public webroot before atomic replacement. Previous versions appear under **Restore previous version**. PHP edits receive a token/parse validation before being written, but that does not detect runtime errors.
- File changes are logged in `audit_log`. A change saved on hosting does **not** automatically commit to GitHub.
- `sovara_private/studio_backups/` is outside public access and is ignored by Git. Keep offsite backups. Never put the entire `sovara_private` folder under the website's public document root.
- Only a limited set of filenames is editable. Missing files, symlinks, unexpected paths, and config/installer files are blocked.

**Important:** Even with these precautions, browser-based editing of executable PHP is a powerful and risky operation. Use HTTPS, unique credentials, 2FA where available at the hosting and GitHub layers, proper backups, and ideally a staging host. If the owner account is compromised, a source editor can compromise the site. Avoid using it on a large public deployment without an independent security review. For emergency recovery, use Hostinger File Manager or deploy a known-good GitHub commit.

## Installing

For a **new** website, follow `docs/INSTALLATION.md`. `sovara_private/sql/schema.sql` creates `site_pages` automatically.

For an **existing** installation, back up the database and website; upload changed code to both `public_html` and `sovara_private`, then run `docs/MIGRATIONS/002_SITE_STUDIO.sql` **once** against the existing database through a trusted administration interface. Do not rerun `install.php` or remove `installed.lock`. Ensure PHP can write its selected source files and the private backup folder, but do not use world-writable permissions.

For creating a **new PHP game module**, use Developer Files to write it under `sovara_private/modules/`, then include its file via a guarded owner-only or game route in `sovara_private/router.php`. This is programming, not a no-code feature generator. Never include arbitrary user input as a filename.

## Still to be developed

- Azgaar fork integration and world-generation/editor backend.
- Nation purchasing, payment confirmation, land allocation and government licensing.
- Country-level permission system and economic simulation with jobs/taxes/salaries.
- Full WYSIWYG drag-and-drop builder, code review workflow, file tree, asset references in rich text, database migrations dashboard, safe automatic deployments, server monitoring and automatic GitHub sync.

The Website Studio is the owner's **control center**, not a substitute for building these additional game systems and testing them.

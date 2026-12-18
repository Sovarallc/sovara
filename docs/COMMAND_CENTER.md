# Sovara Central Administration System: Command Center

## Purpose
The command center is the owner-only dashboard for **Sovara: Empire of the Globe**. The interface is inspired by the organizational structure of the separately uploaded Yikaku admin panel, but all PHP, SQL, CSS, and JavaScript in this module are implemented for Sovara's own data model.

**Do not run the uploaded root-level \`autoload.php\`, \`index.php\`, \`dashboard/*.phtml\`, or other WoWonder-style templates as part of Sovara.** They depend on unrelated tables, functions, and global variables. They are reference files, not integrated application code. Deploy only the contents of \`public_html\` as the public document root; \`sovara_private\` must remain outside it. The root-level imported \`index.php\` redirects to an unrelated application path and is not Sovara's entrypoint.

## Command Center pages

| Section | Actual functionality |
| --- | --- |
| Dashboard | Live counts of accounts, nations, open proposals, published news, published pages, open reports; 12-month registration chart; recent audit events |
| Nation Directory | Read-only list of nation records, human citizenship counts, NPC population, acreage, and peace mode |
| Nation Proposals | Existing review workflow. Review status does not create territory or collect money |
| Player Accounts | Search/pagination; update eligible player/moderator/admin roles with owner password. Owner role cannot be assigned or modified |
| Reports & Moderation | Review real player submissions and update review status; no automatic penalties |
| Founding Nation | Existing settings for the founder's country |
| World Atlas | Existing geographic artwork and GeoJSON upload workflows |
| Legislation | Existing founding nation legislation drafts and statuses; not law enforcement |
| Newsroom | Existing publication and visibility controls |
| Website Studio | Existing page editor, brand theme, media uploads and selected source files with backups |
| Branding & Design | Existing logo upload controls |
| Site Settings | Existing site notice, registration, proposal intake, and *planning-only* license prices |
| System Status | PHP/DB diagnostics, HTTPS detection, map presence, missing-feature flags |
| Activity Log | Existing owner action log plus new moderation actions |

### Reporting

- Logged-in players can submit reports at \`index.php?r=report\` (linked in the site footer).
- Subjects and descriptions are stored as text and HTML-escaped on output.
- Maximum **3 reports per account per 24 hours**.
- Report dispositions: **open**, **reviewing**, **resolved**, or **dismissed**.
- Report handling does **not** automatically suspend or punish the reported party.

### Setup

- **New installation:** \`sovara_private/sql/schema.sql\` creates \`community_reports\` automatically.
- **Existing Sovara installation:** back up the DB, then apply \`docs/MIGRATIONS/003_COMMAND_CENTER.sql\` with phpMyAdmin. If the 1.1 Website Studio migration was not previously run, also apply \`docs/MIGRATIONS/002_SITE_STUDIO.sql\` first.
- Do not rerun the main site installer on an existing installation.
- Deploy updated \`sovara_private\` files beside your \`public_html\` and the new \`public_html/assets/css/admin-console.css\` and \`public_html/assets/js/admin-console.js\`.
- Sign in as the owner and visit \`index.php?r=admin\`.

### Security and limitations
The existing owner session, CSRF token and database access checks remain in place. Role updates require fresh owner password verification. Audit records record role/report changes. User account passwords, payment credentials, and installer keys are never shown in the UI.

This is an **administration shell with real controls over currently implemented modules**. It is **not** yet a full visual game builder, a complete economy, an Azgaar engine fork, a country-license payment processor, a virtual-city builder, or a replacement for SQL migrations. Do not suggest otherwise in launch materials.

## Future milestones
1. A territory-generation queue and editor backed by persistent world region IDs, Azgaar data integration, and audit trails.
2. Nation-specific administrator roles, domestic government workflows, constitutional rules and NPC controls.
3. Full moderation workflows, appeals, reversible account suspensions and trust/safety review.
4. Economic systems, national budgets, licensing and commerce.
5. Deployment/staging support, automated testing, source synchronization and rollback.

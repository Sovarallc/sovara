# Install SOVARA on Hostinger (hPanel)

## Requirements

- A Hostinger Web or Cloud plan that supports PHP and MySQL/MariaDB (not just the no-code Website Builder).
- PHP 8.2 or newer with `pdo_mysql`, OpenSSL, and recommended `mbstring` extensions.
- A MySQL database, database user, and HTTPS/domain configuration.
- Permissions to create a sibling folder **outside** the public webroot.

## Where the files go

The downloaded ZIP contains two top-level folders:

```text
YOUR WEBSITE ROOT/
├── public_html/              <-- web-accessible document root
│   ├── index.php
│   ├── install.php
│   └── assets/
└── sovara_private/           <-- NOT public, alongside public_html
    ├── bootstrap.php
    ├── config.example.php
    ├── router.php
    ├── views/
    └── sql/
```

**Important:** If your Hostinger file system has a different website path, keep these two folders siblings or adjust the `require` path in `public_html/index.php` and `public_html/install.php`. Never place `sovara_private` under a public directory. Do not upload the whole ZIP into `public_html` without separating its folders.

## Setup in hPanel

1. Connect the domain to the hosting plan, enable SSL/HTTPS, and confirm the blank hosting site loads.
2. In hPanel, go to the website's database settings (typically **Databases → Management**) and create a MySQL database with a unique user and strong password. Record host, database name, username, password.
3. Open hPanel File Manager at your website root. Put the contents of the `public_html` package into your real `public_html`. Keep `.htaccess` files and `assets` folders.
4. At the website root, create `sovara_private` **outside** `public_html`. Upload its contents there.
5. Duplicate `sovara_private/config.example.php` as `config.php` and enter the real credentials. The install process reads this file privately.
6. Create a **fresh, private** `sovara_private/INSTALL_KEY.txt` outside the webroot. For example run `php tools/generate-install-key.php` from the project root before upload, then upload the generated file separately via secure File Manager. Alternatively generate 64 hex characters with a trusted cryptographic random generator and write that string to `INSTALL_KEY.txt` manually. **Never commit this file to GitHub**. Confirm it exists and copy its contents privately; do not email or publicly share it.
7. Browse to `https://YOUR-DOMAIN/install.php`, enter the installation key, your founder username and email, and a unique password of at least 12 characters.
8. The installer creates the tables, the initial founding kingdom, a single owner account, and `installed.lock`. It removes `INSTALL_KEY.txt` where permitted, then signs the owner in.
9. Open **Central Administration**. Adjust the founding kingdom, map data, and logo. Open **Website Studio** to create pages, customize theme colors, upload approved images, or edit selected source code after reviewing `docs/SITE_STUDIO.md`.
10. Keep registration closed until your privacy/terms, recovery email, anti-abuse systems, and security reviews are ready. The installer intentionally disables new account registration by default.

## Security and hosting cautions

- Use HTTPS before entering passwords. Do not give hosting passwords to ChatGPT or store them in the public repository.
- **Never expose** `config.php`, SQL exports, `installed.lock`, or installation credentials. `sovara_private` must remain outside `public_html`.
- Private owner actions require a logged-in owner session, and state-changing forms include CSRF tokens.
- This is an initial codebase. Set up email validation, password reset, abuse prevention, data rights and deletion workflows, monitoring, restore drills, and security testing before opening a public game.
- Nation payment prices are visual planning values. No payment endpoint or real-money purchase exists.
- Back up the database and old GeoJSON map file before any large upgrade.
- Store a clean repository in GitHub; never push the live `config.php` or install key.

## Developer notes

- Pages are routed through `index.php?r=...`, so Apache rewrite configuration is not required.
- SQL tables are created by `sovara_private/sql/schema.sql` during installation.
- The first nation has 12.5 million **placeholder acres** and NPC population zero; adjust through the owner dashboard.
- Future site/game upgrades can swap the GeoJSON layer for a tile/canvas/3D world without changing the nation database IDs.
- When moving hosting, migrate both the database and private settings, verify account hashes, and test against a staging clone before the DNS cutover.

## Common issues

| Symptom | Check |
| --- | --- |
| Installer says config missing | `sovara_private/config.php` copied and correct location |
| Installer says database connection unavailable | Hostinger MySQL host/name/user/password and PHP `pdo_mysql` |
| A blank / error page | Hosting PHP error logs, PHP extensions and sibling directory paths |
| CSS missing | `assets/css/app.css` uploaded to the webroot and correct domain |
| Map not appearing | `assets/map/world.geojson` uploaded; browser console errors |
| Cannot edit uploaded map/logo | Permissions of `public_html/assets/map` and `assets/img` |
| Installer disabled | `installed.lock` already exists; do not remove it casually |

## Repository security

The checked-in source intentionally omits `sovara_private/INSTALL_KEY.txt`, `sovara_private/config.php`, `installed.lock`, real passwords, and database contents. Keep the installer key outside GitHub and remove the installer after installation. If the repository is public, anybody can read the code; change its visibility in GitHub if source privacy is desired.

## Website Studio updates

If this is an upgrade to an already installed version, do **not** run the installer again. Apply `docs/MIGRATIONS/002_SITE_STUDIO.sql` after backing up the database, then deploy the changed application files. See `docs/SITE_STUDIO.md`.

## Command Center module

A new owner dashboard has been prepared with Sovara-specific statistics, navigation, player role management and player reports. See `docs/COMMAND_CENTER.md`. New installations receive `community_reports` through `schema.sql`; existing installations must apply `docs/MIGRATIONS/003_COMMAND_CENTER.sql` after a database backup. Upload only the `public_html` contents to the webroot, never the unrelated reference admin templates in the repository root.

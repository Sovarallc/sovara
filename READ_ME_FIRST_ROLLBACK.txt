SOVARA EMERGENCY ROLLBACK
========================

These FOUR files are from the Sovara GitHub release BEFORE the map bridge
update, when the initial website and Command Center had been working.

Only use these if the map update caused the site failure. If Hostinger
provides a dated working backup, restoring that backup is preferable.

1. Go to Hostinger File Manager.
2. Open the domain's folder. You should see public_html and sovara_private
   side-by-side. Do not move either directory.
3. Make backup copies of your current files before replacing them.
4. Extract this ZIP. Open the extra GitHub wrapper folder.
5. Restore these FOUR files to the exact paths shown:
     public_html/index.php
     public_html/assets/js/world-map.js
     sovara_private/router.php
     sovara_private/views/admin.php
6. LEAVE THESE ALONE:
     sovara_private/config.php  (database credentials)
     sovara_private/installed.lock
     public_html/assets/map/world.geojson  (your actual saved geography)
     your real database and users
7. Do not upload the old unrelated WoWonder admin-panel ZIP, files or UI
   templates. The EXTRA map_bridge.php files from the failed update can
   stay in place unused; the restored older router does not load them.
8. Reload https://sovara.gg/ and sign in. If you still get a white page or
   server error, read the *latest* PHP logs in Hostinger rather than
   deleting more files.

The files in this archive are historical pre-map code. Any newer
Website Studio or customized owner-panel source edits to these exact
files will be replaced by this rollback. Do NOT overwrite your
current database or private configuration. This package has not
been deployed by ChatGPT to Hostinger.

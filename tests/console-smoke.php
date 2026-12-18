<?php
declare(strict_types=1);
require __DIR__.'/../sovara_private/bootstrap.php';
require __DIR__.'/../sovara_private/views/components.php';
require __DIR__.'/../sovara_private/studio.php';
require __DIR__.'/../sovara_private/admin_console.php';
$tabs=console_tab_names();
assert(isset($tabs['overview'],$tabs['nations'],$tabs['applications'],$tabs['users'],$tabs['reports'],$tabs['system'],$tabs['studio'],$tabs['audit']));
if (isset($tabs['recruitment']) || isset($tabs['streaming'])) throw new RuntimeException('Imported social platform feature leaked into Sovara navigation');
if (isset(studio_source_files()['sovara_private/config.php'])) throw new RuntimeException('Sensitive file exposed to editor');
echo "Sovara command center smoke tests passed.\n";

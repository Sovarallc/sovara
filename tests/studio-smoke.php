<?php
declare(strict_types=1);
require __DIR__.'/../sovara_private/bootstrap.php';
require __DIR__.'/../sovara_private/studio.php';
function check(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
function expectFailure(callable $action, string $message): void {
 try {$action();}catch(Throwable $exception){return;}
 throw new RuntimeException($message);
}
$files=studio_source_files();
check(isset($files['public_html/assets/css/app.css']),'Missing editable CSS');
check(isset($files['sovara_private/router.php']),'Missing owner router entry');
check(!isset($files['sovara_private/config.php']),'Secret config is editable!');
expectFailure(fn()=>studio_source_path('sovara_private/config.php'),'Secret path was accessible');
expectFailure(fn()=>studio_file_validate('public_html/assets/js/app.js',str_repeat('a',270000)),'Oversized code accepted');
expectFailure(fn()=>studio_file_validate('sovara_private/views/pages.php','<?php function bad( {'),'Malformed PHP accepted');
expectFailure(fn()=>studio_file_validate('public_html/assets/map/world.geojson','not json'),'Invalid GeoJSON accepted');
studio_file_validate('sovara_private/views/pages.php','<?php echo "OK";');
studio_file_validate('public_html/assets/map/world.geojson','{"type":"FeatureCollection","features":[]}');
check(str_contains(studio_source_path('public_html/assets/css/app.css'),'app.css'),'Wrong CSS path');
echo "Website Studio smoke checks passed.\n";

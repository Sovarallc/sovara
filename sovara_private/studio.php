<?php
declare(strict_types=1);
/** Owner-only Website Studio utilities. Never include secrets in the editable file list. */

function studio_source_files(): array {
    $files = [
        'public_html/assets/css/app.css' => 'Site stylesheet',
        'public_html/assets/js/app.js' => 'Site interactions',
        'public_html/assets/js/world-map.js' => 'World Atlas renderer',
        'public_html/assets/map/world.geojson' => 'Fictional map geometry',
        'public_html/robots.txt' => 'Search crawler instructions',
        'sovara_private/views/pages.php' => 'Public page templates · advanced',
        'sovara_private/views/layout.php' => 'Shared layout · advanced',
        'sovara_private/views/components.php' => 'UI components · advanced',
        'sovara_private/views/admin.php' => 'Administration interface · advanced',
        'sovara_private/router.php' => 'Request handling and application logic · advanced',
        'sovara_private/admin_console.php' => 'SCAS owner command center · advanced',
    ];
    // Newly created assets/modules appear after creation. Do not scan arbitrary paths.
    foreach (['public_html/assets/css'=>'css','public_html/assets/js'=>'js','sovara_private/modules'=>'php'] as $folder=>$ext) {
        $directory = studio_root() . '/' . $folder;
        if (!is_dir($directory) || is_link($directory)) continue;
        foreach (scandir($directory) ?: [] as $name) {
            if (!preg_match('/^[a-z][a-z0-9_-]{1,48}\.' . $ext . '$/D', $name)) continue;
            $path=$directory.'/'.$name;
            if (!is_file($path) || is_link($path)) continue;
            $key=$folder.'/'.$name;
            $files[$key] ??= $folder==='sovara_private/modules' ? 'Custom backend module: '.$name : 'Custom asset: '.$name;
        }
    }
    return $files;
}
function studio_root(): string { return dirname(APP_PRIVATE); }
function studio_source_path(string $key): string {
    if (!array_key_exists($key, studio_source_files())) throw new RuntimeException('This file is not editable through the website.');
    $root = realpath(studio_root());
    $path = realpath(studio_root() . '/' . $key);
    if (!$root || !$path || !str_starts_with($path, $root . DIRECTORY_SEPARATOR) || is_link($path) || !is_file($path)) {
        throw new RuntimeException('The selected source file is unavailable.');
    }
    return $path;
}
function studio_file_validate(string $key, string $contents): void {
    if (strlen($contents) > 262144) throw new RuntimeException('Source files are limited to 256 KB.');
    if (str_ends_with($key, '.php')) {
        try { token_get_all($contents, TOKEN_PARSE); }
        catch (ParseError $e) { throw new RuntimeException('PHP syntax check failed: ' . $e->getMessage()); }
    } elseif (str_ends_with($key, '.geojson')) {
        $geo = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($geo) || ($geo['type'] ?? '') !== 'FeatureCollection' || !is_array($geo['features'] ?? null) || count($geo['features']) > 500) {
            throw new RuntimeException('Map file must be a GeoJSON FeatureCollection with at most 500 features.');
        }
        foreach ($geo['features'] as $feature) {
            if (!is_array($feature) || ($feature['type']??'') !== 'Feature' || !in_array($feature['geometry']['type']??'', ['Polygon','MultiPolygon'], true)) {
                throw new RuntimeException('Map features must be Polygon or MultiPolygon.');
            }
        }
    } elseif (str_contains($contents, "\0")) throw new RuntimeException('Binary data cannot be edited here.');
}
function studio_password_check(array $owner, string $password): void {
    $q = db()->prepare('SELECT password_hash FROM users WHERE id=? AND role="owner"');
    $q->execute([(int)$owner['id']]);
    $hash = $q->fetchColumn();
    if (!is_string($hash) || !password_verify($password, $hash)) throw new RuntimeException('Owner password was incorrect. No changes made.');
}
function studio_backup_dir(): string {
    $dir = APP_PRIVATE . '/studio_backups';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) throw new RuntimeException('Cannot initialize private backup storage.');
    if (is_link($dir)) throw new RuntimeException('Backup location is not safe.');
    return $dir;
}
function studio_backups(string $key): array {
    if (!isset(studio_source_files()[$key])) return [];
    $dir = studio_backup_dir();
    $prefix = hash('sha256', $key) . '-';
    $results = [];
    foreach (glob($dir . '/' . $prefix . '*.snapshot') ?: [] as $path) {
        if (!is_file($path) || is_link($path)) continue;
        $file = basename($path);
        if (!preg_match('/^[a-f0-9]{64}-\d{14}-[a-f0-9]{12}\.snapshot$/', $file)) continue;
        $results[] = ['id'=>$file, 'date'=>gmdate('Y-m-d H:i:s', filemtime($path) ?: time()), 'bytes'=>filesize($path)];
    }
    usort($results, static fn($a, $b) => strcmp($b['id'], $a['id']));
    return array_slice($results, 0, 20);
}
function studio_write_source(string $key, string $contents, string $expectedHash, array $owner): void {
    $path = studio_source_path($key);
    $current = file_get_contents($path);
    if ($current === false) throw new RuntimeException('Unable to read current source.');
    if (!hash_equals(hash('sha256', $current), $expectedHash)) throw new RuntimeException('This file changed since it was opened. Reload it before saving.');
    studio_file_validate($key, $contents);
    if ($current === $contents) throw new RuntimeException('No changes were made.');
    if (!is_writable($path) || !is_writable(dirname($path))) throw new RuntimeException('File or folder is not writable on the host.');
    $backups = studio_backup_dir();
    $backup = $backups . '/' . hash('sha256', $key) . '-' . gmdate('YmdHis') . '-' . bin2hex(random_bytes(6)) . '.snapshot';
    if (file_put_contents($backup, $current, LOCK_EX) !== strlen($current)) throw new RuntimeException('Backup could not be saved. Source was not changed.');
    @chmod($backup, 0600);
    $temp = tempnam(dirname($path), '.sovara-edit-');
    if ($temp === false) throw new RuntimeException('Cannot create a temporary source file.');
    try {
        if (file_put_contents($temp, $contents, LOCK_EX) !== strlen($contents)) throw new RuntimeException('Source could not be written.');
        if (!chmod($temp, fileperms($path) & 0777)) throw new RuntimeException('Cannot apply source file permissions.');
        if (!rename($temp, $path)) throw new RuntimeException('Source could not be published.');
    } finally { if (is_file($temp)) @unlink($temp); }
    audit((int)$owner['id'], 'studio_source_save', $key);
}
function studio_create_source(string $folder, string $filename, string $contents, array $owner): string {
    $choices=['public_html/assets/css'=>'css','public_html/assets/js'=>'js','sovara_private/modules'=>'php'];
    if (!isset($choices[$folder])) throw new RuntimeException('This folder cannot accept new source files.');
    $ext=$choices[$folder];
    if (!preg_match('/^[a-z][a-z0-9_-]{1,48}\.' . $ext . '$/D', $filename)) throw new RuntimeException('Use a short lowercase filename with the selected extension.');
    $path=studio_root().'/'.$folder;
    if (!is_dir($path) && !mkdir($path, 0750, true) && !is_dir($path)) throw new RuntimeException('Cannot create module folder.');
    if (is_link($path) || !is_dir($path)) throw new RuntimeException('Invalid destination.');
    $key=$folder.'/'.$filename;
    studio_file_validate($key,$contents);
    if (trim($contents)==='') throw new RuntimeException('New source file must contain code.');
    $target=$path.'/'.$filename;
    if (file_exists($target) || is_link($target)) throw new RuntimeException('A file with that name already exists.');
    $stream=@fopen($target,'x');
    if ($stream===false) throw new RuntimeException('Cannot create that file on the host.');
    $success=false;
    try {
        if (!flock($stream,LOCK_EX)) throw new RuntimeException('Cannot lock the new file.');
        $offset=0;$length=strlen($contents);
        while ($offset<$length) {
            $written=fwrite($stream,substr($contents,$offset));
            if ($written===false || $written===0) throw new RuntimeException('Cannot complete source file.');
            $offset+=$written;
        }
        fflush($stream);
        $success=true;
    } finally {
        flock($stream,LOCK_UN);
        fclose($stream);
        if (!$success) @unlink($target);
    }
    @chmod($target,0644);
    audit((int)$owner['id'],'studio_source_create',$key);
    return $key;
}
function studio_restore_source(string $key, string $id, string $expectedHash, array $owner): void {
    $found = false;
    foreach (studio_backups($key) as $b) if (hash_equals($b['id'], $id)) { $found = true; break; }
    if (!$found) throw new RuntimeException('The selected restore point is unavailable.');
    $contents = file_get_contents(studio_backup_dir() . '/' . $id);
    if ($contents === false) throw new RuntimeException('Cannot read the restore point.');
    studio_write_source($key, $contents, $expectedHash, $owner);
    audit((int)$owner['id'], 'studio_source_restore', $key);
}
function studio_page(string $slug, bool $publishedOnly = true): ?array {
    if (!preg_match('/^[a-z0-9-]{2,60}$/', $slug)) return null;
    $sql = 'SELECT * FROM site_pages WHERE slug=?' . ($publishedOnly ? ' AND published=1' : '');
    return row($sql, [$slug]);
}
function studio_navigation(): array {
    return all_rows('SELECT slug,title FROM site_pages WHERE published=1 AND show_in_nav=1 ORDER BY title ASC LIMIT 25');
}
function studio_theme_value(string $key, string $fallback): string {
    $value = setting('studio_' . $key, $fallback);
    return preg_match('/^#[0-9a-fA-F]{6}$/D', $value) ? $value : $fallback;
}
function studio_handle(string $action, array $owner): never {
    $redirect = static function(string $section = 'pages', array $args = []): never {
        redirect('admin', array_merge(['tab'=>'studio', 'section'=>$section], $args));
    };
    try {
        if ($action === 'owner-studio-page') {
            $id = (int)($_POST['page_id'] ?? 0);
            $slug = strtolower(trim((string)($_POST['slug'] ?? '')));
            $title = trim((string)($_POST['title'] ?? ''));
            $body = trim((string)($_POST['body'] ?? ''));
            if (!preg_match('/^[a-z0-9-]{2,60}$/D', $slug) || ulen($title) < 3 || ulen($title) > 150 || ulen($body) > 25000) throw new RuntimeException('Invalid page slug, title or content (25,000 characters maximum).');
            $reserved = ['about','privacy','terms','safety','guide'];
            if (!in_array($slug, $reserved, true) && in_array($slug, ['home','world','nations','nation','page','admin','dashboard','login','register','profile','article','news','establish','economy','citizens','businesses','military','diplomacy','parliament','laws','ieta'], true)) throw new RuntimeException('That page address is reserved by the game.');
            $published = isset($_POST['published']) ? 1 : 0;
            $show = isset($_POST['show_in_nav']) && !in_array($slug, $reserved, true) ? 1 : 0;
            if ($id > 0) {
                $exists = row('SELECT id FROM site_pages WHERE id=?', [$id]);
                if (!$exists) throw new RuntimeException('Page not found.');
                $s = db()->prepare('UPDATE site_pages SET slug=?,title=?,body=?,published=?,show_in_nav=?,updated_at=NOW() WHERE id=?');
                $s->execute([$slug, $title, $body, $published, $show, $id]);
            } else {
                $s = db()->prepare('INSERT INTO site_pages (slug,title,body,published,show_in_nav) VALUES (?,?,?,?,?)');
                $s->execute([$slug, $title, $body, $published, $show]);
                $id = (int)db()->lastInsertId();
            }
            audit((int)$owner['id'], 'studio_page_save', $slug);
            flash('Page saved. Published pages appear on the website immediately.');
            $redirect('pages', ['page_id'=>$id]);
        }
        if ($action === 'owner-studio-theme') {
            $defaults = ['bg'=>'#061522','panel'=>'#0a2033','gold'=>'#d8b46d','ivory'=>'#f5edda','teal'=>'#6dc5a7'];
            $colors=[];
            foreach ($defaults as $key => $default) {
                $value = (string)($_POST['theme_'.$key] ?? $default);
                if (!preg_match('/^#[0-9a-fA-F]{6}$/D', $value)) throw new RuntimeException('Invalid hexadecimal theme color.');
                $colors[$key]=strtolower($value);
            }
            db()->beginTransaction();
            try {
                foreach ($colors as $key=>$value) {
                    $sql = db()->prepare('INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
                    $sql->execute(['studio_'.$key,$value]);
                }
                audit((int)$owner['id'], 'studio_theme_save');
                db()->commit();
            } catch (Throwable $e) {db()->rollBack();throw $e;}
            flash('Theme colors updated.');
            $redirect('theme');
        }
        if ($action === 'owner-studio-media') {
            $upload = $_FILES['media_file'] ?? null;
            if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($upload['tmp_name']) || ($upload['size'] ?? 0) < 1 || $upload['size'] > 3*1024*1024) throw new RuntimeException('Choose an image under 3 MB.');
            $info = @getimagesize($upload['tmp_name']);
            if (!$info || !in_array($info['mime'] ?? '', ['image/png','image/jpeg','image/webp'], true) || $info[0] > 5000 || $info[1] > 5000 || $info[0] < 10 || $info[1] < 10) throw new RuntimeException('Images must be PNG, JPEG or WebP, between 10 and 5000 pixels per side.');
            $ext = ['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'][$info['mime']];
            $dir = APP_PUBLIC . '/assets/uploads';
            if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Cannot create image directory.');
            $name = 'image-' . gmdate('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file($upload['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Could not save image. Check hosting permissions.');
            @chmod($dir . '/' . $name, 0644);
            audit((int)$owner['id'], 'studio_media_upload', $name);
            flash('Image uploaded. Copy its URL from the Media Library.');
            $redirect('media');
        }
        if ($action === 'owner-studio-source-create') {
            studio_password_check($owner,(string)($_POST['owner_password']??''));
            $key=studio_create_source((string)($_POST['source_folder']??''),(string)($_POST['new_filename']??''),(string)($_POST['contents']??''),$owner);
            flash('New source file created. Custom modules are not executed until your application explicitly includes them.');
            $redirect('source',['file'=>$key]);
        }
        if ($action === 'owner-studio-source-save' || $action === 'owner-studio-source-restore') {
            $key = (string)($_POST['file_key'] ?? '');
            $expectedHash = (string)($_POST['expected_sha256'] ?? '');
            if (!preg_match('/^[a-f0-9]{64}$/D', $expectedHash)) throw new RuntimeException('Outdated editor session. Open the file again.');
            studio_password_check($owner, (string)($_POST['owner_password'] ?? ''));
            if ($action === 'owner-studio-source-save') studio_write_source($key, (string)($_POST['contents'] ?? ''), $expectedHash, $owner);
            else studio_restore_source($key, (string)($_POST['snapshot_id'] ?? ''), $expectedHash, $owner);
            flash('Source updated and a private restore point was saved.');
            $redirect('source', ['file'=>$key]);
        }
        throw new RuntimeException('Unknown Website Studio action.');
    } catch (Throwable $e) {
        error_log('[Sovara studio] '.$e->getMessage());
        flash('Website Studio: '.$e->getMessage(), 'error');
        $section = (string)($_POST['section'] ?? 'pages');
        if (!in_array($section, ['pages','theme','media','source'], true)) $section='pages';
        $redirect($section);
    }
}

<?php
declare(strict_types=1);

const APP_PRIVATE = __DIR__;
const APP_PUBLIC = __DIR__ . '/../public_html';

function config(): array {
    static $config = null;
    if ($config !== null) return $config;
    $file = APP_PRIVATE . '/config.php';
    if (!is_file($file)) throw new RuntimeException('Missing config.php. Follow INSTALLATION.md.');
    $config = require $file;
    if (!is_array($config)) throw new RuntimeException('Invalid site configuration.');
    return $config;
}
function db(): PDO {
    static $db = null;
    if ($db !== null) return $db;
    $c = config();
    $db = new PDO('mysql:host=' . $c['db_host'] . ';port=' . $c['db_port'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4',
        $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    return $db;
}
function e(?string $str): string { return htmlspecialchars((string)$str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function route_url(string $name, array $params = []): string { return 'index.php?' . http_build_query(array_merge(['r'=>$name], $params)); }
function redirect(string $name, array $params = []): never { header('Location: ' . route_url($name,$params), true, 303); exit; }
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('SOVARA_SESSION');
    session_set_cookie_params(['lifetime'=>0, 'path'=>'/', 'secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off', 'httponly'=>true, 'samesite'=>'Lax']);
    ini_set('session.use_strict_mode','1');
    session_start();
}
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function check_csrf(): void { if (!hash_equals(csrf(), (string)($_POST['_csrf']??''))) { http_response_code(419); exit('Form expired. Refresh the page.'); } }
function current_user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    $s=db()->prepare('SELECT id,username,email,role,created_at FROM users WHERE id=?');
    $s->execute([(int)$_SESSION['uid']]);
    return $s->fetch() ?: null;
}
function require_login(): array { $u=current_user(); if (!$u) redirect('login'); return $u; }
function is_staff(?array $u): bool { return $u !== null && in_array($u['role'], ['admin','owner'], true); }
function require_owner(): array { $u=require_login(); if ($u['role']!=='owner') {http_response_code(403);exit('Owner access only.');} return $u; }
function setting(string $key, string $fallback=''): string {
    static $cache = [];
    if (array_key_exists($key,$cache)) return $cache[$key];
    $s=db()->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$s->execute([$key]);
    $v=$s->fetchColumn(); return $cache[$key]=($v===false?$fallback:(string)$v);
}
function all_rows(string $sql, array $args=[]): array { $s=db()->prepare($sql);$s->execute($args);return $s->fetchAll(); }
function row(string $sql, array $args=[]): ?array { $s=db()->prepare($sql);$s->execute($args);return $s->fetch() ?: null; }
function count_rows(string $table): int { if (!in_array($table,['users','nations','applications','articles','laws'],true)) return 0; return (int)db()->query('SELECT COUNT(*) FROM '.$table)->fetchColumn(); }
function flash(string $message, string $kind='success'): void { $_SESSION['flash']=['message'=>$message,'kind'=>$kind]; }
function pop_flash(): ?array { $m=$_SESSION['flash']??null;unset($_SESSION['flash']);return $m; }
function audit(int $actor,string $action,string $subject=''): void { $s=db()->prepare('INSERT INTO audit_log (actor_id,action,subject) VALUES (?,?,?)');$s->execute([$actor,$action,$subject]); }
function slugify(string $input): string { $v=strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/','-',$input),'-'));return substr($v,0,80); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="'.e(csrf()).'">'; }
function form_action(string $action): string {return '<input type="hidden" name="action" value="'.e($action).'">';}
function ulen(string $s): int { return function_exists('mb_strlen') ? mb_strlen($s,'UTF-8') : strlen($s); }
function uslice(string $s,int $n): string { return function_exists('mb_substr') ? mb_substr($s,0,$n,'UTF-8') : substr($s,0,$n); }
function excerpt(string $s,int $n=180): string { return ulen($s)>$n ? uslice($s,$n).'…' : $s; }
function fmt(int|float|string $n): string { return number_format((float)$n,0,'.',','); }
function can_install(): bool {return !is_file(APP_PRIVATE.'/installed.lock');}

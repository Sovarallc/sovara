<?php
declare(strict_types=1);
$backend = dirname(__DIR__) . '/sovara_private/bootstrap.php';
if (!is_file($backend)) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sovara setup</title><body style="margin:0;padding:12vh 20px;background:#0c1a2b;color:#f0e8d7;font:16px/1.6 system-ui,sans-serif;text-align:center"><h1>Sovara setup is incomplete</h1><p>The protected application files are not installed in their expected folder.</p><p>Place <strong>sovara_private</strong> alongside <strong>public_html</strong>, then refresh.</p></body></html>';
    exit;
}
require $backend;
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
header('Cache-Control: private, no-store');
start_session();
if (can_install()) { header('Location: install.php', true, 302);exit; }
try { require APP_PRIVATE . '/router.php'; }
catch (Throwable $e) { error_log('[Sovara] '.$e->getMessage());http_response_code(500);echo '<!doctype html><html><title>Sovara</title><body style="font:16px sans-serif;background:#091827;color:#fff;padding:6rem;text-align:center"><h1>Sovara is temporarily unavailable.</h1><p>Please contact an administrator.</p></body></html>'; }

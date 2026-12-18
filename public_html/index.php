<?php
declare(strict_types=1);
require __DIR__ . '/../sovara_private/bootstrap.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: DENY');
header('Cache-Control: private, no-store');
start_session();
if (can_install()) { header('Location: install.php', true, 302);exit; }
try { require APP_PRIVATE . '/router.php'; }
catch (Throwable $e) { error_log('[Sovara] '.$e->getMessage());http_response_code(500);echo '<!doctype html><html><title>Sovara</title><body style="font:16px sans-serif;background:#091827;color:#fff;padding:6rem;text-align:center"><h1>Sovara is temporarily unavailable.</h1><p>Please contact an administrator.</p></body></html>'; }

<?php
/** Generate a unique private Hostinger installer key. RUN FROM PHP CLI, never through a public web request. */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only.'); }
$path = dirname(__DIR__) . '/sovara_private/INSTALL_KEY.txt';
if (file_exists($path)) { fwrite(STDERR, "Installation key already exists; refusing to overwrite.\n"); exit(1); }
$key = bin2hex(random_bytes(32));
if (file_put_contents($path, $key . "\n", LOCK_EX) === false) { fwrite(STDERR, "Could not write key.\n"); exit(1); }
@chmod($path, 0600);
echo "Created sovara_private/INSTALL_KEY.txt. Do not commit it. Upload it securely outside public_html.\n";

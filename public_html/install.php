<?php
declare(strict_types=1);
$backend = dirname(__DIR__) . '/sovara_private/bootstrap.php';
if (!is_file($backend)) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    exit('<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sovara installer</title><body style="background:#0c1a2b;color:#f0e8d7;font:16px/1.6 system-ui,sans-serif;padding:10vh 8%;text-align:center"><h1>Private backend missing</h1><p>Place the <strong>sovara_private</strong> folder next to <strong>public_html</strong> before installing Sovara.</p></body></html>');
}
require $backend;
header('X-Robots-Tag: noindex,nofollow');
header('Cache-Control: no-store');
start_session();
if (!can_install()) {http_response_code(404);exit('Installer disabled.');}
$error='';
if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
 check_csrf();
 $sent=(string)($_POST['install_key']??'');
 $secret=trim((string)@file_get_contents(APP_PRIVATE.'/INSTALL_KEY.txt'));
 if ($secret==='' || !hash_equals($secret,$sent)) $error='Incorrect installation key.';
 elseif (!is_file(APP_PRIVATE.'/config.php')) $error='Copy config.example.php to config.php and enter your database credentials first.';
 elseif (strlen((string)($_POST['password']??''))<12) $error='Owner password must be at least 12 characters.';
 elseif (!filter_var($_POST['email']??'',FILTER_VALIDATE_EMAIL)) $error='Enter a valid email address.';
 elseif (!preg_match('/^[a-zA-Z0-9_]{3,30}$/',(string)($_POST['username']??''))) $error='Username must be 3–30 letters, digits or underscores.';
 else {
    try {
      $pdo=db();
      $sql=file_get_contents(APP_PRIVATE.'/sql/schema.sql');
      foreach (preg_split('/;\s*(?:\r?\n|$)/',(string)$sql) as $statement) if (trim($statement)!=='') $pdo->exec($statement);
      $num=(int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
      if ($num!==0) throw new RuntimeException('An existing user database was detected. Installation stopped to protect it.');
      $p=password_hash((string)$_POST['password'],defined('PASSWORD_ARGON2ID')?PASSWORD_ARGON2ID:PASSWORD_DEFAULT);
      $q=$pdo->prepare('INSERT INTO users(username,email,password_hash,role) VALUES (?,?,?,?)');
      $q->execute([trim($_POST['username']),strtolower(trim($_POST['email'])),$p,'owner']);
      $id=(int)$pdo->lastInsertId();
      $nation=$pdo->prepare('INSERT INTO nations(slug,name,government_type,description,acreage,npc_population,capital,peace_mode,is_founder,created_by) VALUES (?,?,?,?,?,?,?,?,?,?)');
      $nation->execute(['founding-kingdom','The Founding Kingdom of Sovara','Hereditary Monarchy','The first sovereign state of the Sovaran world. Its government and territories are administered by the founding monarchy.',12500000,0,'Royal Capital',1,1,$id]);
      $nationId=(int)$pdo->lastInsertId();
      $cit=$pdo->prepare('INSERT INTO citizenships(user_id,nation_id,office_title) VALUES (?,?,?)');$cit->execute([$id,$nationId,'Sovereign']);
      $settings=['site_name'=>'SOVARA','tagline'=>'Build a Nation. Live in a World.','site_notice'=>'The founding world is in development.','registration_open'=>'0','applications_open'=>'1','max_country_acres'=>'25000000','price_base_usd'=>'9.99','price_per_million_usd'=>'5.00'];
      $pstmt=$pdo->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?)');foreach($settings as $k=>$v)$pstmt->execute([$k,$v]);
      $article=$pdo->prepare('INSERT INTO articles(slug,title,body,is_published) VALUES (?,?,?,1)');
      $article->execute(['founding-world','The Founding World','Sovara has entered its founding era. Nation licenses, world expansion, and international institutions will be introduced as development progresses.']);
      if (file_put_contents(APP_PRIVATE.'/installed.lock','Installed '.gmdate('c')."\n",LOCK_EX)===false) throw new RuntimeException('Cannot create installed.lock. Check folder permissions.');
      @unlink(APP_PRIVATE.'/INSTALL_KEY.txt');
      session_regenerate_id(true);$_SESSION['uid']=$id;$_SESSION['csrf']=bin2hex(random_bytes(32));
      redirect('admin');
    } catch (Throwable $e) {error_log('[Sovara install] '.$e->getMessage());$error='Installation could not finish. Verify the database and folder permissions. See server logs.';}
 }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sovara Installation</title><link rel="stylesheet" href="assets/css/app.css"></head><body class="install-page"><main class="install-card"><div class="eyebrow">SOVARA • SECURE SETUP</div><h1>Establish the founding world.</h1><p>Before continuing, copy <code>sovara_private/config.example.php</code> to <code>config.php</code> and fill in your Hostinger MySQL database details.</p><?php if($error):?><div class="notice error"><?=e($error)?></div><?php endif;?><form method="post" class="stack"> <?=csrf_field()?><label>Installation key (from private/INSTALL_KEY.txt)<input required name="install_key" type="password"></label><label>Founder username<input required name="username" minlength="3" maxlength="30" autocomplete="username"></label><label>Founder email<input required name="email" type="email" autocomplete="email"></label><label>Owner password (12+ characters)<input required name="password" type="password" minlength="12" autocomplete="new-password"></label><button class="btn gold" type="submit">Create owner account and database</button></form><p class="fineprint">Keep the installation key private. Installation permanently disables this page.</p></main></body></html>

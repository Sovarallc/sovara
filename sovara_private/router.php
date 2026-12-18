<?php
declare(strict_types=1);
require_once APP_PRIVATE . '/views/components.php';
require_once APP_PRIVATE . '/studio.php';
require_once APP_PRIVATE . '/admin_console.php';

$route=(string)($_GET['r']??'home');
if(!preg_match('/^[a-z-]{1,35}$/',$route))$route='not-found';
$user=current_user();
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
 check_csrf();
 $action=(string)($_POST['action']??'');
 if($action==='register'){
    if(setting('registration_open','1')!=='1'){flash('Registration is temporarily closed.','error');redirect('register');}
    $name=trim((string)($_POST['username']??''));$email=strtolower(trim((string)($_POST['email']??'')));$password=(string)($_POST['password']??'');
    if(!preg_match('/^[a-zA-Z0-9_]{3,30}$/',$name)||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12){flash('Use a 3–30 character username, valid email, and password of at least 12 characters.','error');redirect('register');}
    try{
       db()->beginTransaction();
       $s=db()->prepare('INSERT INTO users(username,email,password_hash) VALUES (?,?,?)');
       $s->execute([$name,$email,password_hash($password,defined('PASSWORD_ARGON2ID')?PASSWORD_ARGON2ID:PASSWORD_DEFAULT)]);
       $uid=(int)db()->lastInsertId();
       $founder=row('SELECT id FROM nations WHERE is_founder=1 LIMIT 1');
       if($founder) {$s=db()->prepare('INSERT INTO citizenships(user_id,nation_id) VALUES (?,?)');$s->execute([$uid,$founder['id']]);}
       db()->commit();session_regenerate_id(true);$_SESSION['uid']=$uid;$_SESSION['csrf']=bin2hex(random_bytes(32));flash('Welcome to the founding world.');redirect('dashboard');
    }catch(Throwable $e){if(db()->inTransaction()) db()->rollBack();flash('That username or email may already be registered.','error');redirect('register');}
 }
 if($action==='login'){
    $email=strtolower(trim((string)($_POST['email']??'')));$password=(string)($_POST['password']??'');
    $key=hash('sha256',strtolower($email).'|'.($_SERVER['REMOTE_ADDR']??'unknown'));
    $attempt=row('SELECT failures, attempted_at FROM login_attempts WHERE attempt_key=?',[$key]);
    if($attempt&&(int)$attempt['failures']>=6&&strtotime($attempt['attempted_at'])>time()-900){flash('Too many attempts. Try again in 15 minutes.','error');redirect('login');}
    $candidate=row('SELECT id,password_hash FROM users WHERE email=?',[$email]);
    if(!$candidate||!password_verify($password,$candidate['password_hash'])){
      $s=db()->prepare('INSERT INTO login_attempts (attempt_key,failures,attempted_at) VALUES (?,1,NOW()) ON DUPLICATE KEY UPDATE failures=IF(attempted_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE),1,failures+1),attempted_at=NOW()');$s->execute([$key]);
      flash('Incorrect email or password.','error');redirect('login');
    }
    $s=db()->prepare('DELETE FROM login_attempts WHERE attempt_key=?');$s->execute([$key]);
    $s=db()->prepare('UPDATE users SET last_login_at=NOW() WHERE id=?');$s->execute([$candidate['id']]);
    session_regenerate_id(true);$_SESSION['uid']=(int)$candidate['id'];$_SESSION['csrf']=bin2hex(random_bytes(32));redirect('dashboard');
 }
 if($action==='logout'){
    $_SESSION=[];session_regenerate_id(true);flash('You have signed out.');redirect('home');
 }
 if($action==='apply'){
    $u=require_login();
    if(setting('applications_open','1')!=='1'){flash('Applications are closed.','error');redirect('establish');}
    $name=trim((string)($_POST['nation_name']??''));$government=trim((string)($_POST['government']??''));
    $acres=(int)($_POST['acres']??0);$max=(int)setting('max_country_acres','25000000');
    if(ulen($name)<3||ulen($name)>120||!in_array($government,['Monarchy','Republic','Parliamentary Republic','Constitutional Monarchy','Other'],true)||$acres<1000000||$acres>$max||$acres%1000000!==0){flash('Review the requested nation details and territory size.','error');redirect('establish');}
    $s=db()->prepare('INSERT INTO applications(user_id,nation_name,government_type,requested_acres,notes) VALUES (?,?,?,?,?)');
    $s->execute([$u['id'],$name,$government,$acres,substr(trim((string)($_POST['notes']??'')),0,1500)]);
    flash('Nation proposal submitted for review. No payment has been taken.');redirect('dashboard');
 }
 if($action==='submit-report')console_submit_report();
 if(str_starts_with($action,'owner-')){
    $u=require_owner();
    if(str_starts_with($action,'owner-studio-'))studio_handle($action,$u);
    if(str_starts_with($action,'owner-console-'))console_handle_action($action,$u);
    if($action==='owner-settings'){
      $allowed=['tagline','site_notice','registration_open','applications_open','max_country_acres','price_base_usd','price_per_million_usd'];
      foreach($allowed as $key){if(!array_key_exists($key,$_POST))continue;$value=trim((string)$_POST[$key]);
       if(in_array($key,['registration_open','applications_open'],true)&&!in_array($value,['0','1'],true))continue;
       if($key==='max_country_acres'&&((int)$value<1000000||(int)$value>1000000000))continue;
       if(str_starts_with($key,'price_')&&(!is_numeric($value)||(float)$value<0||(float)$value>100000))continue;
       $s=db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');$s->execute([$key,uslice($value,1000)]);
      }
      audit((int)$u['id'],'update_settings');flash('Settings saved.');redirect('admin',['tab'=>'settings']);
    }
    if($action==='owner-brand-upload'){
      if(!isset($_FILES['logo_file'])||!is_uploaded_file($_FILES['logo_file']['tmp_name'])||$_FILES['logo_file']['size']>1048576){flash('Choose a PNG or WebP logo smaller than 1 MB.','error');redirect('admin',['tab'=>'branding']);}
      try{
        $info=@getimagesize($_FILES['logo_file']['tmp_name']);
        if(!$info||!in_array($info['mime'],['image/png','image/webp'],true)||$info[0]>2000||$info[1]>2000||$info[0]<32||$info[1]<32)throw new RuntimeException('Only PNG or WebP files from 32 to 2000 px are accepted.');
        $ext=$info['mime']==='image/png'?'png':'webp';
        $target=APP_PUBLIC.'/assets/img/brand-logo.'.$ext;
        if(!move_uploaded_file($_FILES['logo_file']['tmp_name'],$target))throw new RuntimeException('Cannot save logo. Check directory permissions.');
        $new='assets/img/brand-logo.'.$ext;
        $s=db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES ("brand_logo_path",?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');$s->execute([$new]);
        audit((int)$u['id'],'update_logo',$new);flash('Brand logo updated.');
      }catch(Throwable $e){flash('Logo upload failed: '.$e->getMessage(),'error');}
      redirect('admin',['tab'=>'branding']);
    }
    if($action==='owner-nation'){
      $name=trim((string)($_POST['name']??''));$capital=trim((string)($_POST['capital']??''));$description=trim((string)($_POST['description']??''));
      $acres=(int)($_POST['acreage']??0);
      if(ulen($name)<3||ulen($name)>120||$acres<100000||$acres>1000000000){flash('Invalid nation name or acreage.','error');redirect('admin',['tab'=>'nation']);}
      $s=db()->prepare('UPDATE nations SET name=?,capital=?,description=?,acreage=?,npc_population=? WHERE is_founder=1');
      $s->execute([$name,uslice($capital,120),uslice($description,3000),$acres,max(0,min(1000000000,(int)($_POST['npc_population']??0)))]);
      audit((int)$u['id'],'update_founding_nation',$name);flash('Founding nation updated.');redirect('admin',['tab'=>'nation']);
    }
    if($action==='owner-news'){
      $title=trim((string)($_POST['title']??''));$body=trim((string)($_POST['body']??''));
      if(ulen($title)<5||ulen($title)>180||ulen($body)<10||ulen($body)>12000){flash('Article title or body has an invalid length.','error');redirect('admin',['tab'=>'news']);}
      $slug=slugify($title).'-'.bin2hex(random_bytes(3));
      $s=db()->prepare('INSERT INTO articles(slug,title,body,is_published) VALUES (?,?,?,?)');$s->execute([$slug,$title,$body,isset($_POST['published'])?1:0]);
      audit((int)$u['id'],'publish_article',$title);flash('Article saved.');redirect('admin',['tab'=>'news']);
    }
    if($action==='owner-article-toggle'){
      $article=(int)($_POST['article_id']??0);$s=db()->prepare('UPDATE articles SET is_published=1-is_published WHERE id=?');$s->execute([$article]);
      audit((int)$u['id'],'toggle_article',(string)$article);flash('Article visibility updated.');redirect('admin',['tab'=>'news']);
    }
    if($action==='owner-application'){
      $appId=(int)($_POST['application_id']??0);$decision=(string)($_POST['decision']??'');
      if(!in_array($decision,['reviewing','declined','approved'],true))redirect('admin',['tab'=>'applications']);
      $app=row('SELECT * FROM applications WHERE id=?',[$appId]);
      if(!$app||$app['status']==='approved'){flash('Application not eligible for this change.','error');redirect('admin',['tab'=>'applications']);}
      // Approval only updates review status; country creation, billing, and geographic allocation require dedicated flows.
      $s=db()->prepare('UPDATE applications SET status=?,reviewed_by=?,reviewed_at=NOW() WHERE id=?');$s->execute([$decision,$u['id'],$appId]);
      audit((int)$u['id'],'review_application',$appId.':'.$decision);flash('Proposal status updated. Approval does not generate land or charge the player.');redirect('admin',['tab'=>'applications']);
    }
    if($action==='owner-law'){
      $title=trim((string)($_POST['title']??''));$summary=trim((string)($_POST['summary']??''));
      if(ulen($title)<3||ulen($title)>160||ulen($summary)<5||ulen($summary)>2500){flash('Invalid law title or summary.','error');redirect('admin',['tab'=>'laws']);}
      $founder=row('SELECT id FROM nations WHERE is_founder=1');
      $s=db()->prepare('INSERT INTO laws(nation_id,title,summary,status) VALUES (?,?,?,?)');$s->execute([$founder['id'],$title,$summary,'draft']);
      audit((int)$u['id'],'draft_law',$title);flash('Draft law created.');redirect('admin',['tab'=>'laws']);
    }
    if($action==='owner-law-status'){
      $law=(int)($_POST['law_id']??0);$status=(string)($_POST['status']??'');
      if(!in_array($status,['draft','active','repealed'],true))redirect('admin',['tab'=>'laws']);
      $founder=row('SELECT id FROM nations WHERE is_founder=1');
      $s=db()->prepare('UPDATE laws SET status=?,enacted_at=CASE WHEN ?="active" THEN NOW() ELSE enacted_at END WHERE id=? AND nation_id=?');$s->execute([$status,$status,$law,$founder['id']]);
      audit((int)$u['id'],'law_status',(string)$law.':'.$status);flash('Law record updated. Legislative enforcement rules are not activated by this draft module.');redirect('admin',['tab'=>'laws']);
    }
    if($action==='owner-map-background'){
      if(!isset($_FILES['background_file'])||!is_uploaded_file($_FILES['background_file']['tmp_name'])||$_FILES['background_file']['size']>5242880){flash('Choose a PNG, JPEG or WebP map image smaller than 5 MB.','error');redirect('admin',['tab'=>'map']);}
      try{
        $info=@getimagesize($_FILES['background_file']['tmp_name']);
        if(!$info||!in_array($info['mime'],['image/png','image/jpeg','image/webp'],true)||$info[0]>6000||$info[1]>6000||$info[0]<200||$info[1]<200)throw new RuntimeException('Upload an image between 200 and 6000 pixels in each dimension.');
        $ext=['image/png'=>'png','image/jpeg'=>'jpg','image/webp'=>'webp'][$info['mime']];
        $target=APP_PUBLIC.'/assets/map/world-background.'.$ext;
        if(!move_uploaded_file($_FILES['background_file']['tmp_name'],$target))throw new RuntimeException('Could not store world artwork.');
        $s=db()->prepare('INSERT INTO settings(setting_key,setting_value) VALUES ("world_background_path",?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');$s->execute(['assets/map/world-background.'.$ext]);
        audit((int)$u['id'],'upload_world_background');flash('Map background updated. Pair it with matching GeoJSON boundaries.');
      }catch(Throwable $e){flash('Map image not accepted: '.$e->getMessage(),'error');}
      redirect('admin',['tab'=>'map']);
    }
    if($action==='owner-map-upload'){
      if(!isset($_FILES['map_file'])||!is_uploaded_file($_FILES['map_file']['tmp_name'])||$_FILES['map_file']['size']>2097152){flash('Choose a GeoJSON file smaller than 2 MB.','error');redirect('admin',['tab'=>'map']);}
      try {
        $raw=file_get_contents($_FILES['map_file']['tmp_name']);
        $map=json_decode($raw,true,512,JSON_THROW_ON_ERROR);
        if(($map['type']??'')!=='FeatureCollection'||!is_array($map['features']??null)||count($map['features'])>500)throw new RuntimeException('Invalid FeatureCollection.');
        foreach($map['features'] as $f){
         if(($f['type']??'')!=='Feature'||!in_array($f['geometry']['type']??'',['Polygon','MultiPolygon'],true))throw new RuntimeException('Only Polygon and MultiPolygon accepted.');
         $coords=$f['geometry']['coordinates']??null;if(!is_array($coords))throw new RuntimeException('Missing coordinates.');
         $stack=[$coords];$count=0;
         while($stack){$node=array_pop($stack);if(!is_array($node))throw new RuntimeException('Invalid coordinates.');
           if(count($node)===2&&is_numeric($node[0])&&is_numeric($node[1])) {if(abs((float)$node[0])>100000||abs((float)$node[1])>100000)throw new RuntimeException('Coordinate outside allowed bounds.');if(++$count>25000)throw new RuntimeException('Too many vertices.');}
           else {foreach($node as $v)$stack[]=$v;}
         }
         if(ulen((string)($f['properties']['name']??''))>160)throw new RuntimeException('Region name too long.');
        }
        $target=APP_PUBLIC.'/assets/map/world.geojson';
        if(file_put_contents($target.'.tmp',json_encode($map,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE),LOCK_EX)===false)throw new RuntimeException('Cannot save world map.');
        if(!rename($target.'.tmp',$target))throw new RuntimeException('Cannot publish world map.');
        audit((int)$u['id'],'upload_world_geojson');flash('GeoJSON map published. Refresh the World Atlas to preview it.');
      }catch(Throwable $e){flash('GeoJSON could not be used: '.$e->getMessage(),'error');}
      redirect('admin',['tab'=>'map']);
    }
 }
 flash('That action is unavailable.','error');redirect('home');
}
$allowed=['home','world','nations','nation','government','parliament','economy','diplomacy','military','citizens','businesses','laws','ieta','news','article','guide','about','privacy','terms','safety','login','register','dashboard','profile','establish','admin','page','report'];
if(!in_array($route,$allowed,true)){$route='not-found';http_response_code(404);}
if($route==='admin')require_owner();
if(in_array($route,['dashboard','profile','report'],true))require_login();
require APP_PRIVATE.'/views/layout.php';

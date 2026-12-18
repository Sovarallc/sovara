<?php
$nav=[
 ['world','World Atlas','globe'],['dashboard','My Nation','crown'],['government','Government','landmark'],
 ['parliament','Parliament','users'],['economy','Economy','chart'],['diplomacy','Diplomacy','globe'],
 ['citizens','Citizens','users'],['businesses','Businesses','briefcase'],['ieta','IETA','shield'],
 ['military','Military','swords'],['laws','Laws & Index','scroll'],['news','World News','file'],
];
$founder=row('SELECT * FROM nations WHERE is_founder=1 LIMIT 1');
$nationCount=count_rows('nations');$registered=count_rows('users');
$flash=pop_flash();
function page_title(string $title,string $sub=''): void {echo '<div class="page-title"><span class="eyebrow">SOVARA · EMPIRE OF THE GLOBE</span><h1>'.e($title).'</h1>'.($sub!==''?'<p>'.e($sub).'</p>':'').'</div>';}
function stat_card(string $label,string $value,string $ico='globe'): void {echo '<div class="stat"><div class="stat-kicker">'.icon($ico).'<span>'.e($label).'</span></div><strong>'.e($value).'</strong></div>';}
function info_panel(string $title,string $body,string $ico='file'): void {echo '<section class="panel"><div class="panel-title">'.icon($ico).'<h2>'.e($title).'</h2></div><p class="muted">'.e($body).'</p></section>';}
function anchor_button(string $text,string $r,string $style='btn gold'): string {return '<a class="'.e($style).'" href="'.e(route_url($r)).'">'.e($text).' '.icon('arrow',16).'</a>';}
?><!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="#071523"><meta name="description" content="Sovara: build a nation, live in a world. A persistent political civilization game.">
<title><?=e(ucwords(str_replace('-',' ',$route)))?> | SOVARA</title>
<link rel="icon" type="image/svg+xml" href="assets/img/sovara-mark.svg">
<link rel="stylesheet" href="assets/css/app.css?v=<?=e((string)(@filemtime(APP_PUBLIC.'/assets/css/app.css')?:1))?>">
<style>:root{--bg:<?=e(studio_theme_value('bg','#061522'))?>;--panel:<?=e(studio_theme_value('panel','#0a2033'))?>;--gold:<?=e(studio_theme_value('gold','#d8b46d'))?>;--ivory:<?=e(studio_theme_value('ivory','#f5edda'))?>;--teal:<?=e(studio_theme_value('teal','#6dc5a7'))?>}</style>
<?php if($route==='admin'):?><link rel="stylesheet" href="assets/css/admin-console.css?v=<?=e((string)(@filemtime(APP_PUBLIC.'/assets/css/admin-console.css')?:1))?>"><?php endif; ?>
</head><body class="<?=$route==='admin'?'scc-mode':''?>">
<div class="app-shell">
 <header class="masthead">
  <a class="brand" href="<?=e(route_url('home'))?>"><img src="<?=e(setting('brand_logo_path','assets/img/sovara-mark.svg'))?>" width="55" height="55" alt="Sovara emblem"><span class="brand-type"><strong>SOVARA</strong><small>EMPIRE OF THE GLOBE</small></span></a>
  <div class="masthead-motto"><strong><?=e(setting('tagline','Build a Nation. Live in a World.'))?></strong><span>ONE WORLD · MANY NATIONS · A LIVING HISTORY</span></div>
  <div class="header-actions"><a class="header-link" href="<?=e(route_url('world'))?>"><?=icon('globe',17)?> <span>Explore World</span></a>
    <?php if($user):?><a class="user-chip" href="<?=e(route_url('profile'))?>"><?=icon('crown',18)?> <?=e($user['username'])?></a>
    <?php else:?><a class="btn outline small" href="<?=e(route_url('login'))?>">Log in</a><a class="btn gold small" href="<?=e(route_url('register'))?>">Create Account</a><?php endif; ?>
  </div>
  <button class="mobile-menu" type="button" id="menu-toggle" aria-label="Toggle navigation" aria-expanded="false">☰</button>
 </header>
 <div class="status-strip"><div><?=icon('compass',15)?> <span>FOUNDING ERA</span></div><div><?=icon('flag',15)?> <strong><?=fmt($nationCount)?></strong> nations</div><div><?=icon('users',15)?> <strong><?=fmt($registered)?></strong> registered players</div><div><span class="online-dot"></span> Founding portal online</div><div class="status-quiet">SOVARA v1.0 · FOUNDING BUILD</div></div>
 <div class="app-body">
  <aside class="sidebar" id="sidebar">
   <div class="sidebar-top"><div class="sidebar-caption">THE WORLD</div>
    <?php foreach($nav as [$nr,$label,$ico]):?><a class="nav-item <?=($route===$nr?'selected':'')?>" href="<?=e(route_url($nr))?>"><?=icon($ico,18)?><span><?=e($label)?></span></a><?php endforeach; ?>
    <?php $extraPages=studio_navigation();if($extraPages): ?><div class="sidebar-caption">SITE PAGES</div><?php foreach($extraPages as $p): ?><a class="nav-item" href="<?=e(route_url('page',['slug'=>$p['slug']]))?>"><?=icon('file',18)?><span><?=e($p['title'])?></span></a><?php endforeach;endif; ?>
   </div>
   <div class="sidebar-bottom"><div class="sidebar-divider"></div><a class="nav-item <?=($route==='establish'?'selected':'')?>" href="<?=e(route_url('establish'))?>"><?=icon('plus')?> <span>Establish a Nation</span></a>
    <?php if($user && $user['role']==='owner'):?><a class="nav-item <?=($route==='admin'?'selected':'')?>" href="<?=e(route_url('admin'))?>"><?=icon('settings')?> <span>Central Administration</span></a><a class="nav-item" href="<?=e(route_url('admin',['tab'=>'studio']))?>"><?=icon('file')?> <span>Website Studio</span></a><?php endif; ?>
    <a class="nav-item" href="<?=e(route_url('guide'))?>"><?=icon('book')?> <span>Game Guide</span></a>
    <div class="side-epoch"><span class="eyebrow">WORLD CHARTER</span><p>Every nation leaves a mark on history.</p></div>
   </div>
  </aside>
  <main class="content" id="content">
   <?php if(setting('site_notice')!==''):?><div class="site-notice"><?=e(setting('site_notice'))?></div><?php endif; ?>
   <?php if($flash):?><div class="notice <?=e($flash['kind'])?>" role="status"><?=e($flash['message'])?></div><?php endif; ?>
   <?php require APP_PRIVATE.'/views/pages.php'; ?>
  </main>
 </div>
 <footer class="site-footer"><span>© <?=date('Y')?> SOVARA · Empire of the Globe</span><span>Founding release · Features expand over time</span><span><a href="<?=e(route_url('about'))?>">About</a> · <a href="<?=e(route_url('privacy'))?>">Privacy</a> · <a href="<?=e(route_url('terms'))?>">Terms</a> · <a href="<?=e(route_url('safety'))?>">Safety</a> · <a href="<?=e(route_url('report'))?>">Report an Issue</a></span></footer>
</div>
<script src="assets/js/app.js?v=<?=e((string)(@filemtime(APP_PUBLIC.'/assets/js/app.js')?:1))?>" defer></script>
<?php if($route==='admin'):?><script src="assets/js/admin-console.js?v=<?=e((string)(@filemtime(APP_PUBLIC.'/assets/js/admin-console.js')?:1))?>" defer></script><?php endif; ?>
<?php if($route==='world'):?><script src="assets/js/world-map.js?v=<?=e((string)(@filemtime(APP_PUBLIC.'/assets/js/world-map.js')?:1))?>" defer></script><?php endif; ?>
</body></html>

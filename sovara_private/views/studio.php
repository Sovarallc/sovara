<?php
/** Owner-only website editing panel. The enclosing admin route already calls require_owner(). */
$section = (string)($_GET['section'] ?? 'pages');
if (!in_array($section, ['pages','theme','media','source'], true)) $section = 'pages';
$sections = ['pages'=>'Pages & Content', 'theme'=>'Theme Editor', 'media'=>'Media Library', 'source'=>'Developer Files'];
?>
<section class="panel studio-intro">
  <div class="panel-title"><?=icon('settings')?><h2>Website Studio</h2></div>
  <p>Manage Sovara's public pages, theme, assets, and selected application files directly from your installed website. Changes to pages and colors are immediate. Developer Files changes require your owner password and create a private backup.</p>
  <div class="studio-menu"><?php foreach ($sections as $sectionKey => $sectionTitle): ?><a class="mini-tab <?= $section === $sectionKey ? 'active':'' ?>" href="<?=e(route_url('admin',['tab'=>'studio','section'=>$sectionKey]))?>"><?=e($sectionTitle)?></a><?php endforeach; ?></div>
</section>
<?php if ($section === 'pages'):
    $pages = all_rows('SELECT id,slug,title,published,show_in_nav,updated_at FROM site_pages ORDER BY updated_at DESC LIMIT 200');
    $pageId = (int)($_GET['page_id'] ?? 0);
    $editing = $pageId > 0 ? row('SELECT * FROM site_pages WHERE id=?',[$pageId]) : null;
?>
<div class="two-col">
 <section class="panel"><div class="panel-title"><?=icon('file')?><h2><?= $editing ? 'Edit page' : 'Create a page' ?></h2></div>
  <form method="post" class="stack"><?=csrf_field().form_action('owner-studio-page')?><input type="hidden" name="section" value="pages"><input type="hidden" name="page_id" value="<?=e((string)($editing['id']??0))?>">
    <label>Page title<input type="text" name="title" required maxlength="150" value="<?=e($editing['title']??'')?>" placeholder="World Charter"></label>
    <label>Page address (slug)<input type="text" name="slug" required maxlength="60" pattern="[a-z0-9-]{2,60}" value="<?=e($editing['slug']??'')?>" placeholder="world-charter"></label>
    <label>Body text<textarea name="body" rows="15" maxlength="25000" placeholder="Write the page here. No HTML required."><?=e($editing['body']??'')?></textarea></label>
    <label class="studio-inline"><input type="checkbox" name="published" value="1" <?=($editing['published']??0) ? 'checked':''?>> Publish to the public website</label>
    <label class="studio-inline"><input type="checkbox" name="show_in_nav" value="1" <?=($editing['show_in_nav']??0) ? 'checked':''?>> Show new page in sidebar navigation</label>
    <button type="submit" class="btn gold">Save page</button>
  </form><p class="fineprint">This editor stores plain text and displays it safely. Use existing page addresses such as <code>about</code>, <code>privacy</code>, <code>terms</code>, <code>guide</code>, or <code>safety</code> to replace their placeholder content. New pages use <code>index.php?r=page&amp;slug=your-slug</code>. Leave a page unpublished to hide it.</p>
 </section>
 <section class="panel"><div class="panel-title"><?=icon('book')?><h2>Pages on the site</h2></div>
  <a class="btn outline small" href="<?=e(route_url('admin',['tab'=>'studio','section'=>'pages']))?>">+ New page</a>
  <?php if (!$pages): ?><p class="muted">No custom pages yet. Create your first page on the left.</p><?php endif; ?>
  <?php foreach ($pages as $p): ?><a class="row-link" href="<?=e(route_url('admin',['tab'=>'studio','section'=>'pages','page_id'=>$p['id']]))?>"><strong><?=e($p['title'])?></strong><span><?=e($p['slug'])?> · <?= $p['published'] ? 'Published' : 'Draft' ?></span></a><?php endforeach; ?>
 </section>
</div>
<?php elseif ($section === 'theme'):
    $defaults = ['bg'=>['Background','#061522'],'panel'=>['Panel color','#0a2033'],'gold'=>['Accent gold','#d8b46d'],'ivory'=>['Heading color','#f5edda'],'teal'=>['Secondary accent','#6dc5a7']];
?>
<section class="panel"><div class="panel-title"><?=icon('spark')?><h2>Live design controls</h2></div>
 <p class="muted">Edit the primary colors used across the Sovara website. The changes appear when the site is refreshed, without editing CSS.</p>
 <form method="post" class="stack"><?=csrf_field().form_action('owner-studio-theme')?><input type="hidden" name="section" value="theme">
   <div class="studio-colors"><?php foreach ($defaults as $key => [$label,$fallback]): ?><label><?=e($label)?><input type="color" name="theme_<?=e($key)?>" value="<?=e(studio_theme_value($key,$fallback))?>"></label><?php endforeach; ?></div>
   <button class="btn gold" type="submit">Apply site theme</button>
 </form><p class="fineprint">For advanced layout, font, and responsive design changes, use the CSS file in Developer Files. Color changes are stored in your database.</p>
</section>
<?php elseif ($section === 'media'):
  $dir=APP_PUBLIC.'/assets/uploads';$assets=[];
  if (is_dir($dir)) foreach (scandir($dir) ?: [] as $file) if (preg_match('/^image-\d{8}-[a-f0-9]{16}\.(png|jpg|webp)$/D', $file) && is_file($dir.'/'.$file) && !is_link($dir.'/'.$file)) $assets[]=$file;
  rsort($assets);
?>
<section class="panel"><div class="panel-title"><?=icon('file')?><h2>Media Library</h2></div><p class="muted">Upload site graphics and copy their URL into a page or future content module.</p>
<form method="post" enctype="multipart/form-data" class="stack"><?=csrf_field().form_action('owner-studio-media')?><input type="hidden" name="section" value="media"><label>Image: PNG, JPEG or WebP, up to 3 MB<input required type="file" name="media_file" accept="image/png,image/jpeg,image/webp"></label><button type="submit" class="btn gold">Upload image</button></form>
<?php if ($assets): ?><div class="studio-assets"><?php foreach (array_slice($assets, 0, 75) as $asset): ?><div class="studio-asset"><img src="<?=e('assets/uploads/'.$asset)?>" alt="Uploaded asset" loading="lazy"><input aria-label="Image URL" readonly value="<?=e('assets/uploads/'.$asset)?>" onclick="this.select()"><small><?=e($asset)?></small></div><?php endforeach; ?></div><?php else: ?><p class="muted">No uploaded graphics yet.</p><?php endif; ?>
<p class="fineprint">Only image files are accepted. Executable PHP, HTML, and SVG uploads are not permitted by this library.</p>
</section>
<?php elseif ($section === 'source'):
  $list = studio_source_files();$chosen=(string)($_GET['file']??array_key_first($list));
  if(!isset($list[$chosen]))$chosen=array_key_first($list);
  $fileError='';$source='';$hash='';
  try{$real=studio_source_path($chosen);$source=(string)file_get_contents($real);$hash=hash('sha256',$source);}catch(Throwable $e){$fileError=$e->getMessage();}
?>
<div class="two-col">
  <section class="panel"><div class="panel-title"><?=icon('shield')?><h2>Developer Files</h2></div>
    <p class="muted">Edit source files on your hosting account. These are advanced controls, not a visual page builder. Incorrect changes can break the live website.</p>
    <?php foreach ($list as $name=>$label): ?><a class="row-link" href="<?=e(route_url('admin',['tab'=>'studio','section'=>'source','file'=>$name]))?>"><strong><?=e($label)?></strong><span><?=e($name)?></span></a><?php endforeach; ?>
    <div class="divider"></div><h3>Add a developer file</h3>
    <p class="fineprint">Create an additional stylesheet, JavaScript module, or private PHP module. Files are not automatically loaded into your game. Link CSS/JS in the layout or include PHP in an authorized route.</p>
    <form method="post" class="stack"><?=csrf_field().form_action('owner-studio-source-create')?><input type="hidden" name="section" value="source">
       <label>Destination<select name="source_folder"><option value="public_html/assets/css">Website CSS (.css)</option><option value="public_html/assets/js">Website JavaScript (.js)</option><option value="sovara_private/modules">Private PHP module (.php)</option></select></label>
       <label>New filename<input required name="new_filename" placeholder="custom.css" maxlength="60"></label>
       <label>Source text<textarea name="contents" class="studio-code" rows="10" spellcheck="false" required></textarea></label>
       <label>Owner password<input type="password" name="owner_password" autocomplete="current-password" required></label>
       <button type="submit" class="btn outline">Create source file</button>
    </form>
    <p class="fineprint">Database credentials, installer files, backup storage, and security bootstrap files are excluded. Use Hostinger File Manager or GitHub for protected infrastructure changes.</p>
  </section>
  <section class="panel studio-editor"><div class="panel-title"><?=icon('file')?><h2>Edit source</h2></div>
    <p><strong><?=e($chosen)?></strong></p>
    <?php if($fileError): ?><div class="notice error"><?=e($fileError)?></div><?php else: ?>
      <form method="post" class="stack"><?=csrf_field().form_action('owner-studio-source-save')?><input type="hidden" name="section" value="source"><input type="hidden" name="file_key" value="<?=e($chosen)?>"><input type="hidden" name="expected_sha256" value="<?=e($hash)?>">
        <label>File contents<textarea name="contents" class="studio-code" spellcheck="false" rows="22" required><?=e($source)?></textarea></label>
        <label>Confirm owner password to save<input name="owner_password" type="password" autocomplete="current-password" required></label>
        <button class="btn gold" type="submit">Save with private backup</button>
      </form>
      <?php $backups = studio_backups($chosen); if($backups): ?><div class="divider"></div><h3>Restore previous version</h3><form method="post" class="stack"><?=csrf_field().form_action('owner-studio-source-restore')?><input type="hidden" name="section" value="source"><input type="hidden" name="file_key" value="<?=e($chosen)?>"><input type="hidden" name="expected_sha256" value="<?=e($hash)?>">
        <label>Restore point<select name="snapshot_id"><?php foreach($backups as $b): ?><option value="<?=e($b['id'])?>"><?=e($b['date'])?> UTC · <?=number_format($b['bytes'])?> bytes</option><?php endforeach; ?></select></label>
        <label>Owner password<input name="owner_password" type="password" autocomplete="current-password" required></label><button class="btn outline" type="submit">Restore selected version</button>
      </form><?php endif; ?>
    <?php endif; ?>
    <p class="fineprint">Source saves are written to the server and may not be reflected in GitHub. Download and commit important changes regularly. PHP syntax is checked before saving, but a syntax-valid change can still break the application. Always keep an independent Hostinger backup.</p>
  </section>
</div>
<?php endif; ?>

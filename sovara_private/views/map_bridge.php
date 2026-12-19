<?php
$atlasError='';
$atlasDraft=null;$atlasLive=null;$atlasHistory=[];
try {
    $atlasLive=atlas_live();
    $atlasDraft=atlas_draft();
    $atlasHistory=atlas_backups();
    $atlasRevision=atlas_digest();
} catch(Throwable $error) {
    $atlasError=$error->getMessage();
    $atlasRevision='';
}
$atlasNations=all_rows('SELECT id,name,is_founder FROM nations ORDER BY is_founder DESC,name ASC');
?>
<?php if($atlasError!==''):?><section class="panel"><p class="muted">Atlas storage needs attention: <?=e($atlasError)?></p></section><?php endif; ?>
<div class="two-col">
<section class="panel form-panel">
  <div class="panel-title"><?=icon('globe')?><h2>Import Azgaar geography safely</h2></div>
  <p><a class="btn outline" href="<?=e(route_url('admin',['tab'=>'map-studio']))?>">Open Map Studio: Edit provinces and settlements <?=icon('arrow',16)?></a></p>
  <p>Upload the <strong>Download Sovara GeoJSON</strong> file exported from your Azgaar fork. Uploading creates a <strong>private draft</strong>, not a public map replacement.</p>
  <form method="post" enctype="multipart/form-data" class="stack">
    <?=csrf_field().form_action('owner-map-upload')?>
    <label>Atlas draft · .geojson, up to 2 MB<input type="file" name="map_file" accept=".geojson,.json,application/geo+json,application/json" required></label>
    <button class="btn gold" type="submit">Stage Draft for Review</button>
  </form>
  <div class="divider"></div>
  <h3>Current public world</h3>
  <p class="muted">The existing world is preserved during staging. Each publish replaces only a region you select or appends one new region. The current map is backed up before publication.</p>
  <?php if($atlasLive):?>
    <p><strong><?=count($atlasLive['features'])?></strong> published geographical region(s).</p>
    <a class="btn outline" href="assets/map/world.geojson" download>Download Live Atlas GeoJSON</a>
  <?php endif;?>
</section>
<section class="panel">
  <div class="panel-title"><?=icon('shield')?><h2>Publication safeguards</h2></div>
  <div class="facts">
    <div><span>Upload mode</span><strong>Private draft</strong></div>
    <div><span>Live publication</span><strong>One selected region</strong></div>
    <div><span>Nation identity</span><strong>Explicit database selection</strong></div>
    <div><span>Backups</span><strong>Created before publication</strong></div>
    <div><span>Map format</span><strong>Fictional XY polygons</strong></div>
    <div><span>Maximum file size</span><strong>2 MB</strong></div>
  </div>
  <p class="muted">The engine's generated state IDs do not represent Sovara nation IDs. This is a manual owner-controlled geographical bridge, not automatic world expansion.</p>
</section>
</div>

<?php if($atlasDraft):?>
<section class="panel">
  <div class="panel-title"><?=icon('globe')?><h2>Staged Atlas preview (not public)</h2></div>
  <p><strong><?=count($atlasDraft['features'])?></strong> source geographical regions are available for review. This preview cannot modify the live Atlas.</p>
  <?=atlas_svg($atlasDraft)?>
  <form method="post" class="stack" style="margin-top:1rem">
    <?=csrf_field().form_action('owner-atlas-publish')?>
    <input type="hidden" name="expected_revision" value="<?=e($atlasRevision)?>">
    <input type="hidden" name="expected_draft" value="<?=e(hash_file('sha256',atlas_draft_path())?:'')?>">
    <label>Country outline from the draft
      <select name="source_index" required>
      <?php foreach($atlasDraft['features'] as $i=>$feature):?>
        <option value="<?=$i?>"><?=e($feature['properties']['name'])?><?=isset($feature['properties']['source_state_id'])?' (Azgaar #'.e((string)$feature['properties']['source_state_id']).')':''?></option>
      <?php endforeach;?>
      </select>
    </label>
    <label>Assign this outline to an existing Sovara nation
      <select name="nation_id" required>
      <?php foreach($atlasNations as $nation):?>
        <option value="<?=e((string)$nation['id'])?>"><?=e($nation['name'])?> · DB #<?=e((string)$nation['id'])?><?=$nation['is_founder']?' · founding nation':''?></option>
      <?php endforeach;?>
      </select>
    </label>
    <label>Existing public region to replace, if any
      <select name="replace_index">
        <option value="-1">Append as a new region (preserve everything already published)</option>
        <?php foreach(($atlasLive['features']??[]) as $i=>$feature):?>
          <option value="<?=$i?>">Replace region <?=$i+1?>: <?=e($feature['properties']['name'])?></option>
        <?php endforeach;?>
      </select>
    </label>
    <p class="muted fineprint">To update your starter kingdom: choose its imported outline, select the founding nation, then explicitly choose the existing starter region to replace. Sovara will make a backup first.</p>
    <label>When replacing existing land, type REPLACE<input name="confirm_replace" maxlength="7" placeholder="REPLACE (only if replacing)"></label>
    <label>Verify owner password before publishing<input name="owner_password" type="password" autocomplete="current-password" required></label>
    <button class="btn gold" type="submit" <?=$atlasLive?'':'disabled'?>>Publish Selected Country Region</button>
  </form>
</section>
<?php endif; ?>

<div class="two-col">
<section class="panel">
  <div class="panel-title"><?=icon('book')?><h2>Map revision history</h2></div>
  <?php if(!$atlasHistory):?><p class="muted">No publication backups yet. The first approved change will create one.</p>
  <?php else:?>
    <p>Restore a previous live map. This action first makes another backup of the current version.</p>
    <form method="post" class="stack">
      <?=csrf_field().form_action('owner-atlas-restore')?>
      <input type="hidden" name="expected_revision" value="<?=e($atlasRevision)?>">
      <label>Saved map revision<select name="backup_name"><?php foreach($atlasHistory as $backup):?><option value="<?=e($backup)?>"><?=e($backup)?></option><?php endforeach;?></select></label>
      <label>Type RESTORE<input name="confirm_restore" placeholder="RESTORE" required></label>
      <label>Verify owner password<input name="owner_password" type="password" autocomplete="current-password" required></label>
      <button class="btn outline" type="submit">Restore Selected Revision</button>
    </form>
  <?php endif;?>
</section>
<section class="panel">
  <div class="panel-title"><?=icon('file')?><h2>Terrain artwork</h2></div>
  <p class="muted">Optional map background imagery. It must align with the same XY boundaries and is separate from geographic territory.</p>
  <form method="post" enctype="multipart/form-data" class="stack">
    <?=csrf_field().form_action('owner-map-background')?>
    <label>Map background · PNG / JPEG / WebP, up to 5 MB<input type="file" name="background_file" accept="image/png,image/jpeg,image/webp" required></label>
    <button class="btn outline" type="submit">Upload Map Background</button>
  </form>
</section>
</div>

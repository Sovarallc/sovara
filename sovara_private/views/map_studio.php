<?php
/**
 * Owner-only access to the existing Azgaar map editor.
 * This panel DOES NOT grant the remote GitHub Pages editor access to the Sovara
 * database, cookies or owner session. Files cross the boundary manually.
 */
$editorUrl='https://sovarallc.github.io/Fantasy-Map-Generator/';
?>
<section class="panel form-panel scc-map-studio">
  <div class="panel-title"><?=icon('globe')?><h2>World Map Studio</h2></div>
  <p>Edit countries, province borders, rivers, settlements, and burgs using the complete Azgaar editor below. Use <strong>Tools → States / Provinces / Burgs</strong> inside the editor. This is your <strong>geography workspace</strong>, not a screenshot or the basic Sovara Atlas.</p>
  <div class="scc-map-studio-actions">
    <a class="btn gold" href="<?=e($editorUrl)?>" target="_blank" rel="noopener noreferrer">Open Full-Screen Map Editor <?=icon('arrow',16)?></a>
    <a class="btn outline" href="<?=e(route_url('admin',['tab'=>'map']))?>">Import Geography into Sovara <?=icon('arrow',16)?></a>
    <a class="btn outline" href="<?=e(route_url('world'))?>">View Public World Atlas <?=icon('arrow',16)?></a>
  </div>
  <p class="muted fineprint"><strong>Protect your work:</strong> Azgaar's <strong>Save</strong> downloads the fully editable <code>.map</code> master file. Keep it. When you're ready to update Sovara, use Azgaar's <strong>Export → Download Sovara GeoJSON</strong>, then choose <strong>Import Geography into Sovara</strong> above. That GeoJSON currently transfers country outlines, not all provinces, cities, rivers, or terrain. Changes in this editor do not automatically update the public map.</p>
  <div class="scc-map-editor-frame">
    <iframe
      title="Sovara geographical Map Studio (Azgaar editor)"
      src="<?=e($editorUrl)?>"
      loading="lazy"
      referrerpolicy="no-referrer"
      allow="fullscreen"
      allowfullscreen
    ></iframe>
  </div>
  <p class="muted fineprint">If the editor cannot load inside this panel because of browser restrictions, use <strong>Open Full-Screen Map Editor</strong>. Your map remains editable there. This integration does not change authentication, nation ownership, the database, or Hostinger configuration.</p>
</section>

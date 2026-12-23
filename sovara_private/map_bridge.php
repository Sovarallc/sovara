<?php
declare(strict_types=1);

/**
 * Owner-only, filesystem-backed Atlas drafts. Nothing in this module updates the
 * live atlas until the owner explicitly publishes one selected country.
 */
function atlas_store(): string {
    $path = APP_PRIVATE . '/atlas_revisions';
    if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
        throw new RuntimeException('Cannot create private Atlas storage.');
    }
    return $path;
}
function atlas_live_path(): string { return APP_PUBLIC . '/assets/map/world.geojson'; }
function atlas_draft_path(): string { return atlas_store() . '/draft.geojson'; }

function atlas_validate(string $json, bool $live=false): array {
    if (strlen($json)>2097152) throw new RuntimeException('Atlas GeoJSON exceeds 2 MB.');
    $doc=json_decode($json,true,512,JSON_THROW_ON_ERROR);
    if (!is_array($doc) || ($doc['type']??null)!=='FeatureCollection' ||
        !is_array($doc['features']??null) || !array_is_list($doc['features']) ||
        count($doc['features'])<1 || count($doc['features'])>500) {
        throw new RuntimeException('Expected a FeatureCollection containing 1 to 500 regions.');
    }
    $features=[];$total=0;
    foreach($doc['features'] as $feature) {
        if(!is_array($feature) || ($feature['type']??null)!=='Feature') {
            throw new RuntimeException('Each region must be a GeoJSON Feature.');
        }
        $geometry=$feature['geometry']??null;
        $type=is_array($geometry)?($geometry['type']??''):'';
        if(!in_array($type,['Polygon','MultiPolygon'],true)) throw new RuntimeException('Only polygons are accepted.');
        $polygons=$type==='Polygon' ? [$geometry['coordinates']??null] : ($geometry['coordinates']??null);
        if(!is_array($polygons) || !array_is_list($polygons) || !$polygons) throw new RuntimeException('Region has no polygons.');
        $normalized=[];$count=0;
        foreach($polygons as $polygon) {
            if(!is_array($polygon) || !array_is_list($polygon) || !$polygon) throw new RuntimeException('Polygon has no rings.');
            $rings=[];
            foreach($polygon as $ring) {
                if(!is_array($ring) || !array_is_list($ring) || count($ring)<4) throw new RuntimeException('Ring must have 4 or more points.');
                $points=[];$twiceArea=0.0;
                foreach($ring as $point) {
                    if(!is_array($point) || !array_is_list($point) || count($point)!==2 ||
                       !is_numeric($point[0]) || !is_numeric($point[1])) {
                        throw new RuntimeException('Expected XY coordinate pairs.');
                    }
                    $x=(float)$point[0];$y=(float)$point[1];
                    if(!is_finite($x) || !is_finite($y) || abs($x)>100000 || abs($y)>100000) {
                        throw new RuntimeException('A coordinate is outside permitted bounds.');
                    }
                    $points[]=[$x,$y];$count++;$total++;
                    if($count>25000 || $total>150000) throw new RuntimeException('Atlas vertex limit exceeded.');
                }
                if($points[0]!==$points[count($points)-1]) throw new RuntimeException('An Atlas polygon ring is not closed.');
                for($i=0;$i<count($points)-1;$i++) {
                    $twiceArea += $points[$i][0]*$points[$i+1][1]-$points[$i+1][0]*$points[$i][1];
                }
                if(abs($twiceArea)<0.000001) throw new RuntimeException('A polygon ring has zero area.');
                $rings[]=$points;
            }
            $normalized[]=$rings;
        }
        $inputProps=$feature['properties']??[];
        if(!is_array($inputProps)) throw new RuntimeException('Invalid region properties.');
        $props=[];
        foreach(['name'=>160,'label'=>160,'nation'=>160,'government'=>120,
                 'description'=>3000,'capital'=>120] as $key=>$limit) {
            $value=$inputProps[$key]??'';
            if(!is_string($value) || ulen($value)>$limit) throw new RuntimeException('Invalid region field: '.$key);
            if($value!=='') $props[$key]=$value;
        }
        if(empty($props['name'])) throw new RuntimeException('Every region must have a name.');
        $color=$inputProps['color']??null;
        if(is_string($color) && preg_match('/^#[0-9a-f]{6}$/i',$color)) $props['color']=$color;
        $source=$inputProps['source_state_id']??null;
        if(is_int($source) && $source>=0 && $source<=1000000) $props['source_state_id']=$source;
        if($live) {
            $nationId=$inputProps['nation_id']??null;
            if(is_int($nationId) && $nationId>0) $props['nation_id']=$nationId;
            $acres=$inputProps['acres']??null;
            if(is_int($acres) && $acres>=0) $props['acres']=$acres;
        }
        if(array_key_exists('provinces',$inputProps)) $props['provinces']=atlas_validate_provinces($inputProps['provinces'],$props['source_state_id']??null,$props['nation_id']??null);
        $features[]=[
            'type'=>'Feature','properties'=>$props,
            'geometry'=>['type'=>$type,'coordinates'=>$type==='Polygon'?$normalized[0]:$normalized]
        ];
    }
    return ['type'=>'FeatureCollection','features'=>$features];
}
function atlas_read(string $path, bool $live=false): array {
    if(!is_file($path) || filesize($path)>2097152) throw new RuntimeException('Atlas file is missing or too large.');
    $contents=file_get_contents($path);
    if($contents===false) throw new RuntimeException('Cannot read Atlas file.');
    return atlas_validate($contents,$live);
}
function atlas_draft(): ?array {
    $path=atlas_draft_path();
    return is_file($path) ? atlas_read($path) : null;
}
function atlas_live(): array { return atlas_read(atlas_live_path(),true); }
function atlas_digest(): string { return hash_file('sha256',atlas_live_path()) ?: ''; }

function atlas_write(string $path, string $contents): void {
    $temp=$path.'.'.bin2hex(random_bytes(6)).'.tmp';
    if(file_put_contents($temp,$contents,LOCK_EX)===false) throw new RuntimeException('Could not write Atlas file.');
    @chmod($temp,str_starts_with($path,APP_PUBLIC.'/') ? 0644 : 0600);
    if(!rename($temp,$path)) { @unlink($temp);throw new RuntimeException('Could not atomically save Atlas file.'); }
}
function atlas_json(array $map): string {
    $json=json_encode($map,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    if(strlen($json)>2097152) throw new RuntimeException('New Atlas exceeds 2 MB.');
    return $json;
}
function atlas_with_lock(callable $callback): mixed {
    $lock=fopen(atlas_store().'/atlas.lock','c');
    if(!$lock) throw new RuntimeException('Could not open Atlas lock.');
    try {
        if(!flock($lock,LOCK_EX)) throw new RuntimeException('Could not lock Atlas.');
        return $callback();
    } finally { flock($lock,LOCK_UN);fclose($lock); }
}
function atlas_backup(): string {
    $target=atlas_live_path();
    $old=file_get_contents($target);
    if($old===false) throw new RuntimeException('Could not back up current Atlas.');
    $name='world-'.gmdate('YmdHis').'-'.bin2hex(random_bytes(4)).'.geojson';
    atlas_write(atlas_store().'/'.$name,$old);
    return $name;
}
function atlas_backups(): array {
    $list=glob(atlas_store().'/world-*.geojson')?:[];
    rsort($list,SORT_STRING);
    return array_slice(array_map('basename',$list),0,12);
}
function atlas_check_owner_password(array $owner): void {
    $password=(string)($_POST['owner_password']??'');
    $record=row('SELECT password_hash FROM users WHERE id=?',[(int)$owner['id']]);
    if(!$record || !password_verify($password,(string)$record['password_hash'])) {
        throw new RuntimeException('Owner password was not verified.');
    }
}
function atlas_merge_selected(array $live,array $selected,array $nation,int $replaceIndex,string $founderName=''): array {
    $nationId=(int)$nation['id'];
    $founder=(bool)($nation['is_founder']??false);
    if($nationId<1) throw new RuntimeException('Invalid Sovara nation.');
    $features=$live['features'];
    if($replaceIndex < -1 || $replaceIndex>=count($features)) throw new RuntimeException('Invalid replacement region.');
    $founderLower=strtolower(trim($founderName));
    $isFounderRegion=static function(array $properties) use($founderLower): bool {
        $name=strtolower(trim((string)($properties['name']??'')));
        $nationName=strtolower(trim((string)($properties['nation']??'')));
        return str_contains($name,'founding') ||
            ($founderLower!=='' && ($name===$founderLower || $nationName===$founderLower));
    };
    foreach($features as $i=>$f) {
        $props=$f['properties'];
        if(($props['nation_id']??null)===$nationId && $i!==$replaceIndex) {
            throw new RuntimeException('This nation already has a region. Replace that region explicitly.');
        }
        if($replaceIndex===-1 &&
           (strtolower(trim((string)($props['name']??'')))===strtolower(trim((string)$nation['name'])) ||
           ($founder && $isFounderRegion($props)))) {
            throw new RuntimeException('This nation already appears on the map. Choose its existing region to replace.');
        }
    }
    if($replaceIndex>=0) {
        $previous=$features[$replaceIndex]['properties'];
        $existingId=(int)($previous['nation_id']??0);
        if($existingId>0 && $existingId!==$nationId) {
            throw new RuntimeException('Cannot replace territory belonging to another nation.');
        }
        if(!$founder && $existingId===0 && $isFounderRegion($previous)) {
            throw new RuntimeException('Founding land cannot be replaced by another nation.');
        }
        if (array_key_exists('provinces',$selected['properties']) && (($selected['properties']['source_state_id']??null) !== ($previous['source_state_id']??null) || $selected['geometry'] != $features[$replaceIndex]['geometry'])) throw new RuntimeException('Province import must match the existing country source and geometry.');
        if (array_key_exists('provinces',$selected['properties'])) $selected['geometry']=$features[$replaceIndex]['geometry'];
    }
    $props=$selected['properties'];
    $props['name']=(string)$nation['name'];
    $props['nation']=(string)$nation['name'];
    $props['nation_id']=$nationId;
    if (array_key_exists('provinces',$props)) $props['provinces']=atlas_validate_provinces($props['provinces'],$props['source_state_id']??null,$nationId);
    $props['acres']=(int)$nation['acreage'];
    $props['government']=(string)$nation['government_type'];
    $props['capital']=(string)$nation['capital'];
    $props['description']=(string)($nation['description']??'');
    $selected['properties']=$props;
    if($replaceIndex===-1) $features[]=$selected;
    else $features[$replaceIndex]=$selected;
    $live['features']=$features;
    return $live;
}
function atlas_svg(array $doc): string {
    $parts=[];
    foreach($doc['features'] as $feature) {
        $rings=$feature['geometry']['type']==='Polygon'
            ? [$feature['geometry']['coordinates']] : $feature['geometry']['coordinates'];
        $path='';
        foreach($rings as $polygon) foreach($polygon as $ring) {
            foreach($ring as $i=>$point) $path.=($i===0?'M':'L').$point[0].' '.$point[1].' ';
            $path.='Z ';
        }
        $name=e((string)$feature['properties']['name']);
        $color=e((string)($feature['properties']['color']??'#58a99d'));
        $parts[]='<path d="'.e(trim($path)).'" fill="'.$color.'" fill-rule="evenodd" stroke="#f5e4bf" stroke-width="1.6"><title>'.$name.'</title></path>';
    }
    return '<svg viewBox="0 0 1000 640" role="img" aria-label="Atlas draft preview" style="display:block;width:100%;background:#0c2337;border:1px solid #ba9b61;border-radius:8px">'.implode('',$parts).'</svg>';
}
function atlas_handle(string $action,array $owner): never {
    try {
        if($action==='owner-map-upload') {
            $file=$_FILES['map_file']??null;
            if(!is_array($file) || ($file['error']??-1)!==UPLOAD_ERR_OK ||
               ($file['size']??0)>2097152 || !is_uploaded_file($file['tmp_name']??'')) {
                throw new RuntimeException('Select a valid GeoJSON file under 2 MB.');
            }
            $raw=file_get_contents($file['tmp_name']);
            if($raw===false) throw new RuntimeException('Cannot read uploaded Atlas.');
            $doc=atlas_validate($raw);
            atlas_with_lock(function() use($doc) { atlas_write(atlas_draft_path(),atlas_json($doc)); });
            audit((int)$owner['id'],'stage_atlas_geojson',(string)count($doc['features']));
            flash('Atlas draft staged. The public world has NOT changed.');
        } elseif($action==='owner-atlas-publish') {
            atlas_check_owner_password($owner);
            $index=filter_var($_POST['source_index']??null,FILTER_VALIDATE_INT);
            $nationId=filter_var($_POST['nation_id']??null,FILTER_VALIDATE_INT);
            $replace=filter_var($_POST['replace_index']??null,FILTER_VALIDATE_INT);
            if($index===false || $nationId===false || $replace===false || $index<0 || $nationId<1) {
                throw new RuntimeException('Select a draft region, nation, and replacement setting.');
            }
            if($replace!==-1 && ($_POST['confirm_replace']??'')!=='REPLACE') {
                throw new RuntimeException('Type REPLACE to confirm changing an existing region.');
            }
            $nation=row('SELECT id,name,government_type,description,acreage,capital,is_founder FROM nations WHERE id=?',[$nationId]);
            $founderRecord=row('SELECT name FROM nations WHERE is_founder=1 LIMIT 1');
            $founderName=(string)($founderRecord['name']??'');
            if(!$nation) throw new RuntimeException('The selected Sovara nation does not exist.');
            atlas_with_lock(function() use($index,$nation,$replace,$owner,$founderName) {
                $expected=(string)($_POST['expected_revision']??'');
                if(!hash_equals(atlas_digest(),$expected)) throw new RuntimeException('The public Atlas changed. Refresh before publishing.');
                $draftPath=atlas_draft_path();
                $actualDraftHash=is_file($draftPath) ? (hash_file('sha256',$draftPath) ?: '') : '';
                if(!hash_equals($actualDraftHash,(string)($_POST['expected_draft']??''))) {
                    throw new RuntimeException('Draft changed since the page loaded. Refresh before publishing.');
                }
                $draft=atlas_draft();
                if(!$draft || !isset($draft['features'][$index])) throw new RuntimeException('Draft region no longer exists.');
                $live=atlas_live();
                $merged=atlas_merge_selected($live,$draft['features'][$index],$nation,$replace,$founderName);
                $serialized=atlas_json($merged);
                $backup=atlas_backup();
                atlas_write(atlas_live_path(),$serialized);
                audit((int)$owner['id'],'publish_atlas_region','nation:'.$nation['id'].' backup:'.$backup);
            });
            flash('One nation region published. Other nations and map regions were preserved.');
        } elseif($action==='owner-atlas-restore') {
            atlas_check_owner_password($owner);
            if(($_POST['confirm_restore']??'')!=='RESTORE') throw new RuntimeException('Type RESTORE to confirm rollback.');
            $name=(string)($_POST['backup_name']??'');
            if(!preg_match('/^world-[0-9]{14}-[0-9a-f]{8}\.geojson$/',$name)) throw new RuntimeException('Invalid backup name.');
            atlas_with_lock(function() use($name,$owner) {
                if(!hash_equals(atlas_digest(),(string)($_POST['expected_revision']??''))) {
                    throw new RuntimeException('Atlas changed since the page loaded. Refresh first.');
                }
                $backup=atlas_read(atlas_store().'/'.$name,true);
                $currentBackup=atlas_backup();
                atlas_write(atlas_live_path(),atlas_json($backup));
                audit((int)$owner['id'],'restore_atlas','from:'.$name.' previous:'.$currentBackup);
            });
            flash('A previous Atlas revision was restored. Your previous map was backed up.');
        } else {
            throw new RuntimeException('Unknown Atlas action.');
        }
    } catch(Throwable $error) {
        error_log('[Sovara Atlas] '.$error->getMessage());
        flash('Atlas change rejected: '.$error->getMessage(),'error');
    }
    redirect('admin',['tab'=>'map']);
}
function atlas_validate_provinces(mixed $items,mixed $source,mixed $nationId): array {
    if(!is_array($items) || !array_is_list($items) || count($items)>500) throw new RuntimeException('Invalid province list.');
    if(!is_int($source) || $source<1) throw new RuntimeException('Province parent source state is missing.');
    $result=[];$seen=[];
    foreach($items as $item) {
        if(!is_array($item) || !is_array($item['properties']??null)) throw new RuntimeException('Invalid province feature.');
        $p=$item['properties'];$id=$p['source_province_id']??null;
        if(array_key_exists('provinces',$p)) throw new RuntimeException('Nested provinces are not allowed.');
        if(!is_int($id) || $id<1 || $id>=1000000 || isset($seen[$id])) throw new RuntimeException('Invalid or duplicate province ID.');
        if(($p['source_state_id']??null)!==$source) throw new RuntimeException('Province parent state does not match.');
        $seen[$id]=true;
        $json=json_encode(['type'=>'FeatureCollection','features'=>[$item]],JSON_THROW_ON_ERROR);
        $clean=atlas_validate($json,false)['features'][0];
        $clean['properties']['source_province_id']=$id;
        $point=$p['label_point']??null;
        if($point!==null) {
            if(!is_array($point) || !array_is_list($point) || count($point)!==2 || !is_numeric($point[0]) || !is_numeric($point[1])) throw new RuntimeException('Invalid province label point.');
            $x=(float)$point[0];$y=(float)$point[1];
            if(!is_finite($x) || !is_finite($y) || abs($x)>100000 || abs($y)>100000) throw new RuntimeException('Province label point outside bounds.');
            $clean['properties']['label_point']=[$x,$y];
        }
        if($nationId!==null) $clean['properties']['nation_id']=$nationId;
        $result[]=$clean;
    }
    return $result;
}

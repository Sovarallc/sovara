<?php
declare(strict_types=1);
require __DIR__.'/../sovara_private/bootstrap.php';
require __DIR__.'/../sovara_private/map_bridge.php';

function atlas_test(bool $pass,string $description): void {
    if(!$pass) throw new RuntimeException('Atlas test failed: '.$description);
}
function atlas_rejected(callable $fn,string $description): void {
    try { $fn(); } catch(RuntimeException $e) { return; }
    throw new RuntimeException('Atlas should reject '.$description);
}

$original=file_get_contents(__DIR__.'/../public_html/assets/map/world.geojson');
atlas_test(is_string($original),'existing map readable');
$live=atlas_validate($original,true);
atlas_test(count($live['features'])===1,'founder world valid and intact');

$draft=atlas_validate(json_encode([
    'type'=>'FeatureCollection',
    'features'=>[
        ['type'=>'Feature','properties'=>['name'=>'Calperia','source_state_id'=>7,'nation_id'=>999],
            'geometry'=>['type'=>'MultiPolygon','coordinates'=>[
                [[[20,20],[40,20],[40,40],[20,20]]],
                [[[60,60],[70,60],[70,70],[60,60]]]
            ]]],
        ['type'=>'Feature','properties'=>['name'=>'Other Nation','source_state_id'=>8],
            'geometry'=>['type'=>'Polygon','coordinates'=>[[[200,200],[230,200],[230,230],[200,200]]]]]
    ]
],JSON_THROW_ON_ERROR));
atlas_test(count($draft['features'])===2,'multiple generated countries accepted');
atlas_test(!isset($draft['features'][0]['properties']['nation_id']),'untrusted nation id removed on staging');

$founder=['id'=>1,'name'=>'The Founding Kingdom of Sovara','capital'=>'Royal Capital',
    'description'=>'Permanent founder','government_type'=>'Monarchy','acreage'=>12500000,'is_founder'=>1];
$published=atlas_merge_selected($live,$draft['features'][0],$founder,0);
atlas_test(count($published['features'])===1,'explicit founder replacement keeps one region');
atlas_test(count($published['features'][0]['geometry']['coordinates'])===2,'islands preserved');
atlas_test(($published['features'][0]['properties']['nation_id']??null)===1,'database ID assigned explicitly');
atlas_test(($published['features'][0]['properties']['name']??'')===$founder['name'],'name from database');
atlas_rejected(fn()=>atlas_merge_selected($live,$draft['features'][0],$founder,-1,$founder['name']),'duplicate founder land on append');

$newNation=['id'=>2,'name'=>'Foreign Republic','capital'=>'New City','description'=>'New land',
    'government_type'=>'Republic','acreage'=>2000000,'is_founder'=>0];
$expanded=atlas_merge_selected($published,$draft['features'][1],$newNation,-1);
atlas_test(count($expanded['features'])===2,'append does not delete founding region');
atlas_test($expanded['features'][0]===$published['features'][0],'founding polygon unchanged on expansion');
atlas_test(($expanded['features'][1]['properties']['nation_id']??null)===2,'second nation ID assigned');

atlas_rejected(fn()=>atlas_merge_selected($expanded,$draft['features'][1],$newNation,-1),'duplicate nation geometry');
atlas_rejected(fn()=>atlas_merge_selected($expanded,$draft['features'][1],$newNation,0),'cross-nation territory replacement');
atlas_rejected(fn()=>atlas_merge_selected($live,$draft['features'][1],$newNation,0),'unlinked founding legacy map replacement');
$renamed=$live;
$renamed['features'][0]['properties']['name']='United Nations of Calperia';
$renamed['features'][0]['properties']['nation']='United Nations of Calperia';
atlas_rejected(fn()=>atlas_merge_selected($renamed,$draft['features'][1],$newNation,0,'United Nations of Calperia'),'renamed founding region replacement');
atlas_test(count(atlas_validate(atlas_json($expanded),true)['features'])===2,'published map survives serialization');

$invalid=json_decode(json_encode($draft,JSON_THROW_ON_ERROR),true);
array_pop($invalid['features'][0]['geometry']['coordinates'][0][0]);
atlas_rejected(fn()=>atlas_validate(json_encode($invalid,JSON_THROW_ON_ERROR)),'unclosed ring');
$invalid=json_decode(json_encode($draft,JSON_THROW_ON_ERROR),true);
$invalid['features'][0]['geometry']['coordinates'][0][0][1]=[1e12,20];
atlas_rejected(fn()=>atlas_validate(json_encode($invalid,JSON_THROW_ON_ERROR)),'out-of-range coordinate');
$svg=atlas_svg($draft);
atlas_test(str_contains($svg,'<svg') && str_contains($svg,'Calperia'),'owner-only SVG preview built');
echo "Atlas draft validation, binding, founder protection, append and rollback prerequisites passed.\n";

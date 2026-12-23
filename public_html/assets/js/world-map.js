'use strict';
/* Sovara GeoJSON adapter: drop custom XY polygon geometry in assets/map/world.geojson.
   The world's source data is intentionally separate from the renderer. */
(async function(){
 const svg=document.getElementById('world-svg');if(!svg)return;
 const nations={}; try { const response=await fetch('atlas-nations.php',{cache:'no-store'}); if(response.ok){ for(const nation of await response.json()) nations[String(nation.id)]=nation; } } catch(error) {}
 const regionLayer=document.getElementById('map-regions');
 const labelLayer=document.getElementById('map-labels');
 const tooltip=document.getElementById('map-tooltip');
 const NS='http://www.w3.org/2000/svg';
 const original={x:0,y:0,w:1000,h:640};const view={...original};
 let provinceLayer,provinceLabels,countryLabels;
 const setView=()=>{svg.setAttribute('viewBox',[view.x,view.y,view.w,view.h].join(' '));if(provinceLayer){const has=provinceLayer.childElementCount>0;provinceLayer.style.display=has&&view.w<550?'':'none';provinceLabels.style.display=has&&view.w<260?'':'none';provinceLabels.setAttribute('font-size',String(view.w*0.014));countryLabels.style.display=has&&view.w<350?'none':'';}};
 const elt=(tag,attrs={},text='')=>{const node=document.createElementNS(NS,tag);for(const [k,v] of Object.entries(attrs))node.setAttribute(k,String(v));if(text)node.textContent=text;return node;};
 provinceLayer=elt('g',{'pointer-events':'none'});countryLabels=elt('g');provinceLabels=elt('g',{'pointer-events':'none','text-anchor':'middle',fill:'#fff5dc',stroke:'#263442','stroke-width':0.5,'font-family':'sans-serif','font-weight':600,style:'paint-order:stroke;stroke-linejoin:round'});labelLayer.append(countryLabels,provinceLabels);
 const pathRing=ring=>ring.map((point,i)=>`${i?'L':'M'} ${Number(point[0])} ${Number(point[1])}`).join(' ')+' Z';
 const pathGeometry=g=>{
  const poly=coords=>coords.map(pathRing).join(' ');
  if(g?.type==='Polygon')return poly(g.coordinates||[]);
  if(g?.type==='MultiPolygon')return (g.coordinates||[]).map(poly).join(' ');
  return '';
 };
 const flatten=g=>g.type==='Polygon'?g.coordinates.flat(1):g.coordinates.flat(2);
 const midpoint=points=>{const xs=points.map(p=>+p[0]),ys=points.map(p=>+p[1]);return [(Math.min(...xs)+Math.max(...xs))/2,(Math.min(...ys)+Math.max(...ys))/2]};
 const show=props=>{
   const nation=nations[String(props.nation_id)]; if(nation){ const humans=Number(nation.human_population)||0, npcs=Number(nation.npc_population)||0; props={...props,name:nation.name,nation:nation.name,government:nation.government_type,acres:Number(nation.acreage),description:`Capital: ${nation.capital||'Not recorded'} · Population: ${(humans+npcs).toLocaleString('en-US')} (${humans.toLocaleString('en-US')} citizens, ${npcs.toLocaleString('en-US')} NPCs) · ${nation.description||''}`}; } else if(props.nation_id){ props={...props,nation_id:null,description:'Nation data is temporarily unavailable.'}; }
    const name=String(props.name||'Unnamed region');
    document.getElementById('region-name').textContent=name;
    document.getElementById('region-detail').textContent=String(props.description||'A geographic region in Sovara.');
    document.getElementById('region-nation').textContent=String(props.nation||name);
    document.getElementById('region-acres').textContent=props.acres?`${Number(props.acres).toLocaleString('en-US')} acres`:'Not recorded';
    document.getElementById('region-government').textContent=String(props.government||'Unconfigured');
    const link=document.getElementById('region-open'); if(link){ const id=Number(props.nation_id); const linked=Number.isSafeInteger(id)&&id>0&&!!nation; link.hidden=!linked; if(linked) link.href=`index.php?r=nation&id=${id}`; else link.removeAttribute('href'); }
    tooltip.textContent=name;tooltip.hidden=false;
 };
 let map;
 try {const response=await fetch('assets/map/world.geojson',{cache:'no-cache'});if(!response.ok)throw new Error('world data missing');map=await response.json();}
 catch(error){countryLabels.append(elt('text',{x:500,y:300,'text-anchor':'middle',fill:'#eecb82'},'Map file is unavailable.'));return;}
 const features=(Array.isArray(map.features)?map.features:[]).filter(f=>['Polygon','MultiPolygon'].includes(f?.geometry?.type));
 for(const feature of features){
  const props=feature.properties||{};const entry=nations[String(props.nation_id)];if(entry){props.name=entry.name;props.label=entry.name;props.capital=entry.capital;}else if(props.nation_id){props.capital=null;}const geometry=feature.geometry;
  const group=elt('g');const shape=elt('path',{d:pathGeometry(geometry),class:'country-shape','fill-rule':'evenodd',tabindex:'0',role:'button','aria-label':String(props.name||'Region')});
  if(/^#[0-9a-f]{6}$/i.test(props.color||''))shape.style.fill=props.color;
  const select=()=>show(props);shape.addEventListener('click',select);shape.addEventListener('keydown',ev=>{if(ev.key==='Enter'||ev.key===' '){ev.preventDefault();select();}});
  group.append(shape);regionLayer.append(group);
  const points=flatten(geometry);
  if(points.length){const [x,y]=midpoint(points);if(props.capital){countryLabels.append(elt('circle',{cx:x,cy:y+28,r:5,class:'map-pin'}));}
    const text=elt('text',{x,y,class:'land-title'},String(props.label||props.name||'REGION').toUpperCase());countryLabels.append(text);
    if(props.capital)countryLabels.append(elt('text',{x,y:y+48,class:'land-title-small'},String(props.capital)));
  }
 }
 for(const feature of features) for(const p of (Array.isArray(feature.properties?.provinces)?feature.properties.provinces:[])){
  const cp=feature.properties, pp=p?.properties, g=p?.geometry;
  if(!pp || pp.nation_id!==cp.nation_id || pp.source_state_id!==cp.source_state_id || !['Polygon','MultiPolygon'].includes(g?.type)) continue;
  provinceLayer.append(elt('path',{d:pathGeometry(g),fill:'none',stroke:'#ead6a8','stroke-width':0.8,'stroke-opacity':0.85,'vector-effect':'non-scaling-stroke'}));
  const point=pp.label_point;
  if(Array.isArray(point) && point.length===2 && point.every(Number.isFinite) && pp.name) provinceLabels.append(elt('text',{x:point[0],y:point[1]},String(pp.name)));
 }
 regionLayer.append(provinceLayer);setView();
 if(features.length)show(features[0].properties||{});
 const zoom=scale=>{
  const w=Math.max(130,Math.min(1600,view.w*scale)),h=w*.64;
  view.x+=(view.w-w)/2;view.y+=(view.h-h)/2;view.w=w;view.h=h;setView();
 };
 document.querySelectorAll('[data-map]').forEach(btn=>btn.addEventListener('click',()=>{
  const what=btn.getAttribute('data-map');if(what==='in')zoom(.8);else if(what==='out')zoom(1.25);else{Object.assign(view,original);setView();}
 }));
 svg.addEventListener('wheel',e=>{e.preventDefault();zoom(e.deltaY>0?1.1:.9);},{passive:false});
 let drag=null;
 svg.addEventListener('pointerdown',e=>{if(e.button!==0)return;drag={x:e.clientX,y:e.clientY,originalX:view.x,originalY:view.y};svg.setPointerCapture(e.pointerId);svg.classList.add('dragging');});
 svg.addEventListener('pointermove',e=>{if(!drag)return;const r=svg.getBoundingClientRect();view.x=drag.originalX-(e.clientX-drag.x)/r.width*view.w;view.y=drag.originalY-(e.clientY-drag.y)/r.height*view.h;setView();});
 const stop=()=>{drag=null;svg.classList.remove('dragging')};svg.addEventListener('pointerup',stop);svg.addEventListener('pointercancel',stop);
})();

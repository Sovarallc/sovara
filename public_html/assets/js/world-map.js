'use strict';
/* World Atlas: imported polygon geometry plus authoritative public nation records. */
(async function(){
 const svg=document.getElementById('world-svg');if(!svg)return;
 const regionLayer=document.getElementById('map-regions');
 const labelLayer=document.getElementById('map-labels');
 const tooltip=document.getElementById('map-tooltip');
 const status=document.getElementById('atlas-layer-status');
 const controls=[...document.querySelectorAll('[data-atlas-layer]')];
 const NS='http://www.w3.org/2000/svg';
 const original={x:0,y:0,w:1000,h:640};const view={...original};
 const setView=()=>svg.setAttribute('viewBox',`${view.x} ${view.y} ${view.w} ${view.h}`);
 const elt=(tag,attrs={},text='')=>{const node=document.createElementNS(NS,tag);for(const [k,v] of Object.entries(attrs))node.setAttribute(k,String(v));if(text)node.textContent=text;return node;};
 const pathRing=ring=>ring.map((point,i)=>`${i?'L':'M'} ${Number(point[0])} ${Number(point[1])}`).join(' ')+' Z';
 const pathGeometry=g=>{
  const poly=coords=>coords.map(pathRing).join(' ');
  if(g?.type==='Polygon')return poly(g.coordinates||[]);
  if(g?.type==='MultiPolygon')return (g.coordinates||[]).map(poly).join(' ');
  return '';
 };
 const flatten=g=>g.type==='Polygon'?g.coordinates.flat(1):g.coordinates.flat(2);
 const midpoint=points=>{const xs=points.map(p=>+p[0]),ys=points.map(p=>+p[1]);return [(Math.min(...xs)+Math.max(...xs))/2,(Math.min(...ys)+Math.max(...ys))/2]};
 const number=n=>Number(n||0).toLocaleString('en-US');
 let map;
 try {const response=await fetch('assets/map/world.geojson',{cache:'no-cache'});if(!response.ok)throw new Error('world data missing');map=await response.json();}
 catch(error){labelLayer.append(elt('text',{x:500,y:300,'text-anchor':'middle',fill:'#eecb82'},'Map file is unavailable.'));return;}
 const features=(Array.isArray(map.features)?map.features:[]).filter(f=>['Polygon','MultiPolygon'].includes(f?.geometry?.type));
 let nations=[];
 try {
  const res=await fetch('index.php?r=atlas-nations',{cache:'no-store'});
  if(res.ok){const data=await res.json();if(Array.isArray(data.nations))nations=data.nations;}
 }catch(error){/* Nation records unavailable; do not fabricate statistics. */}
 const byId=new Map(nations.map(n=>[Number(n.id),n]));
 const founding=nations.filter(n=>n.is_founder);
 const onlyFounder=features.length===1&&nations.length===1&&founding.length===1?founding[0]:null;
 const nationFor=props=>{
  const id=Number(props.nation_id);
  if(Number.isSafeInteger(id)&&id>0)return byId.get(id)||null;
  return onlyFounder;
 };
 let currentLayer='political';
 let selected=null;
 const rendered=[];
 const show=(feature)=>{
  selected=feature;
  const props=feature.properties||{};
  const nation=nationFor(props);
  const name=String(nation?.name||props.name||'Unnamed region');
  const write=(id,value)=>{const el=document.getElementById(id);if(el)el.textContent=value;};
  write('region-name',name);
  write('region-detail',String(nation?.description||props.description||'Geographic region in Sovara.'));
  write('region-nation',name);
  write('region-acres',nation?number(nation.acres)+' acres':props.acres?number(props.acres)+' acres':'Not recorded');
  write('region-government',String(nation?.government_type||props.government||'Unconfigured'));
  write('region-population',nation?number(nation.npc_population):'Unavailable');
  write('region-citizens',nation?number(nation.citizens):'Unavailable');
  write('region-capital',String(nation?.capital||props.capital||'Not designated'));
  const link=document.getElementById('region-open');
  if(link){
   if(nation){link.href=`index.php?r=nation&id=${nation.id}`;link.hidden=false;}
   else {link.removeAttribute('href');link.hidden=true;}
  }
  tooltip.textContent=name;tooltip.hidden=false;
  rendered.forEach(item=>item.path.classList.toggle('selected',item.feature===feature));
 };
 const maxPeople=Math.max(1,...nations.map(n=>Number(n.npc_population||0)+Number(n.citizens||0)));
 const paint=()=>{
  controls.forEach(button=>{
   const active=button.dataset.atlasLayer===currentLayer;
   button.classList.toggle('active',active);
   button.setAttribute('aria-pressed',active?'true':'false');
  });
  const background=svg.querySelector('image');
  if(background)background.style.opacity=currentLayer==='terrain'?'1':'.35';
  const terrainData=Boolean(background)||Boolean(map.terrain);
  const explain={
   political:'Political boundaries · current nation records',
   terrain:terrainData?'Terrain background (when available)':'Terrain data not imported yet; coastline only',
   population:nations.length?'NPC and player-citizen totals from Sovara':'Population data temporarily unavailable',
   jurisdictions:'National borders only · provinces not imported yet'
  };
  if(status)status.textContent=explain[currentLayer];
  rendered.forEach(({feature,path,label})=>{
   const n=nationFor(feature.properties||{});
   const total=n?Number(n.npc_population||0)+Number(n.citizens||0):null;
   path.classList.toggle('atlas-jurisdiction',currentLayer==='jurisdictions');
   path.classList.toggle('atlas-terrain',currentLayer==='terrain');
   path.style.fill='';
   if(currentLayer==='population'){
    if(total===null)path.style.fill='#445768';
    else {
     const factor=Math.sqrt(Math.max(0,total)/maxPeople);
     const light=30+Math.round(factor*31);
     path.style.fill=`hsl(173 39% ${light}%)`;
    }
   }else if(currentLayer==='political'){
    const color=feature.properties?.color;
    if(/^#[0-9a-f]{6}$/i.test(color||''))path.style.fill=color;
   }
   label.style.display=currentLayer==='terrain'?'none':'';
  });
 };
 features.forEach(feature=>{
  const props=feature.properties||{};const geometry=feature.geometry;
  const group=elt('g');
  const shape=elt('path',{d:pathGeometry(geometry),class:'country-shape','fill-rule':'evenodd',tabindex:'0',role:'button','aria-label':String(props.name||'Region')});
  const choose=()=>show(feature);
  shape.addEventListener('click',choose);
  shape.addEventListener('keydown',ev=>{if(ev.key==='Enter'||ev.key===' '){ev.preventDefault();choose();}});
  group.append(shape);regionLayer.append(group);
  const label=elt('g');labelLayer.append(label);
  const points=flatten(geometry);
  if(points.length){
   const [x,y]=midpoint(points);
   const nation=nationFor(props);
   const name=nation?.name||props.label||props.name||'REGION';
   label.append(elt('text',{x,y,class:'land-title'},String(name).toUpperCase()));
   const capital=nation?.capital||props.capital;
   if(capital){
    label.append(elt('circle',{cx:x,cy:y+28,r:5,class:'map-pin'}));
    label.append(elt('text',{x,y:y+48,class:'land-title-small'},String(capital)));
   }
  }
  rendered.push({feature,path:shape,label});
 });
 controls.forEach(button=>button.addEventListener('click',()=>{currentLayer=button.dataset.atlasLayer;paint();}));
 paint();
 if(features.length)show(features[0]);
 const zoom=scale=>{
  const w=Math.max(130,Math.min(1600,view.w*scale)),h=w*.64;
  view.x+=(view.w-w)/2;view.y+=(view.h-h)/2;view.w=w;view.h=h;setView();
 };
 document.querySelectorAll('[data-map]').forEach(btn=>btn.addEventListener('click',()=>{
  const what=btn.getAttribute('data-map');
  if(what==='in')zoom(.8);else if(what==='out')zoom(1.25);else{Object.assign(view,original);setView();}
 }));
 svg.addEventListener('wheel',e=>{e.preventDefault();zoom(e.deltaY>0?1.1:.9);},{passive:false});
 let drag=null;
 svg.addEventListener('pointerdown',e=>{if(e.button!==0)return;drag={x:e.clientX,y:e.clientY,originalX:view.x,originalY:view.y};svg.setPointerCapture(e.pointerId);svg.classList.add('dragging');});
 svg.addEventListener('pointermove',e=>{if(!drag)return;const r=svg.getBoundingClientRect();view.x=drag.originalX-(e.clientX-drag.x)/r.width*view.w;view.y=drag.originalY-(e.clientY-drag.y)/r.height*view.h;setView();});
 const stop=()=>{drag=null;svg.classList.remove('dragging');};
 svg.addEventListener('pointerup',stop);svg.addEventListener('pointercancel',stop);
})();

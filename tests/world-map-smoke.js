'use strict';
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

class Element {
  constructor() { this.attrs = {}; this.dataset = {}; this.style = {}; this.children = []; this.events = {}; }
  setAttribute(k, v) { this.attrs[k] = v; }
  removeAttribute(k) { delete this.attrs[k]; if (k === 'href') delete this.href; }
  append(el) { this.children.push(el); }
  addEventListener(name, fn) { this.events[name] = fn; }
}
const ids = Object.fromEntries(['world-svg','map-regions','map-labels','map-tooltip','region-name','region-detail','region-nation','region-acres','region-government','region-open'].map(id => [id, new Element()]));
ids['region-open'].dataset = { founderId: '7', founderName: 'Founding Kingdom' };
const polygon = {type:'Polygon', coordinates:[[[0,0],[10,0],[10,10],[0,0]]]};
const features = [
  {geometry:polygon, properties:{name:'Home',nation:'Founding Kingdom'}},
  {geometry:polygon, properties:{name:'Unlinked',nation:'Other'}},
  {geometry:polygon, properties:{name:'Linked',nation_id:12}}
];
const document = {getElementById:id => ids[id], createElementNS:() => new Element(), querySelectorAll:() => []};
const code = fs.readFileSync(path.join(__dirname,'../public_html/assets/js/world-map.js'),'utf8');
(async () => {
  await vm.runInNewContext(code, {document, fetch:async () => ({ok:true,json:async () => ({features})})});
  const link = ids['region-open'];
  assert.equal(link.href, 'index.php?r=nation&id=7');
  const shapes = ids['map-regions'].children.map(group => group.children[0]);
  shapes[1].events.click();
  assert.equal(link.hidden, true);
  assert.equal(link.href, undefined);
  shapes[2].events.click();
  assert.equal(link.hidden, false);
  assert.equal(link.href, 'index.php?r=nation&id=12');
  console.log('World map smoke checks passed.');
})().catch(error => { console.error(error); process.exitCode = 1; });

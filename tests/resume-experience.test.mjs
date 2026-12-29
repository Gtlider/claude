import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
const load = path => readFileSync(new URL('../' + path, import.meta.url),'utf8');
const view=load('src/Views/public/resume.php');
const body=load('public/data/resume-content.json');
const data=JSON.parse(body);
const book=load('public/js/resume-experience-3d.js');
const boot=load('public/js/resume-experience.js');
const scenes=load('public/js/resume-experience-scenes.js');
const css=load('public/css/resume-experience.css');
const print=load('public/css/resume.css');

test('content lives in strict JSON, separate from 3D engine and CMS',()=>{
  assert.ok(data.book.cover?.title);
  assert.ok(Array.isArray(data.book.pages) && data.book.pages.length >= 5);
  assert.deepEqual(data.sections.map(x=>x.type),['event','board','receipt','plan','tactics','network','shutdown']);
  for(const s of data.sections){assert.ok(s.eyebrow && s.title && s.intro && s.items.length);}
  for(const k of ['hero','book','sections','social','footer'])assert.ok(data[k],k);
  assert.ok(body.includes('Davlatbek Norqobulov'));
  assert.ok(!book.includes('Davlatbek Norqobulov'),'engine must not contain user content');
});
test('the original resume CMS, controls, print and filter remain',()=>{
  assert.match(view,/data-resume-print/);
  assert.match(view,/data-resume-filter/);
  assert.match(view,/data-resume-case/);
  assert.match(view,/data-resume-section/);
  assert.match(view,/resume-competencies/);
  assert.match(print,/\.resume-experience\s*\{\s*display:\s*none !important/);
});
test('third-party JS and content are loaded near viewport, not in initial HTML',()=>{
  assert.match(view,/data-resume-experience/);
  assert.match(view,/resume-experience\.js/);
  assert.doesNotMatch(view,/three\.module\.js/);
  assert.doesNotMatch(view,/gsap\.min\.js/);
  assert.match(boot,/new IntersectionObserver\(/);
  assert.match(boot,/fetch\(safeUrl\('contentUrl'\)/);
  assert.match(boot,/import\(safeUrl\('engineUrl'\)\)/);
  assert.match(boot,/import\(safeUrl\('scenesUrl'\)\)/);
  assert.match(boot,/requestPermission\(\)/);
  assert.match(boot,/sessionStorage\.setItem\('resume-x-motion-approved-v1'/);
});
test('real GPU-deformed paper with stable curvature, per-leaf spring and texture',()=>{
  assert.match(book,/new THREE\.PlaneGeometry\(2\.03, 2\.88, 40, 5\)/);
  assert.match(book,/const VERTEX_SHADER/);
  assert.match(book,/const FRAGMENT_SHADER/);
  assert.match(book,/cos\(theta \+ k \* s\) - cos\(theta\)/);
  assert.match(book,/Math\.abs\(sheet\.vel\)\*\.10/);
  assert.match(book,/renderer\.setPixelRatio\(Math\.min\(/);
  assert.match(book,/new THREE\.CanvasTexture\(canvas\)/);
  assert.match(book,/function destroy\(/);
  assert.match(boot,/\.setVisible\(inView/);
});
test('seven visual modules mount lazily, dispose and honor reduced motion',()=>{
  assert.match(scenes,/const EFFECTS=\{event:crt,board,receipt,plan:blueprint,tactics,network,shutdown\}/);
  assert.match(scenes,/gl\.FRAGMENT_SHADER/);
  assert.match(scenes,/data-trace/);
  assert.match(scenes,/function receipt/);
  assert.match(scenes,/function tactics/);
  assert.match(scenes,/function network/);
  assert.match(scenes,/enter\(\)/);
  assert.match(scenes,/leave\(\)/);
  assert.match(scenes,/destroy\(\)/);
  assert.match(css,/@media \(prefers-reduced-motion: reduce\)/);
  assert.match(boot,/if\(reduced\.matches\)/);
});

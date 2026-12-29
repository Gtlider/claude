import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = (path) => readFileSync(new URL('../' + path, import.meta.url), 'utf8');
const layout = read('src/Views/layouts/app.php');
const moduleCode = read('public/js/navbar-pull.js');
const css = read('public/css/navbar-pull.css');

test('navbar assets are requested only after full window load and idle', () => {
  assert.match(layout, /window\.addEventListener\('load', loadNavbarPull, \{ once: true \}\)/);
  assert.match(layout, /requestIdleCallback\(start, \{ timeout: 1700 \}\)/);
  assert.match(layout, /style\.onload = function \(\) \{[\s\S]*?import\(/);
  assert.doesNotMatch(layout, /<link[^>]*navbar-pull\.css/);
  assert.doesNotMatch(layout, /<script[^>]*src=[^>]*navbar-pull\.js/);
  assert.match(layout, /id="theme-toggle" class="theme-toggle"/);
});

test('lazy import preserves V1 Galaxy action and mounts a single interactive switch', () => {
  assert.match(moduleCode, /export function mountNavbarPull\(\)/);
  assert.match(moduleCode, /fallback\.replaceWith\(fixture\)/);
  assert.match(moduleCode, /galaxy\.innerHTML =/);
  assert.doesNotMatch(moduleCode, /galaxy\.outerHTML\s*=/);
  assert.match(moduleCode, /function collideWithFixture\(\)/);
  assert.match(moduleCode, /requestAnimationFrame\(animate\)/);
});

test('modal appears after page load and never requests motion permission automatically', () => {
  assert.match(moduleCode, /Salom, qadrli foydalanuvchi!/);
  assert.match(moduleCode, /2 soat/);
  assert.match(moduleCode, /sensor ma.lumotlari serverga yuborilmaydi/iu);
  assert.match(moduleCode, /consent\.addEventListener\('click'[\s\S]*?enableMotion\(\)/);
  assert.match(moduleCode, /dialog\.showModal\(\)/);
  assert.match(moduleCode, /sessionStorage\.setItem\(introKey, '1'\)/);
  assert.match(moduleCode, /if \(getMotionSession\(\)\) startMotion\(\)/);
  assert.match(moduleCode, /request\.call\(window\.DeviceMotionEvent\)/);
  assert.match(moduleCode, /motionButton\.addEventListener\('click', enableMotion\)/);
});

test('styles contain responsive dialog, pull cord physics and original theme accents', () => {
  assert.match(css, /\.pull-switch-rope\s*\{/);
  assert.match(css, /\.pull-switch-fixture__slider/);
  assert.match(css, /\.pull-discovery-dialog::backdrop/);
  assert.match(css, /\.pull-discovery-dialog:not\(\[open\]\)/);
  assert.match(css, /var\(--accent\)/);
  assert.match(css, /@media \(max-width: 720px\)/);
});

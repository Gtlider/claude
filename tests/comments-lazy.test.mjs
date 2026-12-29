import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = path => readFileSync(new URL('../' + path, import.meta.url), 'utf8');
const layout = read('src/Views/layouts/app.php');
const lazy = read('public/js/comments-lazy.js');
const engine = read('public/js/comments.js');
const selection = read('public/js/selection-comment.js');

test('every public layout uses only the tiny deferred comment bootstrap initially', () => {
  assert.match(layout, /<script defer src="<\?= e\(asset\('\/js\/comments-lazy\.js'\)\) \?>"/);
  assert.doesNotMatch(layout, /<script type="module" src="<\?= e\(asset\('\/js\/comments\.js'\)\) \?>"/);
  assert.doesNotMatch(layout, /<script type="module" src="<\?= e\(asset\('\/js\/selection-comment\.js'\)\) \?>"/);
  for (const css of ['comments-chat.css', 'selection-comment.css', 'home-comments.css']) {
    assert.doesNotMatch(layout, new RegExp('<link rel="stylesheet" href="[^"]*' + css.replaceAll('.', '\\.') + ''));
    assert.match(layout, new RegExp('data-[a-z-]+="[^"]*' + css.replaceAll('.', '\\.') + ''));
  }
});

test('comment engine is side-effect-free until a zone is explicitly activated', () => {
  assert.match(engine, /export function initComments\(root\)/);
  assert.match(engine, /initializedCommentZones\.has\(root\)/);
  assert.doesNotMatch(engine, /document\.querySelectorAll\('\[data-comments\]'\)\.forEach\(initComments\)/);
  assert.match(engine, /if \(!headless\) loadStream\(\)/);
  assert.match(lazy, /module\.initComments\(zone\)/);
  assert.match(lazy, /import\(cfg\.engine\)/);
});

test('comments stream is requested only near section or on explicit interactions', () => {
  assert.match(lazy, /IntersectionObserver\(/);
  assert.match(lazy, /rootMargin: '350px 0px 350px 0px'/);
  assert.match(lazy, /!zone\.hasAttribute\('data-headless'\)/);
  assert.match(lazy, /'comments:compose'/);
  assert.match(lazy, /button\.click\(\)/);
  assert.match(lazy, /location\.hash === '#comments'/);
  assert.doesNotMatch(lazy, /fetch\('\/comments\/stream/);
  assert.match(engine, /fetch\('\/comments\/stream/);
});

test('selection toolbar loads only upon real selected text and shows first selection', () => {
  assert.match(lazy, /selection\.toString\(\)\.trim\(\)\.length < 2/);
  assert.match(lazy, /stylesheet\(cfg\.selectionCss\)\.then\(\(\) => import\(cfg\.selection\)\)/);
  assert.match(selection, /schedule\(\);\s*\}/);
  assert.match(selection, /comments\.dispatchEvent\(new CustomEvent\('comments:compose'/);
});

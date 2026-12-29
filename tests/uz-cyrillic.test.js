// Run with: node tests/uz-cyrillic.test.js
// Regression cases for the site's public/js/uz-cyrillic.js converter.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/js/uz-cyrillic.js', 'utf8');
const match = source.match(/  const pairs = [\s\S]*?(?=  function eligible\()/);
assert.ok(match, 'conversion implementation not found');
const convert = vm.runInNewContext(match[0] + '\nconvert');
const cases = [
  ['eshikdan','эшикдан'],['Eshik','Эшик'],['yengil','енгил'],['yetti','етти'],
  ['yer','ер'],['yemoq','емоқ'],['yurak','юрак'],['yoz','ёз'],
  ['yo‘q','йўқ'],["yo'qotish",'йўқотиш'],['yoʻq','йўқ'],['yo’q','йўқ'],
  ['Yo‘q','Йўқ'],['YO‘Q','ЙЎҚ'],["e'lon",'эълон'],["ma'no",'маъно'],
  ["san'at",'санъат'],["mas'ul",'масъул'],["ta'lim",'таълим'],["she'r",'шеър'],
  ['o‘qish','ўқиш'],['g‘isht','ғишт'],['shahar','шаҳар'],['chiroyli','чиройли'],
  ['O‘ZBEKISTON','ЎЗБЕКИСТОН'],['GitHub','GitHub'],['JavaScript','JavaScript'],
  ['HTML','HTML'],['JSON','JSON'],['o‘yin','ўйин'],['shunchaki','шунчаки'],
  ['yomon','ёмон'],['yosh','ёш'],['kitob','китоб'],['men','мен'],
  ['maktab','мактаб'],['O‘zbekiston','Ўзбекистон'],['dunyo','дунё'],
  ['yangi','янги'],['o‘zgacha','ўзгача'],['g‘oya','ғоя'],['quyosh','қуёш'],
  ['yulduz','юлдуз'],['bahor','баҳор'],['oila','оила'],['o‘g‘il','ўғил'],
  ['ko‘ngil','кўнгил'],['JavaScript va HTML','JavaScript ва HTML'],
  ['eshik va HTML','эшик ва HTML'],['bir plyus bir','бир плюс бир'],
];
for (const [latin, expected] of cases) assert.equal(convert(latin), expected, latin);
console.log(`PASS: ${cases.length} transliteration regression cases`);

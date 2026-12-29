// Single source of truth: data/projects.json → index.html plate'lari.
// Yangi loyiha qo'shish = JSON'ga bitta obyekt + `node tools/build-plates.mjs`.
// L2 galaktika xuddi shu JSON'ni runtime'da o'qiydi — ikkala olam sinxron.

import { readFileSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const root = join(dirname(fileURLToPath(import.meta.url)), '..');
const projects = JSON.parse(readFileSync(join(root, 'data', 'projects.json'), 'utf8'));

const plate = (p) => `
        <article class="plate" id="p-${p.id}">
          <div>
            <p class="plate-status">▸ ${p.id} — running · ${p.stack.join(' · ')} · ${p.yil}</p>
            <h3>${p.nom}</h3>
            <p class="plate-tagline">${p.tagline} · ${p.yil}</p>
            <p class="plate-desc">${p.tavsif}</p>
            <ul class="plate-stack">
${p.stack.map((s) => `              <li>${s}</li>`).join('\n')}
            </ul>${renderLinks(p.links)}
          </div>
          <div class="plate-visual" aria-hidden="true"></div>
        </article>`;

function renderLinks(links = {}) {
  const out = [];
  if (links.demo) out.push(`<a href="${links.demo}" target="_blank" rel="noopener">Demo →</a>`);
  if (links.code) out.push(`<a href="${links.code}" target="_blank" rel="noopener">Kod →</a>`);
  if (!out.length) return '';
  return `\n            <div class="plate-links">${out.join('\n              ')}</div>`;
}

const START = '<!-- PLATES:START — bu blok data/projects.json\'dan generatsiya qilinadi: node tools/build-plates.mjs -->';
const END = '<!-- PLATES:END -->';

const htmlPath = join(root, 'index.html');
const html = readFileSync(htmlPath, 'utf8');

const startIdx = html.indexOf(START);
const endIdx = html.indexOf(END);
if (startIdx === -1 || endIdx === -1) {
  console.error('PLATES markerlari topilmadi — index.html tekshirilsin.');
  process.exit(1);
}

const next =
  html.slice(0, startIdx + START.length) +
  projects.map(plate).join('\n') +
  '\n        ' +
  html.slice(endIdx);

const synced = next.replace(
  /window\.DUALIZM_PROJECTS\s*=\s*\[[\s\S]*?\];/,
  `window.DUALIZM_PROJECTS = ${JSON.stringify(projects)};`
);
writeFileSync(htmlPath, synced, 'utf8');
console.log(`OK: ${projects.length} ta plate index.html'ga yozildi.`);

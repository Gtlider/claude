// DUALIZM — L1 boshqaruvi: tema, hint, kontakt, L0/L2 gate'lar.
// Bu fayl (particles.js bilan birga) saytning yagona initial JS yuki.

import { initParticles } from './particles.js';

const root = document.documentElement;
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

function store(key, value) {
  try { localStorage.setItem(key, value); } catch (e) {}
}
function read(key) {
  try { return localStorage.getItem(key); } catch (e) { return null; }
}

/* ---------- Tema ---------- */

const toggleBtn = document.getElementById('theme-toggle');
const toggleLabel = document.querySelector('[data-toggle-label]');

function currentTheme() {
  return root.dataset.theme === 'dark' ? 'dark' : 'light';
}

function setTheme(theme) {
  root.dataset.theme = theme;
  store('theme', theme);
  updateToggleUi();
  window.dispatchEvent(new CustomEvent('themechange', { detail: { theme } }));
}

function updateToggleUi() {
  const dark = currentTheme() === 'dark';
  toggleBtn?.setAttribute('aria-pressed', String(dark));
  if (toggleLabel) {
    toggleLabel.textContent = dark ? "☀ Kun tomonga qayt" : "🌙 Tun tomonni ko'r";
  }
}

// "Portlash" — View Transitions API, bosilgan nuqtadan kengayuvchi doira
toggleBtn?.addEventListener('click', async (e) => {
  hideHintForever();
  const next = currentTheme() === 'dark' ? 'light' : 'dark';

  if (!document.startViewTransition || reducedMotion.matches) {
    // Fallback: CSS transition'lar (~300ms crossfade) o'zi yetadi
    setTheme(next);
    return;
  }

  const x = e.clientX || innerWidth / 2;
  const y = e.clientY || 24;
  const r = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));

  const t = document.startViewTransition(() => setTheme(next));
  await t.ready;
  document.documentElement.animate(
    { clipPath: [`circle(0 at ${x}px ${y}px)`, `circle(${r}px at ${x}px ${y}px)`] },
    { duration: 600, easing: 'ease-in-out', pseudoElement: '::view-transition-new(root)' }
  );
});

updateToggleUi();

/* ---------- Birinchi-tashrif hint ---------- */

const hint = document.getElementById('theme-hint');

function hideHintForever() {
  store('themeHintSeen', '1');
  hint?.classList.remove('show');
}

if (hint && !read('theme') && read('themeHintSeen') !== '1' && currentTheme() !== 'dark') {
  setTimeout(() => {
    if (read('themeHintSeen') !== '1' && currentTheme() !== 'dark') hint.classList.add('show');
  }, 4000);
}

/* ---------- Kontakt: nusxalash ---------- */

document.querySelectorAll('.copy-btn').forEach((btn) => {
  btn.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(btn.dataset.copy || '');
      const old = btn.textContent;
      btn.textContent = 'nusxalandi ✓';
      setTimeout(() => { btn.textContent = old; }, 1600);
    } catch (e) {
      // Clipboard yopiq kontekstda ishlamasligi mumkin — mailto havola baribir turibdi
    }
  });
});

/* ---------- L0 loader gate ----------
   sessionStorage'da ds_seen bo'lsa yoki reduced-motion bo'lsa —
   loader DOM'ga umuman qo'yilmaydi, Three.js so'ralmaydi ham. */

let dsSeen = null;
try { dsSeen = sessionStorage.getItem('ds_seen'); } catch (e) {}

if (!dsSeen && !reducedMotion.matches) {
  document.body.style.overflow = 'hidden';
  import('./loader.js')
    .then((m) => m.runLoader(() => { document.body.style.overflow = ''; }))
    .catch(() => { document.body.style.overflow = ''; });
}

/* ---------- L2 galaktika gate (lazy) ---------- */

let galaxyModule = null;

async function openGalaxy(trigger) {
  trigger?.classList.add('loading');
  try {
    galaxyModule = galaxyModule || await import('./galaxy.js');
    await galaxyModule.openGalaxy();
  } catch (err) {
    console.error('Galaktika yuklanmadi:', err);
  } finally {
    trigger?.classList.remove('loading');
  }
}

document.getElementById('gate-btn')?.addEventListener('click', (e) => openGalaxy(e.currentTarget));
document.getElementById('galaxy-open')?.addEventListener('click', (e) => openGalaxy(e.currentTarget));

/* ---------- Hero particles ---------- */

initParticles(document.getElementById('hero-particles'));

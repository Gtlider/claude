// DUALIZM — L1 boshqaruvi: tema, hint, kontakt, L0/L2 gate'lar.
// Bu fayl (particles.js bilan birga) saytning yagona initial JS yuki.

import { initParticles } from './particles.js';

const root = document.documentElement;
const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

function notify(message, type = 'info') {
  let region = document.querySelector('[data-toast-region]');
  if (!region) {
    region = document.createElement('div');
    region.className = 'toast-region';
    region.dataset.toastRegion = '';
    region.setAttribute('aria-live', 'polite');
    region.setAttribute('aria-atomic', 'true');
    document.body.appendChild(region);
  }
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.textContent = message;
  region.appendChild(toast);
  requestAnimationFrame(() => toast.classList.add('show'));
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 220);
  }, 3200);
}

window.DNToast = notify;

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
  Promise.resolve(window.DNIntro?.ready).then(() => {
    setTimeout(() => {
      if (hint.isConnected && read('themeHintSeen') !== '1' && currentTheme() !== 'dark') hint.classList.add('show');
    }, 4000);
  });
}

/* ---------- Kontakt: nusxalash ---------- */

document.querySelectorAll('.copy-btn').forEach((btn) => {
  btn.addEventListener('click', async () => {
    try {
      await navigator.clipboard.writeText(btn.dataset.copy || '');
      const old = btn.textContent;
      btn.textContent = 'nusxalandi';
      notify('Kontakt nusxalandi.', 'success');
      setTimeout(() => { btn.textContent = old; }, 1600);
    } catch (e) {
      // Clipboard yopiq kontekstda ishlamasligi mumkin — mailto havola baribir turibdi
      notify('Nusxalab bo\'lmadi. Havolani qo\'lda ochishingiz mumkin.', 'error');
    }
  });
});

/* ---------- L0 loader gate ----------
   Uch qatlam (LogsDash xotira falsafasi):
   - dn_memory.seen_animations'da 'intro' bo'lsa → tasdiqlangan qaytgan brauzer → intro YO'Q.
   - sessionStorage'da ds_seen bo'lsa → shu sessiyada ko'rilgan → takrorlamaymiz.
   - reduced-motion bo'lsa → animatsiya yo'q.
   Aks holda to'liq intro (yangi/noma'lum visitor). Ko'rsatilgach dn_memory'ga belgilanadi
   (analytics.js bo'lsa server'ga ham animation_seen yuboradi). */

function seenIntroInBrowser() {
  try {
    const mem = JSON.parse(localStorage.getItem('dn_memory') || '{}');
    return Array.isArray(mem.seen_animations) && mem.seen_animations.indexOf('intro') !== -1;
  } catch (e) { return false; }
}

function markIntroSeen() {
  if (window.DN && typeof window.DN.markAnimationSeen === 'function') {
    window.DN.markAnimationSeen('intro');
    return;
  }
  try {
    const mem = JSON.parse(localStorage.getItem('dn_memory') || '{}');
    if (!Array.isArray(mem.seen_animations)) mem.seen_animations = [];
    if (mem.seen_animations.indexOf('intro') === -1) mem.seen_animations.push('intro');
    localStorage.setItem('dn_memory', JSON.stringify(mem));
  } catch (e) {}
}

let dsSeen = null;
try { dsSeen = sessionStorage.getItem('ds_seen'); } catch (e) {}

const introGate = window.DNIntro;
if (introGate) introGate.started = true;
const introRequested = new URLSearchParams(location.search).get('intro') === '1';
if (introRequested && !dsSeen && !reducedMotion.matches && !seenIntroInBrowser()) {
  const previousOverflow = document.body.style.overflow;
  document.body.style.overflow = 'hidden';
  let finished = false;
  function finishIntro(seen) {
    if (finished) return;
    finished = true;
    document.body.style.overflow = previousOverflow;
    try {
      if (seen) markIntroSeen();
    } finally {
      introGate?.finish();
    }
  }
  root.setAttribute('data-intro-pending', '');
  const loaderUrl = document.querySelector('script[data-intro-module]')?.dataset.introModule || './loader.js';
  import(loaderUrl)
    .then((m) => m.runLoader(() => finishIntro(true)))
    .catch(() => {
      document.getElementById('ds-loader')?.remove();
      finishIntro(false);
    });
} else {
  introGate?.finish();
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
    notify('Galaktika yuklanmadi. Asosiy sayt ishlashda davom etadi.', 'error');
  } finally {
    trigger?.classList.remove('loading');
  }
}

document.getElementById('gate-btn')?.addEventListener('click', (e) => openGalaxy(e.currentTarget));
document.getElementById('galaxy-open')?.addEventListener('click', (e) => openGalaxy(e.currentTarget));

/* ---------- Hero particles ---------- */

initParticles(document.getElementById('hero-particles'));

// Home slider JS is versioned and loaded directly by the app layout.

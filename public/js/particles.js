// Hero fon zarralari — yengil 2D canvas, Three.js YO'Q.
// Kun: ko'k zarralar daryo oqimidek suzadi. Tun: yashil, grid bo'ylab signal kabi.
// Shartlar: DPR cap 2, visibilitychange'da pauza, mobilda zarra ½, reduced-motion'da chizilmaydi.

const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

const COLORS = {
  light: [29, 78, 216],   // elektrik ko'k
  dark: [57, 255, 20],    // neon yashil
};

export function initParticles(canvas) {
  if (!canvas || reducedMotion.matches) return;

  const ctx = canvas.getContext('2d');
  if (!ctx) return;

  let width = 0;
  let height = 0;
  let particles = [];
  let rafId = 0;
  let theme = document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';

  const GRID = 34;

  function rnd(min, max) { return min + Math.random() * (max - min); }

  function makeParticle() {
    const p = {
      x: rnd(0, width),
      y: rnd(0, height),
      vx: 0,
      vy: 0,
      size: rnd(0.8, 2),
      seed: rnd(0, Math.PI * 2),
      axis: Math.random() > 0.5 ? 'x' : 'y',
      sign: Math.random() > 0.5 ? 1 : -1,
      speed: rnd(0.4, 1.6),
    };
    if (theme === 'dark') snapToGrid(p);
    return p;
  }

  function snapToGrid(p) {
    p.x = Math.round(p.x / GRID) * GRID;
    p.y = Math.round(p.y / GRID) * GRID;
  }

  function resize() {
    const rect = canvas.parentElement.getBoundingClientRect();
    const dpr = Math.min(devicePixelRatio || 1, 2);
    width = rect.width;
    height = rect.height;
    canvas.width = Math.floor(width * dpr);
    canvas.height = Math.floor(height * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

    const base = Math.min(320, Math.max(80, Math.round(width * height / 3000)));
    particles = Array.from({ length: base }, makeParticle);
  }

  function stepLight(p, t) {
    // Daryo oqimi: sekin flow-field drift
    const a = Math.sin(p.x * 0.004 + t * 0.0004) + Math.cos(p.y * 0.005 - t * 0.0003);
    p.vx += Math.cos(a) * 0.012;
    p.vy += Math.sin(a) * 0.012;
    p.vx *= 0.965;
    p.vy *= 0.965;
    p.x += p.vx;
    p.y += p.vy;
  }

  function stepDark(p) {
    // Grid bo'ylab signal: qat'iy o'q bo'ylab harakat
    if (p.axis === 'x') p.x += p.speed * p.sign;
    else p.y += p.speed * p.sign;
  }

  function wrap(p) {
    if (p.x < -10) p.x = width + 10;
    if (p.x > width + 10) p.x = -10;
    if (p.y < -10) p.y = height + 10;
    if (p.y > height + 10) p.y = -10;
  }

  function frame(t) {
    ctx.clearRect(0, 0, width, height);
    const c = COLORS[theme];
    const dark = theme === 'dark';

    for (const p of particles) {
      if (dark) stepDark(p); else stepLight(p, t);
      wrap(p);

      const pulse = dark && Math.sin(t * 0.005 + p.seed) > 0.86;
      const alpha = dark ? (pulse ? 0.58 : 0.17) : 0.12;
      const size = pulse ? p.size * 2 : p.size;

      ctx.beginPath();
      ctx.arc(p.x, p.y, size, 0, Math.PI * 2);
      ctx.fillStyle = `rgba(${c[0]},${c[1]},${c[2]},${alpha})`;
      ctx.fill();
    }

    rafId = requestAnimationFrame(frame);
  }

  function start() {
    if (!rafId) rafId = requestAnimationFrame(frame);
  }
  function stop() {
    cancelAnimationFrame(rafId);
    rafId = 0;
  }

  let resizeTimer = 0;
  addEventListener('resize', () => {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(resize, 150);
  });

  document.addEventListener('visibilitychange', () => {
    if (document.hidden) stop(); else start();
  });

  addEventListener('themechange', (e) => {
    theme = e.detail.theme;
    for (const p of particles) {
      if (theme === 'dark') {
        snapToGrid(p);
        p.speed = rnd(0.4, 1.6);
      } else {
        p.vx = rnd(-0.3, 0.3);
        p.vy = rnd(-0.3, 0.3);
      }
    }
  });

  reducedMotion.addEventListener?.('change', () => {
    if (reducedMotion.matches) {
      stop();
      ctx.clearRect(0, 0, width, height);
    } else {
      start();
    }
  });

  resize();
  start();
}

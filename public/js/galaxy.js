// L2 — "The Node Universe". Faqat eshik bosilganda import qilinadi.
// Desktop: Three.js fly-through (scrollytelling, hijack yo'q).
// Mobil: "constellation strip" — WebGL'siz halol lite versiya.
// Reduced-motion: kamera uchmaydi, stansiyadan stansiyaga jump.

const THREE_URL = 'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js';
const PANEL_RADIUS = 0.04; // |p - pStation| < 0.04 → panel ochiladi

const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

let projectsCache = null;

async function loadProjects() {
  if (!projectsCache) {
    if (Array.isArray(window.DUALIZM_PROJECTS)) {
      projectsCache = window.DUALIZM_PROJECTS;
    } else {
      const res = await fetch('/data/projects.json');
      projectsCache = await res.json();
    }
  }
  return projectsCache;
}

function theme() {
  return document.documentElement.dataset.theme === 'dark' ? 'dark' : 'light';
}

const PALETTE = {
  light: {
    bg: 0xF4F1EA,
    body: 0x2743C7, emissive: 0x0B1E73,   // sayyora yuzasi — krem fonда aniq ko'rinadi
    glow: 0x4F6BFF, ring: 0x1D4ED8,         // atmosfera halqasi + orbita
    rail: 0x1D4ED8, star: 0x57534E, pulse: 0x1D4ED8,
  },
  dark: {
    bg: 0x0A0F1D,
    body: 0x12351C, emissive: 0x2BE61E,    // ichdan yonadigan yashil yadro
    glow: 0x39FF14, ring: 0x39FF14,
    rail: 0x39FF14, star: 0xF5EBE6, pulse: 0x00F0FF,
  },
};

export async function openGalaxy() {
  const projects = await loadProjects();
  const savedScroll = scrollY;
  document.body.style.overflow = 'hidden';

  function restore() {
    document.body.style.overflow = '';
    scrollTo(0, savedScroll);
  }

  const mobile = innerWidth < 768;
  if (mobile) {
    openStrip(projects, restore);
  } else {
    await openFlyThrough(projects, restore);
  }
}

/* ============================================================
   Umumiy DOM bo'laklari
   ============================================================ */

function buildPanelLegacyUnused(overlay) {
  const panel = document.createElement('aside');
  panel.className = 'gx-panel';
  overlay.append(panel);

  return function showPanel(project) {
    if (!project) {
      panel.classList.remove('show');
      return;
    }
    if (panel.dataset.id === project.id && panel.classList.contains('show')) return;
    panel.dataset.id = project.id;
    const links = [
      project.links?.demo ? `<a href="${project.links.demo}" target="_blank" rel="noopener">Demo →</a>` : '',
      project.links?.code ? `<a href="${project.links.code}" target="_blank" rel="noopener">Kod →</a>` : '',
    ].join('');
    panel.textContent = `
      <h3>${project.nom}</h3>
      <p class="gx-tagline">${project.tagline} · ${project.yil}</p>
      <p>${project.tavsif}</p>
      <p class="gx-tagline">${project.stack.join(' · ')}</p>
      <div class="gx-links">${links}</div>
    `;
    panel.classList.add('show');
  };
}

function safeLink(url) {
  if (!url) return '';
  try {
    const u = new URL(url, location.origin);
    return (u.protocol === 'http:' || u.protocol === 'https:') ? u.href : '';
  } catch (e) {
    return '';
  }
}

function buildPanel(overlay) {
  const panel = document.createElement('aside');
  panel.className = 'gx-panel';
  overlay.append(panel);

  return function showPanel(project) {
    if (!project) {
      panel.classList.remove('show');
      return;
    }
    if (panel.dataset.id === project.id && panel.classList.contains('show')) return;
    panel.dataset.id = project.id;
    panel.replaceChildren();

    const title = document.createElement('h3');
    title.textContent = project.nom || '';
    const tagline = document.createElement('p');
    tagline.className = 'gx-tagline';
    tagline.textContent = `${project.tagline || ''} · ${project.yil || ''}`;
    const desc = document.createElement('p');
    desc.textContent = project.tavsif || '';
    const stack = document.createElement('p');
    stack.className = 'gx-tagline';
    stack.textContent = Array.isArray(project.stack) ? project.stack.join(' · ') : '';
    const links = document.createElement('div');
    links.className = 'gx-links';

    for (const [label, url] of [['Demo →', safeLink(project.links?.demo)], ['Kod →', safeLink(project.links?.code)]]) {
      if (!url) continue;
      const a = document.createElement('a');
      a.href = url;
      a.target = '_blank';
      a.rel = 'noopener';
      a.textContent = label;
      links.appendChild(a);
    }

    panel.append(title, tagline, desc, stack, links);
    panel.classList.add('show');
  };
}

function buildHud(overlay, total, onExit) {
  const top = document.createElement('div');
  top.className = 'gx-hud-top';
  top.innerHTML = `
    <span class="gx-name">Davlatbek Norqobulov</span>
    <button class="gx-exit" type="button">Chiqish (Esc)</button>
  `;
  overlay.append(top);
  top.querySelector('.gx-exit').addEventListener('click', onExit);

  const progress = document.createElement('div');
  progress.className = 'gx-progress';
  progress.innerHTML = `<strong>0</strong> / ${total}`;
  overlay.append(progress);

  const hint = document.createElement('div');
  hint.className = 'gx-hint';
  hint.textContent = 'Scroll = uchish';
  overlay.append(hint);
  setTimeout(() => hint.classList.add('hide'), 3000);

  return {
    setProgress(n) {
      progress.querySelector('strong').textContent = String(n);
    },
  };
}

/* ============================================================
   Desktop — fly-through
   ============================================================ */

async function openFlyThrough(projects, restore) {
  let THREE;
  try {
    THREE = await import(THREE_URL);
  } catch (e) {
    // CDN ochilmadi — lite versiyaga tushamiz
    openStrip(projects, restore);
    return;
  }

  const overlay = document.createElement('div');
  overlay.id = 'galaxy-overlay';
  overlay.innerHTML = `
    <canvas id="galaxy-canvas" aria-hidden="true"></canvas>
    <div class="gx-scroll" tabindex="0"><div class="gx-track"></div></div>
  `;
  document.body.append(overlay);
  requestAnimationFrame(() => overlay.classList.add('show'));

  const canvas = overlay.querySelector('#galaxy-canvas');
  const scroller = overlay.querySelector('.gx-scroll');
  const showPanel = buildPanel(overlay);
  const hud = buildHud(overlay, projects.length, close);

  // DOM yorliqlar — WebGL'da matn chizilmaydi
  const labels = projects.map((p) => {
    const el = document.createElement('span');
    el.className = 'gx-label';
    el.textContent = p.nom;
    overlay.append(el);
    return el;
  });

  /* ----- Sahna ----- */

  const renderer = new THREE.WebGLRenderer({ canvas, antialias: true });
  renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 2));

  const scene = new THREE.Scene();
  const camera = new THREE.PerspectiveCamera(58, innerWidth / innerHeight, 0.1, 220);

  // Sayyoralarga hajm beruvchi yorug'lik (MeshStandardMaterial uchun)
  const keyLight = new THREE.DirectionalLight(0xffffff, 1.15);
  keyLight.position.set(-3, 4, 4);
  scene.add(keyLight);
  scene.add(new THREE.AmbientLight(0xffffff, 0.55));

  const stations = projects.map((p) => new THREE.Vector3(...p.galaxy.pos));

  // Kamera har sayyorani markazga, biroz pastdan oladi → sayyora ekran markazida.
  // Chap-o'ng sakrash yo'q: kompozitsiya barqaror, panel pastda markazda turadi.
  const pathPoints = [new THREE.Vector3(0, -0.3, 5)];
  stations.forEach((s) => {
    pathPoints.push(new THREE.Vector3(s.x, s.y - 0.55, s.z + 3.4));
  });
  const last = stations[stations.length - 1];
  pathPoints.push(new THREE.Vector3(last.x, last.y, last.z - 6));
  const path = new THREE.CatmullRomCurve3(pathPoints);

  // Har stansiyaning yo'l bo'ylab parametri (eng yaqin nuqta bo'yicha)
  const SAMPLES = 400;
  const stationParams = stations.map((s) => {
    let best = 0, bestDist = Infinity;
    for (let i = 0; i <= SAMPLES; i += 1) {
      const t = i / SAMPLES;
      const d = path.getPointAt(t).distanceTo(s);
      if (d < bestDist) { bestDist = d; best = t; }
    }
    return best;
  });

  // Raylar: stansiyalarni bog'lovchi chiziq
  const railCurve = new THREE.CatmullRomCurve3(stations);
  const railGeo = new THREE.BufferGeometry().setFromPoints(railCurve.getPoints(220));
  const railMat = new THREE.LineBasicMaterial({ transparent: true, opacity: 0.55 });
  const rail = new THREE.Line(railGeo, railMat);
  scene.add(rail);

  // Sayyoralar: shaderlangan shar + atmosfera halosi + egilgan orbita halqasi
  const bodyGeo = new THREE.SphereGeometry(0.26, 48, 48);
  const glowGeo = new THREE.SphereGeometry(0.42, 32, 32);
  const ringGeo = new THREE.RingGeometry(0.5, 0.62, 64);

  const bodyMats = [];
  const glowMats = [];
  const ringMats = [];

  stations.forEach((s, i) => {
    const scale = 0.82 + (i % 3) * 0.22; // har sayyora biroz boshqa o'lcham

    const body = new THREE.Mesh(bodyGeo, new THREE.MeshStandardMaterial({ roughness: 0.62, metalness: 0.1 }));
    body.position.copy(s);
    body.scale.setScalar(scale);
    scene.add(body);
    bodyMats.push(body.material);

    // Atmosfera: kattaroq BackSide shar → tana atrofida yumshoq halqa
    const glow = new THREE.Mesh(glowGeo, new THREE.MeshBasicMaterial({
      transparent: true, side: THREE.BackSide, depthWrite: false, opacity: 0.4,
    }));
    glow.position.copy(s);
    glow.scale.setScalar(scale);
    scene.add(glow);
    glowMats.push(glow.material);

    // Egilgan orbita halqasi — sayyora hissi
    const ring = new THREE.Mesh(ringGeo, new THREE.MeshBasicMaterial({
      side: THREE.DoubleSide, transparent: true, opacity: 0.6, depthWrite: false,
    }));
    ring.position.copy(s);
    ring.scale.setScalar(scale);
    ring.rotation.x = 1.15 + (i % 2) * 0.25;
    ring.rotation.y = i * 0.4;
    scene.add(ring);
    ringMats.push(ring.material);
  });

  // Yulduzlar / nebula chang
  const starCount = 1200;
  const starPos = new Float32Array(starCount * 3);
  for (let i = 0; i < starCount; i += 1) {
    starPos[i * 3] = (Math.random() - 0.5) * 60;
    starPos[i * 3 + 1] = (Math.random() - 0.5) * 36;
    starPos[i * 3 + 2] = -Math.random() * 70 + 8;
  }
  const starGeo = new THREE.BufferGeometry();
  starGeo.setAttribute('position', new THREE.BufferAttribute(starPos, 3));
  const starMat = new THREE.PointsMaterial({ size: 0.07, transparent: true, opacity: 0.7 });
  scene.add(new THREE.Points(starGeo, starMat));

  // Tunda: raylar bo'ylab oqayotgan signal-pulslar
  const PULSES = 14;
  const pulseGeo = new THREE.SphereGeometry(0.06, 10, 10);
  const pulseMat = new THREE.MeshBasicMaterial();
  const pulses = [];
  for (let i = 0; i < PULSES; i += 1) {
    const m = new THREE.Mesh(pulseGeo, pulseMat);
    m.userData.offset = i / PULSES;
    scene.add(m);
    pulses.push(m);
  }

  function applyTheme() {
    const c = PALETTE[theme()];
    renderer.setClearColor(c.bg, 1);
    scene.fog = new THREE.Fog(c.bg, 10, theme() === 'light' ? 42 : 60);
    railMat.color.setHex(c.rail);
    starMat.color.setHex(c.star);
    pulseMat.color.setHex(c.pulse);
    const dark = theme() === 'dark';
    bodyMats.forEach((m) => {
      m.color.setHex(c.body);
      m.emissive.setHex(c.emissive);
      m.emissiveIntensity = dark ? 0.9 : 0.32;
    });
    glowMats.forEach((m) => m.color.setHex(c.glow));
    ringMats.forEach((m) => m.color.setHex(c.ring));
    pulses.forEach((m) => { m.visible = dark; });
  }
  applyTheme();

  function resize() {
    renderer.setSize(innerWidth, innerHeight, false);
    camera.aspect = innerWidth / Math.max(innerHeight, 1);
    camera.updateProjectionMatrix();
  }
  resize();

  /* ----- Scroll → kamera ----- */

  let pTarget = 0;
  let pCurrent = 0;
  let activeStation = -1;
  let rafId = 0;
  let lastJumpIndex = -1;

  // Oxirgi sayyoradan keyin chiqish (zoom → so'nish → about'ga silliq o'tish)
  let reachedLast = false;
  let exiting = false;
  let exitStart = 0;
  const EXIT_MS = 1600;
  const exitFrom = new THREE.Vector3();
  const exitTo = new THREE.Vector3();

  scroller.addEventListener('scroll', () => {
    const max = scroller.scrollHeight - scroller.clientHeight;
    pTarget = max > 0 ? scroller.scrollTop / max : 0;
  }, { passive: true });

  const v = new THREE.Vector3();

  function nearestStation(p) {
    let best = -1, bestDist = Infinity;
    stationParams.forEach((sp, i) => {
      const d = Math.abs(p - sp);
      if (d < bestDist) { bestDist = d; best = i; }
    });
    return { index: best, dist: bestDist };
  }

  function frame(t) {
    if (exiting) { runExit(t); return; }

    if (reducedMotion.matches) {
      // Jump-rejim: kamera uchmaydi, eng yaqin stansiyaga teleport
      const { index } = nearestStation(pTarget);
      if (index !== lastJumpIndex) {
        lastJumpIndex = index;
        pCurrent = stationParams[index];
      }
    } else {
      pCurrent += (pTarget - pCurrent) * 0.07;
    }

    const p = Math.min(Math.max(pCurrent, 0), 1);
    camera.position.copy(path.getPointAt(p));

    // Stansiyaga yaqinlashganda kamera unga qaratiladi → sayyora aynan markazda.
    // Oraliqda yo'l bo'ylab oldinga qaraydi → uchish hissi saqlanadi.
    const near = nearestStation(p);
    const aim = path.getPointAt(Math.min(p + 0.02, 1));
    aim.lerp(stations[near.index], Math.max(0, 1 - near.dist / 0.09));
    camera.lookAt(aim);

    // Pulslar raylar bo'ylab oqadi (faqat tunda ko'rinadi)
    if (theme() === 'dark') {
      for (const m of pulses) {
        m.position.copy(railCurve.getPointAt((t * 0.00006 + m.userData.offset) % 1));
      }
    }

    renderer.render(scene, camera);

    // DOM yorliqlar: project() → ekran koordinatasi, proximity fade
    stations.forEach((s, i) => {
      v.copy(s).project(camera);
      const behind = v.z > 1;
      const x = (v.x * 0.5 + 0.5) * innerWidth;
      const y = (-v.y * 0.5 + 0.5) * innerHeight;
      const proximity = Math.abs(p - stationParams[i]);
      const el = labels[i];
      el.style.left = `${x}px`;
      el.style.top = `${y}px`;
      el.style.opacity = behind || proximity > 0.12 ? '0' : String(1 - proximity / 0.12);
    });

    // Stansiya paneli
    const inRange = near.dist < PANEL_RADIUS;
    if (inRange && near.index !== activeStation) {
      activeStation = near.index;
      showPanel(projects[near.index]);
      hud.setProgress(near.index + 1);
    } else if (!inRange && activeStation !== -1) {
      activeStation = -1;
      showPanel(null);
    }

    // Oxirgi sayyora kartasi ko'rilgach, yana oldinga scroll → chiqishni boshlaymiz
    const lastIdx = stations.length - 1;
    if (inRange && near.index === lastIdx) reachedLast = true;
    if (reachedLast && pTarget > stationParams[lastIdx] + PANEL_RADIUS + 0.01) {
      beginExit();
    }

    rafId = requestAnimationFrame(frame);
  }

  /* ----- Chiqish va to'liq teardown ----- */

  function onKey(e) {
    if (e.key === 'Escape') close();
  }

  // Sayyoraga sekin zoom + overlay so'nishi; tugagach about'ga o'tamiz
  function beginExit() {
    if (exiting) return;
    exiting = true;
    showPanel(null);
    overlay.classList.add('gx-exiting'); // HUD/yorliqlar so'nadi, fon (bg-main) qoladi
    const lastS = stations[stations.length - 1];
    exitFrom.copy(camera.position);
    exitTo.set(lastS.x, lastS.y, lastS.z + 1.1); // sayyoraga yaqin dolly-in
  }

  function runExit(t) {
    if (!exitStart) exitStart = t;
    const k = Math.min((t - exitStart) / EXIT_MS, 1);
    const ease = 1 - Math.pow(1 - k, 3); // easeOutCubic
    if (!reducedMotion.matches) {
      camera.position.lerpVectors(exitFrom, exitTo, ease);
      camera.lookAt(stations[stations.length - 1]);
    }
    canvas.style.opacity = String(1 - ease); // 3D sahna so'nadi → tekis fon qoladi
    renderer.render(scene, camera);
    if (k >= 1) { finishToAbout(); return; }
    rafId = requestAnimationFrame(frame);
  }

  function teardown() {
    cancelAnimationFrame(rafId);
    removeEventListener('keydown', onKey);
    removeEventListener('resize', resize);
    removeEventListener('themechange', applyTheme);
    scene.traverse((obj) => {
      obj.geometry?.dispose?.();
      if (obj.material) {
        (Array.isArray(obj.material) ? obj.material : [obj.material]).forEach((m) => m.dispose?.());
      }
    });
    renderer.dispose();
    overlay.remove();
  }

  function close() {
    teardown();
    restore();
  }

  function finishToAbout() {
    // Sahna so'ndi, overlay fon rangida qoldi → /about sahifasiga silliq o'tamiz.
    // Teardown shart emas: navigatsiya butun sahifani qaytadan yuklaydi.
    location.href = '/about';
  }

  addEventListener('keydown', onKey);
  addEventListener('resize', resize);
  addEventListener('themechange', applyTheme);

  scroller.focus({ preventScroll: true });
  rafId = requestAnimationFrame(frame);
}

/* ============================================================
   Mobil — "constellation strip" (WebGL'siz)
   ============================================================ */

function openStrip(projects, restore) {
  const overlay = document.createElement('div');
  overlay.id = 'galaxy-overlay';
  document.body.append(overlay);
  requestAnimationFrame(() => overlay.classList.add('show'));

  const stars = document.createElement('div');
  stars.className = 'gx-strip-stars';
  overlay.append(stars);

  const strip = document.createElement('div');
  strip.className = 'gx-strip';
  overlay.append(strip);

  const showPanel = buildPanel(overlay);
  const hud = buildHud(overlay, projects.length, close);

  projects.forEach((p, i) => {
    const node = document.createElement('article');
    node.className = 'gx-strip-node';
    const station = document.createElement('p');
    station.className = 'gx-tagline';
    station.textContent = `stansiya ${i + 1}`;
    const title = document.createElement('h3');
    title.textContent = `✦ ${p.nom || ''}`;
    const tagline = document.createElement('p');
    tagline.className = 'gx-tagline';
    tagline.textContent = p.tagline || '';
    node.append(station, title, tagline);
    node.addEventListener('click', () => {
      showPanel(p);
      hud.setProgress(i + 1);
    });
    strip.append(node);
  });

  // Yengil 2.5D parallax: yulduz qatlami scrollga sekinroq ergashadi
  strip.addEventListener('scroll', () => {
    stars.style.transform = `translateY(${-strip.scrollTop * 0.15}px)`;
  }, { passive: true });

  function onKey(e) {
    if (e.key === 'Escape') close();
  }

  function close() {
    removeEventListener('keydown', onKey);
    overlay.remove();
    restore();
  }

  addEventListener('keydown', onKey);
}

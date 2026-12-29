// L0 — "Digital Symphony" loader.
// Gate main.js'da: bu modul faqat birinchi tashrifda, reduced-motion bo'lmasa import qilinadi.
// Tuzatishlar: 4.8s timeline, pointerdown = skip (tezlashadi, kesilmaydi),
// audio opt-in, to'liq teardown.

const STAGES = [1.2, 2.4, 3.5]; // xaos → qonuniyat → rezonans → yaratilish
const DURATION = 4.8;

const STAGE_COPY = [
  '01 / Ibtido va Xaos',
  '02 / Kod va Qonuniyat',
  '03 / Rezonans va Ritmlar',
  '04 / Yaratilish',
];

const THREE_URL = 'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js';

export async function runLoader(onDone) {
  try { sessionStorage.setItem('ds_seen', '1'); } catch (e) {}

  const loader = buildDom();
  document.documentElement.setAttribute('data-intro-pending', '');
  document.body.append(loader);

  const canvas = loader.querySelector('canvas');
  const clockEl = loader.querySelector('[data-ds-clock]');
  const stageEl = loader.querySelector('[data-ds-stage]');
  const titleEl = loader.querySelector('.ds-title');
  const progressEl = loader.querySelector('.ds-progress');
  const skipBtn = loader.querySelector('.ds-skip');
  const audioBtn = loader.querySelector('.ds-audio');

  let THREE;
  try {
    THREE = await import(THREE_URL);
  } catch (e) {
    // CDN yo'q (offline) — loader'siz davom etamiz
    loader.remove();
    document.documentElement.removeAttribute('data-intro-pending');
    onDone?.();
    return;
  }

  let renderer, scene, camera, material, geometry;
  let rafId = 0;
  let startTime = performance.now();
  let lastStage = -1;
  let exiting = false;
  let audioCtx = null;
  let audioGain = null;

  /* ---------- WebGL sahna ---------- */

  function initScene() {
    renderer = new THREE.WebGLRenderer({ canvas, alpha: true, antialias: true });
    renderer.setClearColor(0x000000, 0);
    renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 2));

    scene = new THREE.Scene();
    camera = new THREE.PerspectiveCamera(52, innerWidth / innerHeight, 0.1, 100);
    camera.position.z = 5.2;

    const small = innerWidth < 760;
    const count = small ? 8000 : 16000;
    const aspect = innerWidth / Math.max(innerHeight, 1);
    const spreadX = Math.max(3.2, aspect * 3.15);
    const spreadY = small ? 2.45 : 2.2;

    const chaos = new Float32Array(count * 3);
    const grid = new Float32Array(count * 3);
    const wave = new Float32Array(count * 3);
    const burst = new Float32Array(count * 3);
    const seed = new Float32Array(count);

    for (let i = 0; i < count; i += 1) {
      const i3 = i * 3;
      const angle = Math.random() * Math.PI * 2;
      const radius = Math.pow(Math.random(), 0.45) * 2.75;
      const spiral = angle + radius * 1.8;

      chaos[i3] = Math.cos(spiral) * radius * aspect * 0.82;
      chaos[i3 + 1] = Math.sin(spiral) * radius * 0.72 + (Math.random() - 0.5) * 0.55;
      chaos[i3 + 2] = (Math.random() - 0.5) * 1.8;

      if (i % 2 === 0) {
        grid[i3] = ((i % 18) / 17 - 0.5) * spreadX;
        grid[i3 + 1] = (Math.random() - 0.5) * spreadY;
      } else {
        grid[i3] = (Math.random() - 0.5) * spreadX;
        grid[i3 + 1] = ((i % 12) / 11 - 0.5) * spreadY;
      }
      grid[i3 + 2] = (Math.random() - 0.5) * 0.35;

      wave[i3] = (Math.random() - 0.5) * spreadX * 1.05;
      wave[i3 + 1] = (Math.random() - 0.5) * 0.78;
      wave[i3 + 2] = (Math.random() - 0.5) * 0.55;

      const bAngle = Math.random() * Math.PI * 2;
      const bRadius = 1.2 + Math.pow(Math.random(), 0.28) * 3.9;
      burst[i3] = Math.cos(bAngle) * bRadius * aspect;
      burst[i3 + 1] = Math.sin(bAngle) * bRadius;
      burst[i3 + 2] = (Math.random() - 0.5) * 3.5;

      seed[i] = Math.random();
    }

    geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.BufferAttribute(chaos, 3));
    geometry.setAttribute('aChaos', new THREE.BufferAttribute(chaos, 3));
    geometry.setAttribute('aGrid', new THREE.BufferAttribute(grid, 3));
    geometry.setAttribute('aWave', new THREE.BufferAttribute(wave, 3));
    geometry.setAttribute('aBurst', new THREE.BufferAttribute(burst, 3));
    geometry.setAttribute('aSeed', new THREE.BufferAttribute(seed, 1));

    material = new THREE.ShaderMaterial({
      transparent: true,
      depthWrite: false,
      blending: THREE.AdditiveBlending,
      uniforms: {
        uTime: { value: 0 },
        uBeat: { value: 0 },
        uPixelRatio: { value: Math.min(devicePixelRatio || 1, 2) },
        // Timeline bir joydan boshqariladi: JS konstantasi → shader uniform
        uStages: { value: new THREE.Vector3(...STAGES) },
        uDuration: { value: DURATION },
      },
      vertexShader: `
        attribute vec3 aChaos;
        attribute vec3 aGrid;
        attribute vec3 aWave;
        attribute vec3 aBurst;
        attribute float aSeed;
        uniform float uTime;
        uniform float uBeat;
        uniform float uPixelRatio;
        uniform vec3 uStages;
        uniform float uDuration;
        varying float vSeed;
        varying float vEnergy;

        float ease(float x) { return x * x * (3.0 - 2.0 * x); }
        float between(float a, float b, float x) {
          return ease(clamp((x - a) / (b - a), 0.0, 1.0));
        }

        void main() {
          float chaosToGrid = between(uStages.x - 0.2, uStages.y - 0.4, uTime);
          float gridToWave  = between(uStages.y - 0.1, uStages.z - 0.2, uTime);
          float implode     = between(uStages.z,        uStages.z + 0.4, uTime);
          float explode     = between(uStages.z + 0.4,  uStages.z + 0.85, uTime);
          float vanish      = between(uDuration - 0.35, uDuration, uTime);

          vec3 livingChaos = aChaos;
          livingChaos.x += sin(uTime * 0.9 + aSeed * 21.0) * 0.18;
          livingChaos.y += cos(uTime * 1.1 + aSeed * 17.0) * 0.14;
          livingChaos.z += sin(uTime * 0.7 + aSeed * 13.0) * 0.22;

          vec3 law = aGrid;
          law.z += sin(uTime * 2.2 + aSeed * 14.0) * 0.06;

          vec3 resonance = aWave;
          float waveA = sin(aWave.x * 4.8 + uTime * 5.4 + aSeed * 8.0);
          float waveB = sin(aWave.x * 8.4 - uTime * 3.2 + aSeed * 4.0);
          resonance.y = waveA * (0.25 + uBeat * 0.34) + waveB * 0.08 + aWave.y * 0.18;
          resonance.z += cos(aWave.x * 3.0 + uTime * 2.2) * 0.22;

          vec3 p = mix(livingChaos, law, chaosToGrid);
          p = mix(p, resonance, gridToWave);
          p = mix(p, vec3(0.0), implode);
          p = mix(p, aBurst, explode);
          p *= 1.0 - vanish * 0.75;

          vec4 mvPosition = modelViewMatrix * vec4(p, 1.0);
          gl_Position = projectionMatrix * mvPosition;

          vSeed = aSeed;
          vEnergy = max(max(chaosToGrid, gridToWave), max(implode, explode));
          float size = mix(2.2, 5.8, uBeat) + aSeed * 1.9 + explode * 5.0;
          gl_PointSize = size * uPixelRatio * (5.2 / -mvPosition.z);
        }
      `,
      fragmentShader: `
        uniform float uTime;
        uniform float uBeat;
        uniform vec3 uStages;
        varying float vSeed;
        varying float vEnergy;

        void main() {
          vec2 uv = gl_PointCoord - 0.5;
          float d = length(uv);
          float alpha = smoothstep(0.5, 0.05, d);
          vec3 blue = vec3(0.13, 0.87, 1.0);
          vec3 gold = vec3(1.0, 0.72, 0.25);
          vec3 rose = vec3(1.0, 0.24, 0.32);
          vec3 white = vec3(1.0);
          vec3 color = mix(blue, gold, smoothstep(uStages.y - 0.2, uStages.z, uTime));
          color = mix(color, rose, smoothstep(uStages.z, uStages.z + 0.55, uTime) * (0.35 + vSeed * 0.65));
          color = mix(color, white, smoothstep(uStages.z + 0.4, uStages.z + 0.8, uTime) * 0.55);
          color += uBeat * vec3(0.18, 0.16, 0.08);
          gl_FragColor = vec4(color, alpha * (0.45 + vEnergy * 0.42 + uBeat * 0.28));
        }
      `,
    });

    scene.add(new THREE.Points(geometry, material));
    resize();
  }

  function resize() {
    if (!renderer) return;
    renderer.setSize(innerWidth, innerHeight, false);
    camera.aspect = innerWidth / Math.max(innerHeight, 1);
    camera.updateProjectionMatrix();
  }

  /* ---------- Sintetik beat (vizual puls) ---------- */

  function smoothstep(a, b, x) {
    const t = Math.min(Math.max((x - a) / (b - a), 0), 1);
    return t * t * (3 - 2 * t);
  }

  function syntheticBeat(t) {
    const res = smoothstep(STAGES[1], STAGES[1] + 0.5, t) * (1 - smoothstep(DURATION - 0.8, DURATION - 0.2, t));
    const kick = Math.max(0, Math.sin((t - STAGES[1]) * Math.PI * 3.3));
    const climax = smoothstep(STAGES[2], STAGES[2] + 0.45, t) * (1 - smoothstep(DURATION - 0.5, DURATION, t));
    return Math.min(1, res * kick * 0.7 + climax * 0.85);
  }

  /* ---------- Audio — faqat opt-in ---------- */

  function startAudio() {
    if (audioCtx) return;
    try {
      audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    } catch (e) { return; }

    const now = audioCtx.currentTime;
    const elapsed = (performance.now() - startTime) / 1000;
    const remaining = Math.max(0.5, DURATION - elapsed + 0.6);

    audioGain = audioCtx.createGain();
    audioGain.gain.setValueAtTime(0.0001, now);
    audioGain.gain.exponentialRampToValueAtTime(0.18, now + Math.min(0.5, remaining * 0.3));
    // Envelope qolgan vaqtga clamp qilinadi
    audioGain.gain.exponentialRampToValueAtTime(0.0001, now + remaining);
    audioGain.connect(audioCtx.destination);

    const filter = audioCtx.createBiquadFilter();
    filter.type = 'lowpass';
    filter.frequency.setValueAtTime(420, now);
    filter.frequency.exponentialRampToValueAtTime(2600, now + remaining);
    filter.connect(audioGain);

    for (const [type, freq, detune] of [['sawtooth', 55, 0], ['sawtooth', 55, 9], ['sine', 110, 0]]) {
      const osc = audioCtx.createOscillator();
      osc.type = type;
      osc.frequency.value = freq;
      osc.detune.value = detune;
      osc.connect(filter);
      osc.start(now);
      osc.stop(now + remaining + 0.1);
    }

    audioBtn?.setAttribute('aria-pressed', 'true');
  }

  /* ---------- Skip: kesilmaydi, tezlashadi ---------- */

  function skip() {
    const elapsed = (performance.now() - startTime) / 1000;
    if (elapsed >= STAGES[2] || exiting) return;
    // startTime shunday suriladiki elapsed = STAGES[2] bo'lsin —
    // portlash sahnasi tez o'ynab tugaydi
    startTime = performance.now() - STAGES[2] * 1000;
  }

  function onPointerDown(e) {
    if (e.target === audioBtn) return;
    skip();
  }

  function onKeyDown(e) {
    if (e.key === 'Escape' || e.key === 'Enter') skip();
  }

  /* ---------- Render halqasi ---------- */

  function activateStage(t) {
    let stage = 3;
    if (t < STAGES[0]) stage = 0;
    else if (t < STAGES[1]) stage = 1;
    else if (t < STAGES[2]) stage = 2;
    if (stage === lastStage) return;
    lastStage = stage;
    if (stageEl) stageEl.textContent = STAGE_COPY[stage];
    if (stage === 3) titleEl?.classList.add('show');
  }

  function animate(now) {
    const elapsed = (now - startTime) / 1000;
    const beat = syntheticBeat(elapsed);

    if (clockEl) clockEl.textContent = Math.min(elapsed, DURATION).toFixed(2).padStart(5, '0');
    if (progressEl) progressEl.style.transform = `scaleX(${Math.min(elapsed / DURATION, 1)})`;
    activateStage(elapsed);

    if (material) {
      material.uniforms.uTime.value = elapsed;
      material.uniforms.uBeat.value = beat;
      renderer.render(scene, camera);
    }

    if (elapsed >= DURATION && !exiting) beginExit();
    if (!exiting || elapsed < DURATION + 1.2) {
      rafId = requestAnimationFrame(animate);
    }
  }

  /* ---------- To'liq teardown ---------- */

  function beginExit() {
    exiting = true;
    loader.classList.add('exiting');
    setTimeout(teardown, 750);
  }

  function teardown() {
    cancelAnimationFrame(rafId);
    removeEventListener('resize', resize);
    removeEventListener('keydown', onKeyDown);
    scene?.traverse((obj) => {
      obj.geometry?.dispose?.();
      if (obj.material) {
        (Array.isArray(obj.material) ? obj.material : [obj.material]).forEach((m) => m.dispose?.());
      }
    });
    renderer?.dispose();
    audioCtx?.close().catch(() => {});
    loader.remove();
    document.documentElement.removeAttribute('data-intro-pending');
    onDone?.();
  }

  /* ---------- Ishga tushirish ---------- */

  try {
    initScene();
  } catch (e) {
    // WebGL yo'q — loader'siz davom
    loader.remove();
    document.documentElement.removeAttribute('data-intro-pending');
    onDone?.();
    return;
  }

  addEventListener('resize', resize);
  addEventListener('keydown', onKeyDown);
  loader.addEventListener('pointerdown', onPointerDown);
  skipBtn?.addEventListener('click', skip);
  audioBtn?.addEventListener('click', startAudio);

  startTime = performance.now();
  rafId = requestAnimationFrame(animate);
}

/* ---------- DOM ---------- */

function buildDom() {
  const el = document.createElement('div');
  el.id = 'ds-loader';
  el.setAttribute('role', 'status');
  el.setAttribute('aria-label', 'Digital Symphony — yuklanish animatsiyasi');
  el.innerHTML = `
    <canvas aria-hidden="true"></canvas>
    <div class="ds-ui">
      <div class="ds-top">
        <span>The Digital Symphony</span>
        <span data-ds-clock>00.00</span>
      </div>
      <div class="ds-title" aria-hidden="true">
        <div>
          <p class="ds-name">Davlatbek Norqobulov</p>
          <p class="ds-motto">Coding. Art. Philosophy.</p>
        </div>
      </div>
      <div class="ds-bottom">
        <span class="ds-stage" data-ds-stage>01 / Ibtido va Xaos</span>
        <span style="display:flex; gap:10px;">
          <button class="ds-audio" type="button" aria-pressed="false" aria-label="Ovozni yoqish">🔊</button>
          <button class="ds-skip" type="button">O'tkazib yuborish →</button>
        </span>
      </div>
    </div>
    <div class="ds-progress" aria-hidden="true"></div>
  `;
  return el;
}

function digitalSymphony() {
const loader = document.querySelector("#page-loader");
const threeCanvas = document.querySelector("[data-symphony-webgl]");
const waveCanvas = document.querySelector("[data-symphony-wave]");
const progress = document.querySelector("[data-loader-progress]");
const scanLine = document.querySelector("[data-scan-line]");
const clock = document.querySelector("[data-loader-clock]");
const stageLabel = document.querySelector("[data-stage-label]");
const finalTitle = document.querySelector("[data-final-title]");
const codeField = document.querySelector("[data-code-field]");
const codeLines = [...document.querySelectorAll("[data-code-line]")];
const sceneTabs = [...document.querySelectorAll("[data-scene]")];

const duration = 6400;
const stageCopy = [
  "01 / Ibtido va Xaos",
  "02 / Kod va Qonuniyat",
  "03 / Rezonans va Ritmlar",
  "04 / Yaratilish",
];

let renderer;
let scene;
let camera;
let material;
let animationFrame = 0;
let startTime = performance.now();
let lastStage = -1;

function smoothstep(edge0, edge1, value) {
  const x = Math.min(Math.max((value - edge0) / (edge1 - edge0), 0), 1);
  return x * x * (3 - 2 * x);
}

function currentStage(time) {
  if (time < 1.5) return 0;
  if (time < 3) return 1;
  if (time < 4.55) return 2;
  return 3;
}

function syntheticBeat(time) {
  const resonance = smoothstep(2.8, 3.4, time) * (1 - smoothstep(5.4, 6.2, time));
  const kick = Math.max(0, Math.sin((time - 2.95) * Math.PI * 3.3));
  const heartbeat = Math.max(0, Math.sin((time - 3.15) * Math.PI * 1.55));
  const climax = smoothstep(4.45, 4.95, time) * (1 - smoothstep(5.5, 6.2, time));
  return Math.min(1, resonance * (kick * 0.7 + heartbeat * 0.45) + climax * 0.85);
}

function activateStage(stage) {
  if (stage === lastStage) return;
  lastStage = stage;

  if (stageLabel) {
    stageLabel.textContent = stageCopy[stage];
  }

  sceneTabs.forEach((tab, index) => {
    tab.classList.toggle("text-cyan-200", index === stage);
    tab.classList.toggle("text-white/35", index !== stage);
    tab.classList.toggle("bg-white/10", index === stage);
  });

  if (stage >= 1) {
    codeField?.classList.remove("opacity-0");
    codeField?.classList.add("opacity-100");
  }

  if (stage >= 3) {
    finalTitle?.classList.remove("opacity-0", "blur-md", "scale-95");
    finalTitle?.classList.add("opacity-100", "blur-0", "scale-100");
  }
}

function initWebGL() {
  if (!loader || !threeCanvas || !window.THREE) return false;

  const THREE = window.THREE;
  renderer = new THREE.WebGLRenderer({
    canvas: threeCanvas,
    alpha: true,
    antialias: true,
    powerPreference: "high-performance",
  });
  renderer.setClearColor(0x000000, 0);
  renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));

  scene = new THREE.Scene();
  camera = new THREE.PerspectiveCamera(52, window.innerWidth / window.innerHeight, 0.1, 100);
  camera.position.z = 5.2;

  const isSmall = window.innerWidth < 760;
  const count = isSmall ? 9000 : 18000;
  const chaos = new Float32Array(count * 3);
  const grid = new Float32Array(count * 3);
  const wave = new Float32Array(count * 3);
  const burst = new Float32Array(count * 3);
  const seed = new Float32Array(count);

  const aspect = window.innerWidth / Math.max(window.innerHeight, 1);
  const spreadX = Math.max(3.2, aspect * 3.15);
  const spreadY = isSmall ? 2.45 : 2.2;
  const verticalLines = 18;
  const horizontalLines = 12;

  for (let index = 0; index < count; index += 1) {
    const i3 = index * 3;
    const angle = Math.random() * Math.PI * 2;
    const radius = Math.pow(Math.random(), 0.45) * 2.75;
    const spiral = angle + radius * 1.8;

    chaos[i3] = Math.cos(spiral) * radius * aspect * 0.82;
    chaos[i3 + 1] = Math.sin(spiral) * radius * 0.72 + (Math.random() - 0.5) * 0.55;
    chaos[i3 + 2] = (Math.random() - 0.5) * 1.8;

    const isVertical = index % 2 === 0;
    if (isVertical) {
      const line = (index % verticalLines) / Math.max(verticalLines - 1, 1);
      grid[i3] = (line - 0.5) * spreadX;
      grid[i3 + 1] = (Math.random() - 0.5) * spreadY;
    } else {
      const line = (index % horizontalLines) / Math.max(horizontalLines - 1, 1);
      grid[i3] = (Math.random() - 0.5) * spreadX;
      grid[i3 + 1] = (line - 0.5) * spreadY;
    }
    grid[i3 + 2] = (Math.random() - 0.5) * 0.35;

    wave[i3] = (Math.random() - 0.5) * spreadX * 1.05;
    wave[i3 + 1] = (Math.random() - 0.5) * 0.78;
    wave[i3 + 2] = (Math.random() - 0.5) * 0.55;

    const burstAngle = Math.random() * Math.PI * 2;
    const burstRadius = 1.2 + Math.pow(Math.random(), 0.28) * 3.9;
    burst[i3] = Math.cos(burstAngle) * burstRadius * aspect;
    burst[i3 + 1] = Math.sin(burstAngle) * burstRadius;
    burst[i3 + 2] = (Math.random() - 0.5) * 3.5;

    seed[index] = Math.random();
  }

  const geometry = new THREE.BufferGeometry();
  geometry.setAttribute("position", new THREE.BufferAttribute(chaos, 3));
  geometry.setAttribute("aChaos", new THREE.BufferAttribute(chaos, 3));
  geometry.setAttribute("aGrid", new THREE.BufferAttribute(grid, 3));
  geometry.setAttribute("aWave", new THREE.BufferAttribute(wave, 3));
  geometry.setAttribute("aBurst", new THREE.BufferAttribute(burst, 3));
  geometry.setAttribute("aSeed", new THREE.BufferAttribute(seed, 1));

  material = new THREE.ShaderMaterial({
    transparent: true,
    depthWrite: false,
    blending: THREE.AdditiveBlending,
    uniforms: {
      uTime: { value: 0 },
      uBeat: { value: 0 },
      uPixelRatio: { value: Math.min(window.devicePixelRatio || 1, 2) },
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
      varying float vSeed;
      varying float vEnergy;

      float ease(float x) {
        return x * x * (3.0 - 2.0 * x);
      }

      float between(float a, float b, float x) {
        return ease(clamp((x - a) / (b - a), 0.0, 1.0));
      }

      void main() {
        float chaosToGrid = between(1.35, 2.8, uTime);
        float gridToWave = between(2.95, 4.15, uTime);
        float implode = between(4.45, 4.92, uTime);
        float explode = between(4.92, 5.42, uTime);
        float vanish = between(5.75, 6.35, uTime);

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
        vec3 color = mix(blue, gold, smoothstep(2.7, 4.4, uTime));
        color = mix(color, rose, smoothstep(4.4, 5.15, uTime) * (0.35 + vSeed * 0.65));
        color = mix(color, white, smoothstep(4.9, 5.45, uTime) * 0.55);
        color += uBeat * vec3(0.18, 0.16, 0.08);
        gl_FragColor = vec4(color, alpha * (0.45 + vEnergy * 0.42 + uBeat * 0.28));
      }
    `,
  });

  const points = new THREE.Points(geometry, material);
  scene.add(points);

  window.addEventListener("resize", resizeWebGL);
  resizeWebGL();
  return true;
}

function resizeWebGL() {
  if (!renderer || !camera) return;
  const width = window.innerWidth;
  const height = window.innerHeight;
  renderer.setSize(width, height, false);
  camera.aspect = width / Math.max(height, 1);
  camera.updateProjectionMatrix();
}

function drawWave(time, beat) {
  if (!waveCanvas) return;
  const ctx = waveCanvas.getContext("2d");
  const ratio = Math.min(window.devicePixelRatio || 1, 2);
  const rect = waveCanvas.getBoundingClientRect();
  const width = Math.floor(rect.width * ratio);
  const height = Math.floor(rect.height * ratio);

  if (waveCanvas.width !== width || waveCanvas.height !== height) {
    waveCanvas.width = width;
    waveCanvas.height = height;
  }

  ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
  ctx.clearRect(0, 0, rect.width, rect.height);

  const alpha = smoothstep(2.7, 3.3, time) * (1 - smoothstep(5.55, 6.25, time));
  if (alpha <= 0.01) return;

  const gradient = ctx.createLinearGradient(0, 0, rect.width, 0);
  gradient.addColorStop(0, `rgba(34, 211, 238, ${alpha * 0.05})`);
  gradient.addColorStop(0.5, `rgba(250, 204, 21, ${alpha * 0.38})`);
  gradient.addColorStop(1, `rgba(244, 63, 94, ${alpha * 0.08})`);

  ctx.lineWidth = 2;
  ctx.strokeStyle = gradient;
  ctx.beginPath();

  const centerY = rect.height * 0.52;
  for (let x = 0; x <= rect.width; x += 3) {
    const nx = x / rect.width;
    const amp = 24 + beat * 58;
    const y =
      centerY +
      Math.sin(nx * Math.PI * 8 + time * 5.2) * amp * 0.42 +
      Math.sin(nx * Math.PI * 22 - time * 8.4) * amp * 0.12;

    if (x === 0) ctx.moveTo(x, y);
    else ctx.lineTo(x, y);
  }
  ctx.stroke();

  ctx.fillStyle = `rgba(34, 211, 238, ${alpha * 0.08})`;
  for (let i = 0; i < 56; i += 1) {
    const x = (i / 55) * rect.width;
    const bar = (Math.sin(time * 3 + i * 0.58) * 0.5 + 0.5) * (20 + beat * 52);
    ctx.fillRect(x, centerY - bar * 0.5, 2, bar);
  }
}

function moveCode(time) {
  if (!codeLines.length) return;
  codeLines.forEach((line, index) => {
    const drift = Math.sin(time * 1.2 + index * 0.8) * 10;
    line.style.transform = `translate3d(0, ${drift}px, 0)`;
    line.style.opacity = `${0.35 + Math.sin(time * 2 + index) * 0.22}`;
  });
}

function exitLoader() {
  loader?.classList.add("opacity-0", "scale-105", "blur-md", "pointer-events-none");
  document.body.classList.remove("overflow-hidden");

  window.setTimeout(() => {
    cancelAnimationFrame(animationFrame);
    renderer?.dispose();
    loader?.remove();
  }, 1050);
}

function animate(now) {
  const elapsed = (now - startTime) / 1000;
  const beat = syntheticBeat(elapsed);

  if (clock) clock.textContent = elapsed.toFixed(2).padStart(5, "0");
  activateStage(currentStage(elapsed));
  moveCode(elapsed);
  drawWave(elapsed, beat);

  if (material) {
    material.uniforms.uTime.value = elapsed;
    material.uniforms.uBeat.value = beat;
    renderer.render(scene, camera);
  }

  if (elapsed < duration / 1000 + 1.1) {
    animationFrame = requestAnimationFrame(animate);
  }
}

if (loader) {
  progress?.classList.remove("scale-x-0");
  progress?.classList.add("scale-x-100");
  scanLine?.classList.remove("-translate-x-full");
  scanLine?.classList.add("translate-x-[320%]");
  initWebGL();
  animationFrame = requestAnimationFrame(animate);
  window.setTimeout(exitLoader, duration);
} else {
  document.body.classList.remove("overflow-hidden");
}
}

window.Animatsion = {
  ...(window.Animatsion || {}),
  digitalSymphony,
};

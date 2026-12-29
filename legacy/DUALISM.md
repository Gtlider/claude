# Technical Scenario: Dual Theme Portfolio

## 1. Maqsad

Saytda 2 ta vizual holat bo‘ladi:

* `light` — clean/editorial portfolio
* `dark` — technical/coding interface

Theme switch faqat rang almashtirmaydi. U layout, animation, particle behavior, typography va micro-interaction’larni ham o‘zgartiradi.

---

# 2. Texnik Stack

## MVP stack

* HTML
* Tailwind CSS
* Alpine.js
* Vanilla Canvas API
* CSS Variables
* LocalStorage

## Keyingi upgrade

* GSAP — murakkab transition uchun
* Three.js — WebGL particle/shader uchun
* Lenis — smooth scroll uchun
* Vite — build qilish uchun

---

# 3. Theme State

Theme `html` tagidagi atribut orqali boshqariladi:

```html
<html data-theme="light">
```

Dark mode:

```html
<html data-theme="dark">
```

Alpine state:

```js
{
  theme: localStorage.getItem('theme') || 'light',

  init() {
    document.documentElement.dataset.theme = this.theme
  },

  toggleTheme(event) {
    this.theme = this.theme === 'light' ? 'dark' : 'light'
    localStorage.setItem('theme', this.theme)
    document.documentElement.dataset.theme = this.theme
  }
}
```

---

# 4. CSS Variables

## Light mode

```css
:root {
  --bg-main: #F4F1EA;
  --bg-card: #FFFFFF;
  --text-main: #111827;
  --text-muted: #5F6368;
  --accent: #1D4ED8;

  --border: rgba(17, 24, 39, 0.08);
  --shadow: 0 24px 60px rgba(17, 24, 39, 0.08);

  --radius-card: 28px;
  --radius-button: 999px;

  --grid-gap: 32px;
  --font-main: Inter, sans-serif;
  --font-code: "JetBrains Mono", monospace;

  --particle-speed: 0.35;
  --particle-color: 0, 229, 255;
}
```

## Dark mode

```css
[data-theme="dark"] {
  --bg-main: #070A0F;
  --bg-card: #0E141B;
  --text-main: #F5EBE6;
  --text-muted: #A59D96;
  --accent: #39FF14;

  --border: rgba(245, 235, 230, 0.1);
  --shadow: 0 0 32px rgba(57, 255, 20, 0.12);

  --radius-card: 8px;
  --radius-button: 6px;

  --grid-gap: 18px;

  --particle-speed: 1.2;
  --particle-color: 57, 255, 20;
}
```

---

# 5. Layout Structure

```html
<body>
  <canvas id="particles"></canvas>

  <main class="page">
    <header class="site-header">
      <div class="brand">Davlatbek Norqobulov</div>

      <nav>
        <a href="#work">Work</a>
        <a href="#about">About</a>
        <a href="#contact">Contact</a>
      </nav>

      <button class="theme-switcher">
        <span class="light-icon">☀</span>
        <span class="dark-icon">☾</span>
      </button>
    </header>

    <section class="hero">
      <div class="state-label"></div>

      <h1>
        Men tizimlar quraman.<br>
        Odamlar ulardan foydalanadi.<br>
        Vaqt esa qolganini isbotlaydi.
      </h1>

      <p>
        Software Engineer / Web Systems / Product Interfaces
      </p>

      <div class="terminal-status">
        &gt; building...
      </div>
    </section>

    <section id="work" class="work-grid">
      <article class="project-card"></article>
      <article class="project-card"></article>
      <article class="project-card"></article>
    </section>
  </main>

  <div class="theme-ripple"></div>
</body>
```

---

# 6. Light Mode Behavior

## Visual

* Background: cream
* Cards: white
* Text: dark gray
* Accent: contrast-safe electric blue
* Border radius: large
* Shadows: soft
* Typography: clean sans-serif

## Canvas particles

Light mode’da particle’lar:

* sekin harakat qiladi
* random emas, flow field bo‘yicha yuradi
* sichqonchadan biroz qochadi
* chiziqlar juda nozik bo‘ladi
* opacity past bo‘ladi

Pseudo logic:

```js
if (theme === 'light') {
  particle.x += Math.cos(noiseAngle) * speed
  particle.y += Math.sin(noiseAngle) * speed
}
```

---

# 7. Dark Mode Behavior

## Visual

* Background: graphite/black
* Cards: dark graphite
* Text: creamy white
* Accent: neon green
* Border radius: kichik
* Shadow: glow
* Typography: main UI’da sans-serif, status/text detail’da monospace

## Canvas particles

Dark mode’da particle’lar:

* grid yo‘llar bo‘ylab yuradi
* faqat horizontal/vertical yo‘nalishda harakat qiladi
* tezligi oshadi
* hover’da yashil glow beradi
* ba’zi nuqtalar node sifatida pulsatsiya qiladi

Pseudo logic:

```js
if (theme === 'dark') {
  if (particle.direction === 'x') {
    particle.x += particle.speed
  } else {
    particle.y += particle.speed
  }

  particle.x = Math.round(particle.x / gridSize) * gridSize
}
```

---

# 8. Theme Switch Animation

## Sequence

Button bosilganda:

1. Mouse koordinatasi olinadi.
2. `.theme-ripple` elementi shu koordinataga joylanadi.
3. Ripple scale `0 → 1` animatsiya qiladi.
4. 150–200ms delay’dan keyin theme o‘zgaradi.
5. Canvas particle mode yangilanadi.
6. Ripple opacity `1 → 0` bo‘ladi.
7. Body interaction qayta yoqiladi.

Pseudo code:

```js
toggleTheme(e) {
  const x = e.clientX
  const y = e.clientY

  startRipple(x, y)

  document.body.classList.add('is-switching')

  setTimeout(() => {
    this.theme = this.theme === 'light' ? 'dark' : 'light'
    document.documentElement.dataset.theme = this.theme
    localStorage.setItem('theme', this.theme)

    window.dispatchEvent(new CustomEvent('theme-change', {
      detail: { theme: this.theme }
    }))
  }, 180)

  setTimeout(() => {
    document.body.classList.remove('is-switching')
    stopRipple()
  }, 650)
}
```

Ripple CSS:

```css
.theme-ripple {
  position: fixed;
  width: 200vmax;
  height: 200vmax;
  border-radius: 50%;
  pointer-events: none;
  transform: translate(-50%, -50%) scale(0);
  opacity: 0;
  background: var(--accent);
  mix-blend-mode: difference;
  z-index: 999;
}

.theme-ripple.active {
  animation: ripple 650ms cubic-bezier(.16, 1, .3, 1);
}

@keyframes ripple {
  0% {
    transform: translate(-50%, -50%) scale(0);
    opacity: 0.9;
  }

  60% {
    opacity: 0.55;
  }

  100% {
    transform: translate(-50%, -50%) scale(1);
    opacity: 0;
  }
}
```

---

# 9. Header

## Light

* transparent / blurred cream
* nav link hover: blue underline
* button pill shape

## Dark

* darker blurred background
* nav link hover: green glow
* button square-ish
* optional small status dot

CSS:

```css
.site-header {
  background: color-mix(in srgb, var(--bg-main) 75%, transparent);
  border: 1px solid var(--border);
  border-radius: var(--radius-card);
  backdrop-filter: blur(18px);
}

.nav a:hover {
  color: var(--accent);
}
```

---

# 10. Hero

## Light

State label:

```text
09:41 AM / SAMARQAND / LIGHT STATE
```

Hero title:

* font weight: 500–600
* line height: 0.95–1.05
* letter spacing: -0.06em
* max width: 900px

## Dark

State label:

```text
23:41 / UTC+5 / SYSTEM ONLINE
```

Terminal status faqat dark’da ko‘rinadi:

```css
.terminal-status {
  display: none;
}

[data-theme="dark"] .terminal-status {
  display: block;
  font-family: var(--font-code);
  color: var(--accent);
}
```

Cursor:

```css
.terminal-status::after {
  content: "_";
  animation: blink 1s steps(2) infinite;
}
```

---

# 11. Project Cards

Card data:

```js
const projects = [
  {
    title: "Report Dashboard",
    type: "Web System",
    stack: ["Express", "MongoDB", "Tailwind"],
    description: "Daily store report system with admin lock and Telegram export."
  },
  {
    title: "Quiz Platform",
    type: "Telegram/Web",
    stack: ["PHP", "SQLite", "Telegram Bot"],
    description: "Backend-validated quiz system with subscription check."
  },
  {
    title: "DOCX Builder",
    type: "Automation",
    stack: ["Python", "DOCX", "JSON"],
    description: "Structured academic document generator."
  }
]
```

## Light card

* white background
* large radius
* soft shadow
* hover: card ko‘tariladi
* accent: blue border line

## Dark card

* graphite background
* small radius
* no soft shadow
* hover: green border glow
* metadata monospace bo‘ladi

---

# 12. Animation Rules

## Global

```css
* {
  transition:
    background-color 420ms ease,
    color 420ms ease,
    border-color 420ms ease,
    box-shadow 420ms ease,
    border-radius 420ms ease;
}
```

## Reduced motion

```css
@media (prefers-reduced-motion: reduce) {
  * {
    animation: none !important;
    transition: none !important;
  }

  canvas {
    display: none;
  }
}
```

---

# 13. Canvas Architecture

## Setup

```js
const canvas = document.querySelector('#particles')
const ctx = canvas.getContext('2d')

let particles = []
let theme = document.documentElement.dataset.theme || 'light'
let mouse = { x: null, y: null }

function resize() {
  canvas.width = innerWidth * devicePixelRatio
  canvas.height = innerHeight * devicePixelRatio
  canvas.style.width = innerWidth + 'px'
  canvas.style.height = innerHeight + 'px'
  ctx.setTransform(devicePixelRatio, 0, 0, devicePixelRatio, 0, 0)
}
```

## Particle object

```js
{
  x,
  y,
  vx,
  vy,
  speed,
  direction,
  size,
  life
}
```

## Main loop

```js
function animate() {
  ctx.clearRect(0, 0, innerWidth, innerHeight)

  for (const p of particles) {
    updateParticle(p)
    drawParticle(p)
  }

  requestAnimationFrame(animate)
}
```

## Theme change listener

```js
window.addEventListener('theme-change', (e) => {
  theme = e.detail.theme
  morphParticles(theme)
})
```

---

# 14. Particle Morphing

Theme o‘zgarganda particle’lar qayta yaratilmaydi.

Ularning behavior’i o‘zgaradi.

```js
function morphParticles(nextTheme) {
  for (const p of particles) {
    if (nextTheme === 'dark') {
      p.direction = Math.random() > 0.5 ? 'x' : 'y'
      p.speed = random(0.8, 2.2)
      p.targetSize = random(1.2, 2.5)
    } else {
      p.speed = random(0.15, 0.55)
      p.targetSize = random(1, 2)
    }
  }
}
```

---

# 15. LocalStorage

```js
const saved = localStorage.getItem('theme')

if (saved === 'light' || saved === 'dark') {
  document.documentElement.dataset.theme = saved
} else {
  document.documentElement.dataset.theme = 'light'
}
```

---

# 16. Accessibility

Majburiy:

* button’da `aria-label`
* keyboard focus style
* contrast yetarli bo‘lishi
* animation disable support
* audio default off
* canvas dekorativ bo‘lsa `aria-hidden="true"`

```html
<button
  class="theme-switcher"
  aria-label="Switch color theme"
>
</button>
```

Focus:

```css
:focus-visible {
  outline: 2px solid var(--accent);
  outline-offset: 4px;
}
```

---

# 17. Performance

## Qoidalar

* Particle count desktop: 120–180
* Mobile: 45–70
* Canvas bitta layer
* DOM animation minimal
* `requestAnimationFrame`
* resize debounce
* no heavy blur on mobile
* no autoplay audio

```js
const particleCount = innerWidth < 768 ? 60 : 150
```

---

# 18. Responsive

## Desktop

* hero max width: 1100px
* project grid: 3 columns
* header fixed/floating
* particle full

## Tablet

* grid: 2 columns
* hero title smaller
* header compact

## Mobile

* grid: 1 column
* nav hidden yoki minimal
* particles reduced
* ripple kept
* no heavy shadow

---

# 19. File Structure

```text
project/
├── index.html
├── src/
│   ├── styles.css
│   ├── app.js
│   ├── particles.js
│   └── data.js
└── assets/
    └── fonts/
```

MVP uchun barchasini bitta `index.html` ichida yozish ham mumkin.

---

# 20. Development Order

1. HTML skeleton
2. CSS variables
3. Light/Dark switch
4. LocalStorage
5. Header + Hero
6. Cards
7. Ripple animation
8. Canvas particles light mode
9. Canvas particles dark mode
10. Particle morphing
11. Responsive
12. Reduced motion
13. Performance cleanup

---

# 21. Done Criteria

Loyiha tayyor hisoblanadi, agar:

* theme switch ishlasa
* theme refresh’dan keyin saqlansa
* light/dark vizual farqi aniq bo‘lsa
* ripple animation qotmasa
* particles light’da flow, dark’da grid/signal bo‘lsa
* mobile’da FPS tushmasa
* accessibility minimum bajarilgan bo‘lsa
* design AI SaaS template’ga o‘xshamasa

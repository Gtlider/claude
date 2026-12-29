# DUALIZM — Portfolio sayti senariysi (v1.0)

> Uch suhbatning xulosasi: Kun/Tun dualizmi + Digital Symphony loader + Node-koinot.
> Hammasi saqlanadi — lekin har biri o'z qatlamida, o'z shartlari bilan yashaydi.

---

## 0. Bosh printsip: Progressive Spectacle

Chiroyilik hech qachon majburlanmaydi — taklif qilinadi. Sayt uch qatlam:

| Qatlam | Vazifa | Kim uchun | Narxi |
|---|---|---|---|
| **L0 — Loader** | Birinchi taassurot | Yangi mehmon, faqat 1 marta | 4.8 s, skip bilan |
| **L1 — Asosiy sayt** | Konversiya: kim, nima qila oladi, qanday bog'lanish | Hamma, ayniqsa recruiter | 0 — bu default |
| **L2 — Galaktika** | Sarguzasht, "voy" effekti | Qiziquvchi, ixtiyoriy | Bitta klik, lazy-load |

Natija: recruiter 40 soniyada javobini oladi, qiziquvchi 5 daqiqa sayr qiladi, ikkalasi ham xursand ketadi.

**Single source of truth.** Barcha loyihalar `projects.json`da yashaydi. L1 plate'lari ham, L2 tugunlari ham shu fayldan render qilinadi. Yangi loyiha qo'shish = bitta JSON obyekt — ikkala olam avtomatik yangilanadi. Bu sening Clean Architecture instinkting veb'da: bitta data layer, ikkita presentation layer.

```json
{
  "id": "quiz-platform",
  "nom": "Quiz Platform",
  "tagline": "Real-vaqt test tizimi",
  "tavsif": "Qaysi muammoni yechadi — 2 qator, odam tilida, jargon­siz.",
  "stack": ["PHP", "SQLite", "Telegram Bot API"],
  "yil": 2025,
  "links": { "demo": "...", "code": "..." },
  "galaxy": { "pos": [4.2, -1.1, -18] }
}
```

---

## 1. Rang va tipografika tizimi (design tokens)

Temir qoida: **neon faqat qora fonda yashaydi.** Kunduzgi accent — to'q elektrik ko'k. `#00F0FF` light mode'da taqiqlangan (kontrast 1.25:1 — o'lik rang).

```css
:root {
  /* ☀ KUN — "Qog'oz va siyoh" */
  --bg-main: #F4F1EA;            /* qaymoqrang fon */
  --bg-card: #FFFFFF;            /* oq plate'lar, yumshoq soya */
  --text-main: #1A1A1A;          /* kontrast ~15:1 */
  --text-soft: #57534E;
  --accent: #1D4ED8;             /* elektrik ko'k, kontrast ~5.9:1 ✓ */
  --accent-glow: none;           /* kunduzi glow YO'Q — bu qoida */
  --line: rgba(26, 26, 26, 0.12);
}

[data-theme="dark"] {
  /* 🌌 TUN — "Terminal" */
  --bg-main: #0A0F1D;            /* chuqur qora */
  --bg-card: #111827;            /* grafit plate'lar */
  --text-main: #F5EBE6;          /* qaymoqrang matn, kontrast ~16:1 */
  --text-soft: #A8A29E;
  --accent: #39FF14;             /* neon yashil, kontrast ~14:1 ✓ */
  --accent-2: #00F0FF;           /* neon ko'k — faqat shu yerda, ikkinchi rol */
  --accent-glow: 0 0 12px rgba(57, 255, 20, 0.45);
  --line: rgba(245, 235, 230, 0.14);
}
```

**Tipografika — dualizmning yarmi.** Kun: sarlavhalar serif (Fraunces / Source Serif), matn Inter — galereya, falsafa hissi. Tun: sarlavhalar joyida qoladi, body va label'lar JetBrains Mono'ga o'tadi — terminal hissi. Variable font, `font-display: swap`, latin subset.

**FOUC qo'riqchisi** — `<head>`da, hamma CSS'dan oldin, render boshlangunicha:

```html
<script>
  (function () {
    var t = localStorage.getItem('theme');
    if (!t) t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    document.documentElement.dataset.theme = t;
  })();
</script>
```

---

## 2. L0 — Loader: "Digital Symphony" (tuzatilgan)

Mavjud `digitalSymphony` kodi asos bo'ladi, to'rt tuzatish bilan:

**Gate.** `sessionStorage.getItem('ds_seen')` mavjud bo'lsa — loader DOM'ga umuman qo'yilmaydi va Three.js so'ralmaydi ham (`display:none` emas, render yo'q). Takroriy tashrif chaqmoqdek ochiladi. `prefers-reduced-motion: reduce` bo'lsa ham loader yo'q — to'g'ridan sayt.

**Davomiylik va skip.** 6.4 emas, **4.8 s**: 0–1.2 xaos → 1.2–2.4 qonuniyat → 2.4–3.5 rezonans → 3.5–4.8 yaratilish. Birinchi `pointerdown` = skip: `startTime` shunday suriladiki `elapsed = 3.5` bo'lsin — portlash sahnasi tez o'ynab tugaydi (kesilmaydi, tezlashadi). Burchakda "O'tkazib yuborish →" matn tugmasi ham turadi (Esc / Enter klaviatura uchun).

**Audio = opt-in.** Avtomatik gesture-trigger yo'q (skip bosgan odam drone olmasligi kerak). Burchakda kichik 🔊 tugma — bossagina synth boshlanadi, gain envelope **qolgan vaqtga** clamp qilinadi, chiqishda `audioCtx.close()`.

**To'liq teardown.** Chiqishda: `cancelAnimationFrame` → `removeEventListener('resize', ...)` → `scene.traverse`da geometry/material dispose → `renderer.dispose()` → `audioCtx?.close()` → `loader.remove()`. Tailwind ishlatilsa, runtime'da toggle qilinadigan klasslar (`translate-x-[320%]` va h.k.) safelist'da.

Bosqich chegaralari (1.2 / 2.4 / 3.5) bitta konstanta-massivda turadi va JS'dan shader uniform sifatida uzatiladi — timeline'ni bir joydan boshqarасан.

---

## 3. L1 — Asosiy sayt

Bitta sahifa, **native scroll**, 5 seksiya. Doimiy yupqa nav:
`Ism · Loyihalar · Yo'l · Kontakt · [🌙 Tun tomon] · [✦ Galaktika]`

### 3.1 Hero

Markazda yirik: **"KOD ORQALI FIKRLASH. HAYOT ORQALI YARATISH."** Ostida bir qator: ism + ixtisos (`C++/Qt muhandisi · tizim arxitekturasi`). Ikkita tugma: "Loyihalar" (primary) va "Bog'lanish" (ghost).

Fon — **yengil 2D canvas particles** (bu yerda Three.js YO'Q): ~1500 zarra, oddiy 2D context. Kun: ko'k zarralar daryo oqimidek sokin suzadi. Tun: yashil, grid bo'ylab signal kabi qat'iy harakat. Texnik shartlar: DPR cap 2, `visibilitychange`da pauza, mobilda zarra soni ½, `prefers-reduced-motion`da statik nozik gradient. LCP element — sarlavha matni; canvas keyin chiziladi, layoutga tegmaydi (CLS ≈ 0).

### 3.2 Tema almashinuvi — "Portlash"

Toggle shunchaki oy ikonkasi emas, hikoya qismi: kunduzi **"🌙 Tun tomonni ko'r"**, tunda **"☀ Kun tomonga qayt"**. Birinchi tashrifda (localStorage'da tema yo'q) — 4 soniyadan keyin toggle yonida bir martalik mikro-hint: *"Saytning ikkinchi yuzi bor"*. Toggle ishlatilgach hint abadiy o'chadi. Bu — "switcher'ni hech kim bosmaydi" muammosining yechimi.

Mexanika — **View Transitions API**, Three.js shart emas:

```js
toggleBtn.addEventListener('click', async (e) => {
  const x = e.clientX, y = e.clientY;
  const r = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));

  if (!document.startViewTransition || reducedMotion) { setTheme(next()); return; }

  const t = document.startViewTransition(() => setTheme(next()));
  await t.ready;
  document.documentElement.animate(
    { clipPath: [`circle(0 at ${x}px ${y}px)`, `circle(${r}px at ${x}px ${y}px)`] },
    { duration: 600, easing: 'ease-in-out', pseudoElement: '::view-transition-new(root)' }
  );
});
```

Eski brauzer fallback: 300 ms oddiy crossfade. Font ham shu lahzada almashadi (serif ↔ mono) — o'tishning "falsafa ↔ kod" his qildiradigan qismi shu. Reduced-motion'da to'lqinsiz, bir zumda almashinadi.

### 3.3 Loyihalar — "Ish stoli"

Kartochka — ha, lekin generik emas. Har loyiha bitta **keng plate**, kontent bir xil — kostyum almashadi:

Kun rejimida: oq plate, yumshoq soya, loyiha nomi serif bilan katta, ostida 2 qator insoniy tavsif ("qaysi muammoni yechadi"), stack — elektrik ko'k outline teglar, o'ngda screenshot yoki arxitektura diagrammasi. Galereya eksponati hissi.

Tun rejimida: o'sha plate grafit bo'ladi, chap chetida terminal status-qator paydo bo'ladi — `▸ quiz-platform — running · PHP · SQLite · uptime 2y` — hover'da yashil glow border, tavsif mono shriftda. Ishlab turgan protsess hissi.

Hamma plate `projects.json`dan render qilinadi. Skill-bar foizlari taqiqlangan ("C++ — 87%" degan o'lchov yolg'on) — o'rniga faktlar: yillar, loyihalar soni, stack.

### 3.4 Yo'l — "Ikki ustun"

Dualizm matn sifatida ham aytiladi: chap ustun **"Kunduzi"** (dizayn, Photoshop, o'qish, fikrlash doirasi), o'ng ustun **"Tunda"** (C++, Qt, Clean Architecture, kod). Mobilda ustunlar ketma-ket tushadi.

### 3.5 Kontakt

Email (`mailto` + copy tugmasi), Telegram, GitHub. **Forma yo'q** — backend, spam, validatsiya = keraksiz dard. Bitta qator: "Eng tez javob — Telegram". Kontakt nav'da ham doim ko'rinib turadi.

### 3.6 Galaktika eshigi

Loyihalar seksiyasi oxirida alohida, pulsatsiyalanuvchi tugun-element:

> **✦ Bu loyihalar koinot sifatida ham mavjud. Kirasanmi?**

Eshik ko'rinib turadi, kirish ixtiyoriy. Yashirin dunyo endi bug emas — fishka.

---

## 4. L2 — Galaktika: "The Node Universe"

**Lazy.** Tugma bosilgandagina `import()` orqali Three.js + galaxy chunk (~150 KB gzip) yuklanadi; yuklanish payti tugun "ochilish" CSS animatsiyasi o'ynaydi. Asosiy sayt bu yukni hech qachon ko'tarmaydi.

**Scroll hijack YO'Q — scrollytelling.** Fullscreen overlay ichida 600vh balandlikdagi ichki scroll konteyner. Scroll progress `p ∈ [0,1]` → kamera `CatmullRomCurve3` bo'ylab uchadi (`curve.getPointAt(p)`, lookAt — keyingi nuqta). Native scroll/touch fizikasi saqlanadi → telefonda ham, trackpadda ham tabiiy ishlaydi.

**Stansiyalar.** Har tugun = `projects.json`dagi loyiha. Kamera tugun radiusiga kirganda (`|p − pStation| < 0.04`) yon tomondan **haqiqiy DOM panel** slide-in bo'ladi: nom, tavsif, linklar — o'qiladigan, bosiladigan, ko'chiriladigan matn. Scroll davom etsa panel chiqib ketadi.

**Yorliqlar WebGL'da chizilmaydi.** Tugunning 3D pozitsiyasi `project()` bilan ekran koordinatasiga o'tkaziladi → absolute DOM label. Hover emas, **proximity**: kamera yaqinlashganda fade-in — mobil muammosi yo'q, Fitts ham tinch.

**HUD doimiy.** Chap-yuqori: ism + chiqish tugmasi (Esc ham ishlaydi). O'ng-past: stansiya progress (`3 / 6`). Birinchi 3 soniyada pastda hint: *"Scroll = uchish"*. O'yin qilyapsanmi — o'yin dizayni qoidalarini ham ol: o'yinchi adashmasligi kerak.

**Tema bu yerda ham ishlaydi.** Kun = **Nebula**: qaymoq tuman, oq tugunlar, ko'k raylar, sekin nafas. Tun = **Neural Grid**: qora bo'shliq, yashil lazer raylar, ular bo'ylab oqayotgan signal-pulslar.

**Mobil — halol lite.** To'liq fly-through o'rniga vertikal "constellation strip": tugunlar 2.5D scroll-parallax qatlamlarda (WebGL'siz, yengil canvas/SVG), tap = o'sha DOM panel. Bir xil JSON, bir xil kontent — boshqa kostyum.

**Reduced-motion.** Kamera uchmaydi: stansiyadan stansiyaga crossfade-jump, panellar oddiy ochiladi.

**Chiqish.** Loader'dagi to'liq teardown ro'yxati + asosiy saytdagi scroll pozitsiyasi tiklanadi.

---

## 5. Performance byudjeti

| Ko'rsatkich | Chegara |
|---|---|
| Asosiy sayt initial JS (galaxysiz) | < 60 KB gzip, Three.js yo'q |
| LCP (4G) | < 1.8 s |
| CLS | < 0.05 (canvas'lar absolute) |
| Hero particles CPU (idle) | < 5% |
| Lighthouse (4 kategoriya) | ≥ 90 |

Barcha canvas'lar: DPR cap 2, blur'da pauza, mobilda zarra ½. Loader assets sessiya-gated — `ds_seen` bo'lsa so'ralmaydi ham.

---

## 6. A11y va SEO bazasi

Hamma kontent haqiqiy DOM'da; canvas'lar `aria-hidden` dekoratsiya. Semantik skelet: `header / main / section[id] / footer`, bitta `h1`, har seksiya anchor (`#loyihalar`) — "do'stga link tashlash" testi o'tadi. Focus holatlari ikkala temada ko'rinadi: qaymoqda ko'k outline, qorada yashil. `prefers-reduced-motion` to'rt joyda hurmat qilinadi: loader (skip), particles (statik), tema-to'lqin (crossfade), galaktika (jump-mode). OG meta + bitta `og:image`: split-screen — chap yarmi kun, o'ng yarmi tun. Bu rasm o'zi marketing.

---

## 7. Stack tavsiyasi

**Astro** (static output, content collections — loyihalar MD/JSON'da) yoki xohlasang **pure vanilla** — build'siz. Deploy: GitHub Pages / Cloudflare Pages, bepul. Three.js faqat L0 (gated) va L2 (lazy) ichida. GSAP shart emas — scroll→curve mapping qo'lda ~30 qator. Og'ir framework keraksiz: sayt content-first, reaktiv holat deyarli yo'q. Sening C++ instinkting shu yerda to'g'ri ishlaydi: zero-cost abstractions.

---

## 8. Qurilish yo'l xaritasi — 7 bosqich

Har bosqich — bitta concern, minimal file scope, alohida commit. Sync loyihangdagi uslub: har biri bitta surgical agent-promptga sig'adi.

1. **Token + tema tizimi.** CSS variables, FOUC guard, oddiy toggle (effektsiz). *DoD: ikkala temada hamma matn/accent juftliklari kontrast auditdan o'tadi.*
2. **L1 skelet + kontent.** 5 seksiya, `projects.json`, semantik HTML, mobil layout. *DoD: JS butunlay o'chiq holda sayt to'liq o'qiladi va ishlaydi.*
3. **Hero particles (2D).** Ikkala tema rejimi, pauza, reduced-motion. *DoD: idle CPU < 5%, CLS o'zgarmaydi.*
4. **Tema "portlash".** View Transitions + fallback + font almashinuvi + birinchi-tashrif hint. *DoD: Safari/Firefox'da fallback silliq.*
5. **L0 loader.** Mavjud `digitalSymphony`ni 2-bo'limdagi to'rt tuzatish bilan ko'chirish, gate. *DoD: ikkinchi refresh'da loader izi ham yo'q.*
6. **L2 galaktika MVP.** Lazy chunk, curve kamera, 3 stansiya, HUD, Esc-chiqish, teardown. Keyin qolgan tugunlar. *DoD: chiqib-kirib 10 marta — memory leak yo'q (DevTools heap snapshot).*
7. **Audit.** Lighthouse ≥ 90, faqat klaviatura bilan to'liq aylanish, reduced-motion rejimda to'liq aylanish, 3 ta real qurilmada test (shu jumladan o'rta telefon).

---

## 9. Nega bu mukammal

Uch suhbatdagi hamma yaxshi g'oya ichida: dualizm falsafasi, portlash effekti, simfoniya-loader, node-koinot. Hamma mina oldindan zararsizlantirilgan: kontrast, autoplay, scroll hijack, mobil, a11y, performance, memory leak. Va eng muhimi — har bir mehmon toifasiga o'z yo'li bor: shoshgan odam javob oladi, qiziqqan odam koinot oladi, sen esa yangi loyihani bitta JSON qator bilan ikkala olamga qo'shasan.

**v1.1+ uchun g'oyalar (hozir scope'da emas):** EN tili toggle, galaktikaga opt-in ambient sound mode, blog/yozuvlar seksiyasi.

function dualThemePortfolio() {
  const root = document.documentElement;
  const canvas = document.querySelector("#particles");
  const switcher = document.querySelector("#theme-switcher");
  const switchLabel = document.querySelector("[data-theme-switch-label]");
  const themeHint = document.querySelector("[data-theme-hint]");
  const stateLabel = document.querySelector("[data-state-label]");
  const terminalStatus = document.querySelector("[data-terminal-status]");
  const lightPanel = document.querySelector("[data-light-panel]");
  const darkPanel = document.querySelector("[data-dark-panel]");
  const ripple = document.querySelector("[data-theme-ripple]");
  const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)");
  const slider = {
    root: document.querySelector("[data-hero-slider]"),
    kicker: document.querySelector("[data-slider-kicker]"),
    title: document.querySelector("[data-slider-title]"),
    copy: document.querySelector("[data-slider-copy]"),
    tags: document.querySelector("[data-slider-tags]"),
    visual: document.querySelector("[data-slider-visual]"),
    visualSecondary: document.querySelector("[data-slider-visual-secondary]"),
    progress: document.querySelector("[data-slider-progress]"),
    dots: [...document.querySelectorAll("[data-slider-dots] button")],
    prev: document.querySelector("[data-slider-prev]"),
    next: document.querySelector("[data-slider-next]"),
  };

  const slides = [
    {
      kicker: "01 / Web System",
      title: "Report Dashboard",
      copy: "Daily store report system with admin lock and Telegram export.",
      tags: ["Express", "MongoDB", "Tailwind"],
      visual: ["left-8", "top-8", "h-24", "w-36"],
      secondary: ["bottom-8", "right-8", "h-28", "w-44"],
    },
    {
      kicker: "02 / Telegram Web",
      title: "Quiz Platform",
      copy: "Backend-validated quiz system with subscription check and bot-driven access.",
      tags: ["PHP", "SQLite", "Telegram Bot"],
      visual: ["left-10", "bottom-10", "h-32", "w-32"],
      secondary: ["right-8", "top-8", "h-24", "w-48"],
    },
    {
      kicker: "03 / Automation",
      title: "DOCX Builder",
      copy: "Structured academic document generator that turns clean data into formatted output.",
      tags: ["Python", "DOCX", "JSON"],
      visual: ["right-10", "top-10", "h-36", "w-28"],
      secondary: ["left-8", "bottom-8", "h-24", "w-52"],
    },
  ];

  const themes = {
    light: {
      vars: {
        "--bg-main": "#F4F1EA",
        "--bg-card": "#FFFFFF",
        "--text-main": "#111827",
        "--text-muted": "#5F6368",
        "--accent": "#1D4ED8",
        "--border": "rgba(17,24,39,0.08)",
        "--shadow": "0 24px 60px rgba(17,24,39,0.08)",
        "--radius-card": "28px",
        "--radius-button": "999px",
        "--grid-gap": "32px",
      },
      particleColor: [29, 78, 216],
    },
    dark: {
      vars: {
        "--bg-main": "#070A0F",
        "--bg-card": "#0E141B",
        "--text-main": "#F5EBE6",
        "--text-muted": "#A59D96",
        "--accent": "#39FF14",
        "--border": "rgba(245,235,230,0.1)",
        "--shadow": "0 0 32px rgba(57,255,20,0.12)",
        "--radius-card": "8px",
        "--radius-button": "6px",
        "--grid-gap": "18px",
      },
      particleColor: [57, 255, 20],
    },
  };

  let theme = getInitialTheme();
  let ctx = null;
  let width = 0;
  let height = 0;
  let ratio = 1;
  let particles = [];
  let rafId = 0;
  let mouse = { x: null, y: null };
  let lastResize = 0;
  let activeSlide = 0;
  let sliderTimer = 0;
  let sliderProgressTimer = 0;

  function getStoredValue(key) {
    try {
      return localStorage.getItem(key);
    } catch (error) {
      return null;
    }
  }

  function setStoredValue(key, value) {
    try {
      localStorage.setItem(key, value);
    } catch (error) {
      // Storage can be unavailable in restricted browser contexts.
    }
  }

  function getInitialTheme() {
    const queryTheme = new URLSearchParams(window.location.search).get("theme");
    if (queryTheme === "dark" || queryTheme === "light") return queryTheme;

    const saved = getStoredValue("theme");
    return saved === "dark" || saved === "light" ? saved : "light";
  }

  function applyTheme(nextTheme, options = {}) {
    theme = nextTheme;
    root.dataset.theme = theme;

    for (const [key, value] of Object.entries(themes[theme].vars)) {
      root.style.setProperty(key, value);
    }

    if (options.persist !== false) {
      setStoredValue("theme", theme);
    }

    updateThemeUi();
    morphParticles(theme);
    updateThemeHint();

    window.dispatchEvent(new CustomEvent("theme-change", {
      detail: { theme },
    }));
  }

  function updateThemeUi() {
    const dark = theme === "dark";
    const now = new Date();
    const lightTime = new Intl.DateTimeFormat("en-US", {
      hour: "2-digit",
      minute: "2-digit",
      hour12: true,
    }).format(now);
    const darkTime = new Intl.DateTimeFormat("en-GB", {
      hour: "2-digit",
      minute: "2-digit",
      hour12: false,
    }).format(now);

    switcher?.setAttribute("aria-pressed", String(dark));
    if (switchLabel) switchLabel.textContent = dark ? "Kun tomonga qayt" : "Tun tomonni ko'r";
    if (stateLabel) {
      stateLabel.textContent = dark
        ? `${darkTime} / UTC+5 / SYSTEM ONLINE`
        : `${lightTime} / SAMARQAND / LIGHT STATE`;
    }

    terminalStatus?.classList.toggle("hidden", !dark);
    lightPanel?.classList.toggle("hidden", dark);
    darkPanel?.classList.toggle("hidden", !dark);
  }

  function updateThemeHint(forceHide = false) {
    if (!themeHint) return;

    const hide = forceHide || theme === "dark" || getStoredValue("themeHintSeen") === "true";
    themeHint.classList.toggle("hidden", hide);
  }

  function startRipple(event) {
    if (!ripple || reduceMotion.matches) return;

    ripple.style.left = `${event.clientX}px`;
    ripple.style.top = `${event.clientY}px`;
    ripple.getAnimations().forEach((animation) => animation.cancel());
    ripple.animate(
      [
        { transform: "translate(-50%, -50%) scale(0)", opacity: 0.9 },
        { transform: "translate(-50%, -50%) scale(0.58)", opacity: 0.55, offset: 0.6 },
        { transform: "translate(-50%, -50%) scale(1)", opacity: 0 },
      ],
      {
        duration: 650,
        easing: "cubic-bezier(.16, 1, .3, 1)",
      },
    );
  }

  function toggleTheme(event) {
    const nextTheme = theme === "light" ? "dark" : "light";
    startRipple(event);
    document.body.classList.add("pointer-events-none");
    setStoredValue("themeHintSeen", "true");
    updateThemeHint(true);

    const changeTheme = () => {
      applyTheme(nextTheme);
    };

    window.setTimeout(() => {
      if (document.startViewTransition && !reduceMotion.matches) {
        document.startViewTransition(changeTheme);
      } else {
        changeTheme();
      }
    }, 180);

    window.setTimeout(() => {
      document.body.classList.remove("pointer-events-none");
    }, 650);
  }

  function clearSliderVisualClasses() {
    const visualClasses = [
      "left-8",
      "left-10",
      "right-10",
      "top-8",
      "top-10",
      "bottom-8",
      "bottom-10",
      "h-24",
      "h-28",
      "h-32",
      "h-36",
      "w-28",
      "w-32",
      "w-36",
      "w-44",
      "w-48",
      "w-52",
    ];

    slider.visual?.classList.remove(...visualClasses);
    slider.visualSecondary?.classList.remove(...visualClasses);
  }

  function renderSlider(index) {
    if (!slider.root) return;

    activeSlide = (index + slides.length) % slides.length;
    const slide = slides[activeSlide];

    slider.root.animate(
      [
        { opacity: 0.82, transform: "translateY(4px)" },
        { opacity: 1, transform: "translateY(0)" },
      ],
      {
        duration: 260,
        easing: "ease-out",
      },
    );

    if (slider.kicker) slider.kicker.textContent = slide.kicker;
    if (slider.title) slider.title.textContent = slide.title;
    if (slider.copy) slider.copy.textContent = slide.copy;

    if (slider.tags) {
      slider.tags.replaceChildren();
      for (const tag of slide.tags) {
        const tagEl = document.createElement("span");
        tagEl.className = "rounded-[var(--radius-button)] border border-[var(--border)] px-3 py-1 text-xs font-bold text-[var(--text-main)] transition-all duration-[420ms]";
        tagEl.textContent = tag;
        slider.tags.append(tagEl);
      }
    }

    clearSliderVisualClasses();
    slider.visual?.classList.add(...slide.visual);
    slider.visualSecondary?.classList.add(...slide.secondary);

    slider.dots.forEach((dot, dotIndex) => {
      const active = dotIndex === activeSlide;
      dot.classList.toggle("w-8", active);
      dot.classList.toggle("w-2.5", !active);
      dot.classList.toggle("bg-[var(--accent)]", active);
      dot.classList.toggle("bg-[var(--text-muted)]/30", !active);
      dot.setAttribute("aria-current", active ? "true" : "false");
    });

    restartSliderProgress();
  }

  function restartSliderProgress() {
    window.clearTimeout(sliderProgressTimer);
    if (!slider.progress) return;

    slider.progress.classList.remove("scale-x-100");
    slider.progress.classList.add("scale-x-0");

    sliderProgressTimer = window.setTimeout(() => {
      slider.progress?.classList.remove("scale-x-0");
      slider.progress?.classList.add("scale-x-100");
    }, 30);
  }

  function startSliderAuto() {
    window.clearInterval(sliderTimer);
    if (!slider.root || reduceMotion.matches) return;

    sliderTimer = window.setInterval(() => {
      renderSlider(activeSlide + 1);
    }, 4500);
  }

  function stopSliderAuto() {
    window.clearInterval(sliderTimer);
    sliderTimer = 0;
  }

  function initSlider() {
    if (!slider.root) return;

    renderSlider(0);
    startSliderAuto();

    slider.prev?.addEventListener("click", () => {
      renderSlider(activeSlide - 1);
      startSliderAuto();
    });

    slider.next?.addEventListener("click", () => {
      renderSlider(activeSlide + 1);
      startSliderAuto();
    });

    slider.dots.forEach((dot, index) => {
      dot.addEventListener("click", () => {
        renderSlider(index);
        startSliderAuto();
      });
    });

    slider.root.addEventListener("pointerenter", stopSliderAuto);
    slider.root.addEventListener("pointerleave", startSliderAuto);
    slider.root.addEventListener("focusin", stopSliderAuto);
    slider.root.addEventListener("focusout", startSliderAuto);
  }

  function random(min, max) {
    return min + Math.random() * (max - min);
  }

  function createParticle() {
    const direction = Math.random() > 0.5 ? "x" : "y";
    const sign = Math.random() > 0.5 ? 1 : -1;
    const particle = {
      x: random(0, width),
      y: random(0, height),
      vx: random(-0.3, 0.3),
      vy: random(-0.3, 0.3),
      speed: theme === "light" ? random(0.15, 0.55) : random(0.8, 2.2),
      direction,
      sign,
      size: random(0.9, 2),
      targetSize: random(0.9, 2),
      life: random(0, Math.PI * 2),
    };

    if (theme === "dark") {
      particle.x = Math.round(particle.x / 34) * 34;
      particle.y = Math.round(particle.y / 34) * 34;
      particle.targetSize = random(1.2, 2.5);
    }

    return particle;
  }

  function resize() {
    if (!canvas || !ctx) return;
    ratio = Math.min(window.devicePixelRatio || 1, 2);
    width = window.innerWidth;
    height = window.innerHeight;
    canvas.width = Math.floor(width * ratio);
    canvas.height = Math.floor(height * ratio);
    canvas.style.width = `${width}px`;
    canvas.style.height = `${height}px`;
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);

    const count = width < 768 ? 60 : 150;
    particles = Array.from({ length: count }, createParticle);
  }

  function morphParticles(nextTheme) {
    for (const particle of particles) {
      if (nextTheme === "dark") {
        particle.direction = Math.random() > 0.5 ? "x" : "y";
        particle.sign = Math.random() > 0.5 ? 1 : -1;
        particle.speed = random(0.8, 2.2);
        particle.targetSize = random(1.2, 2.5);
        particle.x = Math.round(particle.x / 34) * 34;
        particle.y = Math.round(particle.y / 34) * 34;
      } else {
        particle.speed = random(0.15, 0.55);
        particle.targetSize = random(0.9, 2);
      }
    }
  }

  function updateLightParticle(particle, time) {
    const angle = Math.sin(particle.x * 0.006 + time * 0.00045) + Math.cos(particle.y * 0.007 - time * 0.00035);
    particle.vx += Math.cos(angle) * particle.speed * 0.025;
    particle.vy += Math.sin(angle) * particle.speed * 0.025;

    if (mouse.x !== null && mouse.y !== null) {
      const dx = particle.x - mouse.x;
      const dy = particle.y - mouse.y;
      const distance = Math.hypot(dx, dy);
      if (distance < 120 && distance > 0.01) {
        const force = (120 - distance) / 120;
        particle.vx += (dx / distance) * force * 0.42;
        particle.vy += (dy / distance) * force * 0.42;
      }
    }

    particle.vx *= 0.96;
    particle.vy *= 0.96;
    particle.x += particle.vx;
    particle.y += particle.vy;
  }

  function updateDarkParticle(particle) {
    const gridSize = width < 768 ? 28 : 34;
    const speed = particle.speed;

    if (particle.direction === "x") {
      particle.x += speed * particle.sign;
      particle.y += (Math.round(particle.y / gridSize) * gridSize - particle.y) * 0.18;
    } else {
      particle.y += speed * particle.sign;
      particle.x += (Math.round(particle.x / gridSize) * gridSize - particle.x) * 0.18;
    }
  }

  function wrapParticle(particle) {
    if (particle.x < -20) particle.x = width + 20;
    if (particle.x > width + 20) particle.x = -20;
    if (particle.y < -20) particle.y = height + 20;
    if (particle.y > height + 20) particle.y = -20;
  }

  function drawParticle(particle, color, time) {
    particle.size += (particle.targetSize - particle.size) * 0.08;
    const dark = theme === "dark";
    const pulse = dark && Math.sin(time * 0.006 + particle.life) > 0.84;
    const alpha = dark ? (pulse ? 0.95 : 0.46) : 0.22;
    const size = pulse ? particle.size * 2.2 : particle.size;

    ctx.beginPath();
    ctx.arc(particle.x, particle.y, size, 0, Math.PI * 2);
    ctx.fillStyle = `rgba(${color[0]}, ${color[1]}, ${color[2]}, ${alpha})`;
    ctx.fill();
  }

  function drawConnections(color) {
    const maxDistance = theme === "dark" ? 76 : 92;
    const alpha = theme === "dark" ? 0.1 : 0.045;

    for (let i = 0; i < particles.length; i += 1) {
      for (let j = i + 1; j < particles.length; j += 1) {
        const a = particles[i];
        const b = particles[j];
        const dx = a.x - b.x;
        const dy = a.y - b.y;
        const distance = Math.hypot(dx, dy);
        if (distance > maxDistance) continue;

        ctx.beginPath();
        ctx.moveTo(a.x, a.y);
        ctx.lineTo(b.x, b.y);
        ctx.strokeStyle = `rgba(${color[0]}, ${color[1]}, ${color[2]}, ${alpha * (1 - distance / maxDistance)})`;
        ctx.lineWidth = 1;
        ctx.stroke();
      }
    }
  }

  function drawGrid(color) {
    if (theme !== "dark") return;
    const gridSize = width < 768 ? 28 : 34;
    ctx.lineWidth = 1;
    ctx.strokeStyle = `rgba(${color[0]}, ${color[1]}, ${color[2]}, 0.035)`;

    for (let x = 0; x <= width; x += gridSize) {
      ctx.beginPath();
      ctx.moveTo(x, 0);
      ctx.lineTo(x, height);
      ctx.stroke();
    }

    for (let y = 0; y <= height; y += gridSize) {
      ctx.beginPath();
      ctx.moveTo(0, y);
      ctx.lineTo(width, y);
      ctx.stroke();
    }
  }

  function animate(time) {
    if (!ctx || reduceMotion.matches) return;

    const color = themes[theme].particleColor;
    ctx.clearRect(0, 0, width, height);
    drawGrid(color);

    for (const particle of particles) {
      if (theme === "dark") updateDarkParticle(particle);
      else updateLightParticle(particle, time);

      wrapParticle(particle);
      drawParticle(particle, color, time);
    }

    drawConnections(color);
    rafId = requestAnimationFrame(animate);
  }

  function pauseParticles() {
    cancelAnimationFrame(rafId);
    rafId = 0;
  }

  function resumeParticles() {
    if (rafId || reduceMotion.matches || !ctx) return;
    rafId = requestAnimationFrame(animate);
  }

  function initParticles() {
    if (!canvas || reduceMotion.matches) {
      canvas?.classList.add("hidden");
      return;
    }

    ctx = canvas.getContext("2d");
    resize();
    rafId = requestAnimationFrame(animate);
  }

  window.addEventListener("resize", () => {
    const now = performance.now();
    if (now - lastResize < 120) return;
    lastResize = now;
    resize();
  });

  window.addEventListener("pointermove", (event) => {
    mouse = { x: event.clientX, y: event.clientY };
  });

  window.addEventListener("pointerleave", () => {
    mouse = { x: null, y: null };
  });

  document.addEventListener("visibilitychange", () => {
    if (document.hidden) {
      pauseParticles();
      stopSliderAuto();
    } else {
      resumeParticles();
      startSliderAuto();
    }
  });

  reduceMotion.addEventListener?.("change", () => {
    cancelAnimationFrame(rafId);
    if (reduceMotion.matches) {
      canvas?.classList.add("hidden");
      stopSliderAuto();
      return;
    }
    canvas?.classList.remove("hidden");
    initParticles();
    startSliderAuto();
  });

  switcher?.addEventListener("click", toggleTheme);
  applyTheme(theme, { persist: false });
  initSlider();
  initParticles();
}

window.Animatsion = {
  ...(window.Animatsion || {}),
  dualThemePortfolio,
};

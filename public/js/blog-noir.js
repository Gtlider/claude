// Blog catalog / Noir Signal: progressive motion enhancement.
// No dependency, no network, no comment side-effects.
const catalog = document.querySelector('[data-noir-blog]');
if (catalog) {
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const finePointer = matchMedia('(hover: hover) and (pointer: fine)');
  const cards = [...catalog.querySelectorAll('[data-noir-card]')];

  if (!reduced.matches && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries, io) => {
      for (const entry of entries) {
        if (!entry.isIntersecting) continue;
        entry.target.classList.add('noir-entered');
        io.unobserve(entry.target);
      }
    }, { threshold: 0.08, rootMargin: '0px 0px -25px 0px' });
    cards.forEach(card => observer.observe(card));
  }

  if (!reduced.matches && finePointer.matches) {
    for (const card of cards) {
      let frame = 0;
      let pointer = null;
      card.addEventListener('pointermove', event => {
        pointer = { x: event.clientX, y: event.clientY };
        if (frame) return;
        frame = requestAnimationFrame(() => {
          frame = 0;
          if (!pointer) return;
          const rect = card.getBoundingClientRect();
          if (!rect.width || !rect.height) return;
          const x = Math.max(0, Math.min(1, (pointer.x - rect.left) / rect.width));
          const y = Math.max(0, Math.min(1, (pointer.y - rect.top) / rect.height));
          card.style.setProperty('--mx', (x * 100).toFixed(1) + '%');
          card.style.setProperty('--my', (y * 100).toFixed(1) + '%');
          card.style.setProperty('--rx', ((0.5 - y) * 2).toFixed(2) + 'deg');
          card.style.setProperty('--ry', ((x - 0.5) * 2).toFixed(2) + 'deg');
        });
      }, { passive: true });
      const reset = () => {
        if (frame) cancelAnimationFrame(frame);
        frame = 0;
        pointer = null;
        card.style.setProperty('--rx', '0deg');
        card.style.setProperty('--ry', '0deg');
        card.style.setProperty('--mx', '50%');
        card.style.setProperty('--my', '42%');
      };
      card.addEventListener('pointerleave', reset);
      card.addEventListener('pointercancel', reset);
    }
  }
}

// Native, accessible scroll-snap rails. No autoplay or external dependencies.
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
document.querySelectorAll('[data-showcase-rail]').forEach((rail) => {
  const track = rail.querySelector('[data-rail-track]');
  const prev = rail.querySelector('[data-rail-prev]');
  const next = rail.querySelector('[data-rail-next]');
  const label = rail.querySelector('[data-rail-count]');
  if (!track || !prev || !next || !label) return;
  const cards = [...track.querySelectorAll('.showcase-card')];
  if (!cards.length) return;
  const step = () => cards[0].getBoundingClientRect().width + (parseFloat(getComputedStyle(track).gap) || 0);
  const refresh = () => {
    const max = Math.max(0, track.scrollWidth - track.clientWidth);
    const pos = track.scrollLeft;
    prev.disabled = pos <= 2;
    next.disabled = pos >= max - 2;
    const current = Math.min(cards.length, Math.max(1, Math.round(pos / Math.max(1, step())) + 1));
    label.textContent = current + ' / ' + cards.length;
  };
  const move = (direction) => track.scrollBy({
    left: direction * step(),
    behavior: reduced.matches ? 'instant' : 'smooth'
  });
  prev.addEventListener('click', () => move(-1));
  next.addEventListener('click', () => move(1));
  track.addEventListener('scroll', refresh, { passive: true });
  if ('ResizeObserver' in window) new ResizeObserver(refresh).observe(track);
  else window.addEventListener('resize', refresh, { passive: true });
  refresh();
});

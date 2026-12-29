(() => {
  const nav = document.querySelector('.admin-nav');
  const active = nav?.querySelector('a[aria-current="page"]');
  if (!nav || !active) return;
  // Keep the current CMS section visible when the horizontal menu overflows.
  requestAnimationFrame(() => {
    const viewport = nav.getBoundingClientRect();
    const item = active.getBoundingClientRect();
    if (item.left < viewport.left + 12 || item.right > viewport.right - 12) {
      nav.style.scrollBehavior = 'auto';
      nav.scrollLeft += (item.left + item.right - viewport.left - viewport.right) / 2;
      nav.style.scrollBehavior = '';
    }
  });
})();

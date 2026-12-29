(() => {
  const reader = document.querySelector('[data-protected-reader]');
  if (!reader) return;

  // UI friction only. Screenshots, cameras, devtools and spoofed User-Agents
  // cannot be reliably prevented by any public website.
  const blocked = event => {
    if (!reader.contains(event.target)) return;
    event.preventDefault();
  };
  ['copy', 'cut', 'contextmenu', 'dragstart', 'selectstart'].forEach(type => {
    reader.addEventListener(type, blocked);
  });
  document.addEventListener('keydown', event => {
    const key = event.key.toLowerCase();
    if ((event.ctrlKey || event.metaKey) && ['c', 'x', 'a', 's', 'p', 'u'].includes(key)) {
      event.preventDefault();
    }
  });
  document.addEventListener('beforeprint', () => {
    document.body.classList.add('read-print-blocked');
  });
})();

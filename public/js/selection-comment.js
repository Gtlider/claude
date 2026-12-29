// Saytdagi har bir public kontent sahifasi uchun matndan izohga o'tish.
// Global selection toolbar faqat #main-content ichida ishlaydi, form va
// dialogdagi text selection'ga xalaqit bermaydi.
const button = document.querySelector('[data-selection-comment]');
const content = document.querySelector('#main-content');
const comments = document.querySelector('[data-comments][data-headless]')
  || [...document.querySelectorAll('[data-comments]')].find((zone) => !zone.closest('dialog'));
const MAX_QUOTE = 280;

if (button && content && comments) {
  let selectedQuote = '';
  let scheduled = false;

  const eligible = (node) => {
    const element = node?.nodeType === Node.ELEMENT_NODE ? node : node?.parentElement;
    return element && content.contains(element)
      && !element.closest('input, textarea, select, button, dialog, form, [contenteditable], [data-comments]');
  };

  function hide() {
    button.hidden = true;
    selectedQuote = '';
  }

  function place(range) {
    if (window.matchMedia('(max-width: 680px)').matches) {
      button.style.left = '';
      button.style.top = '';
      return;
    }
    const bounds = range.getBoundingClientRect();
    if (!bounds || (!bounds.width && !bounds.height)) {
      hide();
      return;
    }
    const half = button.offsetWidth / 2;
    const center = Math.max(half + 12, Math.min(innerWidth - half - 12, bounds.left + bounds.width / 2));
    button.style.left = center + 'px';
    const preferred = bounds.top - button.offsetHeight - 12;
    const below = bounds.bottom + 12;
    button.style.top = (preferred >= 12 ? preferred : Math.min(below, innerHeight - button.offsetHeight - 12)) + 'px';
  }

  function update() {
    scheduled = false;
    if (document.querySelector('dialog[open]')) { hide(); return; }
    const selection = getSelection();
    const quote = selection?.toString().replace(/\s+/g, ' ').trim() || '';
    if (!selection?.rangeCount || quote.length < 2
      || !eligible(selection.anchorNode) || !eligible(selection.focusNode)) {
      hide();
      return;
    }
    selectedQuote = quote.length > MAX_QUOTE ? quote.slice(0, MAX_QUOTE - 1).trimEnd() + '…' : quote;
    button.hidden = false;
    place(selection.getRangeAt(0));
  }

  function schedule() {
    if (scheduled) return;
    scheduled = true;
    requestAnimationFrame(update);
  }

  document.addEventListener('selectionchange', schedule);
  document.addEventListener('pointerup', schedule);
  document.addEventListener('keyup', schedule);
  document.addEventListener('touchend', () => setTimeout(schedule, 100), { passive: true });
  window.addEventListener('scroll', hide, { passive: true });
  window.addEventListener('resize', () => { if (!button.hidden) schedule(); }, { passive: true });

  // Tugmani bosish paytida brauzer selection'ni bekor qilib yubormasin.
  button.addEventListener('pointerdown', (event) => event.preventDefault());
  button.addEventListener('click', () => {
    const quote = selectedQuote;
    if (!quote) return;
    hide();
    getSelection()?.removeAllRanges();
    comments.dispatchEvent(new CustomEvent('comments:compose', { detail: { quote } }));
  });

  // Lazy-loaded after the first selection: render the selection that triggered
  // the import, even if no further selectionchange event fires.
  schedule();
}

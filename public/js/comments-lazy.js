/* DUALIZM — comments on demand.
   This small classic/defer loader never fetches comment data during initial
   page rendering. CSS and the comment engine load only when the reader
   approaches a discussion, clicks a comment action or selects text. */
(function () {
  'use strict';
  const script = document.currentScript;
  if (!script) return;
  const cfg = {
    engine: script.dataset.commentsEngine,
    selection: script.dataset.selectionModule,
    chatCss: script.dataset.commentsCss,
    selectionCss: script.dataset.selectionCss,
    homeCss: script.dataset.homeCommentsCss
  };
  const roots = [...document.querySelectorAll('[data-comments]')];
  if (!roots.length) return;

  const ready = new WeakSet();
  const pending = new WeakMap();
  const styles = new Map();
  let corePromise = null;
  let selectionPromise = null;

  function stylesheet(url) {
    if (!url) return Promise.resolve();
    if (styles.has(url)) return styles.get(url);
    const promise = new Promise(resolve => {
      const link = document.createElement('link');
      link.rel = 'stylesheet';
      link.href = url;
      link.addEventListener('load', resolve, { once: true });
      // A blocked stylesheet must not prevent someone from writing a comment.
      link.addEventListener('error', resolve, { once: true });
      document.head.appendChild(link);
    });
    styles.set(url, promise);
    return promise;
  }

  function commentStyles() {
    const tasks = [stylesheet(cfg.chatCss)];
    if (location.pathname === '/') tasks.push(stylesheet(cfg.homeCss));
    return Promise.all(tasks);
  }

  function engine() {
    if (!corePromise) {
      corePromise = commentStyles()
        .then(() => import(cfg.engine))
        .catch(error => {
          corePromise = null;
          throw error;
        });
    }
    return corePromise;
  }

  function showError(zone) {
    const placeholder = zone.querySelector('[data-stream-empty]');
    if (placeholder) {
      placeholder.hidden = false;
      placeholder.textContent = 'Izohlarni yuklab bo‘lmadi. Qayta urinib ko‘ring.';
    }
    console.warn('Izohlar modulini yuklab bo‘lmadi.');
  }

  function activate(zone) {
    if (ready.has(zone)) return Promise.resolve();
    const current = pending.get(zone);
    if (current) return current;
    const promise = engine().then(module => {
      module.initComments(zone);
      ready.add(zone);
      zone.dataset.commentsLoaded = '1';
    }).catch(error => {
      showError(zone);
      throw error;
    }).finally(() => pending.delete(zone));
    pending.set(zone, promise);
    return promise;
  }

  function activateSafely(zone) {
    activate(zone).catch(() => {});
  }

  // Existing article/home selection, FAB and CTA code dispatches
  // comments:compose from the matching zone. Capture it before the engine
  // exists, then replay exactly once after initialization.
  for (const zone of roots) {
    zone.addEventListener('comments:compose', event => {
      if (ready.has(zone)) return;
      event.stopImmediatePropagation();
      const detail = event.detail || {};
      activate(zone).then(() => {
        if (!zone.isConnected) return;
        zone.dispatchEvent(new CustomEvent('comments:compose', { detail }));
      }).catch(() => {});
    }, true);

    // An interaction before an IntersectionObserver callback must still work:
    // intercept, initialize, replay original action once.
    zone.addEventListener('click', event => {
      if (ready.has(zone)) return;
      const button = event.target.closest?.('[data-add], [data-seeall], [data-load-more]');
      if (!button || !zone.contains(button)) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      activate(zone).then(() => {
        if (button.isConnected) button.click();
      }).catch(() => {});
    }, true);
  }

  // Only visible sections (not hidden headless targets) trigger the stream.
  const visibleZones = roots.filter(zone => !zone.hasAttribute('data-headless'));
  if (visibleZones.length && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries, watcher) => {
      for (const entry of entries) {
        if (!entry.isIntersecting) continue;
        watcher.unobserve(entry.target);
        activateSafely(entry.target);
      }
    }, { rootMargin: '350px 0px 350px 0px', threshold: 0 });
    visibleZones.forEach(zone => observer.observe(zone));
  } else if (visibleZones.length) {
    // Conservative fallback: only initialize when a section is in view.
    let queued = false;
    const inspect = () => {
      queued = false;
      for (const zone of visibleZones) {
        if (ready.has(zone)) continue;
        const rect = zone.getBoundingClientRect();
        if (rect.top < innerHeight + 350 && rect.bottom > -350) {
          activateSafely(zone);
        }
      }
    };
    const schedule = () => {
      if (queued) return;
      queued = true;
      requestAnimationFrame(inspect);
    };
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule, { passive: true });
    schedule();
  }

  if (location.hash === '#comments') {
    visibleZones.forEach(zone => activateSafely(zone));
  }
  window.addEventListener('hashchange', () => {
    if (location.hash === '#comments') visibleZones.forEach(zone => activateSafely(zone));
  });

  // The quote toolbar is not needed until the visitor actually selects text.
  // Importing it after a real selection saves a render-blocking stylesheet
  // and prevents unrelated pages from running global selection handlers.
  const quoteButton = document.querySelector('[data-selection-comment]');
  const content = document.getElementById('main-content');
  if (!quoteButton || !content || !cfg.selection) return;

  function isEligible(node) {
    const element = node?.nodeType === Node.ELEMENT_NODE ? node : node?.parentElement;
    return element && content.contains(element)
      && !element.closest('input, textarea, select, button, dialog, form, [contenteditable], [data-comments]');
  }

  function onSelection() {
    if (selectionPromise || document.querySelector('dialog[open]')) return;
    const selection = getSelection();
    if (!selection?.rangeCount || selection.toString().trim().length < 2
        || !isEligible(selection.anchorNode) || !isEligible(selection.focusNode)) return;
    selectionPromise = stylesheet(cfg.selectionCss).then(() => import(cfg.selection))
      .catch(() => { selectionPromise = null; });
  }

  document.addEventListener('selectionchange', onSelection, { passive: true });
  document.addEventListener('pointerup', onSelection, { passive: true });
  document.addEventListener('keyup', onSelection, { passive: true });
})();

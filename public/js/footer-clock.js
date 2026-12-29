(() => {
  const widgets = document.querySelectorAll('[data-footer-widget]');
  if (!widgets.length) return;

  const timeOptions = { hour: '2-digit', minute: '2-digit', hourCycle: 'h23' };
  const dateOptions = { year: 'numeric', month: 'numeric', day: 'numeric' };
  const fixedTime = new Intl.DateTimeFormat('en-GB', { ...timeOptions, timeZone: 'Asia/Tashkent' });
  const localTime = new Intl.DateTimeFormat('en-GB', timeOptions);
  const fixedDate = new Intl.DateTimeFormat('en-GB', { ...dateOptions, timeZone: 'Asia/Tashkent' });
  const localDate = new Intl.DateTimeFormat('en-GB', dateOptions);
  const localZone = Intl.DateTimeFormat().resolvedOptions().timeZone || 'Qurilma vaqti';
  const months = ['yanvar', 'fevral', 'mart', 'aprel', 'may', 'iyun', 'iyul', 'avgust', 'sentabr', 'oktabr', 'noyabr', 'dekabr'];
  const weekdays = ['yakshanba', 'dushanba', 'seshanba', 'chorshanba', 'payshanba', 'juma', 'shanba'];

  function formatUzDate(formatter, instant) {
    const parts = Object.fromEntries(formatter.formatToParts(instant).map(part => [part.type, part.value]));
    const year = Number(parts.year);
    const month = Number(parts.month);
    const day = Number(parts.day);
    const weekday = new Date(Date.UTC(year, month - 1, day)).getUTCDay();
    return `${day}-${months[month - 1]}, ${weekdays[weekday]} · ${year}`;
  }

  for (const widget of widgets) {
    const toggle = widget.querySelector('[data-clock-toggle]');
    const detail = widget.querySelector('[data-clock-detail]');
    widget.querySelectorAll('[data-footer-timezone]').forEach(el => {
      el.textContent = localZone;
      el.title = localZone;
    });
    if (toggle && detail) {
      toggle.addEventListener('click', () => {
        const open = toggle.getAttribute('aria-expanded') === 'true';
        detail.hidden = open;
        toggle.setAttribute('aria-expanded', String(!open));
      });
      toggle.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !detail.hidden) {
          detail.hidden = true;
          toggle.setAttribute('aria-expanded', 'false');
        }
      });
    }
  }

  function update() {
    const now = new Date();
    widgets.forEach(widget => {
      widget.querySelectorAll('[data-footer-clock]').forEach(el => {
        el.dateTime = now.toISOString();
        el.textContent = (el.dataset.footerClock === 'tashkent' ? fixedTime : localTime).format(now);
      });
      widget.querySelectorAll('[data-footer-date]').forEach(el => {
        el.textContent = formatUzDate(el.dataset.footerDate === 'tashkent' ? fixedDate : localDate, now);
      });
    });
  }

  update();
  // Small footer detail: minutes suffice; avoid visual noise from ticking seconds.
  setInterval(update, 15000);
  document.addEventListener('visibilitychange', () => {
    if (!document.hidden) update();
  });
})();

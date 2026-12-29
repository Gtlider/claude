(function () {
  'use strict';
  var print = document.querySelector('[data-resume-print]');
  if (print) print.addEventListener('click', function () { window.print(); });

  var filters = Array.from(document.querySelectorAll('[data-resume-filter]'));
  var sections = Array.from(document.querySelectorAll('[data-resume-section]'));
  var visible = document.querySelector('[data-resume-visible]');
  var empty = document.querySelector('[data-resume-empty]');

  filters.forEach(function (button) {
    button.addEventListener('click', function () {
      var stage = button.getAttribute('data-resume-filter');
      var total = 0;
      sections.forEach(function (section) {
        var count = 0;
        section.querySelectorAll('[data-resume-case]').forEach(function (card) {
          var show = stage === 'all' || card.getAttribute('data-stage') === stage;
          card.hidden = !show;
          if (show) count++;
        });
        section.hidden = count === 0;
        total += count;
      });
      filters.forEach(function (filter) {
        var active = filter === button;
        filter.classList.toggle('is-active', active);
        filter.setAttribute('aria-pressed', String(active));
      });
      if (visible) visible.textContent = String(total);
      if (empty) empty.hidden = total !== 0;
    });
  });
})();

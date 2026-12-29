(function () {
  'use strict';
  var form = document.querySelector('[data-resume-admin]');
  if (!form) return;

  var list = form.querySelector('[data-resume-sections]');
  var sectionTemplate = document.getElementById('resume-section-template');
  var caseTemplate = document.getElementById('resume-case-template');
  var count = form.querySelector('[data-resume-count]');
  var nextSection = list.querySelectorAll('[data-resume-section]').length;
  var nextCase = 1000;

  function fromTemplate(template, replacements) {
    var markup = template.innerHTML;
    Object.keys(replacements).forEach(function (key) {
      markup = markup.replaceAll(key, String(replacements[key]));
    });
    var wrapper = document.createElement('div');
    wrapper.innerHTML = markup.trim();
    return wrapper.firstElementChild;
  }

  function updateCount() {
    var sections = list.querySelectorAll('[data-resume-section]').length;
    var cases = list.querySelectorAll('[data-resume-case]').length;
    count.textContent = sections + ' bo‘lim, ' + cases + ' keys (maksimum 20 bo‘lim, 100 keys)';
  }

  form.addEventListener('click', function (event) {
    var button = event.target.closest('button');
    if (!button) return;

    if (button.matches('[data-resume-add-section]')) {
      if (list.querySelectorAll('[data-resume-section]').length >= 20) {
        alert('Maksimum 20 ta bo‘lim mumkin.');
        return;
      }
      var section = fromTemplate(sectionTemplate, {'__S__': nextSection++});
      list.appendChild(section);
      section.querySelector('input[name$="[title]"]').focus();
    }

    if (button.matches('[data-resume-add-case]')) {
      if (list.querySelectorAll('[data-resume-case]').length >= 100) {
        alert('Maksimum 100 ta keys mumkin.');
        return;
      }
      var parent = button.closest('[data-resume-section]');
      var idInput = parent.querySelector('input[name$="[id]"]');
      var match = idInput.name.match(/^sections\[(\d+)\]/);
      if (!match) return;
      var card = fromTemplate(caseTemplate, {'__S__': match[1], '__C__': nextCase++});
      parent.querySelector('[data-resume-cases]').appendChild(card);
      card.querySelector('input[name$="[title]"]').focus();
    }

    if (button.matches('[data-resume-remove-case]')) {
      var caseRow = button.closest('[data-resume-case]');
      if (caseRow && confirm('Keysni o‘chirmoqchimisiz? O‘zgarish saqlangach kuchga kiradi.')) {
        caseRow.remove();
      }
    }

    if (button.matches('[data-resume-remove-section]')) {
      var sectionRow = button.closest('[data-resume-section]');
      if (sectionRow && confirm('Bo‘lim va ichidagi barcha keyslarni o‘chirmoqchimisiz?')) {
        sectionRow.remove();
      }
    }

    updateCount();
  });

  updateCount();
})();

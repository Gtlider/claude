<?php $isEdit = !empty($page['id']); ?>
<h1><?= $isEdit ? 'Page tahrirlash' : 'Page yaratish' ?></h1>
<?php if ($errors): ?><div class="errors"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
<form class="card" method="post" action="<?= $isEdit ? '/admin/pages/update?id=' . e($page['id']) : '/admin/pages/store' ?>">
  <?= \App\Core\Csrf::field() ?>
  <label>Title</label>
  <input name="title" value="<?= e($page['title'] ?? '') ?>" required>
  <label>Slug</label>
  <input name="slug" value="<?= e($page['slug'] ?? '') ?>" placeholder="avtomatik">
  <label>Type</label>
  <input name="type" value="<?= e($page['type'] ?? 'page') ?>">
  <label>Excerpt</label>
  <input name="excerpt" value="<?= e($page['excerpt'] ?? '') ?>">
  <label>Content format</label>
  <?php $fmt = $page['content_format'] ?? 'plain'; ?>
  <select name="content_format" id="content-format">
    <option value="plain" <?= $fmt === 'plain' ? 'selected' : '' ?>>plain (oddiy matn)</option>
    <option value="markdown" <?= $fmt === 'markdown' ? 'selected' : '' ?>>markdown</option>
    <option value="html" <?= $fmt === 'html' ? 'selected' : '' ?>>html (trusted admin — tegilmaydi)</option>
  </select>
  <label>Content</label>

  <div class="md-tools" data-md-tools hidden>
    <button type="button" class="btn secondary" data-md="divider">— Divider</button>
    <button type="button" class="btn secondary" data-md="section">▭ Bo‘lim ajratuvchi</button>
    <button type="button" class="btn secondary" data-md="image">🖼 Rasm qo‘shish</button>
    <button type="button" class="btn secondary" data-md="preview">👁 Preview</button>

    <div class="md-image-panel" data-md-image hidden>
      <input type="file" data-md-file accept="image/png,image/jpeg,image/gif,image/webp">
      <input type="text" data-md-alt placeholder="Alt matn (rasm tavsifi)">
      <input type="text" data-md-caption placeholder="Caption (ixtiyoriy)">
      <button type="button" class="btn" data-md-upload>Yuklash va kiritish</button>
      <span class="muted" data-md-status></span>
    </div>
  </div>

  <textarea name="content" id="page-content"><?= e($page['content'] ?? '') ?></textarea>
  <div class="md-preview card" data-md-preview hidden>
    <p class="muted">Markdown preview (mahalliy, taxminiy — haqiqiy render server tomonida):</p>
    <div class="content-body" data-md-preview-body></div>
  </div>

  <label>SEO title <span class="muted">(bo‘sh = title)</span></label>
  <input name="seo_title" value="<?= e($page['seo_title'] ?? '') ?>">
  <label>SEO description <span class="muted">(bo‘sh = excerpt)</span></label>
  <input name="seo_description" value="<?= e($page['seo_description'] ?? '') ?>">

  <div class="grid">
    <div>
      <label>Status</label>
      <select name="status">
        <?php $status = $page['status'] ?? 'published'; ?>
        <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>published</option>
        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>draft</option>
      </select>
    </div>
    <div>
      <label>Visibility</label>
      <?php $vis = $page['visibility'] ?? 'public'; ?>
      <select name="visibility">
        <option value="public" <?= $vis === 'public' ? 'selected' : '' ?>>public</option>
        <option value="private" <?= $vis === 'private' ? 'selected' : '' ?>>private (faqat admin)</option>
      </select>
    </div>
  </div>
  <label>Sort order</label>
  <input name="sort_order" type="number" value="<?= e($page['sort_order'] ?? 0) ?>">
  <label>Navbar ikonasi</label>
  <select name="icon">
    <?php $curIcon = $page['icon'] ?? 'doc'; foreach (array_keys(nav_icons()) as $ic): ?>
      <option value="<?= e($ic) ?>" <?= $curIcon === $ic ? 'selected' : '' ?>><?= e($ic) ?></option>
    <?php endforeach; ?>
  </select>
  <label><input type="checkbox" name="in_nav" value="1" <?= !empty($page['in_nav']) ? 'checked' : '' ?>> Navbarda ko‘rsatilsin</label>
  <p><button class="btn" type="submit">Saqlash</button></p>
</form>

<style>
  .md-tools { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin: 8px 0; }
  .md-tools .btn { padding: 7px 11px; font-size: 0.85rem; }
  .md-image-panel { flex-basis: 100%; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; border: 1px dashed #cbd5e1; border-radius: 8px; padding: 10px; }
  .md-image-panel input[type=text] { flex: 1 1 180px; width: auto; }
  .md-image-panel input[type=file] { flex: 1 1 220px; width: auto; }
  .md-preview { margin-top: 12px; }
  .md-preview img { max-width: 100%; border-radius: 8px; }
  .md-preview hr { border: 0; border-top: 2px solid #e5e7eb; margin: 18px 0; }
</style>
<script>
(function () {
  var fmt = document.getElementById('content-format');
  var tools = document.querySelector('[data-md-tools]');
  var ta = document.getElementById('page-content');
  if (!fmt || !tools || !ta) return;

  var form = ta.closest('form');
  var imagePanel = tools.querySelector('[data-md-image]');
  var preview = document.querySelector('[data-md-preview]');
  var previewBody = document.querySelector('[data-md-preview-body]');

  function syncVisibility() {
    var isMd = fmt.value === 'markdown';
    tools.hidden = !isMd;
    if (!isMd) { if (preview) preview.hidden = true; if (imagePanel) imagePanel.hidden = true; }
  }
  fmt.addEventListener('change', syncVisibility);
  syncVisibility();

  function insertAtCursor(text) {
    var start = ta.selectionStart || 0;
    var end = ta.selectionEnd || 0;
    var before = ta.value.slice(0, start);
    var after = ta.value.slice(end);
    // Atrofida bo'sh qator bo'lishini ta'minlaymiz
    var pre = (before && !before.endsWith('\n\n')) ? (before.endsWith('\n') ? '\n' : '\n\n') : '';
    var post = (after && !after.startsWith('\n')) ? '\n\n' : '\n';
    ta.value = before + pre + text + post + after;
    var pos = (before + pre + text).length;
    ta.focus();
    ta.setSelectionRange(pos, pos);
  }

  tools.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-md]');
    if (!btn) return;
    var action = btn.getAttribute('data-md');
    if (action === 'divider' || action === 'section') {
      insertAtCursor('---');
    } else if (action === 'image') {
      if (imagePanel) imagePanel.hidden = !imagePanel.hidden;
    } else if (action === 'preview') {
      togglePreview();
    }
  });

  /* ---------- rasm yuklash ---------- */
  var uploadBtn = tools.querySelector('[data-md-upload]');
  if (uploadBtn) uploadBtn.addEventListener('click', function () {
    var fileInput = tools.querySelector('[data-md-file]');
    var altInput = tools.querySelector('[data-md-alt]');
    var capInput = tools.querySelector('[data-md-caption]');
    var status = tools.querySelector('[data-md-status]');
    var token = form ? form.querySelector('[name=_csrf]') : null;
    if (!fileInput || !fileInput.files || !fileInput.files[0]) { if (status) status.textContent = 'Avval rasm tanlang.'; return; }

    var fd = new FormData();
    fd.append('image', fileInput.files[0]);
    if (token) fd.append('_csrf', token.value);
    if (status) status.textContent = 'Yuklanmoqda…';
    uploadBtn.disabled = true;

    fetch('/admin/pages/upload-image', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        uploadBtn.disabled = false;
        if (!res || !res.ok) { if (status) status.textContent = (res && res.error) || 'Xato.'; return; }
        var alt = (altInput && altInput.value.trim()) || 'rasm';
        var md = '![' + alt + '](' + res.url + ')';
        var cap = capInput && capInput.value.trim();
        if (cap) md += '\n\n*' + cap + '*';
        insertAtCursor(md);
        if (status) status.textContent = 'Kiritildi ✓';
        fileInput.value = ''; if (altInput) altInput.value = ''; if (capInput) capInput.value = '';
      })
      .catch(function () { uploadBtn.disabled = false; if (status) status.textContent = 'Tarmoq xatosi.'; });
  });

  /* ---------- mahalliy markdown preview (taxminiy) ---------- */
  function esc(s) { return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;'); }
  function renderInline(s) {
    s = esc(s);
    s = s.replace(/!\[([^\]]*)\]\(([^)\s]+)\)/g, function (m, a, u) {
      return /^(https?:|\/)/.test(u) ? '<img src="' + u + '" alt="' + a + '">' : a;
    });
    s = s.replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, function (m, t, u) {
      return /^(https?:|\/|#|mailto:)/.test(u) ? '<a href="' + u + '">' + t + '</a>' : t;
    });
    s = s.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
    s = s.replace(/(?<!\*)\*([^*\n]+)\*(?!\*)/g, '<em>$1</em>');
    s = s.replace(/`([^`]+)`/g, '<code>$1</code>');
    return s;
  }
  function renderMarkdown(text) {
    var lines = text.replace(/\r\n?/g, '\n').split('\n');
    var html = '', para = [];
    function flush() { if (para.length) { html += '<p>' + renderInline(para.join('\n')).replace(/\n/g, '<br>') + '</p>'; para = []; } }
    for (var i = 0; i < lines.length; i++) {
      var t = lines[i].trim();
      if (t === '') { flush(); continue; }
      if (/^(-{3,}|\*{3,}|_{3,})$/.test(t)) { flush(); html += '<hr>'; continue; }
      var h = t.match(/^(#{1,6})\s+(.*)$/);
      if (h) { flush(); var lv = h[1].length; html += '<h' + lv + '>' + renderInline(h[2]) + '</h' + lv + '>'; continue; }
      para.push(lines[i]);
    }
    flush();
    return html;
  }
  function togglePreview() {
    if (!preview || !previewBody) return;
    if (preview.hidden) { previewBody.innerHTML = renderMarkdown(ta.value); preview.hidden = false; }
    else { preview.hidden = true; }
  }
})();
</script>

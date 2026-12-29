<?php
use App\Core\Csrf;

$isEdit = !empty($isEdit);
$slug = (string) ($entry['slug'] ?? '');
$title = (string) ($entry['title'] ?? '');
$description = (string) ($entry['description'] ?? '');
$format = (string) ($entry['description_format'] ?? 'markdown');
$mode = (string) ($entry['mode'] ?? 'build');
$visibility = (string) ($entry['visibility'] ?? 'public');
$previewMode = (string) ($entry['preview_mode'] ?? 'safe');
$codeContent = (string) ($entry['code_content'] ?? '');
$codeFilename = (string) ($entry['code_filename'] ?? ($entry['file'] ?? ''));
$image = $entry['image'] ?? null;
$action = $isEdit ? '/admin/coding/update?slug=' . rawurlencode($slug) : '/admin/coding/store';
?>
<h1><?= $isEdit ? 'Coding entry tahrirlash' : 'Coding entry yaratish' ?></h1>
<?php if (!empty($errors)): ?><div class="errors"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

<form class="card" method="post" action="<?= e($action) ?>" enctype="multipart/form-data">
  <?= Csrf::field() ?>

  <label>Title</label>
  <input name="title" value="<?= e($title) ?>" required>

  <label>Slug</label>
  <?php if ($isEdit): ?>
    <input value="<?= e($slug) ?>" disabled>
    <p class="muted">Slug tahrirlanmaydi. O‘zgartirish kerak bo‘lsa, o‘chirib qayta yarating.</p>
  <?php else: ?>
    <input name="slug" value="<?= e($slug) ?>" placeholder="avtomatik (title'dan)">
  <?php endif; ?>

  <label>Description format</label>
  <select name="description_format" id="desc-format">
    <option value="markdown" <?= $format === 'markdown' ? 'selected' : '' ?>>Markdown</option>
    <option value="html" <?= $format === 'html' ? 'selected' : '' ?>>HTML</option>
  </select>

  <label>Description</label>
  <textarea name="description" id="desc-input" placeholder="Markdown yoki HTML..."><?= e($description) ?></textarea>
  <p>
    <button type="button" class="btn secondary" id="desc-preview-btn">Preview</button>
    <span class="muted">XSS himoyalangan — saqlashda tozalanadi.</span>
  </p>
  <div id="desc-preview" class="coding-admin-preview" hidden></div>

  <label>Kontent rejimi</label>
  <div class="mode-toggle">
    <label class="mode-opt"><input type="radio" name="mode" value="build" <?= $mode !== 'upload' ? 'checked' : '' ?>> Build (kod yozish)</label>
    <label class="mode-opt"><input type="radio" name="mode" value="upload" <?= $mode === 'upload' ? 'checked' : '' ?>> Upload (fayl yuklash)</label>
  </div>

  <div class="mode-panel" data-panel="build">
    <label>Fayl nomi</label>
    <input name="code_filename" value="<?= e($codeFilename) ?>" placeholder="masalan: weather-app.html, bot.py, main.cpp">
    <label>Kod</label>
    <textarea name="code" class="code-area" spellcheck="false" placeholder="// kodni shu yerga yozing"><?= e($codeContent) ?></textarea>
  </div>

  <div class="mode-panel" data-panel="upload">
    <label>Fayl yuklash</label>
    <input type="file" name="code_file">
    <p class="muted">Ruxsat: html, js, py, php, cpp, java, cs, go va boshqalar. Maks 1 MB.<?= $isEdit && $codeFilename !== '' ? ' Joriy: ' . e($codeFilename) . ' (yangi fayl yuklamasangiz saqlanadi).' : '' ?></p>
  </div>

  <label>Preview mode <span class="muted">(faqat HTML uchun)</span></label>
  <select name="preview_mode">
    <option value="safe" <?= $previewMode === 'safe' ? 'selected' : '' ?>>Safe — izolyatsiya (tavsiya)</option>
    <option value="none" <?= $previewMode === 'none' ? 'selected' : '' ?>>No preview — faqat rasm/logo</option>
  </select>
  <p class="muted">
    <strong>Safe:</strong> skript/canvas/audio ishlaydi, lekin localStorage/cookie/parent yo‘q — portfolio xavfsizligi.
    <strong>Trusted:</strong> to‘liq same-origin (localStorage, sessionStorage, fetch) — FAQAT o‘zingiz ishongan kod uchun.
    <strong>None:</strong> iframe yo‘q; rasm bo‘lsa rasm, aks holda til logosi (php/py/cpp va backend uchun).
  </p>

  <label>Visibility</label>
  <select name="visibility">
    <option value="public" <?= $visibility === 'public' ? 'selected' : '' ?>>public</option>
    <option value="private" <?= $visibility === 'private' ? 'selected' : '' ?>>private (faqat admin)</option>
  </select>

  <label>Optional rasm (card uchun)</label>
  <?php if ($image): ?>
    <div class="coding-admin-thumb"><img src="<?= e($image) ?>" alt="joriy rasm"></div>
    <label class="mode-opt"><input type="checkbox" name="remove_image" value="1"> Rasmni o‘chirish</label>
  <?php endif; ?>
  <input type="file" name="image" accept="image/*">
  <p class="muted">Rasm bo‘lsa — har doim rasm ko‘rsatiladi. Aks holda HTML→iframe, qolgani→til logosi. Maks 3 MB.</p>

  <p><button class="btn" type="submit">Saqlash &amp; build</button>
     <a class="btn secondary" href="/admin/coding">Bekor qilish</a></p>
</form>

<script>
(function () {
  // Build/Upload panellarini almashtirish
  var radios = document.querySelectorAll('input[name="mode"]');
  var panels = document.querySelectorAll('.mode-panel');
  function sync() {
    var mode = (document.querySelector('input[name="mode"]:checked') || {}).value || 'build';
    panels.forEach(function (p) { p.style.display = (p.dataset.panel === mode) ? '' : 'none'; });
  }
  radios.forEach(function (r) { r.addEventListener('change', sync); });
  sync();

  // Description preview (admin'ning o'z brauzeri — yengil ko'rinish)
  var fmt = document.getElementById('desc-format');
  var input = document.getElementById('desc-input');
  var box = document.getElementById('desc-preview');
  var btn = document.getElementById('desc-preview-btn');

  function escHtml(s) {
    return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
  }
  function miniMd(src) {
    var lines = escHtml(src).split(/\n/), out = [], list = null;
    function closeList() { if (list) { out.push('</' + list + '>'); list = null; } }
    lines.forEach(function (ln) {
      var m;
      if ((m = ln.match(/^(#{1,6})\s+(.*)$/))) { closeList(); out.push('<h' + m[1].length + '>' + inline(m[2]) + '</h' + m[1].length + '>'); }
      else if ((m = ln.match(/^[-*+]\s+(.*)$/))) { if (list !== 'ul') { closeList(); out.push('<ul>'); list = 'ul'; } out.push('<li>' + inline(m[1]) + '</li>'); }
      else if ((m = ln.match(/^\d+\.\s+(.*)$/))) { if (list !== 'ol') { closeList(); out.push('<ol>'); list = 'ol'; } out.push('<li>' + inline(m[1]) + '</li>'); }
      else if (ln.trim() === '') { closeList(); }
      else { closeList(); out.push('<p>' + inline(ln) + '</p>'); }
    });
    closeList();
    return out.join('');
  }
  function inline(s) {
    return s
      .replace(/`([^`]+)`/g, '<code>$1</code>')
      .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
      .replace(/\*([^*]+)\*/g, '<em>$1</em>')
      .replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, '<a href="$2">$1</a>');
  }
  function render() {
    box.hidden = false;
    if (fmt.value === 'html') { box.textContent = input.value; }
    else { box.innerHTML = miniMd(input.value); }
  }
  if (btn) btn.addEventListener('click', render);
})();
</script>

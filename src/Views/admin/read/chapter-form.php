<?php $edit=!empty($chapter['id']); ?>
<p><a href="/admin/read/chapters?work_id=<?= (int)$work['id'] ?>">← <?= e($work['title']) ?> boblari</a></p>
<h1><?= $edit?'Bobni tahrirlash':'Yangi bob' ?></h1>
<?php if ($errors): ?><div class="errors"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
<form class="card" method="post" action="<?= $edit ? '/admin/read/chapters/update?id='.(int)$chapter['id'] : '/admin/read/chapters/store' ?>">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="work_id" value="<?= (int)$work['id'] ?>">
  <label for="chapter-number">Bob raqami</label>
  <input id="chapter-number" name="chapter_no" type="number" min="1" max="10000" value="<?= (int)($chapter['chapter_no']??1) ?>" required>
  <label for="chapter-title">Bob sarlavhasi</label>
  <input id="chapter-title" name="title" value="<?= e($chapter['title']??'') ?>" required>
  <label for="chapter-format">Matn formati</label>
  <select id="chapter-format" name="content_format">
    <option value="markdown" <?= ($chapter['content_format']??'markdown')==='markdown'?'selected':'' ?>>Markdown</option>
    <option value="plain" <?= ($chapter['content_format']??'markdown')==='plain'?'selected':'' ?>>Oddiy matn</option>
  </select>
  <label for="chapter-content">Bob matni</label>
  <textarea id="chapter-content" name="content" style="min-height:420px;font-family:ui-monospace,monospace;line-height:1.6" required><?= e($chapter['content']??'') ?></textarea>
  <p class="muted">Saqlashda matn darhol shifrlanadi. Keyingi tahrir uchun shu serverdagi kalit kerak bo‘ladi. Kalitni GitHub'ga yuklamang.</p>
  <button class="btn" type="submit">Bobni saqlash</button>
  <a class="btn secondary" href="/admin/read/chapters?work_id=<?= (int)$work['id'] ?>">Bekor qilish</a>
</form>

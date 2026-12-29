<?php $edit=!empty($work['id']); ?>
<h1><?= $edit ? 'Asarni tahrirlash' : 'Yangi asar' ?></h1>
<?php if ($errors): ?><div class="errors"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
<form class="card" method="post" action="<?= $edit ? '/admin/read/update?id='.(int)$work['id'] : '/admin/read/store' ?>">
  <?= \App\Core\Csrf::field() ?>
  <label for="read-title">Asar nomi</label>
  <input id="read-title" name="title" value="<?= e($work['title']??'') ?>" placeholder="Tasodif" required>
  <label for="read-slug">Slug (bo‘sh bo‘lsa avtomatik)</label>
  <input id="read-slug" name="slug" value="<?= e($work['slug']??'') ?>" placeholder="tasodif">
  <label for="read-description">Qisqacha tavsif</label>
  <textarea id="read-description" name="description"><?= e($work['description']??'') ?></textarea>
  <label for="read-genre">Janr</label>
  <input id="read-genre" name="genre" value="<?= e($work['genre']??'') ?>" placeholder="Roman">
  <label for="read-cover">Muqova rasmi URL (ixtiyoriy)</label>
  <input id="read-cover" name="cover_image" value="<?= e($work['cover_image']??'') ?>" placeholder="/uploads/cover.webp">
  <div class="grid">
    <div>
      <label for="read-status">Holat</label>
      <select name="status" id="read-status">
        <option value="draft" <?= ($work['status']??'draft')==='draft'?'selected':'' ?>>Qoralama</option>
        <option value="published" <?= ($work['status']??'draft')==='published'?'selected':'' ?>>E’lon qilingan</option>
      </select>
    </div>
    <div>
      <label for="read-visibility">O‘qish rejimi</label>
      <select name="visibility" id="read-visibility">
        <option value="public" <?= ($work['visibility']??'public')==='public'?'selected':'' ?>>Public — bir martalik havola</option>
        <option value="private" <?= ($work['visibility']??'public')==='private'?'selected':'' ?>>Private — mobil + bir martalik kod</option>
      </select>
    </div>
  </div>
  <p class="muted">Asarni saqlaganingizdan so‘ng boblar qo‘shing. Matnning o‘zi bu yerda emas, alohida shifrlangan boblarda saqlanadi.</p>
  <button class="btn" type="submit">Saqlash</button>
  <a class="btn secondary" href="/admin/read">Bekor qilish</a>
</form>

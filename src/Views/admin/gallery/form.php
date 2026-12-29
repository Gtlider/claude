<?php $isEdit = !empty($item['id']); ?>
<h1><?= $isEdit ? 'Gallery media tahrirlash' : 'Gallery media yaratish' ?></h1>
<?php if (!empty($errors)): ?><div class="errors"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
<form class="card" method="post" action="<?= $isEdit ? '/admin/gallery/update?id=' . e($item['id']) : '/admin/gallery/store' ?>" enctype="multipart/form-data">
  <?= \App\Core\Csrf::field() ?>

  <label>Title</label>
  <input name="title" value="<?= e($item['title'] ?? '') ?>" required>

  <label>Description</label>
  <textarea name="description"><?= e($item['description'] ?? '') ?></textarea>

  <label>Media file</label>
  <?php if (!empty($item['file_path'])): ?>
    <p class="muted">Joriy: <?= e($item['file_path']) ?></p>
  <?php endif; ?>
  <input type="file" name="media_file" accept="image/*,video/*">

  <label>Tags (comma-separated)</label>
  <input name="tags" value="<?= e($item['tags'] ?? '') ?>">

  <div class="grid">
    <div>
      <label>Status</label>
      <?php $status = $item['status'] ?? 'draft'; ?>
      <select name="status">
        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>draft</option>
        <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>published</option>
      </select>
    </div>
    <div>
      <label>Visibility</label>
      <?php $vis = $item['visibility'] ?? 'public'; ?>
      <select name="visibility">
        <option value="public" <?= $vis === 'public' ? 'selected' : '' ?>>public</option>
        <option value="private" <?= $vis === 'private' ? 'selected' : '' ?>>private</option>
      </select>
    </div>
  </div>

  <label>Source type</label>
  <input name="source_type" value="<?= e($item['source_type'] ?? '') ?>" placeholder="camera, figma, external...">

  <label>Source URL</label>
  <input name="source_url" value="<?= e($item['source_url'] ?? '') ?>" placeholder="https://...">

  <p>
    <button class="btn" type="submit">Saqlash</button>
    <a class="btn secondary" href="/admin/gallery">Bekor qilish</a>
  </p>
</form>

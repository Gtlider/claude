<?php
$isEdit = !empty($project['id']);
$stackText = isset($project['stack']) ? implode(', ', $project['stack']) : '';
?>
<h1><?= $isEdit ? 'Project tahrirlash' : 'Project yaratish' ?></h1>
<?php if ($errors): ?><div class="errors"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
<form class="card" method="post" action="<?= $isEdit ? '/admin/projects/update?id=' . e($project['id']) : '/admin/projects/store' ?>">
  <?= \App\Core\Csrf::field() ?>
  <label>Title</label>
  <input name="title" value="<?= e($project['title'] ?? '') ?>" required>
  <label>Code</label>
  <input name="code" value="<?= e($project['code'] ?? '') ?>" placeholder="avtomatik">
  <label>Slug</label>
  <input name="slug" value="<?= e($project['slug'] ?? '') ?>" placeholder="avtomatik">
  <label>Tagline</label>
  <input name="tagline" value="<?= e($project['tagline'] ?? '') ?>">
  <label>Description</label>
  <textarea name="description"><?= e($project['description'] ?? '') ?></textarea>
  <label>Stack (comma-separated)</label>
  <input name="stack" value="<?= e($stackText) ?>">
  <label>Year</label>
  <input name="year" type="number" value="<?= e($project['year'] ?? date('Y')) ?>">
  <label>Demo URL</label>
  <input name="demo_url" value="<?= e($project['demo_url'] ?? '') ?>">
  <label>Code URL</label>
  <input name="code_url" value="<?= e($project['code_url'] ?? '') ?>">
  <div class="grid">
    <div><label>Galaxy X</label><input name="galaxy_x" type="number" step="0.1" value="<?= e($project['galaxy_x'] ?? 0) ?>"></div>
    <div><label>Galaxy Y</label><input name="galaxy_y" type="number" step="0.1" value="<?= e($project['galaxy_y'] ?? 0) ?>"></div>
    <div><label>Galaxy Z</label><input name="galaxy_z" type="number" step="0.1" value="<?= e($project['galaxy_z'] ?? -8) ?>"></div>
  </div>
  <label>Status</label>
  <?php $status = $project['status'] ?? 'published'; ?>
  <select name="status">
    <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>published</option>
    <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>draft</option>
  </select>
  <label>Sort order</label>
  <input name="sort_order" type="number" value="<?= e($project['sort_order'] ?? 0) ?>">
  <p><button class="btn" type="submit">Saqlash</button></p>
</form>

<?php $isEdit = !empty($post['id']); ?>
<h1><?= $isEdit ? 'Blog post tahrirlash' : 'Blog post yaratish' ?></h1>
<?php if (!empty($errors)): ?><div class="errors"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
<form class="card" method="post" action="<?= $isEdit ? '/admin/blog/update?id=' . e($post['id']) : '/admin/blog/store' ?>" enctype="multipart/form-data">
  <?= \App\Core\Csrf::field() ?>

  <label>Title</label>
  <input name="title" value="<?= e($post['title'] ?? '') ?>" required>

  <label>Slug</label>
  <input name="slug" value="<?= e($post['slug'] ?? '') ?>" placeholder="avtomatik">

  <label>Description</label>
  <textarea name="description"><?= e($post['description'] ?? '') ?></textarea>

  <label>Content format</label>
  <?php $fmt = $post['content_format'] ?? 'plain'; ?>
  <select name="content_format">
    <option value="plain" <?= $fmt === 'plain' ? 'selected' : '' ?>>plain</option>
    <option value="markdown" <?= $fmt === 'markdown' ? 'selected' : '' ?>>markdown</option>
    <option value="html" <?= $fmt === 'html' ? 'selected' : '' ?>>html (trusted admin)</option>
  </select>

  <label>Content</label>
  <textarea name="content"><?= e($post['content'] ?? '') ?></textarea>

  <label>Cover image</label>
  <?php if (!empty($post['cover_image'])): ?>
    <p class="muted">Joriy: <?= e($post['cover_image']) ?></p>
  <?php endif; ?>
  <input type="file" name="cover_image_file" accept="image/*">

  <label>Tags (comma-separated)</label>
  <input name="tags" value="<?= e($post['tags'] ?? '') ?>">

  <label>SEO title</label>
  <input name="seo_title" value="<?= e($post['seo_title'] ?? '') ?>">

  <label>SEO description</label>
  <input name="seo_description" value="<?= e($post['seo_description'] ?? '') ?>">

  <div class="grid">
    <div>
      <label>Status</label>
      <?php $status = $post['status'] ?? 'draft'; ?>
      <select name="status">
        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>draft</option>
        <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>published</option>
      </select>
    </div>
    <div>
      <label>Visibility</label>
      <?php $vis = $post['visibility'] ?? 'public'; ?>
      <select name="visibility">
        <option value="public" <?= $vis === 'public' ? 'selected' : '' ?>>public</option>
        <option value="private" <?= $vis === 'private' ? 'selected' : '' ?>>private</option>
      </select>
    </div>
  </div>

  <p>
    <button class="btn" type="submit">Saqlash</button>
    <a class="btn secondary" href="/admin/blog">Bekor qilish</a>
  </p>
</form>

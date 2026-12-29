<div class="admin-top">
  <h1>Gallery</h1>
  <a class="btn" href="/admin/gallery/create">Yangi media</a>
</div>
<?php if (empty($items)): ?>
  <p class="muted">Hozircha media yo‘q.</p>
<?php else: ?>
<table>
  <thead><tr><th>Title</th><th>Type</th><th>Status</th><th>Visibility</th><th>File</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($items as $item): ?>
      <tr>
        <td><?= e($item['title']) ?></td>
        <td><?= e($item['media_type']) ?></td>
        <td><?= e($item['status']) ?></td>
        <td><?= e($item['visibility']) ?></td>
        <td><a href="<?= e($item['file_path']) ?>" target="_blank" rel="noopener"><?= e($item['file_path']) ?></a></td>
        <td>
          <a class="btn secondary" href="/admin/gallery/edit?id=<?= e($item['id']) ?>">Edit</a>
          <form class="inline" method="post" action="/admin/gallery/delete?id=<?= e($item['id']) ?>" onsubmit="return confirm('O‘chirasizmi?')">
            <?= \App\Core\Csrf::field() ?>
            <button class="btn danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

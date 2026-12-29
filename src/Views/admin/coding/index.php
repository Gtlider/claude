<?php use App\Support\CodingFiles; ?>
<div class="admin-top">
  <h1>Coding</h1>
  <a class="btn" href="/admin/coding/create">Yangi entry</a>
</div>
<?php if (empty($entries)): ?>
  <p class="muted">Hozircha entry yo‘q. <a href="/admin/coding/create">Birinchisini yarating.</a></p>
<?php else: ?>
<table>
  <thead><tr><th>Title</th><th>Slug</th><th>Fayl</th><th>Til</th><th>Rejim</th><th>Visibility</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($entries as $entry): ?>
      <tr>
        <td><a href="/coding/<?= e($entry['slug']) ?>" target="_blank" rel="noopener"><?= e($entry['title']) ?></a></td>
        <td><?= e($entry['slug']) ?></td>
        <td><?= e($entry['file'] ?? '—') ?></td>
        <td><?= e($entry['language'] ?? '—') ?></td>
        <td><?= e($entry['mode'] ?? '—') ?></td>
        <td><?= e($entry['visibility'] ?? 'public') ?></td>
        <td>
          <a class="btn secondary" href="/admin/coding/edit?slug=<?= e(rawurlencode($entry['slug'])) ?>">Edit</a>
          <form class="inline" method="post" action="/admin/coding/delete?slug=<?= e(rawurlencode($entry['slug'])) ?>" onsubmit="return confirm('O‘chirasizmi? Fayllar ham o‘chadi.')">
            <?= \App\Core\Csrf::field() ?>
            <button class="btn danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<div class="admin-top">
  <h1>Pages</h1>
  <a class="btn" href="/admin/pages/create">Yangi page</a>
</div>
<table>
  <thead><tr><th>Title</th><th>Slug</th><th>Status</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($pages as $page): ?>
      <tr>
        <td><?= e($page['title']) ?></td>
        <td><a href="/<?= e($page['slug']) ?>" target="_blank"><?= e($page['slug']) ?></a></td>
        <td><?= e($page['status']) ?></td>
        <td>
          <a class="btn secondary" href="/admin/pages/edit?id=<?= e($page['id']) ?>">Edit</a>
          <form class="inline" method="post" action="/admin/pages/delete?id=<?= e($page['id']) ?>" onsubmit="return confirm('O‘chirasizmi?')">
            <?= \App\Core\Csrf::field() ?>
            <button class="btn danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

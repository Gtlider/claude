<div class="admin-top">
  <h1>Projects</h1>
  <a class="btn" href="/admin/projects/create">Yangi project</a>
</div>
<table>
  <thead><tr><th>Title</th><th>Code</th><th>Status</th><th>Stack</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($projects as $project): ?>
      <tr>
        <td><a href="/project/<?= e($project['slug']) ?>" target="_blank"><?= e($project['title']) ?></a></td>
        <td><?= e($project['code']) ?></td>
        <td><?= e($project['status']) ?></td>
        <td><?= e(implode(', ', $project['stack'])) ?></td>
        <td>
          <a class="btn secondary" href="/admin/projects/edit?id=<?= e($project['id']) ?>">Edit</a>
          <form class="inline" method="post" action="/admin/projects/delete?id=<?= e($project['id']) ?>" onsubmit="return confirm('O‘chirasizmi?')">
            <?= \App\Core\Csrf::field() ?>
            <button class="btn danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

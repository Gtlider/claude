<div class="admin-top">
  <h1>Comments</h1>
  <span class="muted"><?= e(count($comments)) ?> ta (oxirgi 200)</span>
</div>
<p class="admin-nav">
  <?php foreach (['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'spam' => 'Spam', 'deleted' => 'Deleted'] as $key => $label): ?>
    <a class="<?= ($status ?? 'all') === $key ? 'btn secondary' : 'btn' ?>" href="/admin/comments?status=<?= e($key) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</p>
<?php if (empty($comments)): ?>
  <p class="muted">Hozircha izoh yo‘q.</p>
<?php else: ?>
<table>
  <thead><tr><th>Target</th><th>Reply?</th><th>Status</th><th>Ism</th><th>Matn</th><th>Sana</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($comments as $c): ?>
      <tr>
        <td><?= e($c['target_type']) ?> #<?= e($c['target_id']) ?></td>
        <td><?= $c['parent_id'] ? 'reply →' . e($c['parent_id']) : 'root' ?></td>
        <td><?= e($c['status'] ?? 'pending') ?></td>
        <td><?= e($c['name']) ?></td>
        <?php $full = (string) $c['description']; $snip = preg_match('/^.{0,90}/su', $full, $m) === 1 ? $m[0] : $full; ?>
        <td><?= e($snip) ?><?= strlen($snip) < strlen($full) ? '…' : '' ?></td>
        <td class="muted"><?= e(substr((string) $c['created_at'], 0, 10)) ?></td>
        <td>
          <form class="inline" method="post" action="/admin/comments/status?id=<?= e($c['id']) ?>&status=approved&filter=<?= e($status ?? 'all') ?>">
            <?= \App\Core\Csrf::field() ?>
            <button class="btn" type="submit">Approve</button>
          </form>
          <form class="inline" method="post" action="/admin/comments/status?id=<?= e($c['id']) ?>&status=spam&filter=<?= e($status ?? 'all') ?>">
            <?= \App\Core\Csrf::field() ?>
            <button class="btn secondary" type="submit">Reject</button>
          </form>
          <form class="inline" method="post" action="/admin/comments/delete?id=<?= e($c['id']) ?>" onsubmit="return confirm('O‘chirasizmi? Replylari ham yashiriladi.')">
            <?= \App\Core\Csrf::field() ?>
            <button class="btn danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

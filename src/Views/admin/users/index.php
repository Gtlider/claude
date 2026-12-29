<?php
/** @var array $users */
use App\Core\Auth;
?>
<div class="admin-top">
  <h1>Admin users</h1>
  <a class="btn" href="/admin/users/create">Yangi admin</a>
</div>
<p class="muted">Bu yerda admin loginlari, username va parollarini boshqarasiz. Parolni o‘zgartirish uchun adminni tahrirlang.</p>
<table>
  <thead><tr><th>ID</th><th>Name</th><th>Username</th><th>Email</th><th>Yaratilgan</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><?= e((string) $u['id']) ?><?= (int) $u['id'] === Auth::id() ? ' <span class="muted">(siz)</span>' : '' ?></td>
        <td><?= e((string) ($u['name'] ?? '')) ?></td>
        <td><code><?= e((string) ($u['username'] ?? '—')) ?></code></td>
        <td><?= e((string) ($u['email'] ?? '')) ?></td>
        <td class="muted"><?= e((string) ($u['created_at'] ?? '')) ?></td>
        <td>
          <a class="btn secondary" href="/admin/users/edit?id=<?= e((string) $u['id']) ?>">Edit</a>
          <?php if ((int) $u['id'] !== Auth::id()): ?>
            <form class="inline" method="post" action="/admin/users/delete?id=<?= e((string) $u['id']) ?>" onsubmit="return confirm('Bu adminni o‘chirasizmi?')">
              <?= \App\Core\Csrf::field() ?>
              <button class="btn danger" type="submit">Delete</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

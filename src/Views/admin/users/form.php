<?php
/** @var array|null $user */
/** @var array $errors */
/** @var bool $isEdit */
$action = $isEdit
    ? '/admin/users/update?id=' . e((string) $user['id'])
    : '/admin/users/store';
$val = static fn (string $key) => e((string) ($user[$key] ?? ''));
?>
<h1><?= $isEdit ? 'Admin tahrirlash' : 'Admin yaratish' ?></h1>
<p class="muted"><a href="/admin/users">← Admin users</a></p>
<?php if ($errors): ?><div class="errors"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

<form class="card" method="post" action="<?= $action ?>" style="max-width:520px;">
  <?= \App\Core\Csrf::field() ?>

  <label>Name <span class="muted">(majburiy)</span></label>
  <input name="name" value="<?= $val('name') ?>" required>

  <label>Username <span class="muted">(faqat a-z, 0-9, defis; login uchun)</span></label>
  <input name="username" value="<?= $val('username') ?>" placeholder="masalan: admin" required>

  <label>Email <span class="muted">(login uchun ham ishlatiladi)</span></label>
  <input name="email" type="email" value="<?= $val('email') ?>" required>

  <label>Parol <span class="muted"><?= $isEdit ? '(bo‘sh qoldiring — o‘zgarmaydi)' : '(kamida 8 belgi)' ?></span></label>
  <input name="password" type="password" autocomplete="new-password" <?= $isEdit ? '' : 'required' ?> placeholder="<?= $isEdit ? 'Yangi parol (ixtiyoriy)' : '' ?>">

  <p style="margin-top:18px;">
    <button class="btn" type="submit">Saqlash</button>
    <a class="btn secondary" href="/admin/users">Bekor qilish</a>
  </p>
</form>

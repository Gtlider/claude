<div class="card" style="max-width:420px;margin:60px auto;">
  <h1>Admin login</h1>
  <?php if ($error): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
  <form method="post" action="/admin/login">
    <?= \App\Core\Csrf::field() ?>
    <label for="login">Username yoki email</label>
    <input id="login" name="login" type="text" autocomplete="username" required>
    <label for="password">Parol</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>
    <p><button class="btn" type="submit">Kirish</button></p>
  </form>
</div>

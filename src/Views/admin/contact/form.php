<?php
/** @var array $contact */
/** @var array $errors */
$v = static fn (string $key) => e((string) ($contact[$key] ?? ''));
$enabled = (string) ($contact['home_contact_enabled'] ?? '1') === '1';
?>
<h1>Home — Kontakt bo‘limi</h1>
<p class="muted">Bosh sahifadagi <a href="/#kontakt" target="_blank" rel="noopener">#kontakt</a> bo‘limini shu yerdan tahrirlaysiz. “O‘chirish” bo‘limni saytdan yashiradi (ma’lumot saqlanadi).</p>
<?php if ($errors): ?><div class="errors"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

<form class="card" method="post" action="/admin/contact/update">
  <?= \App\Core\Csrf::field() ?>

  <label class="mode-opt"><input type="checkbox" name="home_contact_enabled" value="1" <?= $enabled ? 'checked' : '' ?>> Bo‘lim saytda ko‘rsatilsin</label>

  <div class="grid">
    <div>
      <label>Kicker <span class="muted">(kichik sarlavha)</span></label>
      <input name="home_contact_kicker" value="<?= $v('home_contact_kicker') ?>">
    </div>
    <div>
      <label>Title <span class="muted">(majburiy)</span></label>
      <input name="home_contact_title" value="<?= $v('home_contact_title') ?>" required>
    </div>
  </div>

  <hr style="margin:22px 0;border:0;border-top:1px solid #e5e7eb;">
  <h2 style="font-size:1.05rem;">Email</h2>
  <div class="grid">
    <div>
      <label>Label</label>
      <input name="home_contact_email_label" value="<?= $v('home_contact_email_label') ?>">
    </div>
    <div>
      <label>Email manzil <span class="muted">(bo‘sh = ko‘rsatilmaydi)</span></label>
      <input name="home_contact_email" type="email" value="<?= $v('home_contact_email') ?>">
    </div>
  </div>

  <hr style="margin:22px 0;border:0;border-top:1px solid #e5e7eb;">
  <h2 style="font-size:1.05rem;">Telegram</h2>
  <div class="grid">
    <div>
      <label>Label</label>
      <input name="home_contact_telegram_label" value="<?= $v('home_contact_telegram_label') ?>">
    </div>
    <div>
      <label>Ko‘rinadigan matn</label>
      <input name="home_contact_telegram_text" value="<?= $v('home_contact_telegram_text') ?>" placeholder="@username">
    </div>
    <div>
      <label>URL</label>
      <input name="home_contact_telegram_url" value="<?= $v('home_contact_telegram_url') ?>" placeholder="https://t.me/username">
    </div>
  </div>

  <hr style="margin:22px 0;border:0;border-top:1px solid #e5e7eb;">
  <h2 style="font-size:1.05rem;">GitHub</h2>
  <div class="grid">
    <div>
      <label>Label</label>
      <input name="home_contact_github_label" value="<?= $v('home_contact_github_label') ?>">
    </div>
    <div>
      <label>Ko‘rinadigan matn</label>
      <input name="home_contact_github_text" value="<?= $v('home_contact_github_text') ?>" placeholder="github.com/username">
    </div>
    <div>
      <label>URL</label>
      <input name="home_contact_github_url" value="<?= $v('home_contact_github_url') ?>" placeholder="https://github.com/username">
    </div>
  </div>

  <label>Izoh (note)</label>
  <input name="home_contact_note" value="<?= $v('home_contact_note') ?>" placeholder="Eng tez javob - Telegram.">

  <p style="margin-top:18px;"><button class="btn" type="submit">Saqlash</button></p>
</form>

<form class="card" method="post" action="/admin/contact/delete" style="border-color:#fecaca;" onsubmit="return confirm('Kontakt bo‘limini saytdan o‘chirib (yashirib) qo‘yamizmi?');">
  <?= \App\Core\Csrf::field() ?>
  <p class="muted" style="margin:0 0 10px;">Bo‘limni saytdan yashirish (ma’lumotlar bazada saqlanadi, keyin qayta yoqsa bo‘ladi).</p>
  <button class="btn danger" type="submit">Kontakt bo‘limini o‘chirish (yashirish)</button>
</form>

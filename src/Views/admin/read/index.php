<h1>Asarlar / Read</h1>
<p class="muted">Blogdan mustaqil kutubxona: roman, qissa va boshqa yirik asarlar. Bob matnlari serverda shifrlanadi.</p>
<p><a class="btn" href="/admin/read/create">+ Yangi asar</a> <a class="btn secondary" href="/read" target="_blank" rel="noopener">Katalogni ko‘rish</a></p>

<?php if (is_array($generated ?? null)): ?>
  <section class="card" role="alert" style="border:2px solid #2563eb;margin:18px 0">
    <h2><?= e($generated['title']) ?> — yangi bir martalik kod</h2>
    <p><strong style="font-size:1.35rem;letter-spacing:.15em"><?= e($generated['code']) ?></strong></p>
    <p class="muted">Kod faqat shu sahifada bir marta ko‘rinadi. Nusxalab, o‘quvchiga alohida yuboring. <?= e($generated['expires']) ?> amal qiladi; birinchi muvaffaqiyatli ishlatilganda o‘chadi.</p>
  </section>
<?php endif; ?>

<?php if (!$works): ?>
  <div class="card">Hozircha asar yo‘q. Yuqoridagi tugma orqali birinchisini kiriting.</div>
<?php else: ?>
  <div style="overflow-x:auto">
    <table>
      <thead><tr><th>Asar</th><th>Rejim</th><th>Holat</th><th>Boshqaruv</th></tr></thead>
      <tbody>
      <?php foreach ($works as $work): ?>
        <tr>
          <td><strong><?= e($work['title']) ?></strong><div class="muted">/read/<?= e($work['slug']) ?></div></td>
          <td><?= $work['visibility']==='private' ? '🔒 Private' : '🌐 Public' ?>
          </td>
          <td><?= e($work['status']) ?></td>
          <td>
            <a class="btn secondary" href="/admin/read/chapters?work_id=<?= (int)$work['id'] ?>">Boblar</a>
            <a class="btn secondary" href="/admin/read/edit?id=<?= (int)$work['id'] ?>">Tahrirlash</a>
            <?php if ($work['visibility']==='private'): ?>
              <form class="inline" method="post" action="/admin/read/codes/new?id=<?= (int)$work['id'] ?>">
                <?= \App\Core\Csrf::field() ?>
                <button class="btn" type="submit">Kod yaratish</button>
              </form>
              <form class="inline" method="post" action="/admin/read/codes/revoke?id=<?= (int)$work['id'] ?>" onsubmit="return confirm('Barcha kodlar va joriy o‘qish sessiyalari bekor qilinsinmi?')">
                <?= \App\Core\Csrf::field() ?>
                <button class="btn secondary" type="submit">Kodlarni bekor qilish</button>
              </form>
            <?php endif; ?>
            <form class="inline" method="post" action="/admin/read/delete?id=<?= (int)$work['id'] ?>" onsubmit="return confirm('Asar va uning barcha boblari o‘chirilsinmi?')">
              <?= \App\Core\Csrf::field() ?>
              <button class="btn danger" type="submit">O‘chirish</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

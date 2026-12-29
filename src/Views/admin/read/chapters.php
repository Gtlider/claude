<p><a href="/admin/read">← Asarlar</a></p>
<h1><?= e($work['title']) ?> — boblar</h1>
<p class="muted">Matnlar SQLite'da AES-256-GCM orqali shifrlangan ko‘rinishda saqlanadi. Tahrirlash uchun serverda READ_ENCRYPTION_KEY bo‘lishi shart.</p>
<p><a class="btn" href="/admin/read/chapters/create?work_id=<?= (int)$work['id'] ?>">+ Bob qo‘shish</a> <a class="btn secondary" href="/admin/read/edit?id=<?= (int)$work['id'] ?>">Asar sozlamalari</a></p>
<?php if (!$chapters): ?>
  <div class="card">Bu asarga hali bob qo‘shilmagan.</div>
<?php else: ?>
  <table>
    <thead><tr><th>№</th><th>Bob nomi</th><th>Harakatlar</th></tr></thead>
    <tbody>
      <?php foreach($chapters as $chapter): ?>
        <tr>
          <td><?= (int)$chapter['chapter_no'] ?></td>
          <td><?= e($chapter['title']) ?></td>
          <td>
            <a class="btn secondary" href="/admin/read/chapters/edit?id=<?= (int)$chapter['id'] ?>">Tahrirlash</a>
            <form class="inline" method="post" action="/admin/read/chapters/delete?id=<?= (int)$chapter['id'] ?>" onsubmit="return confirm('Bobni o‘chirasizmi?')">
              <?= \App\Core\Csrf::field() ?>
              <button class="btn danger" type="submit">O‘chirish</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

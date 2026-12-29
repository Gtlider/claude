<main class="read-root">
  <section class="read-intro">
    <p class="read-overline">DN / LIBRARY</p>
    <h1>Asarlar<span>.</span></h1>
    <p>Qisqa fikrlar blogda. Bu yerda esa hikoyalar, qissalar va romanlar — bobma-bob o‘qiladigan katta dunyolar.</p>
    <?php if ($readError): ?><div class="read-alert" role="alert"><?= e($readError) ?></div><?php endif; ?>
  </section>

  <?php if (!$works): ?>
    <p class="read-empty">Hozircha e’lon qilingan asarlar yo‘q.</p>
  <?php else: ?>
    <section class="read-grid" aria-label="Asarlar katalogi">
    <?php foreach ($works as $work): ?>
      <article class="read-card">
        <div class="read-card-cover">
          <?php if (!empty($work['cover_image'])): ?>
            <img src="<?= e($work['cover_image']) ?>" alt="" loading="lazy" decoding="async">
          <?php else: ?>
            <div class="read-card-monogram" aria-hidden="true"><?= e(preg_match('/^./us', (string)$work['title'], $letter) ? $letter[0] : '✦') ?></div>
          <?php endif; ?>
          <span class="read-card-label"><?= $work['visibility']==='private' ? 'PRIVATE' : 'LIBRARY' ?></span>
        </div>
        <div class="read-card-body">
          <p class="read-genre"><?= e($work['genre']?:'Asar') ?></p>
          <h2><?= e($work['title']) ?></h2>
          <p><?= e($work['description']?:'Bobma-bob o‘qiladigan asar.') ?></p>
          <form method="post" action="/read/open" class="read-open-form">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="slug" value="<?= e($work['slug']) ?>">
            <?php if ($work['visibility']==='private'): ?>
              <label for="read-code-<?= (int)$work['id'] ?>">Bir martalik tasdiqlash kodi</label>
              <input id="read-code-<?= (int)$work['id'] ?>" name="code" type="text" placeholder="14 belgili kod" pattern="[A-Fa-f0-9]{14}" autocomplete="off" autocapitalize="characters" required>
              <small>Faqat Android va iOS qurilmalarida</small>
            <?php endif; ?>
            <button type="submit"><?= $work['visibility']==='private' ? 'Kod bilan ochish' : 'O‘qishni boshlash' ?> <span aria-hidden="true">↗</span></button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
    </section>
  <?php endif; ?>
</main>

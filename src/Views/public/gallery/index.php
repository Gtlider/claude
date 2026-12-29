<main>
  <section class="section gallery-section">
    <p class="section-kicker">Galereya</p>
    <h1>Media galereya</h1>
    <p class="section-lead">Loyihalar jarayoni va interfeys tasvirlari.</p>

    <?php if (empty($items)): ?>
      <div class="empty-state">
        <h2>Galereya hali kuratsiya qilinmoqda</h2>
        <p class="muted">Hozircha tasvirlar yo'q. Loyihalar bo'limida ishlar haqida batafsil ma'lumot bor.</p>
        <a class="btn btn-primary" href="/#loyihalar">Loyihalarni ko'rish</a>
      </div>
    <?php else: ?>
      <div class="gallery-masonry">
        <?php foreach ($items as $item): ?>
          <article class="gallery-tile" id="media-<?= e($item['id']) ?>">
            <button type="button" class="gallery-open" data-gallery-open="<?= e($item['id']) ?>">
              <?php if (($item['media_type'] ?? '') === 'video'): ?>
                <video src="<?= e($item['file_path']) ?>" muted preload="metadata"></video>
              <?php else: ?>
                <img src="<?= e($item['file_path']) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
              <?php endif; ?>
              <span><?= e($item['title']) ?></span>
            </button>
          </article>
        <?php endforeach; ?>
      </div>

      <?php foreach ($items as $item): ?>
        <dialog class="gallery-dialog" id="gallery-dialog-<?= e($item['id']) ?>">
          <button class="comments-dialog-close" type="button" data-gallery-close aria-label="Yopish">x</button>
          <div class="gallery-dialog-body">
            <div class="gallery-large">
              <?php if (($item['media_type'] ?? '') === 'video'): ?>
                <video src="<?= e($item['file_path']) ?>" controls preload="metadata"></video>
              <?php else: ?>
                <img src="<?= e($item['file_path']) ?>" alt="<?= e($item['title']) ?>" loading="lazy">
              <?php endif; ?>
            </div>
            <div class="gallery-meta">
              <h2><?= e($item['title']) ?></h2>
              <?php if (!empty($item['description'])): ?><p><?= e($item['description']) ?></p><?php endif; ?>
              <?php if (!empty($item['tags_list'])): ?>
                <ul class="plate-stack">
                  <?php foreach ($item['tags_list'] as $tag): ?><li><?= e($tag) ?></li><?php endforeach; ?>
                </ul>
              <?php endif; ?>
              <?php $sourceUrl = safe_url($item['source_url'] ?? ''); ?>
              <?php if (!empty($item['source_type']) || $sourceUrl !== ''): ?>
                <p class="muted">
                  Manba: <?= e($item['source_type'] ?? 'external') ?>
                  <?php if ($sourceUrl !== ''): ?><a href="<?= e($sourceUrl) ?>" target="_blank" rel="noopener">link</a><?php endif; ?>
                </p>
              <?php endif; ?>
            </div>
          </div>
          <?php $commentTarget = ['type' => 'gallery_media', 'id' => (int) $item['id']]; require base_path('src/Views/public/partials/comments.php'); ?>
        </dialog>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
  <?php
  // Media izohlari layout'dagi sahifa izohi o'rnini egallamasin.
  unset($commentTarget);
  ?>
</main>
<script>
(function () {
  document.querySelectorAll('[data-gallery-open]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var d = document.getElementById('gallery-dialog-' + btn.dataset.galleryOpen);
      if (d && !d.open) d.showModal();
    });
  });
  document.querySelectorAll('[data-gallery-close]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var d = btn.closest('dialog');
      if (d) d.close();
    });
  });
})();
</script>

<main>
  <section class="section page-section">
    <h1><?= e($page['title']) ?></h1>
    <?php if ($page['excerpt']): ?><p class="section-lead"><?= e($page['excerpt']) ?></p><?php endif; ?>
    <div class="content-body">
      <?= $contentHtml ?? nl2br(e($page['content'])) ?>
    </div>
  </section>
  <?php if (!empty($commentTarget)) { require base_path('src/Views/public/partials/comments.php'); } ?>
</main>

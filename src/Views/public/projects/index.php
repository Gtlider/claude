<main>
  <section class="section projects-section">
    <p class="section-kicker">Loyihalar</p>
    <h1>Qurilgan tizimlar</h1>
    <p class="section-lead">Har bir loyiha uchun alohida case study, texnologiyalar va mavjud bo‘lsa jonli demo berilgan.</p>
    <?php if (empty($projects)): ?>
      <p class="muted">Hozircha e’lon qilingan loyiha yo‘q.</p>
    <?php else: ?>
      <div class="projects-index-grid">
        <?php foreach ($projects as $project):
          $href = '/project/' . rawurlencode((string) $project['slug']);
          $demo = safe_url($project['demo_url'] ?? '');
          $source = project_source_url($project['code_url'] ?? '');
        ?>
          <article class="projects-index-card">
            <p class="showcase-eyebrow"><?= e((string) $project['year']) ?> · <?= e((string) $project['code']) ?></p>
            <h2><a href="<?= e($href) ?>"><?= e($project['title']) ?></a></h2>
            <p class="project-index-tagline"><?= e($project['tagline']) ?></p>
            <p><?= e($project['description']) ?></p>
            <div class="showcase-tags">
              <?php foreach (array_slice((array) $project['stack'], 0, 4) as $stack): ?>
                <span><?= e((string) $stack) ?></span>
              <?php endforeach; ?>
            </div>
            <div class="projects-index-actions">
              <a href="<?= e($href) ?>">Batafsil →</a>
              <?php if ($demo !== ''): ?><a href="<?= e($demo) ?>" target="_blank" rel="noopener noreferrer">Demo ↗</a><?php endif; ?>
              <?php if ($source !== ''): ?><a href="<?= e($source) ?>" target="_blank" rel="noopener noreferrer">Kod ↗</a><?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>

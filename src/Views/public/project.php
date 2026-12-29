<main>
  <section class="section project-hero">
    <p class="section-kicker">Case study</p>
    <a class="coding-back" href="/#loyihalar">Back to projects</a>
    <h1><?= e($project['title']) ?></h1>
    <p class="section-lead"><?= e($project['tagline']) ?> · <?= e($project['year']) ?></p>

    <div class="project-brief">
      <div>
        <p><?= e($project['description']) ?></p>
        <ul class="plate-stack">
          <?php foreach ($project['stack'] as $stack): ?><li><?= e($stack) ?></li><?php endforeach; ?>
        </ul>
        <div class="plate-links">
          <?php $demoUrl = safe_url($project['demo_url'] ?? ''); $repo = $caseStudy['repository'] ?? ['url' => '', 'label' => '']; ?>
          <?php if ($demoUrl): ?><a href="<?= e($demoUrl) ?>" target="_blank" rel="noopener">Demo</a><?php endif; ?>
          <?php if (!empty($repo['url'])): ?><a href="<?= e($repo['url']) ?>" target="_blank" rel="noopener">Public source</a><?php endif; ?>
        </div>
      </div>
      <div class="case-summary" aria-label="Project summary">
        <?php foreach (($caseStudy['summary'] ?? []) as $label => $value): ?>
          <div>
            <span><?= e((string) $label) ?></span>
            <strong><?= e((string) $value) ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section case-study">
    <div class="case-note">
      <strong><?= e($caseStudy['role'] ?? 'Engineering project') ?></strong>
      <span><?= e($caseStudy['evidence'] ?? '') ?></span>
    </div>

    <?php foreach (($caseStudy['sections'] ?? []) as $heading => $body): ?>
      <article class="case-section">
        <h2><?= e((string) $heading) ?></h2>
        <p><?= e((string) $body) ?></p>
      </article>
    <?php endforeach; ?>

    <article class="case-section repository-status">
      <h2>Repository</h2>
      <?php $repo = $caseStudy['repository'] ?? ['label' => '', 'url' => '', 'note' => '']; ?>
      <p><strong><?= e((string) ($repo['label'] ?? '')) ?></strong></p>
      <?php if (!empty($repo['url'])): ?>
        <p><a href="<?= e((string) $repo['url']) ?>" target="_blank" rel="noopener"><?= e((string) $repo['url']) ?></a></p>
      <?php endif; ?>
      <p class="muted"><?= e((string) ($repo['note'] ?? '')) ?></p>
    </article>
  </section>
</main>

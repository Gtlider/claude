<?php use App\Support\CodingPresenter; ?>
<main>
  <section class="section coding-section">
    <p class="section-kicker">Kod</p>
    <h1>Muhandislik demolari</h1>
    <p class="section-lead">Interaktiv atirgul, Word Tracker, ko‘chmas mulk formasi va Telegram post muharriri.</p>

    <?php if (empty($entries)): ?>
      <p class="coding-empty">Hozircha loyiha yo'q.</p>
    <?php else: ?>
      <div class="coding-grid">
        <?php foreach ($entries as $entry):
          $media = CodingPresenter::media($entry);
          $excerpt = CodingPresenter::excerpt($entry, 180);
          $href = '/coding/' . rawurlencode((string) $entry['slug']); ?>
          <article class="coding-card">
            <div class="coding-media coding-media--<?= e($media['type']) ?>">
              <?php if ($media['type'] === 'image'): ?>
                <img src="<?= e($media['src']) ?>" alt="<?= e($media['alt']) ?>" loading="lazy">
              <?php elseif ($media['type'] === 'iframe'): ?>
                <iframe src="<?= e($media['src']) ?>" title="<?= e($media['alt']) ?> preview"
                        loading="lazy" tabindex="-1" aria-hidden="true"
                        sandbox="<?= e($media['sandbox']) ?>" scrolling="no"></iframe>
                <span class="coding-media-guard" aria-hidden="true"></span>
              <?php else: ?>
                <img class="coding-logo" src="<?= e($media['src']) ?>" alt="<?= e($media['language']) ?>" loading="lazy">
              <?php endif; ?>
            </div>
            <div class="coding-body">
              <h2 class="coding-title"><?= e($entry['title']) ?></h2>
              <?php if ($excerpt !== ''): ?>
                <p class="coding-desc"><?= e($excerpt) ?></p>
              <?php endif; ?>
              <div class="coding-meta">
                <?php if (!empty($entry['status'])): ?><span><?= e((string) $entry['status']) ?></span><?php endif; ?>
                <?php foreach (array_slice((array) ($entry['concepts'] ?? []), 0, 2) as $concept): ?>
                  <span><?= e((string) $concept) ?></span>
                <?php endforeach; ?>
              </div>
              <a class="btn btn-primary coding-open" href="<?= e($href) ?>">Ochish</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</main>

<?php
use App\Support\CodingFiles;
use App\Support\CodingPresenter;

$file = (string) ($entry['file'] ?? '');
$ext = CodingFiles::ext($file);
$language = (string) ($entry['language'] ?? 'default_code');
$fileUrl = CodingPresenter::fileUrl($entry);
$image = $entry['image'] ?? null;
$previewMode = CodingFiles::normalizePreviewMode((string) ($entry['preview_mode'] ?? 'safe'), $ext);
$showFrame = $previewMode !== 'none';
?>
<main>
  <article class="section coding-detail" data-dn-content="coding_preview_open" data-dn-target-type="coding">
    <p class="section-kicker"><a href="/coding" class="coding-back">Back to coding</a></p>
    <header class="coding-detail-head">
      <h1><?= e($entry['title']) ?></h1>
      <span class="coding-lang-badge"><?= e($file !== '' ? $file : $language) ?></span>
    </header>

    <div class="coding-facts">
      <?php if (!empty($entry['purpose'])): ?>
        <div><span>Purpose</span><strong><?= e((string) $entry['purpose']) ?></strong></div>
      <?php endif; ?>
      <?php if (!empty($entry['status'])): ?>
        <div><span>Status</span><strong><?= e((string) $entry['status']) ?></strong></div>
      <?php endif; ?>
      <?php if (!empty($entry['source_status'])): ?>
        <div><span>Source</span><strong><?= e((string) $entry['source_status']) ?></strong></div>
      <?php endif; ?>
    </div>

    <?php if (!empty($entry['stack']) || !empty($entry['concepts'])): ?>
      <div class="coding-tags">
        <?php foreach ((array) ($entry['stack'] ?? []) as $tag): ?><span><?= e((string) $tag) ?></span><?php endforeach; ?>
        <?php foreach ((array) ($entry['concepts'] ?? []) as $tag): ?><span><?= e((string) $tag) ?></span><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($showFrame): ?>
      <div class="coding-preview-frame">
        <iframe src="<?= e($fileUrl) ?>" title="<?= e($entry['title']) ?> live preview"
                sandbox="<?= e(CodingFiles::sandboxAttr($previewMode)) ?>" loading="lazy"></iframe>
      </div>
      <p class="coding-detail-actions">
        <a class="btn btn-primary" href="<?= e($fileUrl) ?>" target="_blank" rel="noopener">Yangi oynada ochish</a>
      </p>
    <?php elseif (!empty($image)): ?>
      <div class="coding-detail-image">
        <img src="<?= e($image) ?>" alt="<?= e($entry['title']) ?>" loading="lazy">
      </div>
      <?php if ($file !== ''): ?>
        <p class="coding-detail-actions">
          <a class="btn btn-ghost" href="<?= e($fileUrl) ?>" target="_blank" rel="noopener">Manbani ko'rish</a>
        </p>
      <?php endif; ?>
    <?php else: ?>
      <div class="coding-detail-logo">
        <img src="<?= e(CodingFiles::logoUrl($language)) ?>" alt="<?= e($language) ?>" width="120" height="120">
      </div>
      <?php if ($file !== ''): ?>
        <p class="coding-detail-actions">
          <a class="btn btn-primary" href="<?= e($fileUrl) ?>" target="_blank" rel="noopener">Manbani ko'rish</a>
        </p>
      <?php endif; ?>
    <?php endif; ?>

    <?php if (trim((string) $descriptionHtml) !== ''): ?>
      <div class="coding-detail-desc content-body"><?= $descriptionHtml ?></div>
    <?php endif; ?>
  </article>
</main>

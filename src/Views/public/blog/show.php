<div class="blog-reading-progress" aria-hidden="true"><span data-blog-progress></span></div>
<main>
  <article class="section page-section blog-detail" data-blog-discussion data-dn-content="blog_read" data-dn-target-type="blog" data-dn-target-id="<?= e((string) $post['id']) ?>">
    <p class="section-kicker"><a href="/blog" class="coding-back">← Blog</a></p>
    <h1><?= e($post['title']) ?></h1>
    <?php if (!empty($post['created_at'])): ?>
      <p class="muted"><time datetime="<?= e((string) $post['created_at']) ?>"><?= e(substr((string) $post['created_at'], 0, 10)) ?></time></p>
    <?php endif; ?>
    <?php if (!empty($post['description'])): ?><p class="section-lead"><?= e($post['description']) ?></p><?php endif; ?>
    <?php if (!empty($post['cover_image'])): ?>
      <div class="blog-cover"><img src="<?= e($post['cover_image']) ?>" alt="<?= e($post['title']) ?>" loading="lazy"></div>
    <?php endif; ?>
    <div class="blog-reading-invite">
      <span class="blog-reading-invite-dot" aria-hidden="true"></span>
      <p>Bu shunchaki o‘qib ketiladigan maqola emas. Matndagi biror fikrni belgilang va unga o‘z munosabatingizni bildiring.</p>
      <a href="#comments">Muhokamaga qo‘shilish <span aria-hidden="true">↗</span></a>
    </div>
    <div class="content-body" data-article-body>
      <?= $contentHtml ?>
    </div>
    <p class="muted"><a href="/about">Davlatbek Norqobulov</a> · <a href="/archive">Barcha yozuvlar</a> · <a href="/markdown/<?= e($post['slug']) ?>">Markdown</a></p>
    <?php if ($neighbors): ?>
      <nav aria-label="Yaqin sanada chiqqan yozuvlar">
        <?php foreach ($neighbors as $link): ?>
          <p><a href="/blog/<?= e($link['slug']) ?>"><?= e($link['title']) ?> ↗</a></p>
        <?php endforeach; ?>
      </nav>
    <?php endif; ?>
    <aside class="blog-discussion-outro" aria-labelledby="blog-discussion-outro-title">
      <span class="blog-discussion-eyebrow">Suhbat shu yerda boshlanadi</span>
      <h2 id="blog-discussion-outro-title">Siz bunga qanday qaraysiz?</h2>
      <p>Qo‘shilasizmi, qarshimisiz yoki boshqa dalilingiz bormi? Eng qiziq fikrlar maqoladan keyin boshlanadi.</p>
      <a class="blog-discussion-link" href="#comments">Fikr bildirish <span aria-hidden="true">↗</span></a>
    </aside>
  </article>
  <button class="blog-discussion-fab" data-blog-fab type="button" hidden aria-label="Muhokamada ishtirok etish">
    <span class="blog-fab-icon" aria-hidden="true">✦</span>
    <span>Muhokama <small data-blog-count></small></span>
    <span aria-hidden="true">↗</span>
  </button>
  <?php if (!empty($commentTarget)) { require base_path('src/Views/public/partials/comments.php'); } ?>
</main>
<script type="module" src="<?= e(asset('/js/blog-discussion.js')) ?>"></script>

<?php
$schema = [
    '@context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'mainEntityOfPage' => absolute_url('/blog/' . $post['slug']),
    'headline' => $post['title'],
    'description' => ($post['seo_description'] ?: $post['description']) ?: $post['title'],
    'author' => ['@type' => 'Person', '@id' => absolute_url('/#person'), 'name' => 'Davlatbek Norqobulov', 'url' => absolute_url('/')],
    'publisher' => ['@type' => 'Person', 'name' => 'Davlatbek Norqobulov'],
    'image' => absolute_url($post['cover_image'] ?: '/assets/og-image.png'),
    'datePublished' => $post['created_at'],
    'dateModified' => $post['updated_at'] ?: $post['created_at'],
    'inLanguage' => 'uz',
];
?>
<script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS) ?></script>

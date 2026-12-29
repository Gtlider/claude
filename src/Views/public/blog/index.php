<main>
  <section class="section blog-section noir-blog-section" data-noir-blog>
    <div class="noir-blog-intro">
      <p class="section-kicker">Blog / Fikrlar maydoni</p>
      <h1>Yozuvlar<span class="noir-blog-dot">.</span></h1>
      <p class="section-lead">Bir fikr, ming xil qarash. O‘qing, savol bering, e’tiroz bildiring — muhokama shu yerda boshlanadi.</p>
    </div>

    <?php if (empty($posts)): ?>
      <p class="muted">Hozircha e’lon qilingan post yo‘q.</p>
    <?php else: ?>
      <div class="blog-list noir-blog-list">
        <?php foreach ($posts as $index => $post):
          $url = '/blog/' . $post['slug'];
          $number = (($pageNumber ?? 1) - 1) * 6 + $index + 1;
          $tags = array_values($post['tags_list'] ?? []);
          $readingWords = preg_match_all('/\p{L}+/u', (string) ($post['content'] ?? ''));
          $readingMinutes = max(1, (int) ceil(($readingWords ?: 0) / 190));
        ?>
          <article class="blog-card noir-blog-card<?= $index === 0 ? ' noir-blog-card-featured' : '' ?>" data-noir-card>
            <?php if (!empty($post['cover_image'])): ?>
              <img class="noir-card-cover" src="<?= e((string) $post['cover_image']) ?>" alt="" loading="lazy" decoding="async" aria-hidden="true">
            <?php endif; ?>
            <div class="noir-card-top">
              <span class="noir-card-transmission"><span class="noir-card-led" aria-hidden="true"></span> FIKR UZATILMOQDA</span>
              <span class="noir-card-broadcast" aria-hidden="true">
                <svg viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round">
                  <path d="M10 10a8 8 0 0 0 0 12M22 10a8 8 0 0 1 0 12M5.5 5.5a14 14 0 0 0 0 21M26.5 5.5a14 14 0 0 1 0 21"/><circle cx="16" cy="16" r="3" fill="currentColor" stroke="none"/>
                </svg>
              </span>
            </div>

            <div class="noir-card-wave" aria-hidden="true">
              <?php for ($bar = 0; $bar < 12; $bar++): ?><span></span><?php endfor; ?>
            </div>

            <div class="noir-card-story">
              <div class="noir-card-meta">
                <span><?= str_pad((string) $number, 2, '0', STR_PAD_LEFT) ?> / SIGNAL</span>
                <?php if (!empty($post['created_at'])): ?>
                  <time datetime="<?= e((string) $post['created_at']) ?>"><?= e(substr((string) $post['created_at'], 0, 10)) ?></time>
                <?php endif; ?>
              </div>
              <h2><a href="<?= e($url) ?>"><?= e($post['title']) ?></a></h2>
              <?php if (!empty($post['description'])): ?>
                <p class="noir-card-description"><?= e($post['description']) ?></p>
              <?php endif; ?>
            </div>

            <div class="noir-card-bottom">
              <div class="noir-card-tags" aria-label="Maqola mavzulari">
                <?php foreach (array_slice($tags, 0, 3) as $tag): ?>
                  <span><?= e($tag) ?></span>
                <?php endforeach; ?>
                <?php if (count($tags) > 3): ?><span>+<?= count($tags) - 3 ?></span><?php endif; ?>
              </div>
              <span class="noir-card-readtime"><?= $readingMinutes ?> daqiqa o‘qish</span>
              <a class="noir-card-open" href="<?= e($url) ?>" aria-label="<?= e($post['title'] . ' — maqolani o‘qish') ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
              </a>
            </div>
            <a class="noir-card-discuss" href="<?= e($url) ?>#comments">Fikr bildirish <span aria-hidden="true">↗</span></a>
          </article>
        <?php endforeach; ?>
      </div>

      <?php if (($totalPages ?? 1) > 1):
        $currentPage = (int) ($pageNumber ?? 1);
        $lastPage = (int) $totalPages;
      ?>
      <nav class="blog-pagination" aria-label="Blog sahifalari">
        <?php if ($currentPage > 1): ?>
          <a href="<?= e($currentPage === 2 ? '/blog' : '/blog?page=' . ($currentPage - 1)) ?>" rel="prev">← Oldingi</a>
        <?php endif; ?>
        <?php for ($n = max(1, $currentPage - 2); $n <= min($lastPage, $currentPage + 2); $n++): ?>
          <a href="<?= e($n === 1 ? '/blog' : '/blog?page=' . $n) ?>"
             <?= $n === $currentPage ? 'aria-current="page"' : '' ?>><?= $n ?></a>
        <?php endfor; ?>
        <?php if ($currentPage < $lastPage): ?>
          <a href="/blog?page=<?= $currentPage + 1 ?>" rel="next">Keyingi →</a>
        <?php endif; ?>
      </nav>
      <p class="blog-pagination-summary"><?= e((string) ($postCount ?? 0)) ?> ta maqola · <?= $currentPage ?> / <?= $lastPage ?> sahifa</p>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</main>

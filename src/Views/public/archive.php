<main id="main-content">
  <section class="section page-section blog-detail">
    <p class="section-kicker"><a href="/blog">← Blog</a></p>
    <h1>Yozuvlar arxivi</h1>
    <p class="section-lead"><?= count($items) ?> ta yozuv · <a href="/rss.xml">RSS</a> · <a href="/feed.json">JSON Feed</a> · <a href="/markdown">Markdown</a></p>
    <?php $month = ''; foreach ($items as $item):
        $current = substr($item['date_published'], 0, 7);
        if ($month !== $current): $month = $current; ?>
          <h2><?= ['Yanvar','Fevral','Mart','Aprel','May','Iyun','Iyul','Avgust','Sentabr','Oktabr','Noyabr','Dekabr'][(int)substr($month,5)-1] ?> <?= e(substr($month,0,4)) ?></h2>
        <?php endif; ?>
        <p><time class="muted" datetime="<?= e($item['date_published']) ?>"><?= e(substr($item['date_published'],8,2)) ?></time> · <a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a></p>
    <?php endforeach; ?>
  </section>
</main>

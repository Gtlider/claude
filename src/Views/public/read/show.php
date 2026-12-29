<main class="read-root read-reader" data-protected-reader>
  <nav class="read-reader-back"><a href="/read">← Asarlar katalogi</a></nav>
  <header class="read-reader-head">
    <p class="read-overline"><?= e($work['genre']?:'DN / LIBRARY') ?> · <?= $work['visibility']==='private'?'Private':'Public' ?></p>
    <h1><?= e($work['title']) ?></h1>
    <p><?= e($work['description']) ?></p>
    <p class="read-protection-note">Himoyalangan o‘qish · Bir martalik havola ishlatildi · Ruxsat 30 daqiqa amal qiladi</p>
  </header>
  <?php if (!$chapters): ?>
    <div class="read-empty">Boblar hali qo‘shilmagan.</div>
  <?php else: ?>
  <div class="read-reader-layout">
    <aside class="read-chapters" aria-label="Boblar">
      <h2>Mundarija</h2>
      <ol>
        <?php foreach ($chapters as $chapter): ?>
          <li>
            <a href="/read/<?= e($work['slug']) ?>?chapter=<?= (int)$chapter['id'] ?>" <?= (int)$chapter['id']===(int)($selected['id']??0)?'aria-current="page"':'' ?>>
              <span><?= str_pad((string)$chapter['chapter_no'],2,'0',STR_PAD_LEFT) ?></span> <?= e($chapter['title']) ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ol>
    </aside>
    <article class="read-paper" aria-label="Asar matni">
      <div class="read-paper-watermark" aria-hidden="true">DN • NORQOBULOV</div>
      <p class="read-paper-kicker">BOB <?= (int)($selected['chapter_no']??0) ?></p>
      <h2><?= e($selected['title']??'') ?></h2>
      <div class="read-paper-text" data-read-text><?= $contentHtml ?></div>
      <div class="read-paper-end">✦</div>
    </article>
  </div>
  <?php endif; ?>
</main>
<script defer src="<?= e(asset('/js/read-protect.js')) ?>"></script>

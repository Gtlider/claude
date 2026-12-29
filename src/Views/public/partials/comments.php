<?php
use App\Core\Csrf;
/** @var array{type:string,id:int,path?:string} $commentTarget */
$ct = $commentTarget;
?>
<section class="comments-zone" id="comments"
         data-comments
         data-type="<?= e($ct['type']) ?>"
         data-id="<?= e((string) $ct['id']) ?>"
         data-path="<?= e((string) ($ct['path'] ?? '')) ?>"
         data-csrf="<?= e(Csrf::token()) ?>">
  <div class="comments-head">
    <div class="comments-head-main">
      <span class="comments-kicker">Muhokamalar</span>
      <span class="comments-count" data-comment-count aria-live="polite"></span>
    </div>
    <button type="button" class="comments-seeall" data-seeall>Barchasini ko‘rish ↗</button>
  </div>
  <div class="comments-stream" data-stream role="list" aria-label="Izohlar va javoblar">
    <span class="comments-stream-empty" data-stream-empty>Hozircha suhbat yo‘q. Birinchi fikrni siz yozing.</span>
  </div>
  <button type="button" class="comments-load-more" data-load-more hidden>Yana izohlarni ko‘rish ↓</button>
  <button type="button" class="btn btn-ghost comments-add" data-add>✎ Fikr yozish</button>
  <noscript><p class="muted">Izohlarni ko‘rish/qoldirish uchun JavaScript kerak.</p></noscript>
</section>

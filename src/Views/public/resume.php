<?php
/** @var array $resume */
/** @var list<array<string,mixed>> $sections */
$stages = [
    'theory' => 'Nazariy bilim',
    'practice' => 'Amaliy sinov',
    'proven' => 'Tasdiqlangan natija',
];
$total = 0;
foreach ($sections as $section) {
    $total += count($section['cases']);
}
$contactUrl = \safe_url($resume['contact_url'] ?? '');
?>
<main class="resume-page">
  <header class="resume-hero">
    <div class="resume-kicker">REZYUME / KOMPETENSIYALAR</div>
    <h1><?= e($resume['name'] ?? '') ?></h1>
    <p class="resume-headline"><?= e($resume['headline'] ?? '') ?></p>
    <?php if (trim((string) ($resume['intro'] ?? '')) !== ''): ?>
      <p class="resume-intro"><?= nl2br(e($resume['intro'])) ?></p>
    <?php endif; ?>
    <div class="resume-actions">
      <?php if ($contactUrl !== '' && trim((string) ($resume['contact_label'] ?? '')) !== ''): ?>
        <a class="resume-action-primary" href="<?= e($contactUrl) ?>"><?= e($resume['contact_label']) ?></a>
      <?php endif; ?>
      <button class="resume-action-secondary" type="button" data-resume-print>Chop etish / PDF</button>
    </div>
  </header>

  <!-- Optional progressive experience. CMS cards below remain indexable,
       printable and interactive without JSON, WebGL or third-party CDNs. -->
  <section class="resume-experience" data-resume-experience
           data-content-url="<?= e(asset('/data/resume-content.json')) ?>"
           data-css-url="<?= e(asset('/css/resume-experience.css')) ?>"
           data-engine-url="<?= e(asset('/js/resume-experience-3d.js')) ?>"
           data-scenes-url="<?= e(asset('/js/resume-experience-scenes.js')) ?>"
           aria-labelledby="resume-experience-heading">
    <div class="resume-experience__intro">
      <span class="resume-experience__eyebrow">DUALIZM / INTERAKTIV REZYUME</span>
      <h2 id="resume-experience-heading" data-resume-title>Tajribani varaqlang.</h2>
      <p class="resume-experience__lead" data-resume-subtitle>Fikr, sinov va natija haqidagi kichik 3D sayohat.</p>
      <p class="resume-experience__hint" data-resume-hint>Pastga suring yoki varaqlash tugmalaridan foydalaning.</p>
    </div>
    <div class="resume-experience__runway" data-resume-runway>
      <div class="resume-experience__sticky" data-resume-sticky>
        <div class="resume-experience__toolbar">
          <span>DUALIZM · LIVE BOOK</span>
          <span class="resume-experience__progress" aria-hidden="true"><span data-resume-progress-bar></span></span>
          <span data-resume-progress aria-live="polite">01 / 07</span>
        </div>
        <div class="resume-experience__canvas-wrap">
          <div class="resume-experience__webgl" data-resume-book-canvas aria-hidden="true"></div>
          <div class="resume-experience__fallback" data-resume-fallback role="group" aria-label="Kitob sahifalari">
            <div class="resume-experience__leaf">
              <small>DUALIZM / CV</small><h3>Kitobni oching</h3><p>Bilim, tajriba va natijalarni varaqlang.</p><em>Keyingi sahifa →</em>
            </div>
            <div class="resume-experience__leaf">
              <small>PORTFOLIO · 2026</small><h3>Davlatbek Norqobulov</h3><p>Bir g‘oyadan ishlaydigan tizimgacha.</p><em>Davomini ko‘ring.</em>
            </div>
          </div>
        </div>
        <div class="resume-experience__controls">
          <button class="resume-experience__control" type="button" data-resume-prev aria-label="Oldingi sahifa">← Orqaga</button>
          <button class="resume-experience__control" type="button" data-resume-next aria-label="Keyingi sahifa">Keyingi →</button>
          <button class="resume-experience__control resume-experience__motion" type="button" data-resume-motion aria-label="Telefon harakat sensoriga ruxsat berish">Sensorni yoqish</button>
          <span class="resume-experience__state" role="status" data-resume-state aria-live="polite">Kitob dvijogi sahifaga yaqinlashganda yuklanadi.</span>
        </div>
      </div>
    </div>
    <div class="resume-experience__chapters" data-resume-chapters aria-label="Interaktiv sahnalar"></div>
    <div class="resume-experience__outro">
      <h3 data-resume-outro-title>Davomini real ishlarda ko‘ring.</h3>
      <p data-resume-outro-body>Quyida kompetensiya kartalari va ish natijalari joylashgan.</p>
      <a data-resume-outro-link href="#resume-competencies">Kompetensiyalarga o‘tish</a>
      <div class="resume-experience__outro-links" data-resume-social></div>
    </div>
  </section>

  <?php if ($total > 0): ?>
    <div class="resume-main" id="resume-competencies">
      <div class="resume-section-heading">
        <div>
          <div class="resume-kicker">REAL KEYSLAR VA BILIMLAR</div>
          <h2>Kompetensiyalar</h2>
        </div>
        <p class="resume-counter"><span data-resume-visible><?= $total ?></span> ta keys</p>
      </div>
      <div class="resume-filter" role="group" aria-label="Keys holati bo‘yicha saralash">
        <button type="button" class="is-active" data-resume-filter="all" aria-pressed="true">Barchasi</button>
        <?php foreach ($stages as $key => $label): ?>
          <button type="button" data-resume-filter="<?= e($key) ?>" aria-pressed="false"><?= e($label) ?></button>
        <?php endforeach; ?>
      </div>
      <div class="resume-sections" data-resume-sections>
        <?php foreach ($sections as $section): ?>
          <section class="resume-section" id="resume-<?= e($section['id'] ?? '') ?>" data-resume-section>
            <div class="resume-section-title">
              <h2><?= e($section['title'] ?? '') ?></h2>
              <?php if (!empty($section['intro'])): ?><p><?= e($section['intro']) ?></p><?php endif; ?>
            </div>
            <div class="resume-cases">
              <?php foreach ($section['cases'] as $case):
                $stage = in_array($case['stage'] ?? '', array_keys($stages), true) ? $case['stage'] : 'theory';
                $proof = \safe_url($case['proof_url'] ?? '');
              ?>
              <article class="resume-case" data-resume-case data-stage="<?= e($stage) ?>">
                <div class="resume-case-top">
                  <h3><?= e($case['title']) ?></h3>
                  <span class="resume-stage resume-stage-<?= e($stage) ?>"><?= e($stages[$stage]) ?></span>
                </div>
                <?php foreach (['situation' => 'Vaziyat', 'approach' => 'Yondashuv', 'result' => 'Natija / xulosa'] as $field => $label): ?>
                  <?php if (trim((string) ($case[$field] ?? '')) !== ''): ?>
                    <div class="resume-case-detail">
                      <strong><?= e($label) ?></strong>
                      <p><?= nl2br(e($case[$field])) ?></p>
                    </div>
                  <?php endif; ?>
                <?php endforeach; ?>
                <?php if ($proof !== ''): ?>
                  <a class="resume-proof" href="<?= e($proof) ?>" rel="noopener noreferrer" target="_blank">Dalilni ko‘rish ↗</a>
                <?php endif; ?>
              </article>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endforeach; ?>
      </div>
      <p class="resume-empty-filter" data-resume-empty hidden>Bu holatga mos keys hali chop etilmagan.</p>
    </div>
  <?php else: ?>
    <section class="resume-main resume-in-progress" id="resume-competencies">
      <h2>Keyslar tayyorlanmoqda</h2>
      <p>Bu sahifada nazariy bilimlar, amaliy sinovlar va tasdiqlangan ish natijalari alohida taqdim etiladi.</p>
    </section>
  <?php endif; ?>
</main>
<script defer src="<?= e(asset('/js/resume.js')) ?>"></script>
<script defer src="<?= e(asset('/js/resume-experience.js')) ?>"></script>

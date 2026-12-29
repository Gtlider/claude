<main>
  <section class="hero" id="bosh">
    <canvas id="hero-particles" aria-hidden="true"></canvas>
    <div class="hero-static-bg" aria-hidden="true"></div>
    <div class="hero-inner">
      <h1>Davlatbek Norqobulov</h1>
      <p class="hero-line">Kod orqali fikrlash. Hayot orqali yaratish.</p>
      <div class="hero-cta">
        <a class="btn btn-primary" href="/projects">Loyihalar</a>
        <a class="btn btn-ghost" href="/coding">Kod demolari</a>
        <a class="btn btn-ghost" href="/blog">Blog</a>
        <a class="btn btn-ghost" href="/archive">Arxiv</a>
      </div>
    </div>
  </section>

  <section class="section" id="loyihalar">
    <p class="section-kicker">Loyihalar</p>
    <h2>Ish stoli</h2>
    <p class="section-lead">Har bir loyiha ishlab turgan tizim. Kunduzi galereya eksponati, tunda ishlab turgan protsess.</p>

    <div class="plates" id="plates">
      <?php foreach (array_slice($projects, 0, 3) as $project): ?>
        <article class="plate" id="p-<?= e($project['code']) ?>">
          <div>
            <p class="plate-status">▸ <?= e($project['code']) ?> - running · <?= e(implode(' · ', $project['stack'])) ?> · <?= e($project['year']) ?></p>
            <h3><?= e($project['title']) ?></h3>
            <p class="plate-tagline"><?= e($project['tagline']) ?> · <?= e($project['year']) ?></p>
            <p class="plate-desc"><?= e($project['description']) ?></p>
            <ul class="plate-stack">
              <?php foreach ($project['stack'] as $stack): ?>
                <li><?= e($stack) ?></li>
              <?php endforeach; ?>
            </ul>
            <div class="plate-links">
              <a href="/project/<?= e($project['slug']) ?>">Batafsil</a>
              <?php $demoUrl = safe_url($project['demo_url'] ?? ''); $codeUrl = project_source_url($project['code_url'] ?? ''); ?>
              <?php if ($demoUrl): ?><a href="<?= e($demoUrl) ?>" target="_blank" rel="noopener">Demo</a><?php endif; ?>
              <?php if ($codeUrl): ?><a href="<?= e($codeUrl) ?>" target="_blank" rel="noopener">Kod</a><?php endif; ?>
            </div>
          </div>
          <div class="plate-visual" aria-hidden="true"></div>
        </article>
      <?php endforeach; ?>
    </div>

    <p class="showcase-more"><a href="/projects">Barcha loyihalarni ko‘rish →</a></p>

    <div class="facts" aria-label="Faktlar">
      <div><strong>3+ yil</strong><span>kod yozish</span></div>
      <div><strong><?= e(count($projects)) ?></strong><span>tugatilgan tizim</span></div>
      <div><strong>C++ -> Web</strong><span>stack ko‘lami</span></div>
    </div>

    <div class="gate">
      <button id="gate-btn" class="gate-btn" type="button">
        <span class="gate-node" aria-hidden="true"></span>
        <span>Bu loyihalar koinot sifatida ham mavjud. <strong>Kirasanmi?</strong></span>
      </button>
    </div>
  </section>

  <?php if (!empty($featuredCoding)): ?>
  <section class="section showcase-section" id="coding-showcase" aria-labelledby="coding-showcase-title">
    <div class="showcase-header">
      <div>
        <p class="section-kicker">Kod laboratoriyasi</p>
        <h2 id="coding-showcase-title">Ishlab ko‘rish mumkin bo‘lgan demolar</h2>
        <p class="section-lead">Natijani ko‘rish uchun faqat kodni o‘qish shart emas. Tajribalarni oching va sinab ko‘ring.</p>
      </div>
      <a class="showcase-all" href="/coding">Barcha kodlar →</a>
    </div>
    <div class="showcase-rail" data-showcase-rail>
      <div class="showcase-controls" aria-label="Kod demolari slayderi">
        <button class="showcase-arrow" type="button" data-rail-prev aria-label="Oldingi kod demosi">←</button>
        <span class="showcase-state" data-rail-count aria-live="polite"></span>
        <button class="showcase-arrow" type="button" data-rail-next aria-label="Keyingi kod demosi">→</button>
      </div>
      <div class="showcase-track" data-rail-track tabindex="0" role="region" aria-label="Kod demolari">
        <?php foreach ($featuredCoding as $entry):
          $media = \App\Support\CodingPresenter::media($entry);
          $visual = $media['type'] === 'image'
              ? safe_url($media['src'])
              : \App\Support\CodingFiles::logoUrl((string) $media['language']);
          $href = '/coding/' . rawurlencode((string) $entry['slug']);
        ?>
        <article class="showcase-card">
          <a class="showcase-visual showcase-visual--coding" href="<?= e($href) ?>" aria-label="<?= e($entry['title']) ?> demosini ochish">
            <img src="<?= e($visual) ?>" alt="" loading="lazy" decoding="async">
            <span class="showcase-visual-label">Kod / Demo</span>
          </a>
          <div class="showcase-card-content">
            <p class="showcase-eyebrow"><?= e((string) ($entry['status'] ?? 'Demo')) ?></p>
            <h3><a href="<?= e($href) ?>"><?= e($entry['title']) ?></a></h3>
            <p class="showcase-description"><?= e(\App\Support\CodingPresenter::excerpt($entry, 150)) ?></p>
            <div class="showcase-tags">
              <?php foreach (array_slice((array) ($entry['stack'] ?? []), 0, 3) as $stack): ?>
                <span><?= e((string) $stack) ?></span>
              <?php endforeach; ?>
            </div>
            <a class="showcase-open" href="<?= e($href) ?>">Demoni ochish →</a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <?php if (!empty($recentPosts)): ?>
  <section class="section showcase-section" id="blog-showcase" aria-labelledby="blog-showcase-title">
    <div class="showcase-header">
      <div>
        <p class="section-kicker">Fikrlar va qaydlar</p>
        <h2 id="blog-showcase-title">So‘nggi yozuvlar</h2>
        <p class="section-lead">Kod, arxitektura va hayot haqidagi maqolalar — yangi e’lonlar avtomatik shu yerda paydo bo‘ladi.</p>
      </div>
      <a class="showcase-all" href="/blog">Blogga o‘tish →</a>
    </div>
    <div class="showcase-rail" data-showcase-rail>
      <div class="showcase-controls" aria-label="Blog yozuvlari slayderi">
        <button class="showcase-arrow" type="button" data-rail-prev aria-label="Oldingi blog yozuvi">←</button>
        <span class="showcase-state" data-rail-count aria-live="polite"></span>
        <button class="showcase-arrow" type="button" data-rail-next aria-label="Keyingi blog yozuvi">→</button>
      </div>
      <div class="showcase-track" data-rail-track tabindex="0" role="region" aria-label="So‘nggi blog yozuvlari">
        <?php foreach ($recentPosts as $post):
          $href = '/blog/' . rawurlencode((string) $post['slug']);
          $cover = safe_url((string) ($post['cover_image'] ?? ''));
        ?>
        <article class="showcase-card">
          <a class="showcase-visual showcase-visual--blog" href="<?= e($href) ?>" aria-label="<?= e($post['title']) ?> maqolasini o‘qish">
            <?php if ($cover !== ''): ?>
              <img src="<?= e($cover) ?>" alt="" loading="lazy" decoding="async">
            <?php else: ?>
              <span class="showcase-placeholder" aria-hidden="true">DN<span> / </span>NOTES</span>
            <?php endif; ?>
            <span class="showcase-visual-label">Maqola</span>
          </a>
          <div class="showcase-card-content">
            <p class="showcase-eyebrow"><time datetime="<?= e(substr((string) $post['created_at'], 0, 10)) ?>"><?= e(substr((string) $post['created_at'], 0, 10)) ?></time></p>
            <h3><a href="<?= e($href) ?>"><?= e($post['title']) ?></a></h3>
            <?php if (!empty($post['description'])): ?>
              <p class="showcase-description"><?= e(strip_tags((string) $post['description'])) ?></p>
            <?php endif; ?>
            <a class="showcase-open" href="<?= e($href) ?>">Maqolani o‘qish →</a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <section class="section" id="arxiv" aria-labelledby="archive-title">
    <p class="section-kicker">dnorqobulov</p>
    <h2 id="archive-title">Sayt bo‘limlari</h2>
    <p class="section-lead"><a href="/archive">Barcha yozuvlar</a> · <a href="/projects">Loyihalar</a> · <a href="/coding">Kod</a> · <a href="/read">Asarlar</a> · <a href="/about">Muallif</a> · <a href="/rezyume">Rezyume</a></p>
    <?php foreach ([
        ['Avvalgi yozuvlar', '/blog/', $olderPosts],
        ['Boshqa loyihalar', '/project/', array_slice($projects, 3)],
        ['Boshqa kod namunalari', '/coding/', $otherCoding],
    ] as [$label, $prefix, $links]): if (!$links) continue; ?>
      <details class="dn-directory">
        <summary><?= e($label) ?> (<?= count($links) ?>)</summary>
        <ul><?php foreach ($links as $link): ?>
          <li><a href="<?= e($prefix . rawurlencode($link['slug'])) ?>"><?= e($link['title']) ?></a></li>
        <?php endforeach; ?></ul>
      </details>
    <?php endforeach; ?>
  </section>

  <section class="section" id="yol">
    <p class="section-kicker">Yo‘l</p>
    <h2>Ikki ustun</h2>
    <p class="section-lead">Dualizm shunchaki tema emas, kun va tun ikki xil ish rejimi.</p>
    <div class="cols">
      <article class="col-card day">
        <h3>Kunduzi</h3>
        <ul>
          <li>Dizayn va vizual fikrlash: Photoshop, kompozitsiya.</li>
          <li>Arxitektura, falsafa va tizimlar nazariyasini o‘qish.</li>
          <li>Muammoni kod yozishdan oldin qog‘ozda yechish.</li>
          <li>Nima qurish kerak va nima uchun degan savolga javob topish.</li>
        </ul>
      </article>
      <article class="col-card night">
        <h3>Tunda</h3>
        <ul>
          <li>C++: tizim darajasidagi aniqlik.</li>
          <li>Qt: desktop interfeyslar va signal/slot arxitekturasi.</li>
          <li>Clean Architecture: qatlamlarni qat‘iy ajratish.</li>
          <li>Kunduzgi javoblarni ishlaydigan tizimga aylantirish.</li>
        </ul>
      </article>
    </div>
  </section>

  <?php
  $contact = $contact ?? [];
  if ((string) ($contact['home_contact_enabled'] ?? '1') === '1'):
    $cEmail = trim((string) ($contact['home_contact_email'] ?? ''));
    $cTgText = trim((string) ($contact['home_contact_telegram_text'] ?? ''));
    $cTgUrl = safe_url($contact['home_contact_telegram_url'] ?? '');
    $cGhText = trim((string) ($contact['home_contact_github_text'] ?? ''));
    $cGhUrl = safe_url($contact['home_contact_github_url'] ?? '');
    $cNote = trim((string) ($contact['home_contact_note'] ?? ''));
  ?>
  <section class="section" id="kontakt">
    <p class="section-kicker"><?= e((string) ($contact['home_contact_kicker'] ?? 'Kontakt')) ?></p>
    <h2><?= e((string) ($contact['home_contact_title'] ?? 'Yangi tizimni boshlaymizmi?')) ?></h2>
    <div class="contact-card">
      <div class="contact-rows">
        <?php if ($cEmail !== ''): ?>
          <div class="contact-row">
            <span class="label"><?= e((string) ($contact['home_contact_email_label'] ?? 'Email')) ?></span>
            <a href="mailto:<?= e($cEmail) ?>"><?= e($cEmail) ?></a>
            <button class="copy-btn" type="button" data-copy="<?= e($cEmail) ?>">nusxalash</button>
          </div>
        <?php endif; ?>
        <?php if ($cTgText !== '' && $cTgUrl !== ''): ?>
          <div class="contact-row">
            <span class="label"><?= e((string) ($contact['home_contact_telegram_label'] ?? 'Telegram')) ?></span>
            <a href="<?= e($cTgUrl) ?>" rel="noopener" target="_blank"><?= e($cTgText) ?></a>
          </div>
        <?php endif; ?>
        <?php if ($cGhText !== '' && $cGhUrl !== ''): ?>
          <div class="contact-row">
            <span class="label"><?= e((string) ($contact['home_contact_github_label'] ?? 'GitHub')) ?></span>
            <a href="<?= e($cGhUrl) ?>" rel="noopener" target="_blank"><?= e($cGhText) ?></a>
          </div>
        <?php endif; ?>
      </div>
      <?php if ($cNote !== ''): ?><p class="contact-note"><?= e($cNote) ?></p><?php endif; ?>
    </div>
  </section>
  <?php endif; ?>
  <section class="section home-discussion" aria-labelledby="home-discussion-title">
    <div class="home-discussion-heading">
      <div class="home-discussion-intro">
        <p class="section-kicker">Ochiq suhbat / 001</p>
        <h2 id="home-discussion-title">Sizning fikringiz ham shu yerda.</h2>
        <p class="section-lead">Sayt, loyihalar yoki g‘oyalar haqida savolingiz bormi? Shunchaki o‘qib ketmang — suhbatga qo‘shiling.</p>
      </div>
      <span class="home-discussion-symbol" aria-hidden="true">“</span>
    </div>
    <?php require base_path('src/Views/public/partials/comments.php'); ?>
    <p class="home-discussion-hint">Saytdagi istalgan jumlani belgilab, aynan o‘sha fikrga ham izoh qoldirishingiz mumkin.</p>
  </section>
</main>
<?php // window.DUALIZM_PROJECTS endi app layout'da har sahifa uchun beriladi. ?>

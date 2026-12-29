<!DOCTYPE html>
<html lang="uz">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script>
    (function () {
      var q = new URLSearchParams(location.search).get('theme');
      var t = (q === 'dark' || q === 'light') ? q : null;
      try { t = t || localStorage.getItem('theme'); } catch (e) {}
      if (!t) t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
      document.documentElement.dataset.theme = t;

      // Create the startup gate before deferred analytics or module scripts run.
      // All automatic onboarding UI waits for the real intro teardown.
      var root = document.documentElement;
      var eligible = new URLSearchParams(location.search).get('intro') === '1' &&
        !matchMedia('(prefers-reduced-motion: reduce)').matches;
      try { if (sessionStorage.getItem('ds_seen')) eligible = false; } catch (e) {}
      try {
        var mem = JSON.parse(localStorage.getItem('dn_memory') || '{}');
        if (Array.isArray(mem.seen_animations) && mem.seen_animations.indexOf('intro') !== -1) eligible = false;
      } catch (e) {}
      if (eligible) root.setAttribute('data-intro-pending', '');
      var resolveIntro;
      function finish() {
        if (document.getElementById('ds-loader')) return;
        root.removeAttribute('data-intro-pending');
        resolveIntro();
      }
      window.DNIntro = {
        started: false,
        ready: new Promise(function (resolve) { resolveIntro = resolve; }),
        finish: finish
      };
      if (!eligible) finish();
      window.addEventListener('load', function () {
        if (!eligible || window.DNIntro.started) return;
        var seen = !!document.getElementById('ds-loader');
        var observer = new MutationObserver(function () {
          if (document.getElementById('ds-loader')) seen = true;
          else if (seen) { observer.disconnect(); finish(); }
        });
        observer.observe(document.body, { childList: true });
        setTimeout(function () {
          if (!seen && !window.DNIntro.started) { observer.disconnect(); finish(); }
        }, 12000);
      }, { once: true });
    })();
  </script>
  <style>
    html[data-intro-pending] .pull-discovery-dialog,
    html[data-intro-pending] .pull-discovery-dialog::backdrop,
    html[data-intro-pending] .dn-welcome-overlay,
    html[data-intro-pending] .motion-permission,
    html[data-intro-pending] .theme-hint { visibility: hidden !important; }
    html:has(#ds-loader) .pull-discovery-dialog,
    html:has(#ds-loader) .pull-discovery-dialog::backdrop,
    html:has(#ds-loader) .dn-welcome-overlay,
    html:has(#ds-loader) .motion-permission,
    html:has(#ds-loader) .theme-hint { visibility: hidden !important; }
  </style>
  <?php
    $metaTitle = $title ?? 'Dualizm portfolio';
    $metaDescription = $description ?? 'Kod orqali fikrlash. Hayot orqali yaratish.';
    $metaCanonical = $canonical ?? absolute_url();
    $metaOgImage = $ogImage ?? '/assets/og-image.png';
    $metaOgType = $ogType ?? 'website';
  ?>
  <title><?= e($metaTitle) ?></title>
  <link rel="alternate" type="application/rss+xml" title="Blog RSS" href="/rss.xml">
  <link rel="alternate" type="application/feed+json" title="Blog JSON Feed" href="/feed.json">
  <?php if (isset($post['slug']) && $metaOgType === 'article'): ?>
    <link rel="alternate" type="text/markdown" href="/markdown/<?= e($post['slug']) ?>">
    <link rel="alternate" type="application/json" href="<?= e($metaCanonical) ?>.json">
  <?php endif; ?>
  <meta name="description" content="<?= e($metaDescription) ?>">
  <link rel="canonical" href="<?= e($metaCanonical) ?>">
  <link rel="icon" type="image/svg+xml" href="/assets/favicon.svg">
  <meta property="og:site_name" content="dnorqobulov">
  <meta name="author" content="Davlatbek Norqobulov">
  <?php if ($metaCanonical === absolute_url('/')): ?>
  <script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'WebSite',
    '@id' => absolute_url('/#website'), 'url' => absolute_url('/'),
    'name' => 'dnorqobulov', 'alternateName' => ['dnorqobulov.uz', 'Davlatbek Norqobulov'],
    'publisher' => ['@id' => absolute_url('/#person')], 'inLanguage' => 'uz',
  ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
  <style>
    .dn-directory{padding:1rem 0;border-bottom:1px solid currentColor}
    .dn-directory summary{cursor:pointer;font-weight:600}
    .dn-directory ul{padding-left:1.2rem;line-height:1.6}
    .dn-directory li{margin:.65rem 0;overflow-wrap:anywhere}
    #arxiv a:hover{text-decoration:underline}
  </style>
  <?php endif; ?>
  <meta property="og:type" content="<?= e($metaOgType) ?>">
  <meta property="og:title" content="<?= e($metaTitle) ?>">
  <meta property="og:description" content="<?= e($metaDescription) ?>">
  <meta property="og:image" content="<?= e(str_starts_with((string) $metaOgImage, 'http') ? $metaOgImage : absolute_url((string) $metaOgImage)) ?>">
  <meta property="og:url" content="<?= e($metaCanonical) ?>">
  <meta name="twitter:title" content="<?= e($metaTitle) ?>">
  <meta name="twitter:description" content="<?= e($metaDescription) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <?php if (!empty($ogImageAlt)): ?>
    <meta property="og:image:alt" content="<?= e($ogImageAlt) ?>">
    <meta name="twitter:image" content="<?= e(str_starts_with((string) $metaOgImage, 'http') ? $metaOgImage : absolute_url((string) $metaOgImage)) ?>">
    <meta name="twitter:image:alt" content="<?= e($ogImageAlt) ?>">
  <?php endif; ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <!-- Google Fonts can stall for many seconds on some mobile networks.
       Do not make it a render-blocking stylesheet or a dependency of page load.
       The same 4 font families are progressively applied after initial load. -->
  <script>
    (function () {
      var fontUrl = 'https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Inter:wght@400;600;700&family=JetBrains+Mono:wght@400;600;700&family=Imperial+Script&display=swap';
      function requestFonts() {
        var add = function () {
          if (document.querySelector('link[data-dualizm-fonts]')) return;
          var link = document.createElement('link');
          link.rel = 'stylesheet';
          link.href = fontUrl;
          link.dataset.dualizmFonts = '';
          document.head.appendChild(link);
        };
        if ('requestIdleCallback' in window) requestIdleCallback(add, { timeout: 1000 });
        else setTimeout(add, 0);
      }
      if (document.readyState === 'complete') requestFonts();
      else window.addEventListener('load', requestFonts, { once: true });
    })();
  </script>
  <noscript><link href="https://fonts.googleapis.com/css2?family=Fraunces:wght@600;700&family=Inter:wght@400;600;700&family=JetBrains+Mono:wght@400;600;700&family=Imperial+Script&display=swap" rel="stylesheet"></noscript>
  <link rel="stylesheet" href="<?= e(asset('/css/main.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('/css/footer-clock.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('/css/showcase-layout-v2.css')) ?>">
  <?php if (rtrim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/') === '/blog'): ?>
  <link rel="stylesheet" href="<?= e(asset('/css/blog-noir.css')) ?>">
  <?php endif; ?>
  <?php if (str_starts_with((string)(parse_url($_SERVER['REQUEST_URI'] ?? '/',PHP_URL_PATH) ?: '/'), '/read')): ?>
  <link rel="stylesheet" href="<?= e(asset('/css/read.css')) ?>">
  <?php endif; ?>
  <?php if (rtrim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/') === '/rezyume'): ?>
  <link rel="stylesheet" href="<?= e(asset('/css/resume.css')) ?>">
  <?php endif; ?>
  <!-- Critical accessibility styling: works even when an older stylesheet is cached. -->
  <style>
    .skip-link:not(:focus) {
      position: absolute !important;
      width: 1px !important;
      height: 1px !important;
      padding: 0 !important;
      margin: -1px !important;
      overflow: hidden !important;
      clip: rect(0, 0, 0, 0) !important;
      clip-path: inset(50%) !important;
      white-space: nowrap !important;
      border: 0 !important;
    }
    .skip-link:focus {
      position: fixed;
      top: 16px;
      left: 16px;
      z-index: 200;
      transform: none;
      padding: 10px 14px;
      border-radius: 8px;
      background: #ffffff;
      color: #111827;
      text-decoration: none;
      font: 700 14px/1.4 system-ui, sans-serif;
      outline: 3px solid var(--accent, #1262b8);
      outline-offset: 2px;
    }
  </style>
  <script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'Person',
    '@id' => absolute_url('/#person'),
    'alternateName' => 'dnorqobulov',
    'name' => 'Davlatbek Norqobulov',
    'url' => absolute_url('/'),
    'jobTitle' => 'Software Engineer',
    'knowsAbout' => ['C++', 'Qt', 'PHP', 'SQLite', 'Full-stack systems', 'Software architecture'],
    'sameAs' => ['https://github.com/gtlider', 'https://t.me/norqobulov'],
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
  
  <style>
    #rss-subscribe {
      --paper: #fffdf7; --ink: #191c24; --accent: #244ec7;
      box-sizing: border-box; width: min(27rem, 92vw); margin: auto;
      padding: clamp(20px, 5vw, 32px); border: 0; border-radius: 18px;
      background: var(--paper); color: var(--ink); text-align: left;
      font: 16px/1.5 system-ui, sans-serif;
    }
    html[data-theme="dark"] #rss-subscribe { --paper: #111827; --ink: #f5f7fa; --accent: #93e8bb; }
    #rss-subscribe::backdrop { background: rgb(6 11 24 / 60%); }
    #rss-subscribe h2 { font: italic bold 1.65rem Georgia, serif; margin: 0; color: inherit; }
    #rss-subscribe input, #rss-subscribe button {
      box-sizing: border-box; font: inherit; padding: 10px 12px; border-radius: 9px;
    }
    #rss-subscribe input { width: 100%; background: transparent; color: inherit; border: 1px solid; font-size: 16px; }
    #rss-subscribe form { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
    #rss-subscribe button { border: 0; cursor: pointer; color: var(--accent); background: transparent; }
    #rss-subscribe #rss-copy { background: var(--accent); color: var(--paper); font-weight: 600; }
    #rss-subscribe [role="status"]:not(:empty) { margin-top: 12px; font-size: 14px; }
  </style>
</head>
<body>
  <a class="skip-link" href="#main-content">Asosiy kontentga o'tish</a>
  <header class="site-nav">
    <a class="brand" href="/">dnorqobulov</a>
    <div class="nav-actions">
      <button id="theme-toggle" class="theme-toggle" type="button" aria-pressed="false">
        <span data-toggle-label>Tun tomonni ko‘r</span>
        <span id="theme-hint" class="theme-hint" role="status">Saytning ikkinchi yuzi bor</span>
      </button>
      <button id="galaxy-open" class="nav-galaxy" type="button">Galaktika</button>
    </div>
  </header>

  <?php
  $navItems = (new \App\Repositories\PageRepository())->navItems();
  $resumeNavConfig = (new \App\Repositories\ResumeRepository())->get();
  $cur = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
  ?>
  <nav class="dock-nav" data-dock aria-label="Sahifa navigatsiyasi">
    <button class="dock-toggle" type="button" aria-label="Menyu" aria-expanded="false">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
    </button>
    <ul>
      <li class="icon-content">
        <a href="/" aria-label="Bosh sahifa" title="Bosh sahifa"<?= $cur === '/' ? ' aria-current="page"' : '' ?>>
          <span class="filled"></span>
          <span class="label">Bosh sahifa</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= nav_icon('home') ?></svg>
        </a>
      </li>
      <li class="icon-content">
        <a href="/projects" aria-label="Loyihalar" title="Loyihalar"<?= ($cur === '/projects' || str_starts_with($cur, '/project/')) ? ' aria-current="page"' : '' ?>>
          <span class="filled"></span>
          <span class="label">Loyihalar</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= nav_icon('doc') ?></svg>
        </a>
      </li>
      <?php if (!empty($resumeNavConfig['published']) && !empty($resumeNavConfig['show_nav'])): ?>
      <li class="icon-content">
        <a href="/rezyume" aria-label="Rezyume" title="Rezyume"<?= $cur === '/rezyume' ? ' aria-current="page"' : '' ?>>
          <span class="filled"></span><span class="label">Rezyume</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= nav_icon('doc') ?></svg>
        </a>
      </li>
      <?php endif; ?>
      <?php foreach ($navItems as $it):
        if ($it['slug'] === 'home' || $it['slug'] === 'rezyume') continue; // '/' yuqorida doimiy
        $href = '/' . $it['slug'];
        $active = $cur === rtrim($href, '/') || ($it['slug'] === 'coding' && str_starts_with($cur, '/coding/')); ?>
        <li class="icon-content">
          <a href="<?= e($href) ?>" aria-label="<?= e($it['title']) ?>" title="<?= e($it['title']) ?>"<?= $active ? ' aria-current="page"' : '' ?>>
            <span class="filled"></span>
            <span class="label"><?= e($it['title']) ?></span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= nav_icon((string) ($it['icon'] ?? 'doc')) ?></svg>
          </a>
        </li>
      <?php endforeach; ?>
      <?php if (!in_array('read', array_column($navItems, 'slug'), true)): ?>
      <li class="icon-content">
        <a href="/read" aria-label="Asarlar" title="Asarlar"<?= ($cur === '/read' || str_starts_with($cur, '/read/')) ? ' aria-current="page"' : '' ?>>
          <span class="filled"></span><span class="label">Asarlar</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= nav_icon('doc') ?></svg>
        </a>
      </li>
      <?php endif; ?>
      <?php if (!in_array('blog', array_column($navItems, 'slug'), true)): ?>
      <li class="icon-content">
        <a href="/blog" aria-label="Blog" title="Blog"<?= ($cur === '/blog' || str_starts_with($cur, '/blog/')) ? ' aria-current="page"' : '' ?>>
          <span class="filled"></span>
          <span class="label">Blog</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= nav_icon('doc') ?></svg>
        </a>
      </li>
      <?php endif; ?>
      <li class="icon-content">
        <a href="/#kontakt" aria-label="Bog'lanish" title="Bog'lanish">
          <span class="filled"></span>
          <span class="label">Bog'lanish</span>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= nav_icon('mail') ?></svg>
        </a>
      </li>
    </ul>
  </nav>
  <script>
    (function () {
      var dock = document.querySelector('[data-dock]');
      if (!dock) return;
      var t = dock.querySelector('.dock-toggle');
      if (t) t.addEventListener('click', function () {
        var open = dock.classList.toggle('open');
        t.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    })();
  </script>

  <div id="main-content" tabindex="-1">
    <?= $content ?>
  </div>

  <?php
  // Blog va CMS-sahifalarida mavjud commentTarget ishlatiladi. Qolgan
  // public URL'lar uchun izohlar shu yo'lga tegishli alohida oqimga yoziladi.
  if (empty($disableComments) && empty($commentTarget) && http_response_code() < 400):
    $selectionPath = '/' . trim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');
    $selectionTargetId = (int) sprintf('%u', crc32($selectionPath));
  ?>
  <div hidden data-comments data-headless
       data-type="route" data-id="<?= e((string) $selectionTargetId) ?>"
       data-path="<?= e($selectionPath) ?>"
       data-csrf="<?= e(\App\Core\Csrf::token()) ?>">
    <div data-stream></div>
  </div>
  <?php endif; ?>
  <?php if (empty($disableComments) && http_response_code() < 400): ?>
  <button type="button" class="text-comment-action" data-selection-comment
          title="Izoh qoldirish" aria-label="Belgilangan matnga izoh qoldirish" hidden>
    <span aria-hidden="true">✎</span> Izoh qoldirish
  </button>
  <?php endif; ?>

  <footer class="site-footer">
    <p>&copy; 2026 Davlatbek Norqobulov. Kun va tun, bitta odam. · <a href="/archive">Arxiv</a> · <a href="/rss.xml" id="rss-open" aria-haspopup="dialog">RSS orqali obuna</a></p>
    <?php require __DIR__ . '/footer-clock.php'; ?>
  </footer>
  <dialog id="rss-subscribe" aria-labelledby="rss-title" aria-describedby="rss-help">
    <h2 id="rss-title">RSS orqali obuna</h2>
    <p id="rss-help">Yangi maqolalarni bir joyda kuzatish uchun quyidagi manzilni nusxalang. Feedly yoki Inoreader ilovasida uni qidiruvga qo‘ying va «Follow» tugmasini bosing.</p>
    <input id="rss-address" aria-label="RSS manzili" readonly value="https://dnorqobulov.uz/rss.xml">
    <form method="dialog">
      <button type="button" id="rss-copy" autofocus>Manzilni nusxalash</button>
      <button type="submit">Yopish</button>
    </form>
    <div role="status"></div>
  </dialog>
  <script>
    (() => {
      const link = document.getElementById('rss-open');
      const dialog = document.getElementById('rss-subscribe');
      const address = document.getElementById('rss-address');
      const status = dialog.querySelector('[role="status"]');
      link.addEventListener('click', event => {
        if (!dialog.showModal || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        status.textContent = '';
        dialog.showModal();
      });
      address.addEventListener('click', () => address.select());
      document.getElementById('rss-copy').addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(address.value);
          status.textContent = 'Nusxalandi. Endi manzilni RSS ilovangizga qo‘shing.';
        } catch {
          address.focus();
          address.select();
          status.textContent = 'Manzil belgilandi. Uni qo‘lda nusxalang.';
        }
      });
    })();
  </script>

  <?php
  // Galaktika (L2) tugmasi har sahifada bor — shuning uchun loyiha ma'lumotini
  // har sahifada inline beramiz. Shunda galaxy.js /data/projects.json'ni so'ramaydi
  // (ba'zi serverlarda u 403). Layout allaqachon nav uchun DB so'rov qiladi.
  $galaxyRepo = new \App\Repositories\ProjectRepository();
  $galaxyData = $galaxyRepo->forGalaxy($galaxyRepo->published());
  ?>
  <script>window.DUALIZM_PROJECTS = <?= json_encode($galaxyData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
  <script defer src="<?= e(asset('/js/analytics.js')) ?>"></script>
  <?php if (empty($disableComments)): ?>
  <!-- Comments: tiny deferred observer only. CSS, engine, selection handlers
       and /comments/stream are requested when actually needed. -->
  <script defer src="<?= e(asset('/js/comments-lazy.js')) ?>"
          data-comments-engine="<?= e(asset('/js/comments.js')) ?>"
          data-selection-module="<?= e(asset('/js/selection-comment.js')) ?>"
          data-comments-css="<?= e(asset('/css/comments-chat.css')) ?>"
          data-selection-css="<?= e(asset('/css/selection-comment.css')) ?>"
          data-home-comments-css="<?= e(asset('/css/home-comments.css')) ?>"></script>
  <?php endif; ?>
  <script defer src="<?= e(asset('/js/uz-cyrillic.js')) ?>"></script>
  <script type="module" src="<?= e(asset('/js/main.js')) ?>" data-intro-module="<?= e(asset('/js/loader.js')) ?>"></script>
  <!-- Pull-switch: no extra network requests on the critical rendering path.
       Both assets load strictly after window.load, during idle time. -->
  <script>
    (function () {
      function loadNavbarPull() {
        var start = function () {
          var style = document.createElement('link');
          style.rel = 'stylesheet';
          style.href = <?= json_encode(asset('/css/navbar-pull.css'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
          style.onload = function () {
            import(<?= json_encode(asset('/js/navbar-pull.js'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>)
              .then(function (module) {
                return window.DNIntro.ready.then(function () { module.mountNavbarPull(); });
              })
              .catch(function (error) { console.warn('Pull navbar yuklanmadi:', error); });
          };
          style.onerror = function () { console.warn('Pull navbar CSS yuklanmadi'); };
          document.head.appendChild(style);
        };
        if ('requestIdleCallback' in window) {
          requestIdleCallback(start, { timeout: 1700 });
        } else {
          setTimeout(start, 180);
        }
      }
      if (document.readyState === 'complete') loadNavbarPull();
      else window.addEventListener('load', loadNavbarPull, { once: true });
    })();
  </script>
  <?php if ($cur === '/'): ?>
  <script type="module" src="<?= e(asset('/js/home-rails.js')) ?>"></script>
  <?php endif; ?>
  <?php if ($cur === '/blog'): ?>
  <script type="module" src="<?= e(asset('/js/blog-noir.js')) ?>"></script>
  <?php endif; ?>
</body>
</html>

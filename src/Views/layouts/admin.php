<?php use App\Core\Csrf; ?>
<!DOCTYPE html>
<html lang="uz">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Admin') ?> - Dualizm CMS</title>
  <style>
    body { margin: 0; font-family: Inter, Arial, sans-serif; background: #f6f4ef; color: #1f2937; }
    a { color: #1d4ed8; text-decoration: none; }
    .admin-shell { max-width: 1080px; margin: 0 auto; padding: 24px; }
    .admin-top { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 28px; }
    .admin-nav { display: flex; gap: 14px; align-items: center; flex-wrap: wrap; }
    .card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 20px; box-shadow: 0 10px 30px rgba(0,0,0,.06); }
    .grid { display: grid; gap: 18px; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
    table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; }
    th, td { padding: 12px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: top; }
    th { background: #111827; color: #fff; }
    form.inline { display: inline; }
    label { display: block; font-weight: 700; margin: 14px 0 6px; }
    input, textarea, select { width: 100%; box-sizing: border-box; border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px; font: inherit; }
    textarea { min-height: 150px; resize: vertical; }
    .btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; border: 0; border-radius: 6px; padding: 10px 14px; background: #1d4ed8; color: #fff; font-weight: 700; cursor: pointer; }
    .btn.secondary { background: #374151; }
    .btn.danger { background: #b91c1c; }
    .errors { border: 1px solid #fecaca; background: #fef2f2; color: #991b1b; padding: 12px; border-radius: 8px; }
    .success { border: 1px solid #86efac; background: #f0fdf4; color: #166534; padding: 12px; border-radius: 8px; margin-bottom: 18px; }
    .muted { color: #6b7280; font-size: 0.9em; }
    .mode-toggle { display: flex; gap: 18px; flex-wrap: wrap; margin-top: 6px; }
    .mode-opt { display: inline-flex; align-items: center; gap: 8px; font-weight: 500; margin: 8px 0 0; }
    .mode-opt input { width: auto; }
    .mode-panel { border: 1px dashed #cbd5e1; border-radius: 8px; padding: 4px 16px 16px; margin-top: 10px; }
    .code-area { min-height: 280px; font-family: Consolas, "JetBrains Mono", monospace; font-size: 0.85rem; white-space: pre; }
    .coding-admin-preview { margin-top: 12px; border: 1px solid #e5e7eb; background: #fff; border-radius: 8px; padding: 14px 16px; }
    .coding-admin-preview pre { background: #f3f4f6; padding: 12px; border-radius: 6px; overflow-x: auto; }
    .coding-admin-thumb img { max-height: 120px; border-radius: 8px; border: 1px solid #e5e7eb; margin: 6px 0; }
  </style>
  <link rel="stylesheet" href="<?= e(asset('/css/admin-shell.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('/css/footer-clock.css')) ?>">
  <?php if (($title ?? '') === 'LogsDash'): ?>
    <link rel="stylesheet" href="<?= e(asset('/css/logsdash.css')) ?>">
  <?php endif; ?>
</head>
<body<?= ($title ?? '') === 'LogsDash' ? ' class="logsdash-layout"' : '' ?>>
  <a class="admin-skip" href="#admin-main">Asosiy kontentga o‘tish</a>
  <div class="admin-shell">
    <?php
      // All /admin routes share exactly this navbar (no page-specific menus).
      $currentAdminPath = rtrim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/admin', PHP_URL_PATH) ?: '/admin'), '/') ?: '/admin';
      $adminLinks = [
        ['/admin', 'Dashboard'],
        ['/admin/users', 'Admins'],
        ['/admin/contact', 'Contact'],
        ['/admin/resume', 'Rezyume'],
        ['/admin/pages', 'Pages'],
        ['/admin/projects', 'Projects'],
        ['/admin/coding', 'Coding'],
        ['/admin/blog', 'Blog'],
        ['/admin/seo', 'SEO'],
        ['/admin/read', 'Read / Asarlar'],
        ['/admin/gallery', 'Gallery'],
        ['/admin/comments', 'Comments'],
        ['/admin/logsdash', 'LogsDash'],
      ];
    ?>
    <header class="admin-top">
      <a class="admin-brand" href="/admin" aria-label="Dualizm CMS — boshqaruv paneli">
        <span class="admin-brand-mark" aria-hidden="true">DN</span>
        <span class="admin-brand-copy"><strong>Dualizm <span>CMS</span></strong><small>Boshqaruv paneli</small></span>
      </a>
      <nav class="admin-nav" aria-label="Admin bo‘limlari">
        <?php foreach ($adminLinks as [$href, $label]):
          $navActive = $currentAdminPath === $href || ($href !== '/admin' && str_starts_with($currentAdminPath, $href . '/'));
        ?>
          <a href="<?= e($href) ?>"<?= $navActive ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
        <a class="admin-nav-site" href="/" target="_blank" rel="noopener noreferrer" title="Saytni yangi oynada ochish">↗ Sayt</a>
        <?php if (\App\Core\Auth::check()): ?>
          <form class="inline admin-nav-logout" method="post" action="/admin/logout">
            <?= Csrf::field() ?>
            <button class="btn secondary" type="submit">Chiqish</button>
          </form>
        <?php endif; ?>
      </nav>
    </header>
    <script defer src="<?= e(asset('/js/admin-nav.js')) ?>"></script>
    <?php $success = \App\Core\Session::flash('success'); ?>
    <?php if ($success): ?><div class="success" role="status"><?= e($success) ?></div><?php endif; ?>
    <main id="admin-main" class="admin-content"><?= $content ?></main>
    <footer class="admin-footer"><?php require __DIR__ . '/footer-clock.php'; ?></footer>
  </div>
</body>
</html>

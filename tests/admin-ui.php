<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/app.php';

function adminUiCheck(bool $valid, string $message): void
{
    if (!$valid) {
        throw new RuntimeException($message);
    }
}

$paths = [
    '/admin' => '/admin',
    '/admin/users' => '/admin/users',
    '/admin/resume' => '/admin/resume',
    '/admin/pages/edit?id=5' => '/admin/pages',
    '/admin/blog' => '/admin/blog',
    '/admin/read/chapters?work_id=1' => '/admin/read',
    '/admin/logsdash' => '/admin/logsdash',
    '/admin/logsdash/campaign/new' => '/admin/logsdash',
    '/admin/gallery' => '/admin/gallery',
    '/admin/comments' => '/admin/comments',
    '/admin/login' => null,
];

$expectedNav = [
    '/admin', '/admin/users', '/admin/contact', '/admin/resume', '/admin/pages', '/admin/projects',
    '/admin/coding', '/admin/blog', '/admin/read', '/admin/gallery',
    '/admin/comments', '/admin/logsdash',
];

$navTemplate = null;
foreach ($paths as $url => $active) {
    $_SERVER['REQUEST_URI'] = $url;
    $title = str_contains($url, 'logsdash') ? 'LogsDash' : 'Admin test';
    $content = '<h1>Admin smoke</h1>';
    ob_start();
    require dirname(__DIR__) . '/src/Views/layouts/admin.php';
    $html = (string) ob_get_clean();

    adminUiCheck(str_contains($html, 'admin-shell.css?v='), 'Shared admin CSS missing: ' . $url);
    adminUiCheck(str_contains($html, 'admin-nav.js?v='), 'Active admin navigation script missing: ' . $url);
    adminUiCheck(str_contains($html, 'footer-clock.css?v='), 'Clock CSS missing: ' . $url);
    adminUiCheck(str_contains($html, 'data-footer-clock="tashkent"'), 'Tashkent clock missing: ' . $url);
    adminUiCheck(str_contains($html, 'data-footer-date="local"'), 'Local date missing: ' . $url);
    adminUiCheck(str_contains($html, 'data-clock-toggle'), 'Expandable micro clock missing: ' . $url);
    adminUiCheck(str_contains($html, 'data-clock-detail hidden'), 'Clock detail must be hidden by default: ' . $url);
    adminUiCheck(!str_contains($html, 'footer-clock-card'), 'Old oversized clock cards still rendered: ' . $url);
    adminUiCheck(str_contains($html, 'id="admin-main"'), 'Admin main anchor missing: ' . $url);
    adminUiCheck(preg_match('/<nav class="admin-nav"[^>]*>(.*?)<\/nav>/s', $html, $matches) === 1, 'Admin navbar missing: ' . $url);
    $nav = $matches[1];

    preg_match_all('/<a href="(\/admin(?:\/[^"]*)?)"([^>]*)>/', $nav, $anchors, PREG_SET_ORDER);
    $hrefs = array_map(static fn(array $match): string => $match[1], $anchors);
    adminUiCheck($hrefs === $expectedNav, 'Inconsistent admin sections/order: ' . $url);

    $static = preg_replace('/ aria-current="page"/', '', $nav);
    if ($navTemplate === null) {
        $navTemplate = $static;
    } else {
        adminUiCheck($static === $navTemplate, 'Navbar changed between routes: ' . $url);
    }
    $current = array_values(array_filter($anchors, static fn(array $match): bool => str_contains($match[2], 'aria-current="page"')));
    if ($active === null) {
        adminUiCheck(count($current) === 0, 'Login should have no selected tab');
    } else {
        adminUiCheck(count($current) === 1 && $current[0][1] === $active, 'Wrong active tab: ' . $url);
    }
}

$clockCss = (string) file_get_contents(dirname(__DIR__) . '/public/css/footer-clock.css');
adminUiCheck(str_contains($clockCss, '.footer-clock__trigger'), 'Compact clock stylesheet missing');
adminUiCheck(str_contains($clockCss, 'prefers-reduced-motion'), 'Clock animation must respect reduced motion');
adminUiCheck(!str_contains($clockCss, '.footer-clock-card'), 'Old card layout leaked into new clock CSS');
$css = (string) file_get_contents(dirname(__DIR__) . '/public/css/admin-shell.css');
adminUiCheck(str_contains($css, 'position: sticky'), 'Sticky header styles missing');
adminUiCheck(str_contains($css, 'overflow-x: auto'), 'Mobile tab scrolling missing');
adminUiCheck(str_contains($css, '[aria-current="page"]'), 'Active tab styles missing');
echo "Admin navbar and footer UI render checks passed.\n";

<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Database;
use App\Repositories\BlogRepository;
use App\Repositories\CodingRepository;
use App\Repositories\PageRepository;
use App\Support\CodingFiles;

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = Database::connection();
check((string) $pdo->query("SELECT setting_value FROM site_settings WHERE setting_key = 'v2_content_migrated'")->fetchColumn() === '1', 'V2 migration marker missing');

$before = $pdo->query("SELECT updated_at FROM pages WHERE slug = 'about'")->fetchColumn();
Database::boot();
$after = $pdo->query("SELECT updated_at FROM pages WHERE slug = 'about'")->fetchColumn();
check($before === $after, 'V2 migration changed CMS content on a later boot');

$nav = array_column((new PageRepository())->navItems(), 'slug');
check(in_array('coding', $nav, true) && in_array('about', $nav, true), 'Core navigation missing');
check(!in_array('music', $nav, true) && !in_array('links', $nav, true), 'Thin pages leaked into navigation');

$quiz = $pdo->query("SELECT description, code_url FROM projects WHERE code = 'quiz-platform'")->fetch();
check(is_array($quiz) && str_contains((string) $quiz['description'], 'brauzerda'), 'Quiz description is inaccurate');
check((string) $quiz['code_url'] === '', 'Unverified quiz source link is exposed');
check((int) $pdo->query("SELECT COUNT(*) FROM projects WHERE status = 'published' AND code_url LIKE '%davlatbekjomand%'")->fetchColumn() === 0, 'Stale project source links remain');

check(CodingFiles::normalizePreviewMode('trusted', 'html') === 'safe', 'Trusted preview still enabled');
check(CodingFiles::sandboxAttr('safe') === 'allow-scripts', 'Demo sandbox permits same-origin access');
check(safe_url('//example.com') === '' && safe_url('javascript:alert(1)') === '', 'Unsafe URL accepted');
check(project_source_url('https://github.com/davlatbekjomand') === '', 'GitHub profile was displayed as a project repository');
check(project_source_url('https://github.com/Gtlider/dnorqobulov.uz') === 'https://github.com/Gtlider/dnorqobulov.uz', 'Valid project repository disappeared');
check(project_source_url('javascript:alert(1)') === '', 'Unsafe project source URL accepted');
check((new CodingRepository())->publicFind('davlatbek-norqobulov') === null, 'Internal coding note is public');
$versionedStyle = asset('/css/showcase-layout-v2.css');
check(str_starts_with($versionedStyle, '/css/showcase-layout-v2.css?v='), 'Showcase CSS is not versioned');
$expectedHash = substr((string) hash_file('sha256', base_path('public/css/showcase-layout-v2.css')), 0, 12);
check(str_ends_with($versionedStyle, $expectedHash), 'CSS URL is not content-hashed');
check(str_contains(asset('/js/home-rails.js'), '?v='), 'Carousel script is unversioned');
$commentsCss = (string) file_get_contents(base_path('public/css/selection-comment.css'));
check(str_contains($commentsCss, '.comments-stream-empty[hidden]'), 'Approved comments can be hidden behind the empty-state placeholder');
check((int) sprintf('%u', crc32('/')) === 2043925204, 'Homepage comment target id changed');
check(str_contains(asset('/css/comments-chat.css'), '?v='), 'Chat CSS is missing or unversioned');
$commentRepo = new \App\Repositories\CommentRepository();
$rootSamples = $commentRepo->roots('route', 2043925204, 4, 0);
$replyPreviews = $commentRepo->replyPreviews($rootSamples, 2);
foreach ($rootSamples as $rootSample) {
    foreach ($replyPreviews[(int) $rootSample['id']] ?? [] as $replySample) {
        check((int) $replySample['parent_id'] === (int) $rootSample['id'], 'Preview leaks replies from another thread');
        check($replySample['status'] === 'approved', 'Preview contains an unapproved reply');
    }
    check(count($replyPreviews[(int) $rootSample['id']] ?? []) <= 2, 'Reply preview exceeds limit');
}
$blog = new BlogRepository();
check(count($blog->publishedPage(1, 6)) <= 6, 'Blog page size ignored');
check($blog->countPublished() >= count($blog->publishedPage(1, 6)), 'Blog count/page mismatch');
check(array_column($blog->publishedPage(1, 6), 'id') === array_column(array_slice($blog->published(), 0, 6), 'id'), 'Blog page ordering drifted');

foreach ($pdo->query('SELECT password FROM users') as $user) {
    check(password_get_info((string) $user['password'])['algo'] !== null, 'Admin password is not hashed');
}

$resume = (new \App\Repositories\ResumeRepository())->get();
check(isset($resume['published'], $resume['sections']), 'Resume configuration unavailable');
check(is_array($resume['sections']), 'Resume sections malformed');
$sample = ['sections' => [
    ['title' => 'Hidden section', 'visible' => false, 'sort' => 0, 'cases' => [['title' => 'hidden', 'visible' => true]]],
    ['title' => 'Visible section', 'visible' => true, 'sort' => 1, 'cases' => [
        ['title' => 'Hidden case', 'visible' => false],
        ['title' => 'Shown case', 'visible' => true, 'sort' => 2, 'stage' => 'practice'],
    ]],
]];
$visibleSections = \App\Repositories\ResumeRepository::visibleSections($sample);
check(count($visibleSections) === 1 && count($visibleSections[0]['cases']) === 1, 'Resume visibility filtering failed');
check($visibleSections[0]['cases'][0]['title'] === 'Shown case', 'Wrong resume case exposed');

echo "V2 backend smoke checks passed.\n";

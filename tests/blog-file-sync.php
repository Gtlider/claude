<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Database;
use App\Repositories\BlogRepository;
use App\Support\BlogFileSync;

function ensureBlog(bool $ok, string $why): void
{
    if (!$ok) {
        throw new RuntimeException($why);
    }
}

$pdo = Database::connection();
$blog = new BlogRepository();
$slug = 'ci-blog-' . bin2hex(random_bytes(5));
$dir = base_path('content/blog');
if (!is_dir($dir)) {
    mkdir($dir, 0775, true);
}
$path = $dir . '/' . $slug . '.md';

$write = static function (string $body) use ($path): void {
    file_put_contents($path, "---\ntitle: \"CI Markdown blog\"\nstatus: published\nvisibility: public\n---\n" . $body . "\n");
};
$conflictFor = static function (array $result) use ($slug): ?array {
    foreach ($result['conflicts'] as $conflict) {
        if ($conflict['slug'] === $slug) {
            return $conflict;
        }
    }
    return null;
};

try {
    $write('First version.');
    $first = BlogFileSync::sync();
    ensureBlog($first['created'] >= 1, 'New Markdown file was not imported');
    $post = $blog->bySlug($slug);
    ensureBlog($post !== null && $post['content'] === 'First version.', 'Imported content is wrong');
    ensureBlog($post['content_format'] === 'markdown' && $post['status'] === 'published', 'Imported format/status is wrong');

    ensureBlog($conflictFor(BlogFileSync::sync()) === null, 'Unchanged file triggers conflict');
    $write('Second version.');
    $conflict = $conflictFor(BlogFileSync::sync());
    ensureBlog($conflict !== null, 'Modified file did not trigger conflict');
    ensureBlog($blog->bySlug($slug)['content'] === 'First version.', 'Modified file silently overwrote DB');

    BlogFileSync::resolve($slug, 'file', $conflict['file_hash'], $conflict['db_hash']);
    ensureBlog($blog->bySlug($slug)['content'] === 'Second version.', 'Admin file choice did not update DB');
    ensureBlog($conflictFor(BlogFileSync::sync()) === null, 'Approved file still triggers conflict');

    $pdo->prepare('UPDATE blog_posts SET content = :content WHERE slug = :slug')
        ->execute(['content' => 'Admin authored version.', 'slug' => $slug]);
    $conflict = $conflictFor(BlogFileSync::sync());
    ensureBlog($conflict !== null, 'Admin DB edit did not trigger conflict');
    BlogFileSync::resolve($slug, 'db', $conflict['file_hash'], $conflict['db_hash']);
    ensureBlog($conflictFor(BlogFileSync::sync()) === null, 'Approved DB choice still triggers conflict');
    ensureBlog($blog->bySlug($slug)['content'] === 'Admin authored version.', 'DB choice overwrote post');

    $write('Third version.');
    $conflict = $conflictFor(BlogFileSync::sync());
    ensureBlog($conflict !== null, 'Next git change was not detected after DB choice');
    ensureBlog($blog->bySlug($slug)['content'] === 'Admin authored version.', 'Git edit overwrote admin after DB choice');
    $pdo->prepare('UPDATE blog_posts SET content = :content WHERE slug = :slug')
        ->execute(['content' => 'Changed while reviewing.', 'slug' => $slug]);
    try {
        BlogFileSync::resolve($slug, 'file', $conflict['file_hash'], $conflict['db_hash']);
        throw new RuntimeException('Stale decision was accepted');
    } catch (RuntimeException $e) {
        ensureBlog($e->getMessage() !== 'Stale decision was accepted', 'Stale decision was accepted');
    }
    echo "Markdown sync and no-overwrite checks passed.\n";
} finally {
    if (is_file($path)) {
        unlink($path);
    }
    $pdo->prepare('DELETE FROM blog_file_versions WHERE slug = :slug')->execute(['slug' => $slug]);
    $pdo->prepare('DELETE FROM blog_posts WHERE slug = :slug')->execute(['slug' => $slug]);
}

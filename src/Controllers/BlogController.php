<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\BlogRepository;
use App\Support\ContentRenderer;

final class BlogController
{
    public function index(): void
    {
        $repo = new BlogRepository();
        $perPage = 6;
        $total = $repo->countPublished();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $param = $_GET['page'] ?? '1';
        $page = filter_var($param, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($page === false || $page === null) {
            \redirect('/blog');
        }
        if ($page > $totalPages) {
            http_response_code(404);
            View::render('public/404', ['title' => 'Blog sahifasi topilmadi']);
            return;
        }

        View::render('public/blog/index', [
            'title' => 'Blog' . ($page > 1 ? ' · ' . $page . '-sahifa' : '') . ' | Davlatbek Norqobulov',
            'description' => 'Davlatbek Norqobulovning hikoyalari, satirik maqolalari, jamiyat haqidagi mulohazalari va texnik qo‘llanmalari.',
            'canonical' => \absolute_url('/blog' . ($page > 1 ? '?page=' . $page : '')),
            'posts' => $repo->publishedPage($page, $perPage),
            'pageNumber' => $page,
            'totalPages' => $totalPages,
            'postCount' => $total,
        ]);
    }

    public function show(string $slug): void
    {
        if (preg_match('/^([a-z0-9-]+)\.(md|json)$/D', $slug, $parts)) {
            (new DiscoveryController())->article($parts[1], $parts[2]);
            return;
        }
        $post = (new BlogRepository())->publishedBySlug(\slugify($slug));
        if (!$post) {
            http_response_code(404);
            View::render('public/404', ['title' => 'Post topilmadi']);
            return;
        }

        $links = (new BlogRepository())->publicLinks();
        $position = array_search($post['slug'], array_column($links, 'slug'), true);
        $contentHtml = ContentRenderer::render(
            (string) ($post['content'] ?? ''),
            (string) ($post['content_format'] ?? 'plain')
        );

        View::render('public/blog/show', [
            'title' => ($post['seo_title'] ?? '') ?: ($post['title'] . ' | Davlatbek Norqobulov'),
            'description' => ($post['seo_description'] ?? '') ?: (($post['description'] ?? '') ?: $post['title']),
            'canonical' => \absolute_url('/blog/' . $post['slug']),
            'ogImage' => $post['cover_image'] ?: '/assets/og-image.png',
            'ogType' => 'article',
            'post' => $post,
            'neighbors' => $position === false ? [] : array_filter([$links[$position-1] ?? null, $links[$position+1] ?? null]),
            'contentHtml' => $contentHtml,
            'commentTarget' => ['type' => 'blog', 'id' => (int) $post['id']],
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Repositories\PageRepository;
use App\Support\ContentRenderer;

final class PageController
{
    public function show(?string $slug = null): void
    {
        $slug = $slug ?: trim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/');
        $page = (new PageRepository())->publishedBySlug($slug);

        // Private sahifa public'dan butunlay yashiriladi (mavjudligini ham bildirmaymiz).
        if (!$page || ((string) ($page['visibility'] ?? 'public') === 'private' && !Auth::check())) {
            http_response_code(404);
            View::render('public/404', ['title' => 'Sahifa topilmadi']);
            return;
        }

        $contentHtml = ContentRenderer::render(
            (string) ($page['content'] ?? ''),
            (string) ($page['content_format'] ?? 'plain')
        );

        View::render('public/page', [
            'title' => $page['seo_title'] ?: ($page['title'] . ' - Davlatbek Norqobulov'),
            'description' => $page['seo_description'] ?: ($page['excerpt'] ?: $page['title']),
            'canonical' => \absolute_url('/' . $page['slug']),
            'page' => $page,
            'contentHtml' => $contentHtml,
            'commentTarget' => ['type' => 'page', 'id' => (int) $page['id']],
        ]);
    }
}

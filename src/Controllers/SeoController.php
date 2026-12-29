<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\BlogRepository;
use App\Repositories\CodingRepository;
use App\Repositories\GalleryRepository;
use App\Repositories\PageRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\ResumeRepository;

final class SeoController
{
    public function sitemap(): void
    {
        $urls = ['/', '/projects', '/archive'];
        $modified = [];

        foreach ((new PageRepository())->navItems() as $page) {
            if (!in_array(($page['slug'] ?? ''), ['home', 'coding', 'rezyume'], true)) {
                $urls[] = '/' . $page['slug'];
            }
        }
        foreach ((new ProjectRepository())->published() as $project) {
            $urls[] = '/project/' . $project['slug'];
        }
        foreach ((new BlogRepository())->published() as $post) {
            $path = '/blog/' . $post['slug'];
            $urls[] = $path;
            $modified[$path] = $post['updated_at'] ?: $post['created_at'];
        }
        foreach ((new CodingRepository())->public() as $entry) {
            $urls[] = '/coding/' . $entry['slug'];
        }
        if ((new GalleryRepository())->published() !== []) {
            $urls[] = '/galereya';
        }
        $urls[] = '/blog';
        $urls[] = '/coding';
        if (!empty((new ResumeRepository())->get()['published'])) {
            $urls[] = '/rezyume';
        }

        $urls = array_values(array_unique($urls));

        header('Content-Type: application/xml; charset=utf-8');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            echo "  <url><loc>" . \e(\absolute_url($url)) . "</loc>\n";
            if (!empty($modified[$url]) && ($timestamp = strtotime((string) $modified[$url])) !== false) {
                echo '<lastmod>' . date('Y-m-d', $timestamp) . '</lastmod>';
            }
            echo "</url>\n";
        }
        echo '</urlset>';
    }

    public function indexNowKey(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo (string) getenv('INDEXNOW_KEY');
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /comments\n";
        echo "Disallow: /coding/file\n";
        echo "Sitemap: " . \absolute_url('/sitemap.xml') . "\n";
    }
}

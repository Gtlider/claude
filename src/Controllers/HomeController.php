<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\BlogRepository;
use App\Repositories\CodingRepository;
use App\Repositories\PageRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\SettingRepository;

final class HomeController
{
    public function index(): void
    {
        $projectsRepo = new ProjectRepository();
        $projects = $projectsRepo->published();
        $coding = (new CodingRepository())->public();
        usort($coding, static fn (array $a, array $b): int =>
            strcmp((string) ($b['updated_at'] ?? ''), (string) ($a['updated_at'] ?? ''))
        );
        View::render('public/home', [
            'title' => 'dnorqobulov — Davlatbek Norqobulov | Blog va loyihalar',
            'description' => 'dnorqobulov.uz — Davlatbek Norqobulovning shaxsiy sayti. O‘zbek tilidagi hikoyalar, ijtimoiy mulohazalar, dasturiy loyihalar va kod namunalari.',
            'canonical' => \absolute_url('/'),
            'page' => (new PageRepository())->publishedBySlug('home'),
            // Oldingi yashirin '/' route izohlari bilan bir xil target.
            'commentTarget' => [
                'type' => 'route',
                'id' => (int) sprintf('%u', crc32('/')),
                'path' => '/',
            ],
            'projects' => $projects,
            'projectsForGalaxy' => $projectsRepo->forGalaxy($projects),
            'otherCoding' => array_slice($coding, 8),
            'olderPosts' => array_slice((new BlogRepository())->publicLinks(), 8),
            'featuredCoding' => array_slice($coding, 0, 8),
            'recentPosts' => (new BlogRepository())->publishedPage(1, 8),
            'contact' => (new SettingRepository())->homeContact(),
        ]);
    }
}

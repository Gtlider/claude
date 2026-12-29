<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Repositories\ResumeRepository;

final class ResumeController
{
    public function index(): void
    {
        $config = (new ResumeRepository())->get();
        if (empty($config['published']) && !Auth::check()) {
            http_response_code(404);
            header('X-Robots-Tag: noindex, nofollow');
            View::render('public/404', ['title' => 'Sahifa topilmadi']);
            return;
        }
        if (empty($config['published'])) {
            header('X-Robots-Tag: noindex, nofollow');
        }

        View::render('public/resume', [
            'title' => 'Rezyume — ' . (string) $config['name'],
            'description' => (string) ($config['headline'] ?: 'Kompetensiyalar va amaliy keyslar'),
            'canonical' => \absolute_url('/rezyume'),
            'resume' => $config,
            'sections' => ResumeRepository::visibleSections($config),
            'disableComments' => true,
        ]);
    }
}

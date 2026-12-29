<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Repositories\GalleryRepository;

final class GalleryController
{
    public function index(): void
    {
        $items = (new GalleryRepository())->published();
        View::render('public/gallery/index', [
            'title' => 'Galereya - Davlatbek Norqobulov',
            'description' => 'Portfolio media, screenshots and engineering visuals.',
            'canonical' => \absolute_url('/galereya'),
            'items' => $items,
        ]);
    }
}

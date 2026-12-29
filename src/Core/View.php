<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    /** @param array<string,mixed> $data */
    public static function render(string $view, array $data = [], string $layout = 'app'): void
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require \base_path('src/Views/' . $view . '.php');
        $content = ob_get_clean();
        require \base_path('src/Views/layouts/' . $layout . '.php');
    }
}

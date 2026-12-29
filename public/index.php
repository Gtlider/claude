<?php

declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

// Dev: PHP'ning o'rnatilgan serveri (php -S ... public/index.php) router skriptini
// HAR bir so'rovga ishga tushiradi, shu sababli statik fayllar (css/js/rasm/logo) ham
// shu yerga keladi. Mavjud faylni to'g'ridan-to'g'ri uzatamiz. Production (Apache/nginx)
// PHP_SAPI 'cli-server' bo'lmagani uchun bu blokni o'tkazib yuboradi.
if (PHP_SAPI === 'cli-server') {
    $requestPath = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    $file = realpath(__DIR__ . $requestPath);
    if ($file !== false && str_starts_with($file, realpath(__DIR__) . DIRECTORY_SEPARATOR) && is_file($file)) {
        return false;
    }
}

// Revalidate HTML on navigation; versioned static assets retain their cache.
header('Cache-Control: no-cache, must-revalidate');

try {
    $app = require dirname(__DIR__) . '/bootstrap/app.php';
    $router = require dirname(__DIR__) . '/bootstrap/routes.php';
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
} catch (Throwable $error) {
    error_log((string) $error);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!doctype html><html lang="uz"><meta charset="UTF-8"><title>Server xatosi</title><main><h1>Server xatosi</h1><p>So\'rovni hozir bajarib bo\'lmadi. Keyinroq qayta urinib ko\'ring.</p></main></html>';
}

<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $path = dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

function base_path(string $path = ''): string
{
    return dirname(__DIR__) . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function safe_url(mixed $url): string
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }

    if (preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
        return '';
    }

    if ($url[0] === '#') {
        return $url;
    }
    if ($url[0] === '/') {
        return str_starts_with($url, '//') || str_contains($url, '\\') ? '' : $url;
    }

    if (preg_match('#^https?://#i', $url) === 1) {
        return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
    }
    return preg_match('/^mailto:[^@\s]+@[^@\s]+\.[^@\s]+$/i', $url) === 1 ? $url : '';
}

/**
 * Project source CTA must point to source, not merely to a developer profile.
 * In particular, old production SQLite rows may still contain a GitHub profile URL.
 */
function project_source_url(mixed $url): string
{
    $url = safe_url($url);
    if ($url === '' || preg_match('#^https?://#i', $url) !== 1) {
        return '';
    }

    $host = strtolower((string) parse_url($url, PHP_URL_HOST));
    if (in_array($host, [
        'github.com', 'www.github.com',
        'gitlab.com', 'www.gitlab.com',
        'bitbucket.org', 'www.bitbucket.org',
        'codeberg.org', 'www.codeberg.org',
    ], true)) {
        $parts = explode('/', trim((string) parse_url($url, PHP_URL_PATH), '/'));
        if (count($parts) < 2 || $parts[0] === '' || $parts[1] === '') {
            return '';
        }
    }

    return $url;
}

/**
 * Asset URL: kontentga asoslangan versiya.
 * Rsync saqlab qolgan mtime yoki brauzerning eski CSS keshi dizaynni
 * buzmasligi uchun nom emas, faylning SHA-256 qiymatidan foydalanamiz.
 */
function asset(string $path): string
{
    static $versions = [];
    $path = '/' . ltrim($path, '/');
    if (array_key_exists($path, $versions)) {
        return $versions[$path];
    }
    $file = base_path('public' . $path);
    if (!is_file($file)) {
        return $versions[$path] = $path;
    }
    $hash = @hash_file('sha256', $file);
    $version = is_string($hash) && $hash !== ''
        ? substr($hash, 0, 12)
        : (string) (@filemtime($file) ?: '');
    return $versions[$path] = $path . ($version !== '' ? '?v=' . $version : '');
}

function absolute_url(string $path = ''): string
{
    $path = $path !== '' ? $path : (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

    $configured = trim((string) (getenv('APP_URL') ?: ''));
    if ($configured !== '' && preg_match('#^https?://#i', $configured) === 1) {
        return rtrim($configured, '/') . '/' . ltrim($path, '/');
    }

    return 'https://dnorqobulov.uz/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 302);
    exit;
}

function admin_redirect(string $path): never
{
    $action = basename((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH));
    $message = match ($action) {
        'store' => 'Yangi yozuv yaratildi.',
        'update' => "O'zgarishlar saqlandi.",
        'delete' => "Yozuv o'chirildi.",
        'status' => 'Holat yangilandi.',
        default => 'Amal bajarildi.',
    };
    \App\Core\Session::flash('success', $message);
    redirect($path);
}

function abort_response(int $status, string $message): never
{
    http_response_code($status);
    echo $message;
    exit;
}

/**
 * Navbar ikonalari xaritasi (kalit => SVG ichki markup, viewBox 0 0 24 24).
 * @return array<string,string>
 */
function nav_icons(): array
{
    return [
        'home' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'gallery' => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
        'code' => '<polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/>',
        'music' => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'star' => '<polygon points="12 2 15 9 22 9 16.5 13.5 18.5 21 12 16.5 5.5 21 7.5 13.5 2 9 9 9"/>',
        'doc' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
    ];
}

function nav_icon(string $key): string
{
    $icons = nav_icons();
    return $icons[$key] ?? $icons['doc'];
}

function slugify(string $value): string
{
    $value = trim(strtolower($value));
    $map = [
        'o‘' => 'o', 'g‘' => 'g', 'sh' => 'sh', 'ch' => 'ch',
        'ў' => 'o', 'ғ' => 'g', 'қ' => 'q', 'ҳ' => 'h',
    ];
    $value = strtr($value, $map);
    $value = preg_replace('/[^a-z0-9]+/u', '-', $value) ?: '';
    $value = trim($value, '-');

    return $value !== '' ? $value : 'item';
}

// Do not hold PHP's exclusive session-file lock while opening/updating SQLite.
// Concurrent first-party analytics requests otherwise serialize page navigation.
App\Core\Database::boot();
App\Core\Session::start();

return true;

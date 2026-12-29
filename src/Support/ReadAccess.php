<?php

declare(strict_types=1);

namespace App\Support;

final class ReadAccess
{
    public static function isMobile(): bool
    {
        // User-Agent is only a best-effort filter, NOT device attestation.
        return preg_match('/Android|iPhone|iPad|iPod/i', (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')) === 1;
    }

    public static function headers(): void
    {
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow, noarchive');
        header("Content-Security-Policy: frame-ancestors 'none'");
        header('X-Frame-Options: DENY');
    }

    public static function grant(array $work): void
    {
        session_regenerate_id(true);
        $_SESSION['read_grants'][(int) $work['id']] = [
            'expires' => time() + 1800,
            'revision' => (string) $work['access_revision'],
        ];
    }

    public static function granted(array $work): bool
    {
        if (($work['visibility'] ?? '') === 'private' && !self::isMobile()) {
            return false;
        }
        $grant = $_SESSION['read_grants'][(int) $work['id']] ?? null;
        return is_array($grant)
            && (int) ($grant['expires'] ?? 0) > time()
            && hash_equals((string) ($work['access_revision'] ?? ''), (string) ($grant['revision'] ?? ''));
    }
}

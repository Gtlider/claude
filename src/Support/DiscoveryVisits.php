<?php
declare(strict_types=1);

namespace App\Support;

use App\Core\Database;

final class DiscoveryVisits
{
    // Bounded counters, no IP addresses, cookies, query strings or raw user agents.
    public static function observe(string $path): void
    {
        if (PHP_SAPI === 'cli' || !preg_match('~^/(?:blog(?:/[^/]+)?|markdown(?:/[^/]+)?|archive(?:\.json)?|llms(?:-full)?\.txt|rss\.xml|feed\.json|sitemap\.xml|robots\.txt)?$~D', $path)) {
            return;
        }
        if (!preg_match('~\b(OAI-SearchBot|ChatGPT-User|GPTBot|Claude-User|Claude-SearchBot|ClaudeBot|Googlebot|bingbot|YandexBot|PerplexityBot|Perplexity-User)\b~i', $_SERVER['HTTP_USER_AGENT'] ?? '', $match)) {
            return;
        }
        $agent = strtolower($match[1]);
        $group = str_starts_with($path, '/blog/') ? 'article' : (str_starts_with($path, '/markdown/') ? 'markdown' : $path);
        register_shutdown_function(static function () use ($agent, $group): void {
            try {
                $db = self::db();
                $query = $db->prepare('INSERT INTO discovery_visits (agent,section,status,seen,hits) VALUES (?,?,?,?,1)
                    ON CONFLICT(agent,section) DO UPDATE SET hits=hits+1, seen=excluded.seen, status=excluded.status');
                $query->execute([$agent, $group, http_response_code() ?: 200, gmdate('Y-m-d H:i:s')]);
            } catch (\Throwable $e) {
                error_log('Discovery counter unavailable');
            }
        });
    }

    private static function db(): \PDO
    {
        $db = Database::connection();
        $db->exec('CREATE TABLE IF NOT EXISTS discovery_visits (agent TEXT, section TEXT, status INTEGER, seen TEXT, hits INTEGER, PRIMARY KEY(agent,section))');
        return $db;
    }

    public static function report(): array
    {
        return self::db()->query('SELECT * FROM discovery_visits ORDER BY seen DESC')->fetchAll();
    }
}

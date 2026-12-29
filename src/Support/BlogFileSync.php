<?php

declare(strict_types=1);

namespace App\Support;

use App\Core\Database;
use App\Repositories\BlogRepository;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Git-tracked Markdown -> SQLite. New slugs are imported; existing posts are
 * NEVER overwritten by file changes without an authenticated admin decision.
 *
 * Store an accepted pair of hashes, not just "last file hash": edits on EITHER
 * side are surfaced until the owner explicitly chooses the authority.
 */
final class BlogFileSync
{
    private const REL_DIR = 'content/blog';
    private const MAX_BYTES = 1048576;
    private const FIELDS = [
        'title', 'description', 'content', 'content_format', 'cover_image',
        'tags', 'seo_title', 'seo_description', 'status', 'visibility',
    ];

    /** @return array{created:int,conflicts:array,errors:array} */
    public static function sync(): array
    {
        $result = ['created' => 0, 'conflicts' => [], 'errors' => []];
        $dir = \base_path(self::REL_DIR);
        if (!is_dir($dir)) {
            return $result;
        }

        $pdo = Database::connection();
        self::ensureSchema($pdo);
        $blog = new BlogRepository();
        $files = glob($dir . '/*.md') ?: [];
        sort($files, SORT_STRING);

        foreach ($files as $path) {
            try {
                $candidate = self::read($path);
                $slug = $candidate['slug'];
                $post = $blog->bySlug($slug);

                if ($post === null) {
                    try {
                        $blog->create($candidate['data']);
                        $post = $blog->bySlug($slug);
                        if ($post === null) {
                            throw new RuntimeException('Imported article cannot be found.');
                        }
                        self::accept($pdo, $slug, $candidate['hash'], self::dbHash($post));
                        $result['created']++;
                        continue;
                    } catch (PDOException $e) {
                        // Two requests may discover the same new post at once.
                        $post = $blog->bySlug($slug);
                        if ($post === null) {
                            throw $e;
                        }
                    }
                }

                $dbHash = self::dbHash($post);
                $accepted = self::accepted($pdo, $slug);
                if ($accepted === null && $dbHash === self::dbHash($candidate['data'])) {
                    // A legacy DB post already matches the committed file.
                    self::accept($pdo, $slug, $candidate['hash'], $dbHash);
                    continue;
                }

                $changed = $accepted === null
                    || !hash_equals((string) $accepted['file_hash'], $candidate['hash'])
                    || !hash_equals((string) $accepted['db_hash'], $dbHash);
                if ($changed) {
                    $result['conflicts'][] = [
                        'slug' => $slug,
                        'path' => self::REL_DIR . '/' . basename($path),
                        'file_hash' => $candidate['hash'],
                        'db_hash' => $dbHash,
                        'file' => $candidate['data'],
                        'db' => $post,
                    ];
                }
            } catch (Throwable $e) {
                $result['errors'][] = basename($path) . ': ' . $e->getMessage();
                error_log('Blog markdown sync: ' . basename($path) . ': ' . $e->getMessage());
            }
        }
        return $result;
    }

    /** Admin-only action. The expected hashes guard against stale approvals. */
    public static function resolve(string $slug, string $choice, string $fileHash, string $dbHash): void
    {
        if (!in_array($choice, ['file', 'db'], true)
            || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) !== 1) {
            throw new RuntimeException('Noto‘g‘ri so‘rov.');
        }

        $path = \base_path(self::REL_DIR . '/' . $slug . '.md');
        $file = self::read($path);
        $pdo = Database::connection();
        self::ensureSchema($pdo);
        $blog = new BlogRepository();

        $pdo->beginTransaction();
        try {
            $db = $blog->bySlug($slug);
            if ($db === null
                || !hash_equals($fileHash, $file['hash'])
                || !hash_equals($dbHash, self::dbHash($db))) {
                throw new RuntimeException('Fayl yoki DB o‘zgargan. Sahifani yangilab, qaytadan tekshiring.');
            }

            if ($choice === 'file') {
                $blog->update((int) $db['id'], $file['data']);
                $db = $blog->bySlug($slug);
                if ($db === null) {
                    throw new RuntimeException('Saqlangan post topilmadi.');
                }
            }

            // Choosing DB accepts the present divergence, but NEVER writes
            // into the git-managed .md file.
            self::accept($pdo, $slug, $file['hash'], self::dbHash($db));
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @return array{slug:string,hash:string,data:array} */
    private static function read(string $path): array
    {
        $dir = realpath(\base_path(self::REL_DIR));
        $actual = realpath($path);
        if ($dir === false || $actual === false || dirname($actual) !== $dir
            || is_link($path) || !is_file($path) || filesize($path) > self::MAX_BYTES) {
            throw new RuntimeException('Markdown fayl xavfsiz emas yoki 1 MB dan katta.');
        }

        $slug = substr(basename($path), 0, -3);
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) !== 1) {
            throw new RuntimeException('Fayl nomi faqat kichik lotin harflari, son va defisdan iborat bo‘lsin.');
        }

        $raw = file_get_contents($path);
        if ($raw === false || strlen($raw) > self::MAX_BYTES) {
            throw new RuntimeException('Faylni o‘qib bo‘lmadi.');
        }
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw) ?? $raw;
        $normalized = str_replace(["\r\n", "\r"], "\n", $raw);
        $meta = [];
        $body = $normalized;

        if (str_starts_with($body, "---\n")) {
            if (preg_match('/\A---\n(.*?)\n---[ \t]*\n/s', $body, $matches) !== 1) {
                throw new RuntimeException('Front matter yopuvchi --- topilmadi.');
            }
            $body = substr($body, strlen($matches[0]));
            foreach (explode("\n", $matches[1]) as $line) {
                if (trim($line) === '' || str_starts_with(ltrim($line), '#')) {
                    continue;
                }
                if (preg_match('/^([a-z_]+):[ \t]*(.*)$/', $line, $m) !== 1) {
                    throw new RuntimeException('Metadata uchun faqat oddiy key: value qatorlar qo‘llanadi.');
                }
                $meta[$m[1]] = self::unquote(trim($m[2]));
            }
        }

        if (isset($meta['slug']) && $meta['slug'] !== $slug) {
            throw new RuntimeException('slug fayl nomiga teng bo‘lishi shart.');
        }

        $body = trim($body);
        $title = trim($meta['title'] ?? '');
        if ($title === '' && preg_match('/^# (.+)\n?/u', $body, $m) === 1) {
            $title = trim($m[1]);
            $body = trim(substr($body, strlen($m[0])));
        }
        if ($title === '' || $body === '') {
            throw new RuntimeException('Maqola sarlavhasi va matni bo‘sh bo‘lmasligi kerak.');
        }

        $status = $meta['status'] ?? 'published';
        $visibility = $meta['visibility'] ?? 'public';
        if (!in_array($status, ['draft', 'published'], true)
            || !in_array($visibility, ['public', 'private'], true)) {
            throw new RuntimeException('status yoki visibility qiymati noto‘g‘ri.');
        }

        $tags = trim($meta['tags'] ?? '');
        if (str_starts_with($tags, '[') && str_ends_with($tags, ']')) {
            $tags = substr($tags, 1, -1);
        }
        $tags = implode(', ', array_filter(array_map(
            static fn (string $tag): string => trim($tag, " \t\n\r\0\x0B\"'"),
            explode(',', $tags)
        )));

        $description = trim($meta['description'] ?? '');
        if ($description === '') {
            $plain = preg_replace('/[\[\]#*_\x60>]/u', '', $body) ?? $body;
            $description = trim((string) preg_replace('/\s+/u', ' ', $plain));
            $description = function_exists('mb_substr') ? mb_substr($description, 0, 160) : substr($description, 0, 160);
        }
        $data = [
            'title' => $title,
            'slug' => $slug,
            'description' => $description,
            'content' => $body,
            'content_format' => 'markdown',
            'cover_image' => trim($meta['cover_image'] ?? $meta['cover'] ?? ''),
            'tags' => $tags,
            'seo_title' => trim($meta['seo_title'] ?? ''),
            'seo_description' => trim($meta['seo_description'] ?? ''),
            'status' => $status,
            'visibility' => $visibility,
        ];
        return ['slug' => $slug, 'hash' => hash('sha256', $raw), 'data' => $data];
    }

    private static function unquote(string $value): string
    {
        if (strlen($value) >= 2 && in_array($value[0], ['"', "'"], true) && $value[-1] === $value[0]) {
            return substr($value, 1, -1);
        }
        return $value;
    }

    private static function dbHash(array $post): string
    {
        $values = [];
        foreach (self::FIELDS as $field) {
            $values[$field] = (string) ($post[$field] ?? '');
        }
        return hash('sha256', json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    private static function ensureSchema(PDO $pdo): void
    {
        $pdo->exec('CREATE TABLE IF NOT EXISTS blog_file_versions (
            slug TEXT PRIMARY KEY,
            file_hash TEXT NOT NULL,
            db_hash TEXT NOT NULL,
            reviewed_at TEXT NOT NULL
        )');
    }

    private static function accepted(PDO $pdo, string $slug): ?array
    {
        $stmt = $pdo->prepare('SELECT file_hash, db_hash FROM blog_file_versions WHERE slug = :slug');
        $stmt->execute(['slug' => $slug]);
        return $stmt->fetch() ?: null;
    }

    private static function accept(PDO $pdo, string $slug, string $fileHash, string $dbHash): void
    {
        $stmt = $pdo->prepare('INSERT INTO blog_file_versions (slug, file_hash, db_hash, reviewed_at)
            VALUES (:slug, :file_hash, :db_hash, :reviewed_at)
            ON CONFLICT(slug) DO UPDATE SET file_hash = excluded.file_hash,
                db_hash = excluded.db_hash, reviewed_at = excluded.reviewed_at');
        $stmt->execute([
            'slug' => $slug,
            'file_hash' => $fileHash,
            'db_hash' => $dbHash,
            'reviewed_at' => date('c'),
        ]);
    }
}

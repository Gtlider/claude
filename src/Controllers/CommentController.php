<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Repositories\BlogRepository;
use App\Repositories\CodingRepository;
use App\Repositories\ProjectRepository;
use App\Repositories\CommentRepository;
use App\Repositories\GalleryRepository;
use App\Repositories\PageRepository;

/**
 * Umumiy comment dvigateli — public yuz.
 * Public commentlar ISHONILMAYDI: faqat name + description, plain text (HTML/skript yo'q).
 * Performans: faqat root'lar yoki tanlangan subtree yuklanadi (butun daraxt emas).
 */
final class CommentController
{
    private const MAX_NAME = 80;
    private const MAX_DESC = 2000;
    private const PAGE_SIZE = 20;
    private const MIN_SECONDS_BETWEEN_COMMENTS = 8;

    private CommentRepository $comments;

    public function __construct()
    {
        $this->comments = new CommentRepository();
    }

    /** GET /comments/stream?type=page&id=12&offset=0 → root commentlar (sahifalangan). */
    public function stream(): void
    {
        // Read-only comment requests must never block an HTML navigation
        // via PHP's exclusive session-file lock during SQLite queries.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $type = (string) Request::input('type');
        $id = Request::int('id');
        if (!in_array($type, CommentRepository::TARGET_TYPES, true) || $this->resolveTarget($type, $id) === null) {
            $this->json(['roots' => [], 'total' => 0, 'hasMore' => false]);
        }
        $offset = max(0, Request::int('offset'));
        // Bosh sahifa 4 tadan ko'rsatadi, "Hammasi" oynasi esa 20 tadan.
        $limit = max(1, min(self::PAGE_SIZE, Request::int('limit') ?: self::PAGE_SIZE));
        $roots = $this->comments->roots($type, $id, $limit, $offset);
        $previews = $this->comments->replyPreviews($roots, 2);
        $total = $this->comments->countRoots($type, $id);
        $shaped = [];
        foreach ($roots as $root) {
            $item = $this->shape($root);
            $item['preview_replies'] = array_map([$this, 'shape'], $previews[(int) $root['id']] ?? []);
            $shaped[] = $item;
        }

        $this->json([
            'roots' => $shaped,
            'total' => $total,
            'hasMore' => ($offset + count($roots)) < $total,
        ]);
    }

    /** GET /comments/tree?id=42 → faqat shu root commentning butun subtree'si. */
    public function tree(): void
    {
        // Read-only comment requests must never block an HTML navigation
        // via PHP's exclusive session-file lock during SQLite queries.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $id = Request::int('id');
        $tree = $this->comments->tree($id);
        if ($tree === null) {
            $this->json(['error' => 'topilmadi'], 404);
        }
        $this->json(['tree' => $this->shape($tree)]);
    }

    /** POST /comments — yangi comment yoki reply. CSRF + plain-text + validatsiya. */
    public function store(): void
    {
        Csrf::verify();

        if (trim((string) Request::input('website')) !== '') {
            $this->fail('Izoh qabul qilinmadi.', '/');
        }

        $last = (int) ($_SESSION['_last_comment_at'] ?? 0);
        if ($last > 0 && time() - $last < self::MIN_SECONDS_BETWEEN_COMMENTS) {
            $this->fail('Biroz kutib qayta urinib ko‘ring.', '/');
        }

        $type = (string) Request::input('type');
        $id = Request::int('id');
        $target = $this->resolveTarget($type, $id);
        if (!in_array($type, CommentRepository::TARGET_TYPES, true) || $target === null) {
            $this->fail('Bu kontentga izoh yozib bo‘lmaydi.', $target['url'] ?? '/');
        }

        // Reply bo'lsa — parent shu targetga tegishli va tasdiqlangan bo'lishi shart.
        $parentId = Request::int('parent_id');
        if ($parentId > 0) {
            $parent = $this->comments->find($parentId);
            if (!$parent
                || (string) $parent['target_type'] !== $type
                || (int) $parent['target_id'] !== $id
                || (string) $parent['status'] !== 'approved') {
                $this->fail('Javob beriladigan izoh topilmadi.', $target['url']);
            }
        }

        $name = $this->plain((string) Request::input('name'), self::MAX_NAME);
        $desc = $this->plain((string) Request::input('description'), self::MAX_DESC);
        if ($name === '' || $desc === '') {
            $this->fail('Ism va izoh matni bo‘sh bo‘lmasligi kerak.', $target['url']);
        }

        $newId = $this->comments->create([
            'target_type' => $type,
            'target_id' => $id,
            'parent_id' => $parentId > 0 ? $parentId : null,
            'name' => $name,
            'description' => $desc,
            'status' => 'pending',
        ]);
        $_SESSION['_last_comment_at'] = time();

        if ($this->wantsJson()) {
            $created = $this->comments->find($newId);
            $this->json(['ok' => true, 'comment' => $created ? $this->shape($created) : null]);
        }
        \redirect($target['url'] . '#comments');
    }

    // ---- yordamchilar ----

    /**
     * Target mavjud va izohlash mumkinmi. public sahifa → hamma; private → faqat auth.
     * blog/gallery_media hali yo'q → null (modul qo'shilgach kengaytiriladi).
     * @return array{url:string}|null
     */
    private function resolveTarget(string $type, int $id): ?array
    {
        if ($type === 'route') {
            // Alohida sahifalar uchun migratsiyasiz comment target: URL'ning
            // unsigned CRC32 identifikatori. URL serverda qayta tasdiqlanadi.
            $path = (string) Request::input('path');
            if (strlen($path) > 180
                || !preg_match('~^/(?:[a-z0-9_-]+(?:/[a-z0-9_-]+)*)?$~D', $path)
                || (int) sprintf('%u', crc32($path)) !== $id) {
                return null;
            }
            if (in_array($path, ['/', '/projects', '/coding', '/blog', '/gallery', '/galereya'], true)) {
                return ['url' => $path];
            }
            if (preg_match('~^/project/([a-z0-9-]+)$~D', $path, $m)
                && (new ProjectRepository())->publishedBySlug($m[1])) {
                return ['url' => $path];
            }
            if (preg_match('~^/coding/([a-z0-9-]+)$~D', $path, $m)
                && (new CodingRepository())->publicFind($m[1])) {
                return ['url' => $path];
            }
            return null;
        }

        if ($type === 'page') {
            $page = (new PageRepository())->find($id);
            if (!$page || (string) ($page['status'] ?? '') !== 'published') {
                return null;
            }
            $public = (string) ($page['visibility'] ?? 'public') === 'public';
            if ($public || Auth::check()) {
                return ['url' => '/' . $page['slug']];
            }
        }

        if ($type === 'blog') {
            $post = (new BlogRepository())->find($id);
            if (!$post
                || (string) ($post['status'] ?? '') !== 'published'
                || (string) ($post['visibility'] ?? 'public') !== 'public') {
                return null;
            }
            return ['url' => '/blog/' . $post['slug']];
        }

        if ($type === 'gallery_media') {
            $item = (new GalleryRepository())->publicFind($id);
            if ($item) {
                return ['url' => '/gallery#media-' . $item['id']];
            }
        }
        return null;
    }

    /** Plain text: HTML olib tashlanadi, bo'shliqlar me'yorlanadi, uzunlik cheklanadi. */
    private function plain(string $value, int $max): string
    {
        $value = strip_tags($value);
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = preg_replace('/[ \t]+/', ' ', $value) ?? $value;
        $value = preg_replace('/\n{3,}/', "\n\n", $value) ?? $value;
        $value = trim($value);
        if (preg_match('/^.{0,' . $max . '}/su', $value, $m) === 1) {
            $value = $m[0];
        }
        return $value;
    }

    /** @param array<string,mixed> $c */
    private function shape(array $c): array
    {
        return [
            'id' => (int) $c['id'],
            'name' => (string) $c['name'],
            'description' => (string) $c['description'],
            'created_at' => (string) $c['created_at'],
            'reply_count' => isset($c['reply_count']) ? (int) $c['reply_count'] : count($c['children'] ?? []),
            'children' => array_map([$this, 'shape'], $c['children'] ?? []),
        ];
    }

    private function wantsJson(): bool
    {
        $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');
        $xrw = (string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '');
        return str_contains($accept, 'application/json') || strtolower($xrw) === 'fetch';
    }

    private function fail(string $message, string $url): never
    {
        if ($this->wantsJson()) {
            $this->json(['ok' => false, 'error' => $message], 422);
        }
        \redirect($url);
    }

    /** @param array<string,mixed> $data */
    private function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

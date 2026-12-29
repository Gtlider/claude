<?php

declare(strict_types=1);

namespace App\Repositories;

/**
 * Coding ko'rgazmasi uchun fayl-asosidagi ombor.
 * Manba: data/coding.json (DB EMAS). Kod fayllari storage/coding/<slug>/ ichida
 * (public emas — controller orqali xavfsiz uzatiladi), card rasmlari esa
 * public/uploads/coding/<slug>/ ichida (statik xizmat qilinadi).
 */
final class CodingRepository
{
    private string $jsonPath;
    private string $outputsDir;
    private string $uploadsDir;

    /** Card rasmlari uchun common URL prefiksi. */
    public const UPLOADS_URL = '/uploads/coding';

    public function __construct()
    {
        $this->jsonPath = \base_path('data/coding.json');
        $this->outputsDir = \base_path('storage/coding');
        $this->uploadsDir = \base_path('public/uploads/coding');
    }

    /** @return list<array<string,mixed>> */
    public function all(): array
    {
        return $this->load()['entries'];
    }

    /** @return list<array<string,mixed>> */
    public function public(): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (array $entry): bool => (string) ($entry['visibility'] ?? 'public') === 'public'
                && (string) ($entry['slug'] ?? '') !== 'davlatbek-norqobulov'
        ));
    }

    /** @return array<string,mixed>|null */
    public function find(string $slug): ?array
    {
        foreach ($this->all() as $entry) {
            if (($entry['slug'] ?? null) === $slug) {
                return $entry;
            }
        }

        return null;
    }

    /** @return array<string,mixed>|null */
    public function publicFind(string $slug): ?array
    {
        $entry = $this->find($slug);
        if ($entry === null || (string) ($entry['visibility'] ?? 'public') !== 'public'
            || (string) ($entry['slug'] ?? '') === 'davlatbek-norqobulov') {
            return null;
        }
        return $entry;
    }

    public function slugExists(string $slug): bool
    {
        return $this->find($slug) !== null;
    }

    /** Slug bo'yicha upsert. @param array<string,mixed> $entry */
    public function save(array $entry): void
    {
        $data = $this->load();
        $replaced = false;
        foreach ($data['entries'] as $i => $existing) {
            if (($existing['slug'] ?? null) === $entry['slug']) {
                $data['entries'][$i] = $entry;
                $replaced = true;
                break;
            }
        }
        if (!$replaced) {
            $data['entries'][] = $entry;
        }
        $this->persist($data);
    }

    public function delete(string $slug): void
    {
        $data = $this->load();
        $data['entries'] = array_values(array_filter(
            $data['entries'],
            static fn (array $e): bool => ($e['slug'] ?? null) !== $slug
        ));
        $this->persist($data);

        $this->rrmdir($this->outputDir($slug));
        $this->rrmdir($this->uploadDir($slug));
    }

    public function outputDir(string $slug): string
    {
        return $this->containedPath($this->outputsDir, $slug);
    }

    public function uploadDir(string $slug): string
    {
        return $this->containedPath($this->uploadsDir, $slug);
    }

    /** storage/coding/<slug>/ dagi yagona kod faylining to'liq yo'li (yoki null). */
    public function codeFilePath(string $slug, string $name): string
    {
        return $this->outputDir($slug) . '/' . $name;
    }

    /** storage/coding/<slug>/ ni bo'shatadi (bitta-fayl invariantini saqlash uchun). */
    public function clearOutput(string $slug): void
    {
        $this->rrmdir($this->outputDir($slug));
    }

    /** public/uploads/coding/<slug>/ ni bo'shatadi. */
    public function clearUpload(string $slug): void
    {
        $this->rrmdir($this->uploadDir($slug));
    }

    public function ensureOutputDir(string $slug): string
    {
        $dir = $this->outputDir($slug);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        return $dir;
    }

    public function ensureUploadDir(string $slug): string
    {
        $dir = $this->uploadDir($slug);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        return $dir;
    }

    /** @return array{entries: list<array<string,mixed>>} */
    private function load(): array
    {
        if (!is_file($this->jsonPath)) {
            return ['entries' => []];
        }
        $raw = json_decode((string) file_get_contents($this->jsonPath), true);
        if (!is_array($raw) || !isset($raw['entries']) || !is_array($raw['entries'])) {
            return ['entries' => []];
        }
        return ['entries' => array_values($raw['entries'])];
    }

    /** @param array{entries: list<array<string,mixed>>} $data */
    private function persist(array $data): void
    {
        $dir = dirname($this->jsonPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents(
            $this->jsonPath,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }

    private function containedPath(string $base, string $slug): string
    {
        $slug = \slugify($slug);
        $base = rtrim($base, '/\\');
        $path = $base . DIRECTORY_SEPARATOR . $slug;
        $normalized = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
        $prefix = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $base) . DIRECTORY_SEPARATOR;

        if (!str_starts_with($normalized . DIRECTORY_SEPARATOR, $prefix)) {
            throw new \RuntimeException('Storage path xavfsiz emas.');
        }

        return $path;
    }

    private function rrmdir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->rrmdir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class GalleryRepository
{
    public const UPLOADS_URL = '/uploads/gallery';

    public function all(): array
    {
        return array_map([$this, 'decode'], Database::connection()->query('SELECT * FROM gallery_media ORDER BY created_at DESC, id DESC')->fetchAll());
    }

    public function published(): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM gallery_media
             WHERE status = 'published' AND visibility = 'public'
             ORDER BY created_at DESC, id DESC"
        );
        $stmt->execute();
        return array_map([$this, 'decode'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM gallery_media WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->decode($row) : null;
    }

    public function publicFind(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM gallery_media
             WHERE id = :id AND status = 'published' AND visibility = 'public'
             LIMIT 1"
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->decode($row) : null;
    }

    public function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO gallery_media
             (title, description, file_path, media_type, tags, visibility, status, source_type, source_url,
              views_count, likes_count, dislikes_count, created_at, updated_at)
             VALUES
             (:title, :description, :file_path, :media_type, :tags, :visibility, :status, :source_type, :source_url,
              :views_count, :likes_count, :dislikes_count, :created_at, :updated_at)'
        );
        $now = date('c');
        $stmt->execute($data + [
            'views_count' => 0,
            'likes_count' => 0,
            'dislikes_count' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $data['updated_at'] = date('c');
        $stmt = Database::connection()->prepare(
            'UPDATE gallery_media SET
             title = :title, description = :description, file_path = :file_path, media_type = :media_type,
             tags = :tags, visibility = :visibility, status = :status, source_type = :source_type,
             source_url = :source_url, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM gallery_media WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function incrementViews(int $id): void
    {
        $stmt = Database::connection()->prepare('UPDATE gallery_media SET views_count = views_count + 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function uploadsDir(): string
    {
        return \base_path('public/uploads/gallery');
    }

    public function ensureUploadsDir(): string
    {
        $dir = $this->uploadsDir();
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private function decode(array $row): array
    {
        $tags = array_filter(array_map('trim', explode(',', (string) ($row['tags'] ?? ''))));
        $row['tags_list'] = array_values($tags);
        return $row;
    }
}

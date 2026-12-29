<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class BlogRepository
{
    public function all(): array
    {
        return array_map([$this, 'decode'], Database::connection()->query('SELECT * FROM blog_posts ORDER BY created_at DESC, id DESC')->fetchAll());
    }

    public function publicLinks(): array
    {
        return Database::connection()->query("SELECT slug, title FROM blog_posts WHERE status='published' AND visibility='public' ORDER BY created_at DESC, id DESC")->fetchAll();
    }

    public function published(): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM blog_posts
             WHERE status = 'published' AND visibility = 'public'
             ORDER BY created_at DESC, id DESC"
        );
        $stmt->execute();
        return array_map([$this, 'decode'], $stmt->fetchAll());
    }

    /** Public sahifalash: barcha postlarni xotiraga yuklamaymiz. */
    public function countPublished(): int
    {
        return (int) Database::connection()->query(
            "SELECT COUNT(*) FROM blog_posts WHERE status = 'published' AND visibility = 'public'"
        )->fetchColumn();
    }

    /** @return list<array<string,mixed>> */
    public function publishedPage(int $page = 1, int $perPage = 6): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(48, $perPage));
        $offset = ($page - 1) * $perPage;

        $stmt = Database::connection()->prepare(
            "SELECT * FROM blog_posts
             WHERE status = 'published' AND visibility = 'public'
             ORDER BY created_at DESC, id DESC
             LIMIT :limit OFFSET :offset"
        );
        $stmt->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        return array_map([$this, 'decode'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM blog_posts WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->decode($row) : null;
    }

    public function bySlug(string $slug): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM blog_posts WHERE slug = :slug LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ? $this->decode($row) : null;
    }

    public function publishedBySlug(string $slug): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT * FROM blog_posts
             WHERE slug = :slug AND status = 'published' AND visibility = 'public'
             LIMIT 1"
        );
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ? $this->decode($row) : null;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM blog_posts WHERE slug = :slug';
        $params = ['slug' => $slug];
        if ($exceptId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $exceptId;
        }
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO blog_posts
             (title, slug, description, content, content_format, cover_image, tags, seo_title, seo_description,
              status, visibility, created_at, updated_at)
             VALUES
             (:title, :slug, :description, :content, :content_format, :cover_image, :tags, :seo_title, :seo_description,
              :status, :visibility, :created_at, :updated_at)'
        );
        $now = date('c');
        $stmt->execute($data + ['created_at' => $now, 'updated_at' => $now]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $data['updated_at'] = date('c');
        $stmt = Database::connection()->prepare(
            'UPDATE blog_posts SET
             title = :title, slug = :slug, description = :description, content = :content,
             content_format = :content_format, cover_image = :cover_image, tags = :tags,
             seo_title = :seo_title, seo_description = :seo_description,
             status = :status, visibility = :visibility, updated_at = :updated_at
             WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM blog_posts WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    private function decode(array $row): array
    {
        $tags = array_filter(array_map('trim', explode(',', (string) ($row['tags'] ?? ''))));
        $row['tags_list'] = array_values($tags);
        return $row;
    }
}

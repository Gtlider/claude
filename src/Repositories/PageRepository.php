<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PageRepository
{
    public function all(): array
    {
        return Database::connection()->query('SELECT * FROM pages ORDER BY sort_order, id')->fetchAll();
    }

    /** Navbar uchun: chop etilgan, public va nav'da ko'rsatiladigan sahifalar. */
    public function navItems(): array
    {
        return Database::connection()->query(
            "SELECT title, slug, icon FROM pages
             WHERE status = 'published' AND in_nav = 1 AND visibility = 'public'
             AND slug NOT IN ('music', 'links')
             AND (slug != 'galereya' OR EXISTS (
                 SELECT 1 FROM gallery_media WHERE status = 'published' AND visibility = 'public'
             ))
             ORDER BY sort_order, id"
        )->fetchAll();
    }

    public function publicPages(): array
    {
        return Database::connection()->query(
            "SELECT * FROM pages
             WHERE status = 'published' AND visibility = 'public'
             ORDER BY sort_order, id"
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM pages WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function publishedBySlug(string $slug): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM pages WHERE slug = :slug AND status = "published" LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        return $stmt->fetch() ?: null;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM pages WHERE slug = :slug';
        $params = ['slug' => $slug];
        if ($exceptId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $exceptId;
        }
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(array $data): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO pages (title, slug, type, excerpt, content, content_format, seo_title, seo_description,
             status, visibility, sort_order, in_nav, icon, created_at, updated_at)
             VALUES (:title, :slug, :type, :excerpt, :content, :content_format, :seo_title, :seo_description,
             :status, :visibility, :sort_order, :in_nav, :icon, :created_at, :updated_at)'
        );
        $stmt->execute($data + ['created_at' => date('c'), 'updated_at' => date('c')]);
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $data['updated_at'] = date('c');
        $stmt = Database::connection()->prepare(
            'UPDATE pages SET title = :title, slug = :slug, type = :type, excerpt = :excerpt, content = :content,
             content_format = :content_format, seo_title = :seo_title, seo_description = :seo_description,
             status = :status, visibility = :visibility, sort_order = :sort_order, in_nav = :in_nav, icon = :icon,
             updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM pages WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}

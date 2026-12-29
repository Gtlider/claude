<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ProjectRepository
{
    public function all(): array
    {
        return array_map([$this, 'decode'], Database::connection()->query('SELECT * FROM projects ORDER BY sort_order, id')->fetchAll());
    }

    public function published(): array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM projects WHERE status = "published" ORDER BY sort_order, id');
        $stmt->execute();
        return array_map([$this, 'decode'], $stmt->fetchAll());
    }

    public function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM projects WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? $this->decode($row) : null;
    }

    public function publishedBySlug(string $slug): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM projects WHERE slug = :slug AND status = "published" LIMIT 1');
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch();
        return $row ? $this->decode($row) : null;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return $this->exists('slug', $slug, $exceptId);
    }

    public function codeExists(string $code, ?int $exceptId = null): bool
    {
        return $this->exists('code', $code, $exceptId);
    }

    public function create(array $data): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO projects
             (code, title, slug, tagline, description, stack_json, year, demo_url, code_url, galaxy_x, galaxy_y, galaxy_z, status, sort_order, created_at, updated_at)
             VALUES
             (:code, :title, :slug, :tagline, :description, :stack_json, :year, :demo_url, :code_url, :galaxy_x, :galaxy_y, :galaxy_z, :status, :sort_order, :created_at, :updated_at)'
        );
        $stmt->execute($data + ['created_at' => date('c'), 'updated_at' => date('c')]);
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $data['updated_at'] = date('c');
        $stmt = Database::connection()->prepare(
            'UPDATE projects SET code = :code, title = :title, slug = :slug, tagline = :tagline, description = :description,
             stack_json = :stack_json, year = :year, demo_url = :demo_url, code_url = :code_url,
             galaxy_x = :galaxy_x, galaxy_y = :galaxy_y, galaxy_z = :galaxy_z, status = :status,
             sort_order = :sort_order, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM projects WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function forGalaxy(array $projects): array
    {
        return array_map(static function (array $p): array {
            return [
                'id' => $p['code'],
                'nom' => $p['title'],
                'tagline' => $p['tagline'],
                'tavsif' => $p['description'],
                'stack' => $p['stack'],
                'yil' => (int) $p['year'],
                'links' => ['demo' => \safe_url($p['demo_url'] ?? ''), 'code' => \project_source_url($p['code_url'] ?? '')],
                'galaxy' => ['pos' => [(float) $p['galaxy_x'], (float) $p['galaxy_y'], (float) $p['galaxy_z']]],
            ];
        }, $projects);
    }

    private function decode(array $row): array
    {
        $stack = json_decode((string) ($row['stack_json'] ?? '[]'), true);
        $row['stack'] = is_array($stack) ? $stack : [];
        return $row;
    }

    private function exists(string $column, string $value, ?int $exceptId): bool
    {
        $sql = "SELECT COUNT(*) FROM projects WHERE {$column} = :value";
        $params = ['value' => $value];
        if ($exceptId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $exceptId;
        }
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

/**
 * Umumiy comment dvigateli (pages/blog/gallery_media uchun bitta jadval).
 * Daraxt asosida: parent_id null = root, qiymat = reply. Cheksiz chuqurlik.
 * Performans: hamma daraxtni yuklamaymiz — faqat root'lar yoki tanlangan subtree.
 */
final class CommentRepository
{
    public const TARGET_TYPES = ['page', 'blog', 'gallery_media', 'route'];
    public const STATUSES = ['approved', 'pending', 'spam', 'deleted'];

    /**
     * Root commentlar (parent_id IS NULL), tasdiqlangan, sahifalangan (yangi → eski).
     * Har biriga to'g'ridan-to'g'ri reply soni qo'shiladi.
     * @return list<array<string,mixed>>
     */
    public function roots(string $targetType, int $targetId, int $limit = 20, int $offset = 0): array
    {
        $limit = max(1, min($limit, 100));
        $offset = max(0, $offset);
        $sql = "SELECT c.*, (
                    SELECT COUNT(*) FROM comments r WHERE r.parent_id = c.id AND r.status = 'approved'
                ) AS reply_count
                FROM comments c
                WHERE c.target_type = :t AND c.target_id = :id AND c.parent_id IS NULL AND c.status = 'approved'
                ORDER BY c.created_at DESC, c.id DESC
                LIMIT {$limit} OFFSET {$offset}";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['t' => $targetType, 'id' => $targetId]);
        return $stmt->fetchAll();
    }

    /**
     * Avval yuklangan rootlar uchun eng yangi ikki tasdiqlangan bevosita javob.
     * Bitta SELECT bilan olinadi, katta threadlarni har kartaga yuklamaymiz.
     * @param list<array<string,mixed>> $roots
     * @return array<int,list<array<string,mixed>>>
     */
    public function replyPreviews(array $roots, int $perRoot = 2): array
    {
        $ids = array_values(array_filter(array_map(
            static fn (array $root): int => (int) ($root['id'] ?? 0),
            $roots
        ), static fn (int $id): bool => $id > 0));
        if ($ids === []) {
            return [];
        }
        $perRoot = max(1, min($perRoot, 3));
        $marks = implode(', ', array_fill(0, count($ids), '?'));
        $sql = "SELECT * FROM (
                    SELECT c.*, ROW_NUMBER() OVER (
                        PARTITION BY c.parent_id ORDER BY c.created_at DESC, c.id DESC
                    ) AS preview_rank
                    FROM comments c
                    WHERE c.parent_id IN ({$marks}) AND c.status = 'approved'
                ) ranked
                WHERE ranked.preview_rank <= {$perRoot}
                ORDER BY ranked.parent_id, ranked.created_at ASC, ranked.id ASC";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($ids);
        $result = [];
        foreach ($stmt->fetchAll() as $reply) {
            $result[(int) $reply['parent_id']][] = $reply;
        }
        return $result;
    }

    public function countRoots(string $targetType, int $targetId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COUNT(*) FROM comments WHERE target_type = :t AND target_id = :id AND parent_id IS NULL AND status = 'approved'"
        );
        $stmt->execute(['t' => $targetType, 'id' => $targetId]);
        return (int) $stmt->fetchColumn();
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM comments WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Bitta root commentning butun subtree'si (o'zi + barcha avlodlari), nested ko'rinishda.
     * Recursive CTE bilan faqat shu shoxni oladi — butun sahifa daraxtini emas.
     * @return array<string,mixed>|null  ['children' => [...]] qo'shiladi
     */
    public function tree(int $rootId): ?array
    {
        $sql = "WITH RECURSIVE sub(id) AS (
                    SELECT id FROM comments WHERE id = :root
                    UNION ALL
                    SELECT c.id FROM comments c JOIN sub ON c.parent_id = sub.id
                )
                SELECT * FROM comments
                WHERE id IN (SELECT id FROM sub) AND status = 'approved'
                ORDER BY created_at ASC, id ASC";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['root' => $rootId]);
        $rows = $stmt->fetchAll();
        if ($rows === []) {
            return null;
        }
        return $this->nest($rows, $rootId);
    }

    /** Tekis qatordan nested daraxt yasaydi (PHP'da). @param list<array<string,mixed>> $rows */
    private function nest(array $rows, int $rootId): ?array
    {
        $nodes = [];
        $childrenOf = [];
        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $nodes[$id] = $row;
            $pid = $row['parent_id'] !== null ? (int) $row['parent_id'] : 0;
            $childrenOf[$pid][] = $id;
        }
        if (!isset($nodes[$rootId])) {
            return null;
        }
        return $this->assemble($rootId, $nodes, $childrenOf);
    }

    /**
     * @param array<int,array<string,mixed>> $nodes
     * @param array<int,list<int>> $childrenOf
     * @return array<string,mixed>
     */
    private function assemble(int $id, array &$nodes, array &$childrenOf): array
    {
        $node = $nodes[$id];
        $node['children'] = [];
        foreach ($childrenOf[$id] ?? [] as $childId) {
            $node['children'][] = $this->assemble($childId, $nodes, $childrenOf);
        }
        return $node;
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO comments (target_type, target_id, parent_id, name, description, status, created_at, updated_at)
             VALUES (:target_type, :target_id, :parent_id, :name, :description, :status, :created_at, :updated_at)'
        );
        $stmt->execute($data + ['created_at' => date('c'), 'updated_at' => date('c')]);
        return (int) $pdo->lastInsertId();
    }

    public function setStatus(int $id, string $status): void
    {
        if (!in_array($status, self::STATUSES, true)) {
            return;
        }

        $sql = "WITH RECURSIVE sub(id) AS (
                    SELECT id FROM comments WHERE id = :root
                    UNION ALL
                    SELECT c.id FROM comments c JOIN sub ON c.parent_id = sub.id
                )
                UPDATE comments
                SET status = :status, updated_at = :updated_at
                WHERE id IN (SELECT id FROM sub)";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['root' => $id, 'status' => $status, 'updated_at' => date('c')]);
    }

    /** Subtree bilan o'chiradi (FK cascade yo'q). */
    public function delete(int $id): void
    {
        $sql = "WITH RECURSIVE sub(id) AS (
                    SELECT id FROM comments WHERE id = :root
                    UNION ALL
                    SELECT c.id FROM comments c JOIN sub ON c.parent_id = sub.id
                )
                DELETE FROM comments WHERE id IN (SELECT id FROM sub)";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute(['root' => $id]);
    }

    /** Admin moderatsiyasi uchun — barcha targetlardan eng yangi commentlar. @return list<array<string,mixed>> */
    public function recent(int $limit = 100, string $status = 'all'): array
    {
        $limit = max(1, min($limit, 500));
        if ($status !== 'all' && in_array($status, self::STATUSES, true)) {
            $stmt = Database::connection()->prepare(
                "SELECT * FROM comments WHERE status = :status ORDER BY created_at DESC, id DESC LIMIT {$limit}"
            );
            $stmt->execute(['status' => $status]);
            return $stmt->fetchAll();
        }

        return Database::connection()
            ->query("SELECT * FROM comments ORDER BY created_at DESC, id DESC LIMIT {$limit}")
            ->fetchAll();
    }

    public function countAll(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM comments')->fetchColumn();
    }
}

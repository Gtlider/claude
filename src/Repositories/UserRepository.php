<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class UserRepository
{
    public function all(): array
    {
        return Database::connection()->query('SELECT id, name, username, email, created_at, updated_at FROM users ORDER BY id')->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        return $stmt->fetch() ?: null;
    }

    public function findByLogin(string $login): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE email = :login OR username = :login LIMIT 1');
        $stmt->execute(['login' => $login]);
        return $stmt->fetch() ?: null;
    }

    public function usernameExists(string $username, ?int $exceptId = null): bool
    {
        return $this->exists('username', $username, $exceptId);
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        return $this->exists('email', $email, $exceptId);
    }

    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, username, email, password, created_at, updated_at)
             VALUES (:name, :username, :email, :password, :created_at, :updated_at)'
        );
        $now = date('c');
        $stmt->execute($data + ['created_at' => $now, 'updated_at' => $now]);
        return (int) $pdo->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $data['updated_at'] = date('c');
        if (($data['password'] ?? '') !== '') {
            $stmt = Database::connection()->prepare(
                'UPDATE users SET name = :name, username = :username, email = :email, password = :password, updated_at = :updated_at WHERE id = :id'
            );
        } else {
            unset($data['password']);
            $stmt = Database::connection()->prepare(
                'UPDATE users SET name = :name, username = :username, email = :email, updated_at = :updated_at WHERE id = :id'
            );
        }
        $stmt->execute($data);
    }

    public function delete(int $id): void
    {
        $stmt = Database::connection()->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function count(): int
    {
        return (int) Database::connection()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    private function exists(string $column, string $value, ?int $exceptId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM users WHERE {$column} = :value";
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

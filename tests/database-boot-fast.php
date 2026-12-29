<?php

declare(strict_types=1);

// Verify database migrations are not re-run on every page request.
// SQLite query_only makes DDL and INSERTs fail if boot accidentally performs
// any migration after the schema has already reached the current revision.
require dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Database;

$pdo = Database::connection();
$version = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
if ($version < 20261122) {
    throw new RuntimeException('Schema revision was not recorded after bootstrap.');
}
foreach (['pages', 'projects', 'read_works', 'analytics_events', 'comments'] as $table) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name=?");
    $stmt->execute([$table]);
    if (!(bool) $stmt->fetchColumn()) {
        throw new RuntimeException('Missing table: ' . $table);
    }
}

$pdo->exec('PRAGMA query_only = ON');
try {
    // Must not attempt DDL, updates, password rotation, or seed backfill.
    Database::boot();
    Database::boot();
} finally {
    $pdo->exec('PRAGMA query_only = OFF');
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    throw new RuntimeException('PHP session should remain available for CSRF/forms.');
}

echo "PASS: SQLite boot remains read-only at schema revision {$version}\n";

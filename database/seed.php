<?php

declare(strict_types=1);

use App\Core\Database;

$pdo = Database::connection();
$now = date('c');

$userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($userCount === 0) {
    $initialPassword = (string) (getenv('ADMIN_PASSWORD') ?: bin2hex(random_bytes(18)));
    if (getenv('ADMIN_PASSWORD') === false) {
        file_put_contents(base_path('database/.initial-admin-password'), $initialPassword, LOCK_EX);
    }
    $stmt = $pdo->prepare('INSERT INTO users (name, username, email, password, created_at, updated_at) VALUES (:name, :username, :email, :password, :created_at, :updated_at)');
    $stmt->execute([
        'name' => 'Admin',
        'username' => 'admin',
        'email' => 'admin@example.test',
        'password' => password_hash($initialPassword, PASSWORD_DEFAULT),
        'created_at' => $now,
        'updated_at' => $now,
    ]);
}

$pages = [
    ['Bosh sahifa', 'home', 'home', 'Dualizm portfolio', 'Kod orqali fikrlash. Hayot orqali yaratish.', 'home'],
    ['Galereya', 'galereya', 'page', 'Loyiha va interfeys tasvirlari', '', 'gallery'],
    ['Kod', 'coding', 'page', 'Muhandislik demolari', '', 'code'],
    ['Men haqimda', 'about', 'page', 'Dasturiy tizimlar va C++/Qt', '', 'user'],
];

$pageCount = (int) $pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn();
if ($pageCount === 0) {
    $stmt = $pdo->prepare(
        'INSERT INTO pages (title, slug, type, excerpt, content, status, sort_order, in_nav, icon, created_at, updated_at)
         VALUES (:title, :slug, :type, :excerpt, :content, "published", :sort_order, 1, :icon, :created_at, :updated_at)'
    );
    foreach ($pages as $i => [$title, $slug, $type, $excerpt, $content, $icon]) {
        $stmt->execute([
            'title' => $title,
            'slug' => $slug,
            'type' => $type,
            'excerpt' => $excerpt,
            'content' => $content,
            'sort_order' => $i,
            'icon' => $icon,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}

$projectCount = (int) $pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn();
if ($projectCount === 0 && is_file(base_path('data/projects.json'))) {
    $items = json_decode((string) file_get_contents(base_path('data/projects.json')), true);
    if (is_array($items)) {
        $stmt = $pdo->prepare(
            'INSERT INTO projects
             (code, title, slug, tagline, description, stack_json, year, demo_url, code_url, galaxy_x, galaxy_y, galaxy_z, status, sort_order, created_at, updated_at)
             VALUES
             (:code, :title, :slug, :tagline, :description, :stack_json, :year, :demo_url, :code_url, :galaxy_x, :galaxy_y, :galaxy_z, "published", :sort_order, :created_at, :updated_at)'
        );

        foreach ($items as $i => $item) {
            $pos = $item['galaxy']['pos'] ?? [0, 0, -8 - ($i * 8)];
            $stmt->execute([
                'code' => (string) ($item['id'] ?? 'project-' . ($i + 1)),
                'title' => (string) ($item['nom'] ?? 'Project ' . ($i + 1)),
                'slug' => slugify((string) ($item['id'] ?? 'project-' . ($i + 1))),
                'tagline' => (string) ($item['tagline'] ?? ''),
                'description' => (string) ($item['tavsif'] ?? ''),
                'stack_json' => json_encode($item['stack'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'year' => (int) ($item['yil'] ?? date('Y')),
                'demo_url' => (string) ($item['links']['demo'] ?? ''),
                'code_url' => (string) ($item['links']['code'] ?? ''),
                'galaxy_x' => (float) ($pos[0] ?? 0),
                'galaxy_y' => (float) ($pos[1] ?? 0),
                'galaxy_z' => (float) ($pos[2] ?? -8),
                'sort_order' => $i,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}

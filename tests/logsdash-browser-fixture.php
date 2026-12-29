<?php
// CI-only fixture, generated as temporary HTML on GitHub runner. Never deploy it.
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/app.php';

$stamp = '2026-10-23T14:43:37+02:00';
$rows = [];
for ($i = 0; $i < 60; $i++) {
    $rows[] = [
        'visitor_token' => 'ci-sample-token',
        'memory_key' => $i % 2 === 0 ? 'last_visit_at' : 'last_path',
        'memory_value' => $i % 2 === 0 ? $stamp : '/blog/qoriqchini-kim-qoriqlaydi',
        'updated_at' => $stamp,
    ];
}

$logs = [
    'overview' => ['today_visitors' => 14, 'unique_visitors' => 120, 'page_views' => 310],
    'campaigns' => [],
    'pages' => [], 'content' => [],
    'insights' => ['Kuzatishlar davom etmoqda.'],
    'journeys' => [], 'events' => [], 'sessions' => [], 'visitors' => [],
    'memory' => $rows,
];

ob_start();
require dirname(__DIR__) . '/src/Views/admin/logsdash/index.php';
$content = (string) ob_get_clean();
$title = 'LogsDash';
$_SERVER['REQUEST_URI'] = '/admin/logsdash';
require dirname(__DIR__) . '/src/Views/layouts/admin.php';

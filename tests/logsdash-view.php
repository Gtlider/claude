<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap/app.php';

$stamp = '2026-10-23T10:15:30+00:00';
$logs = [
    'overview' => [
        'today_visitors' => 1, 'unique_visitors' => 2, 'page_views' => 3,
    ],
    'campaigns' => [],
    'pages' => [],
    'content' => [],
    'insights' => ['Test insight'],
    'visitors' => [[
        'id' => 1, 'visitor_token' => 'unit-test-visitor',
        'first_seen_at' => $stamp, 'last_seen_at' => $stamp,
        'sessions_count' => 1, 'campaigns' => '', 'device_type' => 'mobile',
        'browser' => 'Safari', 'os' => 'iOS',
    ]],
    'sessions' => [[
        'id' => 1, 'visitor_id' => 1, 'campaign_code' => '',
        'landing_page' => '/', 'current_path' => '/blog', 'duration_seconds' => 10,
        'pages_count' => 1, 'device_type' => 'mobile', 'started_at' => $stamp,
    ]],
    'events' => [[
        'event_type' => 'page_view', 'path' => '/blog',
        'target_type' => '', 'target_id' => null, 'campaign_code' => null,
        'event_data_json' => '{}', 'created_at' => $stamp,
    ]],
    'journeys' => [[
        'id' => 1, 'landing_page' => '/', 'steps' => ['/', '/blog'],
        'started_at' => $stamp,
    ]],
    'memory' => [
        [
            'visitor_token' => 'unit-test-visitor', 'memory_key' => 'last_visit_at',
            'memory_value' => $stamp, 'updated_at' => $stamp,
        ],
        [
            'visitor_token' => 'unit-test-visitor', 'memory_key' => 'last_path',
            'memory_value' => '/blog/qoriqchini-kim-qoriqlaydi', 'updated_at' => $stamp,
        ],
        [
            'visitor_token' => 'unit-test-visitor', 'memory_key' => 'seen_dialog:campaign:6',
            'memory_value' => '1', 'updated_at' => $stamp,
        ],
    ],
];
ob_start();
require dirname(__DIR__) . '/src/Views/admin/logsdash/index.php';
$html = (string) ob_get_clean();

$check = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$check(substr_count($html, 'data-local-time') === 9, 'All timestamps including ISO visitor-memory values must use device-local conversion');
$check(substr_count($html, 'datetime="' . $stamp . '"') === 9, 'ISO offsets must be preserved for log and memory value timestamps');
$check(str_contains($html, 'data-ld-zone'), 'Device timezone indicator is missing');
$check(str_contains($html, '/blog/qoriqchini-kim-qoriqlaydi'), 'Non-time memory path must remain visible');
$check(str_contains($html, 'seen_dialog:campaign:6'), 'Non-time memory keys must remain visible');
$check(str_contains($html, '<span title="1">1</span>'), 'Non-time numeric memory values must not be reformatted');
$css = (string) file_get_contents(dirname(__DIR__) . '/public/css/logsdash.css');
$navCss = (string) file_get_contents(dirname(__DIR__) . '/public/css/admin-shell.css');
$check(str_contains($navCss, 'position: sticky'), 'Shared admin navbar must remain visible on scroll');
$check(str_contains($navCss, 'overflow-x: auto'), 'Shared mobile navigation must support horizontal swiping');
$check(str_contains($navCss, '.admin-top'), 'Shared admin navbar styles must be present');
$check(!str_contains($css, '.logsdash-layout .admin-top'), 'LogsDash must not override the shared admin navbar');
$check(str_contains($html, '/js/logsdash.js?v='), 'Time conversion module not cache-busted');
$check(str_contains($html, 'Sahifani ko‘rdi'), 'Event text not rendered in readable Uzbek');
$check(str_contains($html, 'Oxirgi 24 soat'), 'Rolling 24h metric label is missing');
$check(str_contains($html, 'ld-jump-nav'), 'Dashboard quick navigation missing');
$check(!str_contains($html, '<style>'), 'View must use separate dashboard stylesheet');
$check(!str_contains($html, '\\n  <h2>'), 'Escaped literal newlines leaked into the rendered UI');
echo "LogsDash semantic rendering tests passed.\n";

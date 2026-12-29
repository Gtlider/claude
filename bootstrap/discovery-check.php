<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
ob_start();
require __DIR__ . '/app.php';
$result = \App\Support\BlogFileSync::sync();
printf("Blog sync: created=%d conflicts=%d errors=%d\n", $result['created'], count($result['conflicts']), count($result['errors']));
if ($result['errors']) {
    throw new RuntimeException('Check blog Markdown import errors');
}
// 2026-12-29: apply the author's approved description correction once.
// Pin both sides so later edits (including admin edits) stay pending as usual.
foreach ($result['conflicts'] as $conflict) {
    if ($conflict['slug'] !== 'men-seni-sevaman-sen-chi'
        || $conflict['file_hash'] !== 'eec6adb452951c8fbf53850a4fda66d93cc35dd8218f099048fa5cef7ffc0766'
        || !in_array($conflict['db_hash'], [
            '52b24d74e407991e4b18caaff7101845a951b6bc829608dd68f4ba498a85bf1e',
            '4a36ee12787e01c750c8b70ca1b2561f1994dd61950c2f6ae1d51c61683500f5',
        ], true)) {
        continue;
    }
    \App\Support\BlogFileSync::resolve(
        $conflict['slug'], 'file', $conflict['file_hash'], $conflict['db_hash']
    );
    $saved = (new \App\Repositories\BlogRepository())->bySlug($conflict['slug']);
    if (($saved['seo_description'] ?? null) !== $conflict['file']['seo_description']
        || ($saved['description'] ?? null) !== $conflict['file']['description']
        || ($saved['content'] ?? null) !== $conflict['db']['content']) {
        throw new RuntimeException('Article description migration verification failed');
    }
    echo "ARTICLE_DESCRIPTION_UPDATED\n";
}
$router = require __DIR__ . '/routes.php';
$read = static function (string $path) use ($router): string {
    $_SERVER['REQUEST_URI'] = $path;
    ob_start();
    $router->dispatch('GET', $path);
    $body = ob_get_clean();
    if (!$body || http_response_code() >= 400) {
        throw new RuntimeException("Discovery failed for $path");
    }
    return $body;
};
$expected = (new \App\Repositories\BlogRepository())->countPublished();
$archive = json_decode($read('/archive.json'), true, 512, JSON_THROW_ON_ERROR);
$feed = json_decode($read('/feed.json'), true, 512, JSON_THROW_ON_ERROR);
if (count($archive['items']) !== $expected || count($feed['items']) !== $expected) {
    throw new RuntimeException('Incorrect article count');
}
$xml = $read('/sitemap.xml');
$rss = $read('/rss.xml');
if (function_exists('simplexml_load_string') && (!simplexml_load_string($xml) || !simplexml_load_string($rss))) {
    throw new RuntimeException('Invalid XML');
}
$list = $read('/llms.txt');
foreach ($archive['items'] as $entry) {
    $url = $entry['url'];
    if (!str_contains($xml, '<loc>' . e($url) . '</loc>') || !str_contains($list, $entry['_markdown'])) {
        throw new RuntimeException('Missing discovery link');
    }
    $path = parse_url($url, PHP_URL_PATH);
    $json = json_decode($read($path . '.json'), true, 512, JSON_THROW_ON_ERROR);
    if ($json['url'] !== $url || !str_contains($read(parse_url($entry['_markdown'], PHP_URL_PATH)), $url)) {
        throw new RuntimeException('Invalid article export');
    }
}
ob_end_flush();
echo "DISCOVERY_OK articles=$expected\n";

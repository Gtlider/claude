<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Repositories\BlogRepository;

final class DiscoveryController
{
    private function entry(array $post): array
    {
        $url = \absolute_url('/blog/' . $post['slug']);
        return [
            'id' => $url, 'url' => $url, 'title' => $post['title'],
            'summary' => (string) ($post['description'] ?: $post['seo_description']),
            'tags' => $post['tags_list'], 'authors' => [['name' => 'Davlatbek Norqobulov', 'url' => \absolute_url('/')]],
            'date_published' => $this->date($post['created_at']),
            'date_modified' => $this->date($post['updated_at'] ?: $post['created_at']),
            '_markdown' => \absolute_url('/markdown/' . $post['slug']), '_json' => $url . '.json',
        ];
    }

    private function date(string $value): string
    {
        return (new \DateTimeImmutable($value, new \DateTimeZone('Asia/Tashkent')))->format(DATE_ATOM);
    }

    private function body(array $post): string
    {
        if ($post['content_format'] !== 'html') {
            return trim((string) $post['content']);
        }
        // Never export HTML source, comments, scripts or attributes.
        $html = preg_replace('~<!--.*?-->|<(script|style|template)\b[^>]*>.*?</\1>~is', '', $post['content']);
        return trim(html_entity_decode(strip_tags(preg_replace('~<br\b[^>]*>|</(?:p|div|li|h[1-6])>~i', "\n", $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function document(array $post): string
    {
        $item = $this->entry($post);
        return '# ' . $item['title'] . "\n\nDavlatbek Norqobulov · " . substr($item['date_published'], 0, 10)
            . "\n\n" . $item['url'] . "\n\n" . $this->body($post) . "\n";
    }

    private function send(string $type, string $body, string $canonical): void
    {
        header("Content-Type: $type; charset=utf-8");
        header('X-Content-Type-Options: nosniff');
        header('Link: <' . \absolute_url($canonical) . '>; rel="canonical"');
        echo $body;
    }

    private function json(array $data, string $url, string $type = 'application/json'): void
    {
        $this->send($type, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR), $url);
    }

    public function markdown(string $slug): void
    {
        $this->article($slug, 'md');
    }

    public function article(string $slug, string $format): void
    {
        $post = (new BlogRepository())->publishedBySlug($slug);
        if (!$post) {
            \abort_response(404, 'Maqola topilmadi');
        }
        $path = '/blog/' . $slug;
        if ($format === 'md') {
            $this->send('text/markdown', $this->document($post), $path);
            return;
        }
        $this->json($this->entry($post) + ['content_text' => $this->body($post)], $path);
    }

    public function index(): void
    {
        $path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
        if ($path === '/admin/seo') {
            Auth::require();
            header('X-Robots-Tag: noindex');
        }
        $posts = (new BlogRepository())->published();
        $items = array_map([$this, 'entry'], $posts);
        $title = 'Davlatbek Norqobulov — Blog';
        $home = \absolute_url('/blog');
        switch ($path) {
            case '/admin/seo':
                View::render('admin/seo', ['title' => 'SEO', 'items' => $items, 'visits' => \App\Support\DiscoveryVisits::report()], 'admin');
                return;
            case '/archive':
                View::render('public/archive', [
                    'title' => 'Blog arxivi | Davlatbek Norqobulov',
                    'description' => 'Hikoyalar, satira, shaxsiy mulohazalar va texnik qo‘llanmalar.',
                    'disableComments' => true, 'canonical' => \absolute_url('/archive'), 'items' => $items,
                ]);
                return;
            case '/archive.json':
                $this->json(['title' => $title, 'items' => $items], '/archive');
                return;
            case '/feed.json':
                foreach ($posts as $i => $post) {
                    $items[$i]['content_text'] = $this->body($post);
                }
                $this->json(['version' => 'https://jsonfeed.org/version/1.1', 'title' => $title,
                    'home_page_url' => $home, 'feed_url' => \absolute_url($path), 'items' => $items], '/blog', 'application/feed+json');
                return;
            case '/rss.xml':
                $xml = '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel>'
                    . '<title>' . \e($title) . '</title><link>' . \e($home) . '</link><description>Davlatbek Norqobulov yozuvlari</description>';
                foreach ($items as $item) {
                    $url = \e($item['url']);
                    $xml .= '<item><title>' . \e($item['title']) . "</title><link>$url</link><guid>$url</guid>"
                        . '<description>' . \e($item['summary']) . '</description><pubDate>'
                        . date(DATE_RSS, strtotime($item['date_published'])) . '</pubDate></item>';
                }
                $this->send('application/rss+xml', $xml . '</channel></rss>', '/blog');
                return;
            case '/llms-full.txt':
                $this->send('text/plain', implode("\n---\n\n", array_map([$this, 'document'], $posts)), '/archive');
                return;
            case '/llms.txt':
            case '/markdown':
                $out = "# Davlatbek Norqobulov\n\n> O‘zbek tilidagi shaxsiy blog va dasturiy loyihalar.\n\n";
                foreach (['/about'=>'Muallif', '/projects'=>'Loyihalar', '/coding'=>'Kod', '/archive'=>'Blog arxivi', '/feed.json'=>'JSON Feed', '/llms-full.txt'=>'Blog matnlari'] as $link => $name) {
                    $out .= "- [$name](" . \absolute_url($link) . ")\n";
                }
                $out .= "\n## Blog\n\n";
                foreach ($items as $item) {
                    $label = str_replace(["\r", "\n", '[', ']'], [' ', ' ', '(', ')'], $item['title']);
                    $out .= "- [$label](" . $item['_markdown'] . ') — ' . $item['url'] . "\n";
                }
                $this->send($path === '/markdown' ? 'text/markdown' : 'text/plain', $out, '/archive');
                return;
            default:
                \abort_response(404, 'Topilmadi');
        }
    }

    public function legacy(string $page = '1'): void
    {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        if (!preg_match('/^[1-9][0-9]*$/D', $page)) {
            \abort_response(404, 'Topilmadi');
        }
        $target = match (rtrim($path, '/')) {
            '/code' => '/coding',
            '/gallery' => '/galereya',
            default => '/blog' . ($page === '1' ? '' : '?page=' . $page),
        };
        header('Location: ' . $target, true, 301);
    }
}

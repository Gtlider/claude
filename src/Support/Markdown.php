<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Markdown'ning xavfsiz qism-to'plami. Avval butun matn HTML-escape qilinadi,
 * keyin faqat tanilgan formatlar qo'llanadi — shuning uchun xom HTML kira olmaydi.
 * Natija qo'shimcha himoya uchun HtmlSanitizer orqali ham o'tkaziladi.
 */
final class Markdown
{
    public static function toHtml(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = explode("\n", $text);
        $n = count($lines);
        $i = 0;
        $blocks = [];
        $para = [];

        $flush = static function () use (&$para, &$blocks): void {
            if ($para !== []) {
                $blocks[] = '<p>' . self::inline(implode("\n", $para)) . '</p>';
                $para = [];
            }
        };

        while ($i < $n) {
            $line = $lines[$i];
            $trim = trim($line);

            // Fenced code block ```
            if (str_starts_with($trim, '```')) {
                $flush();
                $code = [];
                $i++;
                while ($i < $n && !str_starts_with(trim($lines[$i]), '```')) {
                    $code[] = $lines[$i];
                    $i++;
                }
                $i++; // yopuvchi ```
                $blocks[] = '<pre><code>' . self::esc(implode("\n", $code)) . '</code></pre>';
                continue;
            }

            if ($trim === '') {
                $flush();
                $i++;
                continue;
            }

            // Horizontal rule
            if (preg_match('/^(-{3,}|\*{3,}|_{3,})$/', $trim) === 1) {
                $flush();
                $blocks[] = '<hr>';
                $i++;
                continue;
            }

            // Heading
            if (preg_match('/^(#{1,6})\s+(.*)$/', $trim, $m) === 1) {
                $flush();
                $level = min(6, strlen($m[1]) + 1);
                $blocks[] = "<h{$level}>" . self::inline($m[2]) . "</h{$level}>";
                $i++;
                continue;
            }

            // Blockquote
            if (preg_match('/^>\s?(.*)$/', $line, $m) === 1) {
                $flush();
                $quote = [];
                while ($i < $n && preg_match('/^>\s?(.*)$/', $lines[$i], $mm) === 1) {
                    $quote[] = $mm[1];
                    $i++;
                }
                $blocks[] = '<blockquote>' . self::inline(implode("\n", $quote)) . '</blockquote>';
                continue;
            }

            // Unordered list
            if (preg_match('/^[-*+]\s+(.*)$/', $trim) === 1) {
                $flush();
                $items = [];
                while ($i < $n && preg_match('/^[-*+]\s+(.*)$/', trim($lines[$i]), $mm) === 1) {
                    $items[] = '<li>' . self::inline($mm[1]) . '</li>';
                    $i++;
                }
                $blocks[] = '<ul>' . implode('', $items) . '</ul>';
                continue;
            }

            // Ordered list
            if (preg_match('/^\d+\.\s+(.*)$/', $trim) === 1) {
                $flush();
                $items = [];
                while ($i < $n && preg_match('/^\d+\.\s+(.*)$/', trim($lines[$i]), $mm) === 1) {
                    $items[] = '<li>' . self::inline($mm[1]) . '</li>';
                    $i++;
                }
                $blocks[] = '<ol>' . implode('', $items) . '</ol>';
                continue;
            }

            $para[] = $line;
            $i++;
        }

        $flush();

        return implode("\n", $blocks);
    }

    private static function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }

    /** Inline formatlar — matn allaqachon escape qilingan deb hisoblanadi. */
    private static function inline(string $text): string
    {
        $text = self::esc($text);

        // Inline code `...`
        $text = preg_replace_callback('/`([^`]+)`/', static fn (array $m): string => '<code>' . $m[1] . '</code>', $text) ?? $text;

        // Images ![alt](url)
        $text = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)\)/', static function (array $m): string {
            return HtmlSanitizer::safeUrl(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'))
                ? '<img src="' . $m[2] . '" alt="' . $m[1] . '">'
                : $m[1];
        }, $text) ?? $text;

        // Links [text](url)
        $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)\)/', static function (array $m): string {
            return HtmlSanitizer::safeUrl(html_entity_decode($m[2], ENT_QUOTES, 'UTF-8'))
                ? '<a href="' . $m[2] . '">' . $m[1] . '</a>'
                : $m[1];
        }, $text) ?? $text;

        // Bold **text**
        $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text) ?? $text;
        // Italic *text* / _text_
        $text = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $text) ?? $text;
        $text = preg_replace('/(?<![\w_])_([^_\n]+)_(?![\w_])/', '<em>$1</em>', $text) ?? $text;

        return nl2br($text, false);
    }
}

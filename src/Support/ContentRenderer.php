<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Admin-authored kontentni formatga ko'ra render qiladi (pages/blog uchun umumiy).
 * Admin ISHONCHLI (trusted admin falsafasi): html tegilmaydi.
 * Markdown'ning o'zi xom HTML'ni escape qiladi → xavfsiz. plain → escape + nl2br.
 *
 * DIQQAT: bu faqat ADMIN kontenti uchun. Public comment matni hech qachon bu yerga kelmaydi —
 * u har doim plain-text sifatida ishlanadi (CommentController).
 */
final class ContentRenderer
{
    public static function render(string $content, string $format): string
    {
        return match ($format) {
            'html' => $content,
            'markdown' => Markdown::toHtml($content),
            default => self::plain($content),
        };
    }

    private static function plain(string $content): string
    {
        $content = trim(str_replace(["\r\n", "\r"], "\n", $content));
        if ($content === '') {
            return '';
        }

        $paragraphs = preg_split('/\n{2,}/', $content) ?: [];
        return implode("\n", array_map(
            static fn (string $p): string => '<p>' . nl2br(\e(trim($p)), false) . '</p>',
            $paragraphs
        ));
    }
}

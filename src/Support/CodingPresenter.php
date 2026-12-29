<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Coding entry'ni ko'rinishga tayyorlaydi: media zonasi turi, xavfsiz
 * description HTML va qisqa teaser. View'lar shu yerga tayanadi.
 */
final class CodingPresenter
{
    /**
     * Media mantiqi — per-entry preview_mode boshqaradi (Preview Trust System):
     *  - none           → rasm bo'lsa rasm, aks holda til logosi (iframe yo'q);
     *  - safe/trusted   → HTML iframe (sandbox darajasi preview_mode'ga bog'liq).
     * HTML bo'lmagan fayl avtomatik 'none' bo'ladi (normalizePreviewMode).
     *
     * @param array<string,mixed> $entry
     * @return array{type:string, src:string, alt:string, language:string, sandbox:string, mode:string}
     */
    public static function media(array $entry): array
    {
        $file = (string) ($entry['file'] ?? '');
        $ext = CodingFiles::ext($file);
        $language = (string) ($entry['language'] ?? CodingFiles::language($ext));
        $title = (string) ($entry['title'] ?? '');
        $mode = CodingFiles::normalizePreviewMode((string) ($entry['preview_mode'] ?? 'safe'), $ext);

        if ($mode === 'none') {
            if (!empty($entry['image'])) {
                return ['type' => 'image', 'src' => (string) $entry['image'], 'alt' => $title, 'language' => $language, 'sandbox' => '', 'mode' => $mode];
            }
            return ['type' => 'logo', 'src' => CodingFiles::logoUrl($language), 'alt' => $language, 'language' => $language, 'sandbox' => '', 'mode' => $mode];
        }

        return [
            'type' => 'iframe',
            'src' => self::fileUrl($entry),
            'alt' => $title,
            'language' => $language,
            'sandbox' => CodingFiles::sandboxAttr($mode),
            'mode' => $mode,
        ];
    }

    /** Xom faylni controller orqali xizmat qiladigan URL. @param array<string,mixed> $entry */
    public static function fileUrl(array $entry): string
    {
        return '/coding/file?e=' . rawurlencode((string) ($entry['slug'] ?? ''))
            . '&f=' . rawurlencode((string) ($entry['file'] ?? ''));
    }

    /** Xavfsiz to'liq description HTML (detail sahifa uchun). @param array<string,mixed> $entry */
    public static function descriptionHtml(array $entry): string
    {
        $text = (string) ($entry['description'] ?? '');
        if (trim($text) === '') {
            return '';
        }
        $html = ($entry['description_format'] ?? 'markdown') === 'html'
            ? $text
            : Markdown::toHtml($text);

        return HtmlSanitizer::clean($html);
    }

    /** Card uchun qisqa, teglarsiz teaser (line-clamp bilan birga ishlatiladi). */
    public static function excerpt(array $entry, int $len = 160): string
    {
        $text = (string) ($entry['description'] ?? '');
        // Markdown/HTML belgilarini olib tashlash → sof matn.
        $text = strip_tags(self::descriptionHtml($entry));
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        if ($text === '') {
            return '';
        }
        if (preg_match('/^.{0,' . $len . '}/su', $text, $m) === 1 && strlen($m[0]) < strlen($text)) {
            return rtrim($m[0]) . '…';
        }
        return $text;
    }
}

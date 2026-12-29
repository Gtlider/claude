<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Coding modulining fayl-mantiqi: kengaytma whitelist'lari, til aniqlash,
 * logo xaritasi va xavfsiz fayl nomi. Hech qachon kodni ishga tushirmaydi —
 * faqat metadata uchun ishlatiladi.
 */
final class CodingFiles
{
    /** Yuklash/build uchun ruxsat etilgan kod kengaytmalari. */
    public const CODE_EXT = [
        'html', 'htm', 'css', 'js', 'mjs', 'ts', 'jsx', 'tsx', 'json', 'xml',
        'py', 'php', 'rb', 'rs', 'go', 'java', 'cs', 'kt',
        'c', 'h', 'cpp', 'cc', 'cxx', 'hpp', 'sql', 'sh', 'txt', 'md',
    ];

    /** Optional card rasmi uchun ruxsat etilgan kengaytmalar. */
    public const IMAGE_EXT = ['png', 'jpg', 'jpeg', 'gif', 'webp'];

    /** Logo mavjud bo'lgan tillar (aks holda default_code). */
    private const KNOWN_LANGS = ['php', 'javascript', 'python', 'cpp', 'java', 'csharp', 'go'];

    /** Preview ishonch darajalari (per-entry). */
    public const PREVIEW_MODES = ['safe', 'none'];

    public static function ext(string $name): string
    {
        return strtolower(pathinfo($name, PATHINFO_EXTENSION));
    }

    public static function isCodeExt(string $ext): bool
    {
        return in_array(strtolower($ext), self::CODE_EXT, true);
    }

    public static function isImageExt(string $ext): bool
    {
        return in_array(strtolower($ext), self::IMAGE_EXT, true);
    }

    public static function isHtml(string $ext): bool
    {
        $ext = strtolower($ext);
        return $ext === 'html' || $ext === 'htm';
    }

    /** Kengaytmadan til kalitini chiqaradi (logo + preview turi uchun). */
    public static function language(string $ext): string
    {
        return match (strtolower($ext)) {
            'php' => 'php',
            'js', 'mjs', 'jsx', 'ts', 'tsx' => 'javascript',
            'py' => 'python',
            'cpp', 'cc', 'cxx', 'hpp', 'h', 'c' => 'cpp',
            'java', 'kt' => 'java',
            'cs' => 'csharp',
            'go' => 'go',
            'html', 'htm' => 'html',
            default => 'default_code',
        };
    }

    /** Til kalitidan logo URL'ini qaytaradi; topilmasa default_code. */
    public static function logoUrl(string $language): string
    {
        $name = in_array($language, self::KNOWN_LANGS, true) ? $language : 'default_code';
        return '/assets/logos/' . $name . '.svg';
    }

    /** Xom faylni uzatishda Content-Type — HTML ko'rinadi, qolgani matn (ishlamaydi). */
    public static function contentType(string $ext): string
    {
        return self::isHtml($ext) ? 'text/html; charset=utf-8' : 'text/plain; charset=utf-8';
    }

    /**
     * Preview rejimini me'yorlaydi. HTML bo'lmagan fayl hech qachon iframe'da
     * ko'rsatilmaydi → 'none'. Noma'lum qiymat → 'safe' (xavfsiz default).
     */
    public static function normalizePreviewMode(string $mode, string $ext): string
    {
        if (!self::isHtml($ext)) {
            return 'none';
        }
        return in_array($mode, self::PREVIEW_MODES, true) ? $mode : 'safe';
    }

    /** Keep every HTML demo in an opaque origin. */
    public static function sandboxAttr(string $mode): string
    {
        return 'allow-scripts';
    }

    /**
     * Xom HTML uzatishda CSP. Iframe sandbox atributi bilan KESISHADI — shuning uchun
     * This also applies when the demo is opened in a new tab.
     */
    public static function csp(string $mode): string
    {
        return 'sandbox allow-scripts';
    }

    /** Directory traversal va yashirin fayllarsiz xavfsiz fayl nomi. */
    public static function sanitizeFilename(string $name): string
    {
        $name = basename(str_replace('\\', '/', trim($name)));
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? '';
        $name = ltrim($name, '.');

        return $name !== '' ? $name : 'file.txt';
    }
}

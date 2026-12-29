<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Request;
use App\Core\View;
use App\Repositories\CodingRepository;
use App\Support\CodingFiles;
use App\Support\CodingPresenter;

/**
 * Foydalanuvchi tomoni: faqat tayyor ma'lumotni ko'rsatadi.
 * Hech narsa build/edit/upload qilmaydi.
 */
final class CodingController
{
    // Dastur bilan tarqatiladigan demo. CMS yozuvi bo‘lsa, uning holati ustun.
    private const ROSE = [
        'slug' => "atirgul",
        'title' => "Atirgul — harf va raqamlardan yasalgan 3D gul",
        'description' => "To‘q qizil atirgul ekranda harf va raqamlardan ochiladi. Uni aylantirish uchun barmog‘ingiz yoki sichqoncha bilan yon tomonga suring. Qayta gullashi uchun gul ustiga bir marta bosing.",
        'description_format' => "markdown",
        'purpose' => "Canvas’da belgilar yordamida uch o‘lchamli gul yaratish",
        'stack' => [
            "HTML",
            "JavaScript",
            "Canvas 2D"
        ],
        'concepts' => [
            "3D proyeksiya",
            "Yorug‘lik va soya",
            "Pointer Events"
        ],
        'status' => "Interaktiv demo",
        'source_status' => "HTML demo",
        'mode' => "upload",
        'visibility' => "public",
        'preview_mode' => "safe",
        'file' => "atirgul.html",
        'language' => "html",
        'image' => null,
        'created_at' => "2026-12-29T02:26:19+03:00",
        'updated_at' => "2026-12-29T02:26:19+03:00"
     ];

    public function index(): void
    {
        $repo = new CodingRepository();
        $entries = $repo->public();
        if (!$repo->slugExists(self::ROSE['slug'])) {
            array_unshift($entries, self::ROSE);
        }
        View::render('public/coding/index', [
            'title' => 'Kod - Davlatbek Norqobulov',
            'description' => 'Kod loyihalari ko‘rgazmasi — HTML demolar, skriptlar va tizimlar.',
            'canonical' => \absolute_url('/coding'),
            'entries' => $entries,
        ]);
    }

    public function show(?string $slug = null): void
    {
        $slug = \slugify((string) $slug);
        $repo = new CodingRepository();
        $entry = Auth::check() ? $repo->find($slug) : $repo->publicFind($slug);

        if ($slug === self::ROSE['slug'] && !$repo->slugExists($slug)) {
            $entry = self::ROSE;
        }
        if ($entry === null) {
            http_response_code(404);
            View::render('public/404', ['title' => 'Loyiha topilmadi']);
            return;
        }

        $roseMeta = $entry === self::ROSE ? [
            'title' => 'Bir atirgulga qancha umr ketdi?',
            'description' => 'Men vaqtimni qizg‘anaman. Axir, har daqiqasi umrimdan ketadi. Senga bu atirgulni yasashga qancha vaqt ketganini esa bilmayman. Soatga qaramadim.',
            'ogImage' => '/assets/atirgul.jpg',
            'ogImageAlt' => 'Qora fonda harf va raqamlardan chizilgan to‘q qizil atirgul',
        ] : [];

        View::render('public/coding/show', $roseMeta + [
            'title' => $entry['title'] . ' - Davlatbek Norqobulov',
            'description' => CodingPresenter::excerpt($entry, 160) ?: ($entry['title'] . ' loyihasi'),
            'canonical' => \absolute_url('/coding/' . $entry['slug']),
            'entry' => $entry,
            'descriptionHtml' => CodingPresenter::descriptionHtml($entry),
        ]);
    }

    /**
     * Xom kod faylini XAVFSIZ uzatadi:
     *  - slug/fayl nomi sanitatsiya qilinadi (directory traversal yo'q);
     *  - haqiqiy yo'l storage/coding ichida ekani tekshiriladi;
     *  - HTML → text/html (sandbox CSP bilan), qolgani text/plain (HECH QACHON ishlamaydi).
     */
    public function file(): void
    {
        $slug = \slugify((string) Request::input('e'));
        $name = CodingFiles::sanitizeFilename((string) Request::input('f'));

        $repo = new CodingRepository();
        $entry = $repo->find($slug);
        if ($entry === null && $slug === self::ROSE['slug'] && $name === self::ROSE['file']) {
            header('Content-Type: ' . CodingFiles::contentType('html'));
            header('X-Content-Type-Options: nosniff');
            header('Content-Security-Policy: ' . CodingFiles::csp('safe'));
            readfile(\base_path('src/Views/public/coding/atirgul.php'));
            exit;
        }
        if ($entry === null || ($entry['file'] ?? null) !== $name
            || ((string) ($entry['visibility'] ?? 'public') !== 'public' && !Auth::check())) {
            \abort_response(404, 'Fayl topilmadi.');
        }

        $dir = $repo->outputDir($slug);
        $real = realpath($repo->codeFilePath($slug, $name));
        $realDir = realpath($dir);

        if ($real === false || $realDir === false
            || !str_starts_with($real, $realDir . DIRECTORY_SEPARATOR)) {
            \abort_response(404, 'Fayl topilmadi.');
        }

        $ext = CodingFiles::ext($real);
        if (!CodingFiles::isCodeExt($ext)) {
            \abort_response(403, 'Ruxsat etilmagan fayl turi.');
        }

        header('Content-Type: ' . CodingFiles::contentType($ext));
        header('X-Content-Type-Options: nosniff');

        if (CodingFiles::isHtml($ext)) {
            // CSP iframe sandbox atributi bilan kesishadi — entry preview_mode'iga moslaymiz.
            // safe → null-origin (cookie/localStorage yo'q); trusted → same-origin (admin ishonadi).
            $mode = CodingFiles::normalizePreviewMode((string) ($entry['preview_mode'] ?? 'safe'), $ext);
            header('Content-Security-Policy: ' . CodingFiles::csp($mode));
        } else {
            header('Content-Disposition: inline; filename="' . $name . '"');
        }

        readfile($real);
        exit;
    }
}

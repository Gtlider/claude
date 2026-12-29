<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\View;
use App\Repositories\CodingRepository;
use App\Support\CodingFiles;

/**
 * Admin tomoni: coding entry'larni build/upload qiladi, fizik fayl yaratadi,
 * metadata (data/coding.json) tayyorlaydi va rasmlarni boshqaradi.
 */
final class AdminCodingController
{
    private const MAX_CODE = 1048576;   // 1 MB
    private const MAX_IMAGE = 3145728;  // 3 MB
    private const RESERVED = ['file', 'create', 'edit', 'store', 'update', 'delete'];

    private CodingRepository $repo;

    public function __construct()
    {
        Auth::require();
        $this->repo = new CodingRepository();
    }

    public function index(): void
    {
        View::render('admin/coding/index', [
            'title' => 'Coding',
            'entries' => $this->repo->all(),
        ], 'admin');
    }

    public function create(): void
    {
        View::render('admin/coding/form', [
            'title' => 'Coding entry yaratish',
            'entry' => null,
            'errors' => [],
            'isEdit' => false,
        ], 'admin');
    }

    public function store(): void
    {
        Csrf::verify();
        $in = $this->input();
        $errors = [];

        if ($in['title'] === '') {
            $errors[] = 'Title majburiy.';
        }

        $slug = \slugify($in['slug'] !== '' ? $in['slug'] : $in['title']);
        if (in_array($slug, self::RESERVED, true)) {
            $errors[] = 'Bu slug zaxiralangan, boshqasini tanlang.';
        }
        if ($this->repo->slugExists($slug)) {
            $errors[] = 'Slug band.';
        }

        $code = $this->validateCode($in, true, $errors);
        $image = $this->validateImage($errors);

        if ($errors !== []) {
            $this->renderForm($in, $slug, null, $errors);
            return;
        }

        // Commit — bu yerdan keyin xato bo'lmasligi kerak.
        $filename = $this->commitCode($slug, $in, $code);
        $imageUrl = $this->commitImage($slug, $image, null);

        $now = date('c');
        $this->repo->save([
            'slug' => $slug,
            'title' => $in['title'],
            'description' => $in['description'],
            'description_format' => $in['description_format'],
            'mode' => $in['mode'],
            'visibility' => $in['visibility'],
            'preview_mode' => $in['preview_mode'],
            'file' => $filename,
            'language' => CodingFiles::language(CodingFiles::ext($filename)),
            'image' => $imageUrl,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        \admin_redirect('/admin/coding');
    }

    public function edit(): void
    {
        $slug = \slugify((string) Request::input('slug'));
        $entry = $this->repo->find($slug);
        if ($entry === null) {
            \abort_response(404, 'Entry topilmadi.');
        }
        $entry['code_content'] = $this->readCode($slug, (string) ($entry['file'] ?? ''));

        View::render('admin/coding/form', [
            'title' => 'Coding entry tahrirlash',
            'entry' => $entry,
            'errors' => [],
            'isEdit' => true,
        ], 'admin');
    }

    public function update(): void
    {
        Csrf::verify();
        $slug = \slugify((string) Request::input('slug'));
        $existing = $this->repo->find($slug);
        if ($existing === null) {
            \abort_response(404, 'Entry topilmadi.');
        }

        $in = $this->input();
        $errors = [];
        if ($in['title'] === '') {
            $errors[] = 'Title majburiy.';
        }

        $uploadProvided = $this->hasUpload('code_file');
        // Upload rejimida yangi fayl bo'lmasa — mavjud fayl saqlanadi.
        $needCode = $in['mode'] === 'build' || $uploadProvided;
        $code = $needCode ? $this->validateCode($in, true, $errors) : ['keep' => true];
        $image = $this->validateImage($errors);

        if ($errors !== []) {
            $this->renderForm($in, $slug, $existing, $errors);
            return;
        }

        $filename = $needCode
            ? $this->commitCode($slug, $in, $code)
            : (string) ($existing['file'] ?? '');

        $imageUrl = $this->commitImage($slug, $image, $existing['image'] ?? null);

        $this->repo->save([
            'slug' => $slug,
            'title' => $in['title'],
            'description' => $in['description'],
            'description_format' => $in['description_format'],
            'mode' => $in['mode'],
            'visibility' => $in['visibility'],
            'preview_mode' => $in['preview_mode'],
            'file' => $filename,
            'language' => CodingFiles::language(CodingFiles::ext($filename)),
            'image' => $imageUrl,
            'created_at' => $existing['created_at'] ?? date('c'),
            'updated_at' => date('c'),
        ]);

        \admin_redirect('/admin/coding');
    }

    public function delete(): void
    {
        Csrf::verify();
        $slug = \slugify((string) Request::input('slug'));
        $this->repo->delete($slug);
        \admin_redirect('/admin/coding');
    }

    // ---- yordamchilar ----

    /** @return array<string,string> */
    private function input(): array
    {
        $format = (string) ($_POST['description_format'] ?? 'markdown');
        $mode = (string) ($_POST['mode'] ?? 'build');
        $visibility = (string) ($_POST['visibility'] ?? 'public');
        $preview = (string) ($_POST['preview_mode'] ?? 'safe');

        return [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'description_format' => in_array($format, ['markdown', 'html'], true) ? $format : 'markdown',
            'mode' => in_array($mode, ['build', 'upload'], true) ? $mode : 'build',
            'visibility' => in_array($visibility, ['public', 'private'], true) ? $visibility : 'public',
            'preview_mode' => in_array($preview, CodingFiles::PREVIEW_MODES, true) ? $preview : 'safe',
            'code' => (string) ($_POST['code'] ?? ''),
            'code_filename' => trim((string) ($_POST['code_filename'] ?? '')),
            'remove_image' => isset($_POST['remove_image']) ? '1' : '',
        ];
    }

    /**
     * Kod faylini tekshiradi (ko'chirmasdan). Build: nom + textarea. Upload: $_FILES.
     * @param array<string,string> $in
     * @param list<string> $errors
     * @return array<string,mixed>
     */
    private function validateCode(array $in, bool $required, array &$errors): array
    {
        if ($in['mode'] === 'upload') {
            $f = $_FILES['code_file'] ?? null;
            if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                if ($required) {
                    $errors[] = 'Upload rejimida fayl tanlang.';
                }
                return [];
            }
            if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
                $errors[] = 'Fayl yuklashda xato.';
                return [];
            }
            $name = CodingFiles::sanitizeFilename((string) $f['name']);
            $ext = CodingFiles::ext($name);
            if (!CodingFiles::isCodeExt($ext)) {
                $errors[] = 'Fayl turi ruxsat etilmagan: .' . $ext;
                return [];
            }
            if ((int) $f['size'] > self::MAX_CODE) {
                $errors[] = 'Fayl juda katta (>1 MB).';
                return [];
            }
            return ['mode' => 'upload', 'filename' => $name, 'tmp' => (string) $f['tmp_name']];
        }

        // build
        $name = CodingFiles::sanitizeFilename($in['code_filename'] !== '' ? $in['code_filename'] : 'main.txt');
        $ext = CodingFiles::ext($name);
        if (!CodingFiles::isCodeExt($ext)) {
            $errors[] = 'Fayl nomi ruxsat etilgan kengaytma bilan tugashi kerak (masalan .html, .py, .cpp).';
            return [];
        }
        if (strlen($in['code']) > self::MAX_CODE) {
            $errors[] = 'Kod juda katta (>1 MB).';
            return [];
        }
        return ['mode' => 'build', 'filename' => $name, 'content' => $in['code']];
    }

    /** @param array<string,mixed> $code Faylni diskka yozadi va yakuniy nomini qaytaradi. */
    private function commitCode(string $slug, array $in, array $code): string
    {
        $this->repo->clearOutput($slug);
        $dir = $this->repo->ensureOutputDir($slug);
        $filename = (string) $code['filename'];

        if (($code['mode'] ?? '') === 'upload') {
            if (!move_uploaded_file((string) $code['tmp'], $dir . '/' . $filename)) {
                \abort_response(500, 'Kod fayli saqlanmadi.');
            }
        } else {
            $content = str_replace(["\r\n", "\r"], "\n", (string) ($code['content'] ?? ''));
            if (file_put_contents($dir . '/' . $filename, $content, LOCK_EX) === false) {
                \abort_response(500, 'Kod fayli saqlanmadi.');
            }
        }

        return $filename;
    }

    /**
     * Rasm yuklashni tekshiradi (ko'chirmasdan).
     * @param list<string> $errors
     * @return array<string,mixed>
     */
    private function validateImage(array &$errors): array
    {
        $f = $_FILES['image'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['present' => false];
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            $errors[] = 'Rasm yuklashda xato.';
            return ['present' => false];
        }
        $ext = CodingFiles::ext(CodingFiles::sanitizeFilename((string) $f['name']));
        if (!CodingFiles::isImageExt($ext)) {
            $errors[] = 'Rasm turi ruxsat etilmagan: .' . $ext;
            return ['present' => false];
        }
        if ((int) $f['size'] > self::MAX_IMAGE) {
            $errors[] = 'Rasm juda katta (>3 MB).';
            return ['present' => false];
        }
        if (@getimagesize((string) $f['tmp_name']) === false) {
            $errors[] = 'Rasm fayli buzuq yoki haqiqiy rasm emas.';
            return ['present' => false];
        }
        return ['present' => true, 'ext' => $ext, 'tmp' => (string) $f['tmp_name']];
    }

    /**
     * Rasmni saqlaydi. Yangi rasm → almashtiradi; remove_image → o'chiradi; aks holda mavjudini saqlaydi.
     * @param array<string,mixed> $image
     */
    private function commitImage(string $slug, array $image, ?string $existing): ?string
    {
        if (($image['present'] ?? false) === true) {
            $this->repo->clearUpload($slug);
            $dir = $this->repo->ensureUploadDir($slug);
            $name = 'cover.' . $image['ext'];
            if (!move_uploaded_file((string) $image['tmp'], $dir . '/' . $name)) {
                \abort_response(500, 'Rasm saqlanmadi.');
            }
            return CodingRepository::UPLOADS_URL . '/' . $slug . '/' . $name;
        }

        if (isset($_POST['remove_image'])) {
            $this->repo->clearUpload($slug);
            return null;
        }

        return $existing;
    }

    private function hasUpload(string $field): bool
    {
        $f = $_FILES[$field] ?? null;
        return is_array($f) && ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
    }

    private function readCode(string $slug, string $file): string
    {
        if ($file === '') {
            return '';
        }
        $path = $this->repo->codeFilePath($slug, $file);
        if (is_file($path) && filesize($path) <= self::MAX_CODE) {
            return (string) file_get_contents($path);
        }
        return '';
    }

    /**
     * Xatodan keyin formani kiritilgan qiymatlar bilan qayta chizadi.
     * @param array<string,string> $in
     * @param array<string,mixed>|null $existing
     * @param list<string> $errors
     */
    private function renderForm(array $in, string $slug, ?array $existing, array $errors): void
    {
        $entry = [
            'slug' => $existing['slug'] ?? $slug,
            'title' => $in['title'],
            'description' => $in['description'],
            'description_format' => $in['description_format'],
            'mode' => $in['mode'],
            'visibility' => $in['visibility'],
            'preview_mode' => $in['preview_mode'],
            'file' => $existing['file'] ?? '',
            'image' => $existing['image'] ?? null,
            'code_content' => $in['code'],
            'code_filename' => $in['code_filename'],
            '_isEdit' => $existing !== null,
        ];

        View::render('admin/coding/form', [
            'title' => $existing !== null ? 'Coding entry tahrirlash' : 'Coding entry yaratish',
            'entry' => $entry,
            'errors' => $errors,
            'isEdit' => $existing !== null,
        ], 'admin');
    }
}

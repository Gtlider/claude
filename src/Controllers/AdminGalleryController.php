<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\View;
use App\Repositories\GalleryRepository;
use App\Support\CodingFiles;

final class AdminGalleryController
{
    private const MAX_MEDIA = 20971520;
    private const IMAGE_EXT = ['png', 'jpg', 'jpeg', 'webp'];
    private const VIDEO_EXT = ['mp4', 'webm', 'ogv'];

    private GalleryRepository $gallery;

    public function __construct()
    {
        Auth::require();
        $this->gallery = new GalleryRepository();
    }

    public function index(): void
    {
        View::render('admin/gallery/index', [
            'title' => 'Gallery',
            'items' => $this->gallery->all(),
        ], 'admin');
    }

    public function create(): void
    {
        View::render('admin/gallery/form', [
            'title' => 'Gallery media yaratish',
            'item' => null,
            'errors' => [],
        ], 'admin');
    }

    public function store(): void
    {
        Csrf::verify();
        [$data, $errors] = $this->data();
        $upload = $this->upload(null, $errors);
        if ($upload === null) {
            $errors[] = 'Media fayl majburiy.';
        } else {
            $data['file_path'] = $upload['path'];
            $data['media_type'] = $upload['type'];
        }

        if ($errors) {
            View::render('admin/gallery/form', ['title' => 'Gallery media yaratish', 'item' => $data, 'errors' => $errors], 'admin');
            return;
        }

        $this->gallery->create($data);
        admin_redirect('/admin/gallery');
    }

    public function edit(): void
    {
        $item = $this->gallery->find(Request::int('id'));
        if (!$item) {
            \abort_response(404, 'Media topilmadi.');
        }
        View::render('admin/gallery/form', ['title' => 'Gallery media tahrirlash', 'item' => $item, 'errors' => []], 'admin');
    }

    public function update(): void
    {
        Csrf::verify();
        $id = Request::int('id');
        $existing = $this->gallery->find($id);
        if (!$existing) {
            \abort_response(404, 'Media topilmadi.');
        }

        [$data, $errors] = $this->data();
        $upload = $this->upload($existing, $errors);
        if ($upload !== null) {
            $data['file_path'] = $upload['path'];
            $data['media_type'] = $upload['type'];
        } else {
            $data['file_path'] = $existing['file_path'];
            $data['media_type'] = $existing['media_type'];
        }

        if ($errors) {
            $data['id'] = $id;
            View::render('admin/gallery/form', ['title' => 'Gallery media tahrirlash', 'item' => $data, 'errors' => $errors], 'admin');
            return;
        }

        $this->gallery->update($id, $data);
        admin_redirect('/admin/gallery');
    }

    public function delete(): void
    {
        Csrf::verify();
        $this->gallery->delete(Request::int('id'));
        admin_redirect('/admin/gallery');
    }

    private function data(): array
    {
        $title = trim((string) ($_POST['title'] ?? ''));
        $sourceUrl = \safe_url($_POST['source_url'] ?? '');
        $data = [
            'title' => $title,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'file_path' => '',
            'media_type' => 'image',
            'tags' => trim((string) ($_POST['tags'] ?? '')),
            'visibility' => in_array($_POST['visibility'] ?? '', ['public', 'private'], true) ? (string) $_POST['visibility'] : 'public',
            'status' => in_array($_POST['status'] ?? '', ['published', 'draft'], true) ? (string) $_POST['status'] : 'draft',
            'source_type' => trim((string) ($_POST['source_type'] ?? '')),
            'source_url' => $sourceUrl,
        ];

        $errors = [];
        if ($title === '') {
            $errors[] = 'Title majburiy.';
        }
        if (trim((string) ($_POST['source_url'] ?? '')) !== '' && $sourceUrl === '') {
            $errors[] = 'Source URL xavfsiz emas.';
        }
        return [$data, $errors];
    }

    /** @return array{path:string,type:string}|null */
    private function upload(?array $existing, array &$errors): ?array
    {
        $f = $_FILES['media_file'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            $errors[] = 'Media yuklashda xato.';
            return null;
        }
        if ((int) $f['size'] > self::MAX_MEDIA) {
            $errors[] = 'Media juda katta (>20 MB).';
            return null;
        }

        $name = CodingFiles::sanitizeFilename((string) $f['name']);
        $ext = CodingFiles::ext($name);
        $type = $this->typeFromExt($ext);
        if ($type === null) {
            $errors[] = 'Media turi ruxsat etilmagan.';
            return null;
        }
        if ($type === 'image' && @getimagesize((string) $f['tmp_name']) === false) {
            $errors[] = 'Rasm fayli haqiqiy emas.';
            return null;
        }

        $dir = $this->gallery->ensureUploadsDir();
        $final = date('YmdHis') . '-' . $name;
        if (!move_uploaded_file((string) $f['tmp_name'], $dir . '/' . $final)) {
            $errors[] = 'Media saqlanmadi.';
            return null;
        }
        return ['path' => GalleryRepository::UPLOADS_URL . '/' . $final, 'type' => $type];
    }

    private function typeFromExt(string $ext): ?string
    {
        if ($ext === 'gif') {
            return 'gif';
        }
        if (in_array($ext, self::IMAGE_EXT, true)) {
            return 'image';
        }
        if (in_array($ext, self::VIDEO_EXT, true)) {
            return 'video';
        }
        return null;
    }
}

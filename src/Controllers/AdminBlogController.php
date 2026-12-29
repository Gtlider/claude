<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\View;
use App\Repositories\BlogRepository;
use App\Support\CodingFiles;
use App\Support\BlogFileSync;
use RuntimeException;

final class AdminBlogController
{
    private const MAX_COVER = 4194304;

    private BlogRepository $blog;

    public function __construct()
    {
        Auth::require();
        $this->blog = new BlogRepository();
    }

    public function index(): void
    {
        View::render('admin/blog/index', [
            'title' => 'Blog',
            'sync' => BlogFileSync::sync(),
            'posts' => $this->blog->all(),
        ], 'admin');
    }

    public function resolveFile(): void
    {
        Csrf::verify();
        try {
            BlogFileSync::resolve(
                (string) ($_POST['slug'] ?? ''),
                (string) ($_POST['choice'] ?? ''),
                (string) ($_POST['file_hash'] ?? ''),
                (string) ($_POST['db_hash'] ?? '')
            );
            \App\Core\Session::flash('success', 'Maqola manbasi bo‘yicha qaror saqlandi.');
        } catch (RuntimeException $e) {
            \App\Core\Session::flash('blog_error', $e->getMessage());
        }
        \redirect('/admin/blog');
    }

    public function create(): void
    {
        View::render('admin/blog/form', [
            'title' => 'Blog post yaratish',
            'post' => null,
            'errors' => [],
        ], 'admin');
    }

    public function store(): void
    {
        Csrf::verify();
        [$data, $errors] = $this->data();
        $cover = $this->coverUpload($data['slug'], null, $errors);
        if ($cover !== null) {
            $data['cover_image'] = $cover;
        }

        if ($errors) {
            View::render('admin/blog/form', ['title' => 'Blog post yaratish', 'post' => $data, 'errors' => $errors], 'admin');
            return;
        }

        $this->blog->create($data);
        admin_redirect('/admin/blog');
    }

    public function edit(): void
    {
        $post = $this->blog->find(Request::int('id'));
        if (!$post) {
            \abort_response(404, 'Post topilmadi.');
        }
        View::render('admin/blog/form', ['title' => 'Blog post tahrirlash', 'post' => $post, 'errors' => []], 'admin');
    }

    public function update(): void
    {
        Csrf::verify();
        $id = Request::int('id');
        $existing = $this->blog->find($id);
        if (!$existing) {
            \abort_response(404, 'Post topilmadi.');
        }

        [$data, $errors] = $this->data($id);
        // A Git-managed article must not be renamed while its old file exists:
        // otherwise the importer would silently recreate the previous slug.
        if ($data['slug'] !== $existing['slug']
            && is_file(\base_path('content/blog/' . $existing['slug'] . '.md'))) {
            $errors[] = 'Git bilan boshqariladigan maqola slugini almashtirishdan avval uning Markdown faylini repoda ko‘chiring yoki olib tashlang.';
        }
        $cover = $this->coverUpload($data['slug'], $existing['cover_image'] ?? null, $errors);
        $data['cover_image'] = $cover ?? ($existing['cover_image'] ?? null);

        if ($errors) {
            $data['id'] = $id;
            View::render('admin/blog/form', ['title' => 'Blog post tahrirlash', 'post' => $data, 'errors' => $errors], 'admin');
            return;
        }

        $this->blog->update($id, $data);
        admin_redirect('/admin/blog');
    }

    public function delete(): void
    {
        Csrf::verify();
        $post = $this->blog->find(Request::int('id'));
        if ($post && is_file(\base_path('content/blog/' . $post['slug'] . '.md'))) {
            \App\Core\Session::flash('blog_error', 'Bu maqolaning Markdown fayli GitHub’da mavjud. DBdan o‘chirishdan oldin GitHub faylini olib tashlang, aks holda qayta import bo‘ladi.');
            \redirect('/admin/blog');
        }
        $this->blog->delete(Request::int('id'));
        admin_redirect('/admin/blog');
    }

    private function data(?int $id = null): array
    {
        $title = trim((string) ($_POST['title'] ?? ''));
        $slug = \slugify((string) ($_POST['slug'] ?: $title));
        $data = [
            'title' => $title,
            'slug' => $slug,
            'description' => trim((string) ($_POST['description'] ?? '')),
            'content' => trim((string) ($_POST['content'] ?? '')),
            'content_format' => in_array($_POST['content_format'] ?? '', ['plain', 'markdown', 'html'], true) ? (string) $_POST['content_format'] : 'plain',
            'cover_image' => trim((string) ($_POST['cover_image'] ?? '')),
            'tags' => trim((string) ($_POST['tags'] ?? '')),
            'seo_title' => trim((string) ($_POST['seo_title'] ?? '')),
            'seo_description' => trim((string) ($_POST['seo_description'] ?? '')),
            'status' => in_array($_POST['status'] ?? '', ['published', 'draft'], true) ? (string) $_POST['status'] : 'draft',
            'visibility' => in_array($_POST['visibility'] ?? '', ['public', 'private'], true) ? (string) $_POST['visibility'] : 'public',
        ];

        $errors = [];
        if ($title === '') {
            $errors[] = 'Title majburiy.';
        }
        if ($this->blog->slugExists($slug, $id)) {
            $errors[] = 'Slug band.';
        }
        return [$data, $errors];
    }

    private function coverUpload(string $slug, ?string $existing, array &$errors): ?string
    {
        $f = $_FILES['cover_image_file'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $existing;
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            $errors[] = 'Cover yuklashda xato.';
            return $existing;
        }
        $ext = CodingFiles::ext(CodingFiles::sanitizeFilename((string) $f['name']));
        if (!CodingFiles::isImageExt($ext)) {
            $errors[] = 'Cover turi ruxsat etilmagan.';
            return $existing;
        }
        if ((int) $f['size'] > self::MAX_COVER) {
            $errors[] = 'Cover juda katta (>4 MB).';
            return $existing;
        }
        if (@getimagesize((string) $f['tmp_name']) === false) {
            $errors[] = 'Cover haqiqiy rasm emas.';
            return $existing;
        }

        $dir = \base_path('public/uploads/blog');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = $slug . '-cover.' . $ext;
        if (!move_uploaded_file((string) $f['tmp_name'], $dir . '/' . $name)) {
            $errors[] = 'Cover saqlanmadi.';
            return $existing;
        }
        return '/uploads/blog/' . $name;
    }
}

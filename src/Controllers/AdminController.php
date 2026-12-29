<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Core\View;
use App\Support\CodingFiles;
use App\Repositories\BlogRepository;
use App\Repositories\CodingRepository;
use App\Repositories\CommentRepository;
use App\Repositories\GalleryRepository;
use App\Repositories\PageRepository;
use App\Repositories\ProjectRepository;

final class AdminController
{
    private PageRepository $pages;
    private ProjectRepository $projects;

    public function __construct()
    {
        Auth::require();
        $this->pages = new PageRepository();
        $this->projects = new ProjectRepository();
    }

    public function dashboard(): void
    {
        View::render('admin/dashboard', [
            'title' => 'Admin',
            'pages' => $this->pages->all(),
            'projects' => $this->projects->all(),
            'coding' => (new CodingRepository())->all(),
            'blog' => (new BlogRepository())->all(),
            'gallery' => (new GalleryRepository())->all(),
            'commentCount' => (new CommentRepository())->countAll(),
        ], 'admin');
    }

    public function pages(): void
    {
        View::render('admin/pages/index', ['title' => 'Pages', 'pages' => $this->pages->all()], 'admin');
    }

    public function createPage(): void
    {
        View::render('admin/pages/form', ['title' => 'Page yaratish', 'page' => null, 'errors' => []], 'admin');
    }

    public function storePage(): void
    {
        Csrf::verify();
        [$data, $errors] = $this->pageData();
        if ($errors) {
            View::render('admin/pages/form', ['title' => 'Page yaratish', 'page' => $data, 'errors' => $errors], 'admin');
            return;
        }
        $this->pages->create($data);
        admin_redirect('/admin/pages');
    }

    public function editPage(): void
    {
        $page = $this->pages->find(Request::int('id')) ?: null;
        if (!$page) {
            abort_response(404, 'Page topilmadi.');
        }
        View::render('admin/pages/form', ['title' => 'Page tahrirlash', 'page' => $page, 'errors' => []], 'admin');
    }

    public function updatePage(): void
    {
        Csrf::verify();
        $id = Request::int('id');
        if (!$this->pages->find($id)) {
            abort_response(404, 'Page topilmadi.');
        }
        [$data, $errors] = $this->pageData($id);
        if ($errors) {
            $data['id'] = $id;
            View::render('admin/pages/form', ['title' => 'Page tahrirlash', 'page' => $data, 'errors' => $errors], 'admin');
            return;
        }
        $this->pages->update($id, $data);
        admin_redirect('/admin/pages');
    }

    public function deletePage(): void
    {
        Csrf::verify();
        $this->pages->delete(Request::int('id'));
        admin_redirect('/admin/pages');
    }

    /**
     * Markdown muharriri uchun rasm yuklash (AJAX). Faylni public/uploads/pages/ ga
     * jismonan saqlaydi va JSON {ok, url} qaytaradi. Faqat admin + CSRF.
     */
    public function uploadPageImage(): void
    {
        Csrf::verify();
        $allowed = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
        $maxBytes = 5242880; // 5 MB

        $f = $_FILES['image'] ?? null;
        if (!is_array($f) || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $this->jsonResponse(['ok' => false, 'error' => 'Fayl tanlanmadi.'], 400);
        }
        if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            $this->jsonResponse(['ok' => false, 'error' => 'Yuklashda xato.'], 400);
        }
        if ((int) $f['size'] > $maxBytes) {
            $this->jsonResponse(['ok' => false, 'error' => 'Rasm juda katta (>5 MB).'], 400);
        }

        $name = CodingFiles::sanitizeFilename((string) $f['name']);
        $ext = CodingFiles::ext($name);
        if (!in_array($ext, $allowed, true)) {
            $this->jsonResponse(['ok' => false, 'error' => 'Rasm formati ruxsat etilmagan.'], 400);
        }
        if (@getimagesize((string) $f['tmp_name']) === false) {
            $this->jsonResponse(['ok' => false, 'error' => 'Rasm fayli haqiqiy emas.'], 400);
        }

        $dir = base_path('public/uploads/pages');
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $final = date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '-' . $name;
        if (!move_uploaded_file((string) $f['tmp_name'], $dir . '/' . $final)) {
            $this->jsonResponse(['ok' => false, 'error' => 'Saqlab bo‘lmadi.'], 500);
        }

        $this->jsonResponse(['ok' => true, 'url' => '/uploads/pages/' . $final]);
    }

    /** @param array<string,mixed> $data */
    private function jsonResponse(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function projects(): void
    {
        View::render('admin/projects/index', ['title' => 'Projects', 'projects' => $this->projects->all()], 'admin');
    }

    public function createProject(): void
    {
        View::render('admin/projects/form', ['title' => 'Project yaratish', 'project' => null, 'errors' => []], 'admin');
    }

    public function storeProject(): void
    {
        Csrf::verify();
        [$data, $errors] = $this->projectData();
        if ($errors) {
            View::render('admin/projects/form', ['title' => 'Project yaratish', 'project' => $data, 'errors' => $errors], 'admin');
            return;
        }
        $this->projects->create($data);
        admin_redirect('/admin/projects');
    }

    public function editProject(): void
    {
        $project = $this->projects->find(Request::int('id')) ?: null;
        if (!$project) {
            abort_response(404, 'Project topilmadi.');
        }
        View::render('admin/projects/form', ['title' => 'Project tahrirlash', 'project' => $project, 'errors' => []], 'admin');
    }

    public function updateProject(): void
    {
        Csrf::verify();
        $id = Request::int('id');
        if (!$this->projects->find($id)) {
            abort_response(404, 'Project topilmadi.');
        }
        [$data, $errors] = $this->projectData($id);
        if ($errors) {
            $data['id'] = $id;
            $data['stack'] = $this->stackFromJson((string) $data['stack_json']);
            View::render('admin/projects/form', ['title' => 'Project tahrirlash', 'project' => $data, 'errors' => $errors], 'admin');
            return;
        }
        $this->projects->update($id, $data);
        admin_redirect('/admin/projects');
    }

    public function deleteProject(): void
    {
        Csrf::verify();
        $this->projects->delete(Request::int('id'));
        admin_redirect('/admin/projects');
    }

    private function pageData(?int $id = null): array
    {
        $title = trim((string) ($_POST['title'] ?? ''));
        $slug = slugify((string) ($_POST['slug'] ?: $title));
        $data = [
            'title' => $title,
            'slug' => $slug,
            'type' => trim((string) ($_POST['type'] ?? 'page')) ?: 'page',
            'excerpt' => trim((string) ($_POST['excerpt'] ?? '')),
            'content' => trim((string) ($_POST['content'] ?? '')),
            'content_format' => in_array($_POST['content_format'] ?? '', ['plain', 'markdown', 'html'], true) ? (string) $_POST['content_format'] : 'plain',
            'seo_title' => trim((string) ($_POST['seo_title'] ?? '')),
            'seo_description' => trim((string) ($_POST['seo_description'] ?? '')),
            'status' => in_array($_POST['status'] ?? '', ['published', 'draft'], true) ? (string) $_POST['status'] : 'published',
            'visibility' => in_array($_POST['visibility'] ?? '', ['public', 'private'], true) ? (string) $_POST['visibility'] : 'public',
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            'in_nav' => isset($_POST['in_nav']) ? 1 : 0,
            'icon' => in_array($_POST['icon'] ?? '', array_keys(nav_icons()), true) ? (string) $_POST['icon'] : 'doc',
        ];
        $errors = [];
        if ($title === '') {
            $errors[] = 'Title majburiy.';
        }
        if ($this->pages->slugExists($slug, $id)) {
            $errors[] = 'Slug band.';
        }
        return [$data, $errors];
    }

    private function projectData(?int $id = null): array
    {
        $title = trim((string) ($_POST['title'] ?? ''));
        $code = slugify((string) ($_POST['code'] ?: $title));
        $slug = slugify((string) ($_POST['slug'] ?: $code));
        $stack = array_values(array_filter(array_map('trim', explode(',', (string) ($_POST['stack'] ?? '')))));
        $demoUrl = safe_url($_POST['demo_url'] ?? '');
        $codeUrl = safe_url($_POST['code_url'] ?? '');
        $data = [
            'code' => $code,
            'title' => $title,
            'slug' => $slug,
            'tagline' => trim((string) ($_POST['tagline'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'stack_json' => json_encode($stack, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'year' => (int) ($_POST['year'] ?? date('Y')),
            'demo_url' => $demoUrl,
            'code_url' => $codeUrl,
            'galaxy_x' => (float) ($_POST['galaxy_x'] ?? 0),
            'galaxy_y' => (float) ($_POST['galaxy_y'] ?? 0),
            'galaxy_z' => (float) ($_POST['galaxy_z'] ?? -8),
            'status' => in_array($_POST['status'] ?? '', ['published', 'draft'], true) ? (string) $_POST['status'] : 'published',
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
        ];
        $errors = [];
        if ($title === '') {
            $errors[] = 'Title majburiy.';
        }
        if ($this->projects->codeExists($code, $id)) {
            $errors[] = 'Code band.';
        }
        if ($this->projects->slugExists($slug, $id)) {
            $errors[] = 'Slug band.';
        }
        if (trim((string) ($_POST['demo_url'] ?? '')) !== '' && $demoUrl === '') {
            $errors[] = 'Demo URL xavfsiz emas.';
        }
        if (trim((string) ($_POST['code_url'] ?? '')) !== '' && $codeUrl === '') {
            $errors[] = 'Code URL xavfsiz emas.';
        }
        return [$data, $errors];
    }

    private function stackFromJson(string $json): array
    {
        $stack = json_decode($json, true);
        return is_array($stack) ? $stack : [];
    }
}

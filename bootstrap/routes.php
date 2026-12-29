<?php

declare(strict_types=1);

use App\Controllers\AdminCodingController;
use App\Controllers\AdminCommentController;
use App\Controllers\AdminController;
use App\Controllers\AdminBlogController;
use App\Controllers\AdminGalleryController;
use App\Controllers\AdminLogsDashController;
use App\Controllers\AdminContactController;
use App\Controllers\AdminUserController;
use App\Controllers\AnalyticsController;
use App\Controllers\AuthController;
use App\Controllers\BlogController;
use App\Controllers\CodingController;
use App\Controllers\CommentController;
use App\Controllers\GalleryController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\ProjectController;
use App\Controllers\SeoController;
use App\Controllers\ReadController;
use App\Controllers\AdminReadController;
use App\Controllers\ResumeController;
use App\Controllers\AdminResumeController;
use App\Core\Router;
use App\Controllers\DiscoveryController;

$router = new Router();

$router->get('/', [HomeController::class, 'index']);
$router->get('/projects', [ProjectController::class, 'index']);
$router->get('/project/{slug}', [ProjectController::class, 'show']);

$router->get('/admin/login', [AuthController::class, 'showLogin']);
$router->post('/admin/login', [AuthController::class, 'login']);
$router->post('/admin/logout', [AuthController::class, 'logout']);

$router->get('/admin', [AdminController::class, 'dashboard']);

$router->get('/admin/users', [AdminUserController::class, 'index']);
$router->get('/admin/users/create', [AdminUserController::class, 'create']);
$router->post('/admin/users/store', [AdminUserController::class, 'store']);
$router->get('/admin/users/edit', [AdminUserController::class, 'edit']);
$router->post('/admin/users/update', [AdminUserController::class, 'update']);
$router->post('/admin/users/delete', [AdminUserController::class, 'delete']);

$router->get('/admin/contact', [AdminContactController::class, 'edit']);
$router->post('/admin/contact/update', [AdminContactController::class, 'update']);
$router->post('/admin/contact/delete', [AdminContactController::class, 'delete']);

$router->get('/admin/resume', [AdminResumeController::class, 'edit']);
$router->post('/admin/resume/update', [AdminResumeController::class, 'update']);

$router->get('/admin/pages', [AdminController::class, 'pages']);
$router->get('/admin/pages/create', [AdminController::class, 'createPage']);
$router->post('/admin/pages/store', [AdminController::class, 'storePage']);
$router->get('/admin/pages/edit', [AdminController::class, 'editPage']);
$router->post('/admin/pages/update', [AdminController::class, 'updatePage']);
$router->post('/admin/pages/delete', [AdminController::class, 'deletePage']);
$router->post('/admin/pages/upload-image', [AdminController::class, 'uploadPageImage']);

$router->get('/admin/projects', [AdminController::class, 'projects']);
$router->get('/admin/projects/create', [AdminController::class, 'createProject']);
$router->post('/admin/projects/store', [AdminController::class, 'storeProject']);
$router->get('/admin/projects/edit', [AdminController::class, 'editProject']);
$router->post('/admin/projects/update', [AdminController::class, 'updateProject']);
$router->post('/admin/projects/delete', [AdminController::class, 'deleteProject']);

$router->get('/admin/coding', [AdminCodingController::class, 'index']);
$router->get('/admin/coding/create', [AdminCodingController::class, 'create']);
$router->post('/admin/coding/store', [AdminCodingController::class, 'store']);
$router->get('/admin/coding/edit', [AdminCodingController::class, 'edit']);
$router->post('/admin/coding/update', [AdminCodingController::class, 'update']);
$router->post('/admin/coding/delete', [AdminCodingController::class, 'delete']);

$router->get('/admin/comments', [AdminCommentController::class, 'index']);
$router->post('/admin/comments/status', [AdminCommentController::class, 'status']);
$router->post('/admin/comments/delete', [AdminCommentController::class, 'delete']);

// LogsDash — first-party analytics, campaign linklar va personalizatsiya markazi.
$router->get('/admin/logsdash', [AdminLogsDashController::class, 'index']);
$router->get('/admin/logsdash/campaigns/create', [AdminLogsDashController::class, 'createCampaign']);
$router->post('/admin/logsdash/campaigns/store', [AdminLogsDashController::class, 'storeCampaign']);
$router->get('/admin/logsdash/campaigns/edit', [AdminLogsDashController::class, 'editCampaign']);
$router->post('/admin/logsdash/campaigns/update', [AdminLogsDashController::class, 'updateCampaign']);
$router->post('/admin/logsdash/campaigns/delete', [AdminLogsDashController::class, 'deleteCampaign']);

$router->get('/admin/blog', [AdminBlogController::class, 'index']);
$router->post('/admin/blog/resolve-file', [AdminBlogController::class, 'resolveFile']);
$router->get('/admin/blog/create', [AdminBlogController::class, 'create']);
$router->post('/admin/blog/store', [AdminBlogController::class, 'store']);
$router->get('/admin/blog/edit', [AdminBlogController::class, 'edit']);
$router->post('/admin/blog/update', [AdminBlogController::class, 'update']);
$router->post('/admin/blog/delete', [AdminBlogController::class, 'delete']);

$router->get('/admin/gallery', [AdminGalleryController::class, 'index']);
$router->get('/admin/gallery/create', [AdminGalleryController::class, 'create']);
$router->post('/admin/gallery/store', [AdminGalleryController::class, 'store']);
$router->get('/admin/gallery/edit', [AdminGalleryController::class, 'edit']);
$router->post('/admin/gallery/update', [AdminGalleryController::class, 'update']);
$router->post('/admin/gallery/delete', [AdminGalleryController::class, 'delete']);

// Umumiy comment dvigateli (public) — '/{slug}' catch-all'dan oldin.
$router->get('/comments/stream', [CommentController::class, 'stream']);
$router->get('/comments/tree', [CommentController::class, 'tree']);
$router->post('/comments', [CommentController::class, 'store']);

// First-party analytics endpointlari (public) — '/{slug}' catch-all'dan OLDIN.
$router->post('/analytics/event', [AnalyticsController::class, 'event']);
$router->get('/analytics/campaign-context', [AnalyticsController::class, 'campaignContext']);
$router->get('/r/{code}', [AnalyticsController::class, 'redirect']);

// Coding ko'rgazmasi (showcase) — '/coding' DB-sahifa o'rniga shu modulni ko'rsatadi.
// '/coding/file' '/coding/{slug}' dan OLDIN ro'yxatdan o'tishi shart (literal ustunlik).
$router->get('/coding', [CodingController::class, 'index']);
$router->get('/coding/file', [CodingController::class, 'file']);
$router->get('/coding/{slug}', [CodingController::class, 'show']);


$router->get('/admin/read', [AdminReadController::class, 'index']);
$router->get('/admin/read/create', [AdminReadController::class, 'create']);
$router->post('/admin/read/store', [AdminReadController::class, 'store']);
$router->get('/admin/read/edit', [AdminReadController::class, 'edit']);
$router->post('/admin/read/update', [AdminReadController::class, 'update']);
$router->post('/admin/read/delete', [AdminReadController::class, 'delete']);
$router->get('/admin/read/chapters', [AdminReadController::class, 'chapters']);
$router->get('/admin/read/chapters/create', [AdminReadController::class, 'createChapter']);
$router->post('/admin/read/chapters/store', [AdminReadController::class, 'storeChapter']);
$router->get('/admin/read/chapters/edit', [AdminReadController::class, 'editChapter']);
$router->post('/admin/read/chapters/update', [AdminReadController::class, 'updateChapter']);
$router->post('/admin/read/chapters/delete', [AdminReadController::class, 'deleteChapter']);
$router->post('/admin/read/codes/new', [AdminReadController::class, 'newCode']);
$router->post('/admin/read/codes/revoke', [AdminReadController::class, 'revokeCodes']);

$router->get('/read', [ReadController::class, 'index']);
$router->post('/read/open', [ReadController::class, 'open']);
$router->get('/read/uid={token}', [ReadController::class, 'token']);
$router->get('/read/{slug}', [ReadController::class, 'show']);

$router->get('/blog', [BlogController::class, 'index']);
$router->get('/blog/{slug}', [BlogController::class, 'show']);
$router->get('/galereya', [GalleryController::class, 'index']);
$router->get('/markdown/{slug}', [DiscoveryController::class, 'markdown']);
foreach (['/archive','/archive.json','/llms.txt','/llms-full.txt','/markdown','/feed.json','/rss.xml','/admin/seo'] as $path) {
    $router->get($path, [DiscoveryController::class, 'index']);
}
foreach (['/blog/page/{page}', '/code', '/gallery'] as $path) {
    $router->get($path, [DiscoveryController::class, 'legacy']);
}
$router->get('/sitemap.xml', [SeoController::class, 'sitemap']);
$indexNowKey = getenv('INDEXNOW_KEY');
if (is_string($indexNowKey) && preg_match('/^[a-zA-Z0-9-]{8,128}$/', $indexNowKey) === 1) {
    $router->get('/' . $indexNowKey . '.txt', [SeoController::class, 'indexNowKey']);
}
$router->get('/robots.txt', [SeoController::class, 'robots']);

$router->get('/rezyume', [ResumeController::class, 'index']);
$router->get('/music', [PageController::class, 'show']);
$router->get('/links', [PageController::class, 'show']);
$router->get('/about', [PageController::class, 'show']);
$router->get('/{slug}', [PageController::class, 'show']);

return $router;

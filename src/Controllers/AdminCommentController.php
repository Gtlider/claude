<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\View;
use App\Repositories\CommentRepository;

/**
 * Minimal comment moderatsiyasi (LEGO: keyin kengaytirilishi mumkin).
 * Hozircha — ro'yxat + o'chirish (subtree bilan).
 */
final class AdminCommentController
{
    private CommentRepository $comments;

    public function __construct()
    {
        Auth::require();
        $this->comments = new CommentRepository();
    }

    public function index(): void
    {
        $status = (string) Request::input('status', 'all');
        if ($status !== 'all' && !in_array($status, CommentRepository::STATUSES, true)) {
            $status = 'all';
        }

        View::render('admin/comments/index', [
            'title' => 'Comments',
            'comments' => $this->comments->recent(200, $status),
            'status' => $status,
        ], 'admin');
    }

    public function status(): void
    {
        Csrf::verify();
        $status = (string) Request::input('status');
        if (in_array($status, CommentRepository::STATUSES, true)) {
            $this->comments->setStatus(Request::int('id'), $status);
        }
        admin_redirect('/admin/comments?status=' . rawurlencode((string) Request::input('filter', 'all')));
    }

    public function delete(): void
    {
        Csrf::verify();
        $this->comments->setStatus(Request::int('id'), 'deleted');
        admin_redirect('/admin/comments');
    }
}

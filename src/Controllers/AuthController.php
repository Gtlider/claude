<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;
use App\Core\View;
use App\Repositories\UserRepository;

final class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect('/admin');
        }

        View::render('admin/login', [
            'title' => 'Admin login',
            'error' => Session::flash('error'),
        ], 'admin');
    }

    public function login(): void
    {
        Csrf::verify();
        $login = trim((string) ($_POST['login'] ?? $_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $pdo = Database::connection();
        $clientKey = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        $now = time();
        $attemptStmt = $pdo->prepare('SELECT attempts, window_started FROM admin_login_attempts WHERE client_key = :key');
        $attemptStmt->execute(['key' => $clientKey]);
        $attempt = $attemptStmt->fetch();
        $activeWindow = $attempt && $now - (int) $attempt['window_started'] < 900;
        if ($activeWindow && (int) $attempt['attempts'] >= 6) {
            Session::flash('error', 'Juda ko\'p urinish. 15 daqiqadan keyin qayta urinib ko\'ring.');
            redirect('/admin/login');
        }

        $user = (new UserRepository())->findByLogin($login);

        if (strlen($login) > 255 || strlen($password) > 4096 || !$user || !password_verify($password, (string) $user['password'])) {
            $failed = $pdo->prepare('INSERT INTO admin_login_attempts (client_key, attempts, window_started)
                VALUES (:key, :attempts, :started)
                ON CONFLICT(client_key) DO UPDATE SET attempts = excluded.attempts, window_started = excluded.window_started');
            $failed->execute([
                'key' => $clientKey,
                'attempts' => $activeWindow ? (int) $attempt['attempts'] + 1 : 1,
                'started' => $activeWindow ? (int) $attempt['window_started'] : $now,
            ]);
            Session::flash('error', 'Username/email yoki parol noto‘g‘ri.');
            redirect('/admin/login');
        }

        $clear = $pdo->prepare('DELETE FROM admin_login_attempts WHERE client_key = :key');
        $clear->execute(['key' => $clientKey]);
        Auth::login((int) $user['id']);
        redirect('/admin');
    }

    public function logout(): void
    {
        Csrf::verify();
        Auth::logout();
        redirect('/admin/login');
    }
}

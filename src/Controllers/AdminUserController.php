<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\View;
use App\Repositories\UserRepository;

final class AdminUserController
{
    private UserRepository $users;

    public function __construct()
    {
        Auth::require();
        $this->users = new UserRepository();
    }

    public function index(): void
    {
        View::render('admin/users/index', [
            'title' => 'Admin users',
            'users' => $this->users->all(),
        ], 'admin');
    }

    public function create(): void
    {
        View::render('admin/users/form', [
            'title' => 'Admin yaratish',
            'user' => null,
            'errors' => [],
            'isEdit' => false,
        ], 'admin');
    }

    public function store(): void
    {
        Csrf::verify();
        [$data, $errors] = $this->data(null, true);
        if ($errors !== []) {
            View::render('admin/users/form', ['title' => 'Admin yaratish', 'user' => $data, 'errors' => $errors, 'isEdit' => false], 'admin');
            return;
        }

        $data['password'] = password_hash((string) $data['password'], PASSWORD_DEFAULT);
        $this->users->create($data);
        \admin_redirect('/admin/users');
    }

    public function edit(): void
    {
        $user = $this->users->find(Request::int('id'));
        if (!$user) {
            \abort_response(404, 'Admin topilmadi.');
        }

        View::render('admin/users/form', [
            'title' => 'Admin tahrirlash',
            'user' => $user,
            'errors' => [],
            'isEdit' => true,
        ], 'admin');
    }

    public function update(): void
    {
        Csrf::verify();
        $id = Request::int('id');
        if (!$this->users->find($id)) {
            \abort_response(404, 'Admin topilmadi.');
        }

        [$data, $errors] = $this->data($id, false);
        if ($errors !== []) {
            $data['id'] = $id;
            View::render('admin/users/form', ['title' => 'Admin tahrirlash', 'user' => $data, 'errors' => $errors, 'isEdit' => true], 'admin');
            return;
        }

        if ((string) $data['password'] !== '') {
            $data['password'] = password_hash((string) $data['password'], PASSWORD_DEFAULT);
        }
        $this->users->update($id, $data);
        \admin_redirect('/admin/users');
    }

    public function delete(): void
    {
        Csrf::verify();
        $id = Request::int('id');
        if ($id === Auth::id()) {
            \abort_response(400, 'Ozingiz login bolgan adminni ochira olmaysiz.');
        }
        if ($this->users->count() <= 1) {
            \abort_response(400, 'Oxirgi adminni ochirib bolmaydi.');
        }
        $this->users->delete($id);
        \admin_redirect('/admin/users');
    }

    /** @return array{0:array<string,mixed>,1:list<string>} */
    private function data(?int $id, bool $passwordRequired): array
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $username = \slugify((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $data = [
            'name' => $name,
            'username' => $username,
            'email' => $email,
            'password' => $password,
        ];
        $errors = [];

        if ($name === '') {
            $errors[] = 'Name majburiy.';
        }
        if ($username === '' || !preg_match('/^[a-z0-9][a-z0-9-]{2,60}$/', $username)) {
            $errors[] = 'Username kamida 3 ta belgi, faqat a-z, 0-9 va defis.';
        } elseif ($this->users->usernameExists($username, $id)) {
            $errors[] = 'Username band.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email notogri.';
        } elseif ($this->users->emailExists($email, $id)) {
            $errors[] = 'Email band.';
        }
        if ($passwordRequired && strlen($password) < 8) {
            $errors[] = 'Parol kamida 8 belgi bolishi kerak.';
        }
        if (!$passwordRequired && $password !== '' && strlen($password) < 8) {
            $errors[] = 'Yangi parol kamida 8 belgi bolishi kerak.';
        }

        return [$data, $errors];
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Repositories\SettingRepository;

final class AdminContactController
{
    private SettingRepository $settings;

    public function __construct()
    {
        Auth::require();
        $this->settings = new SettingRepository();
    }

    public function edit(): void
    {
        View::render('admin/contact/form', [
            'title' => 'Home contact',
            'contact' => $this->settings->homeContact(),
            'errors' => [],
        ], 'admin');
    }

    public function update(): void
    {
        Csrf::verify();
        [$data, $errors] = $this->data();
        if ($errors !== []) {
            View::render('admin/contact/form', ['title' => 'Home contact', 'contact' => $data, 'errors' => $errors], 'admin');
            return;
        }

        $this->settings->putMany($data);
        \admin_redirect('/admin/contact');
    }

    public function delete(): void
    {
        Csrf::verify();
        $this->settings->putMany(['home_contact_enabled' => '0']);
        \admin_redirect('/admin/contact');
    }

    /** @return array{0:array<string,string>,1:list<string>} */
    private function data(): array
    {
        $data = [
            'home_contact_enabled' => isset($_POST['home_contact_enabled']) ? '1' : '0',
            'home_contact_kicker' => $this->limit((string) ($_POST['home_contact_kicker'] ?? ''), 80),
            'home_contact_title' => $this->limit((string) ($_POST['home_contact_title'] ?? ''), 160),
            'home_contact_email_label' => $this->limit((string) ($_POST['home_contact_email_label'] ?? ''), 80),
            'home_contact_email' => $this->limit((string) ($_POST['home_contact_email'] ?? ''), 160),
            'home_contact_telegram_label' => $this->limit((string) ($_POST['home_contact_telegram_label'] ?? ''), 80),
            'home_contact_telegram_text' => $this->limit((string) ($_POST['home_contact_telegram_text'] ?? ''), 120),
            'home_contact_telegram_url' => $this->limit((string) ($_POST['home_contact_telegram_url'] ?? ''), 300),
            'home_contact_github_label' => $this->limit((string) ($_POST['home_contact_github_label'] ?? ''), 80),
            'home_contact_github_text' => $this->limit((string) ($_POST['home_contact_github_text'] ?? ''), 120),
            'home_contact_github_url' => $this->limit((string) ($_POST['home_contact_github_url'] ?? ''), 300),
            'home_contact_note' => $this->limit((string) ($_POST['home_contact_note'] ?? ''), 240),
        ];

        $errors = [];
        if ($data['home_contact_title'] === '') {
            $errors[] = 'Title majburiy.';
        }
        if ($data['home_contact_email'] !== '' && !filter_var($data['home_contact_email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Email notogri.';
        }
        foreach (['home_contact_telegram_url', 'home_contact_github_url'] as $key) {
            if ($data[$key] !== '' && \safe_url($data[$key]) === '') {
                $errors[] = $key . ' xavfsiz URL emas.';
            }
        }

        return [$data, $errors];
    }

    private function limit(string $value, int $max): string
    {
        $value = trim($value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $max);
        }
        return substr($value, 0, $max);
    }
}

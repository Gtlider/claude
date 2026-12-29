<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class SettingRepository
{
    /** @return array<string,string> */
    public function all(): array
    {
        $rows = Database::connection()->query('SELECT setting_key, setting_value FROM site_settings')->fetchAll();
        $settings = [];
        foreach ($rows as $row) {
            $settings[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
        return $settings;
    }

    /** @param array<string,string> $values */
    public function putMany(array $values): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO site_settings (setting_key, setting_value, updated_at)
             VALUES (:key, :value, :updated_at)
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = excluded.updated_at'
        );
        $now = date('c');
        foreach ($values as $key => $value) {
            $stmt->execute(['key' => $key, 'value' => $value, 'updated_at' => $now]);
        }
    }

    /** @return array<string,string> */
    public function homeContact(): array
    {
        return $this->all() + [
            'home_contact_enabled' => '1',
            'home_contact_kicker' => 'Kontakt',
            'home_contact_title' => 'Yangi tizimni boshlaymizmi?',
            'home_contact_email_label' => 'Email',
            'home_contact_email' => '',
            'home_contact_telegram_label' => 'Telegram',
            'home_contact_telegram_text' => '',
            'home_contact_telegram_url' => '',
            'home_contact_github_label' => 'GitHub',
            'home_contact_github_text' => '',
            'home_contact_github_url' => '',
            'home_contact_note' => '',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class ResumeRepository
{
    private const SETTING_KEY = 'resume_v1';

    /** @return array<string,mixed> */
    public static function defaults(): array
    {
        return [
            'published' => true,
            'show_nav' => true,
            'name' => 'Davlatbek Norqobulov',
            'headline' => 'Bilim, ko‘nikma va amaliy keyslar',
            'intro' => 'Nazariy bilimlar, amaliy tajribalar va tekshiriladigan natijalarni bir joyga jamlayman. Har bir keysning holati alohida ko‘rsatiladi.',
            'contact_label' => 'Bog‘lanish',
            'contact_url' => '/#kontakt',
            'sections' => [
                ['id' => 'analysis', 'title' => 'Tahlil va yechimlar', 'intro' => '', 'visible' => true, 'sort' => 10, 'cases' => []],
                ['id' => 'teaching', 'title' => 'O‘qitish va tushuntirish', 'intro' => '', 'visible' => true, 'sort' => 20, 'cases' => []],
                ['id' => 'making', 'title' => 'Qurish va yaratish', 'intro' => '', 'visible' => true, 'sort' => 30, 'cases' => []],
                ['id' => 'testing', 'title' => 'Tekshirish va takomillashtirish', 'intro' => '', 'visible' => true, 'sort' => 40, 'cases' => []],
                ['id' => 'communication', 'title' => 'Muloqot va muzokara', 'intro' => '', 'visible' => true, 'sort' => 50, 'cases' => []],
            ],
        ];
    }

    /** @return array<string,mixed> */
    public function get(): array
    {
        $stmt = Database::connection()->prepare('SELECT setting_value FROM site_settings WHERE setting_key = :key LIMIT 1');
        $stmt->execute(['key' => self::SETTING_KEY]);
        $raw = $stmt->fetchColumn();
        $decoded = is_string($raw) ? json_decode($raw, true) : null;

        if (!is_array($decoded)) {
            return self::defaults();
        }

        $config = array_replace(self::defaults(), $decoded);
        $config['sections'] = is_array($decoded['sections'] ?? null) ? $decoded['sections'] : [];
        return $config;
    }

    /** @param array<string,mixed> $config */
    public function save(array $config): void
    {
        (new SettingRepository())->putMany([
            self::SETTING_KEY => json_encode($config, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    /** @param array<string,mixed> $config @return list<array<string,mixed>> */
    public static function visibleSections(array $config): array
    {
        $sections = [];
        foreach ($config['sections'] ?? [] as $section) {
            if (!is_array($section) || empty($section['visible'])) {
                continue;
            }
            $cases = [];
            foreach ($section['cases'] ?? [] as $case) {
                if (is_array($case) && !empty($case['visible']) && trim((string) ($case['title'] ?? '')) !== '') {
                    $cases[] = $case;
                }
            }
            if ($cases === []) {
                continue;
            }
            usort($cases, static fn (array $a, array $b): int => ((int) ($a['sort'] ?? 0)) <=> ((int) ($b['sort'] ?? 0)));
            $section['cases'] = $cases;
            $sections[] = $section;
        }
        usort($sections, static fn (array $a, array $b): int => ((int) ($a['sort'] ?? 0)) <=> ((int) ($b['sort'] ?? 0)));
        return $sections;
    }
}

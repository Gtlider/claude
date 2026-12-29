<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $path = \base_path('database/database.sqlite');
            self::$pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            self::$pdo->exec('PRAGMA foreign_keys = ON');
        }

        return self::$pdo;
    }

    public static function boot(): void
    {
        $database = \base_path('database/database.sqlite');
        $marker = \base_path('database/.migrated');
        if (!is_file($database)) {
            touch($database);
        }

        if (!is_file($marker)) {
            self::connection()->exec((string) file_get_contents(\base_path('database/schema.sql')));
            require \base_path('database/seed.php');
            file_put_contents($marker, date('c'));
        }

        // Schema update must run once per database revision, not for every page.
        // Re-running 18 CREATE TABLE / 10 CREATE INDEX statements and bcrypt
        // password verification on EVERY GET was wasting CPU and contending
        // with analytics writes (especially on shared SQLite hosting).
        // Bump this integer whenever migrate() gains a schema change.
        $schemaRevision = 20261229;
        $pdo = self::connection();
        $currentRevision = (int) $pdo->query('PRAGMA user_version')->fetchColumn();
        if ($currentRevision < $schemaRevision) {
            if ($currentRevision < 20261122) {
                self::migrate();
            } else {
                self::migrateAnalytics($pdo);
            }
            // Persist only AFTER all migrations succeed; a failed migration
            // can safely retry on the next request.
            $pdo->exec('PRAGMA user_version = ' . $schemaRevision);
        }
    }

    /** Mavjud bazaga yangi ustunlarni idempotent qo'shadi (yo'qotishsiz). */
    private static function migrate(): void
    {
        $pdo = self::connection();
        self::migrateUsers($pdo);
        self::rotateDefaultAdminPassword($pdo);
        $pdo->exec('CREATE TABLE IF NOT EXISTS admin_login_attempts (
            client_key TEXT PRIMARY KEY,
            attempts INTEGER NOT NULL,
            window_started INTEGER NOT NULL
        )');
        self::migrateSettings($pdo);

        $cols = $pdo->query('PRAGMA table_info(pages)')->fetchAll(PDO::FETCH_COLUMN, 1);

        if (!in_array('in_nav', $cols, true)) {
            $pdo->exec('ALTER TABLE pages ADD COLUMN in_nav INTEGER DEFAULT 0');
        }
        if (!in_array('icon', $cols, true)) {
            $pdo->exec('ALTER TABLE pages ADD COLUMN icon TEXT');
            // Standart sahifalarga ikona + nav ko'rinishini bir martalik backfill
            $defaults = [
                'home' => 'home', 'galereya' => 'gallery', 'coding' => 'code',
                'music' => 'music', 'links' => 'link', 'about' => 'user',
            ];
            $upd = $pdo->prepare('UPDATE pages SET icon = :icon, in_nav = 1 WHERE slug = :slug');
            foreach ($defaults as $slug => $icon) {
                $upd->execute(['icon' => $icon, 'slug' => $slug]);
            }
        }

        // Content Engine ustunlari (visibility, content_format, SEO) — yo'qotishsiz.
        $newCols = [
            'content_format' => "TEXT DEFAULT 'plain'",
            'seo_title' => 'TEXT',
            'seo_description' => 'TEXT',
            'visibility' => "TEXT DEFAULT 'public'",
        ];
        foreach ($newCols as $col => $type) {
            if (!in_array($col, $cols, true)) {
                $pdo->exec("ALTER TABLE pages ADD COLUMN {$col} {$type}");
            }
        }

        // Umumiy comment dvigateli jadvali (mavjud bo'lmasa).
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS comments (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                target_type TEXT NOT NULL,
                target_id INTEGER NOT NULL,
                parent_id INTEGER,
                name TEXT NOT NULL,
                description TEXT NOT NULL,
                status TEXT DEFAULT \'pending\',
                created_at TEXT,
                updated_at TEXT
            )'
        );
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_comments_target ON comments(target_type, target_id, parent_id)');

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS blog_posts (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                slug TEXT UNIQUE NOT NULL,
                description TEXT,
                content TEXT,
                content_format TEXT DEFAULT 'plain',
                cover_image TEXT,
                tags TEXT,
                seo_title TEXT,
                seo_description TEXT,
                status TEXT DEFAULT 'draft',
                visibility TEXT DEFAULT 'public',
                created_at TEXT,
                updated_at TEXT
            )"
        );

        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS gallery_media (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                title TEXT NOT NULL,
                description TEXT,
                file_path TEXT NOT NULL,
                media_type TEXT NOT NULL,
                tags TEXT,
                visibility TEXT DEFAULT 'public',
                status TEXT DEFAULT 'draft',
                source_type TEXT,
                source_url TEXT,
                views_count INTEGER DEFAULT 0,
                likes_count INTEGER DEFAULT 0,
                dislikes_count INTEGER DEFAULT 0,
                created_at TEXT,
                updated_at TEXT
            )"
        );

        self::migrateAnalytics($pdo);
        self::migrateV2Content($pdo);
        self::migrateRead($pdo);
    }


    /** Idempotent schema migration for the encrypted /read library. */
    private static function migrateRead(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS read_works (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT UNIQUE NOT NULL,
            title TEXT NOT NULL,
            description TEXT DEFAULT '',
            genre TEXT DEFAULT '',
            cover_image TEXT DEFAULT '',
            status TEXT NOT NULL DEFAULT 'draft',
            visibility TEXT NOT NULL DEFAULT 'public',
            access_revision TEXT NOT NULL DEFAULT '',
            created_at TEXT,
            updated_at TEXT
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS read_chapters (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            work_id INTEGER NOT NULL REFERENCES read_works(id) ON DELETE CASCADE,
            chapter_no INTEGER NOT NULL,
            title TEXT NOT NULL,
            content_ciphertext TEXT NOT NULL,
            content_format TEXT NOT NULL DEFAULT 'markdown',
            created_at TEXT,
            updated_at TEXT,
            UNIQUE(work_id,chapter_no)
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS read_codes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            work_id INTEGER NOT NULL REFERENCES read_works(id) ON DELETE CASCADE,
            code_hash TEXT UNIQUE NOT NULL,
            expires_at INTEGER NOT NULL,
            used_at INTEGER,
            created_at TEXT
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS read_tokens (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            work_id INTEGER NOT NULL REFERENCES read_works(id) ON DELETE CASCADE,
            token_hash TEXT UNIQUE NOT NULL,
            expires_at INTEGER NOT NULL,
            used_at INTEGER,
            created_at TEXT,
            access_revision TEXT NOT NULL DEFAULT '',
            was_private INTEGER NOT NULL DEFAULT 0
        )");
        $pdo->exec("CREATE TABLE IF NOT EXISTS read_attempts (
            client_key TEXT PRIMARY KEY,
            attempts INTEGER NOT NULL,
            window_started INTEGER NOT NULL
        )");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_read_chapters_work ON read_chapters(work_id,chapter_no)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_read_codes_work ON read_codes(work_id,expires_at)");
    }

    private static function migrateUsers(PDO $pdo): void
    {
        $cols = $pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('username', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN username TEXT');
            $rows = $pdo->query('SELECT id, email FROM users ORDER BY id')->fetchAll();
            $upd = $pdo->prepare('UPDATE users SET username = :username WHERE id = :id');
            $used = [];
            foreach ($rows as $row) {
                $base = \slugify(strstr((string) $row['email'], '@', true) ?: 'admin');
                $username = $base;
                $i = 2;
                while (isset($used[$username])) {
                    $username = $base . '-' . $i;
                    $i++;
                }
                $used[$username] = true;
                $upd->execute(['username' => $username, 'id' => (int) $row['id']]);
            }
        }
        if (!in_array('updated_at', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN updated_at TEXT');
            $pdo->exec('UPDATE users SET updated_at = COALESCE(created_at, datetime("now")) WHERE updated_at IS NULL');
        }
        $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_users_username ON users(username)');
    }

    private static function rotateDefaultAdminPassword(PDO $pdo): void
    {
        $legacy = getenv('LEGACY_ADMIN_PASSWORD');
        if (!is_string($legacy) || $legacy === '') return;
        $rows = $pdo->query('SELECT id, password FROM users')->fetchAll();
        foreach ($rows as $row) {
            if (!password_verify($legacy, (string) $row['password'])) {
                continue;
            }
            $password = bin2hex(random_bytes(18));
            $path = \base_path('database/.initial-admin-password');
            if (file_put_contents($path, $password, LOCK_EX) === false) {
                throw new \RuntimeException('Initial admin password could not be stored.');
            }
            $stmt = $pdo->prepare('UPDATE users SET password = :password, updated_at = :updated_at WHERE id = :id');
            $stmt->execute(['password' => password_hash($password, PASSWORD_DEFAULT), 'updated_at' => date('c'), 'id' => $row['id']]);
        }
    }

    private static function migrateSettings(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS site_settings (
                setting_key TEXT PRIMARY KEY,
                setting_value TEXT,
                updated_at TEXT
            )'
        );

        $defaults = [
            'home_contact_enabled' => '1',
            'home_contact_kicker' => 'Kontakt',
            'home_contact_title' => 'Yangi tizimni boshlaymizmi?',
            'home_contact_email_label' => 'Email',
            'home_contact_email' => 'davlatbekjomand@gmail.com',
            'home_contact_telegram_label' => 'Telegram',
            'home_contact_telegram_text' => '@norqobulov',
            'home_contact_telegram_url' => 'https://t.me/norqobulov',
            'home_contact_github_label' => 'GitHub',
            'home_contact_github_text' => 'github.com/gtlider',
            'home_contact_github_url' => 'https://github.com/gtlider',
            'home_contact_note' => 'Eng tez javob - Telegram.',
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value, updated_at)
             VALUES (:key, :value, :updated_at)
             ON CONFLICT(setting_key) DO NOTHING'
        );
        $now = date('c');
        foreach ($defaults as $key => $value) {
            $stmt->execute(['key' => $key, 'value' => $value, 'updated_at' => $now]);
        }
    }

    private static function migrateAnalytics(PDO $pdo): void
    {
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS analytics_visitors (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                visitor_token TEXT UNIQUE NOT NULL,
                first_seen_at TEXT,
                last_seen_at TEXT,
                created_at TEXT,
                updated_at TEXT
            )"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS analytics_clusters (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                first_seen_at TEXT,
                last_seen_at TEXT,
                confidence_note TEXT,
                created_at TEXT,
                updated_at TEXT
            )"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS campaign_links (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                code TEXT UNIQUE NOT NULL,
                name TEXT NOT NULL,
                target_url TEXT NOT NULL,
                utm_source TEXT,
                utm_medium TEXT,
                utm_campaign TEXT,
                utm_term TEXT,
                utm_content TEXT,
                status TEXT DEFAULT 'active',
                welcome_enabled INTEGER DEFAULT 0,
                welcome_format TEXT DEFAULT 'plain',
                welcome_title TEXT,
                welcome_body TEXT,
                welcome_button_text TEXT,
                welcome_button_url TEXT,
                welcome_show_once INTEGER DEFAULT 1,
                welcome_delay_ms INTEGER DEFAULT 600,
                clicks_count INTEGER DEFAULT 0,
                unique_count INTEGER DEFAULT 0,
                created_at TEXT,
                updated_at TEXT
            )"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS analytics_sessions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                visitor_id INTEGER,
                cluster_id INTEGER,
                campaign_id INTEGER,
                session_token TEXT UNIQUE NOT NULL,
                ip_hash TEXT,
                ip_prefix_hash TEXT,
                user_agent_hash TEXT,
                device_type TEXT,
                browser TEXT,
                os TEXT,
                language TEXT,
                timezone TEXT,
                screen_width INTEGER,
                screen_height INTEGER,
                screen_bucket TEXT,
                referrer TEXT,
                landing_page TEXT,
                current_path TEXT,
                utm_source TEXT,
                utm_medium TEXT,
                utm_campaign TEXT,
                utm_term TEXT,
                utm_content TEXT,
                started_at TEXT,
                last_seen_at TEXT,
                ended_at TEXT,
                created_at TEXT,
                updated_at TEXT
            )"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS analytics_events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                visitor_id INTEGER,
                session_id INTEGER,
                campaign_id INTEGER,
                event_type TEXT NOT NULL,
                path TEXT,
                target_type TEXT,
                target_id INTEGER,
                event_data_json TEXT,
                created_at TEXT
            )"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS campaign_clicks (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                campaign_id INTEGER NOT NULL,
                visitor_id INTEGER,
                session_id INTEGER,
                ip_hash TEXT,
                user_agent_hash TEXT,
                referrer TEXT,
                clicked_at TEXT
            )"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS visitor_memory (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                visitor_id INTEGER,
                cluster_id INTEGER,
                memory_key TEXT NOT NULL,
                memory_value TEXT,
                updated_at TEXT
            )"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS analytics_page_stats (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                path TEXT UNIQUE NOT NULL,
                views_count INTEGER DEFAULT 0,
                unique_count INTEGER DEFAULT 0,
                avg_time_seconds REAL DEFAULT 0,
                max_scroll_depth INTEGER DEFAULT 0,
                exits_count INTEGER DEFAULT 0,
                clicks_count INTEGER DEFAULT 0,
                updated_at TEXT
            )"
        );

        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_analytics_event_session ON analytics_events(session_id,id)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_analytics_event_visitor_path ON analytics_events(visitor_id,path,event_type)');
        if (!in_array('total_seconds', $pdo->query('PRAGMA table_info(analytics_page_stats)')->fetchAll(PDO::FETCH_COLUMN, 1), true)) {
            $pdo->exec('ALTER TABLE analytics_page_stats ADD COLUMN total_seconds INTEGER NOT NULL DEFAULT 0');
            $pdo->exec("UPDATE analytics_page_stats SET total_seconds = COALESCE((
                SELECT SUM(CASE WHEN json_valid(event_data_json)
                    THEN MIN(3600,MAX(0,CAST(json_extract(event_data_json,'$.seconds') AS INTEGER))) ELSE 0 END)
                FROM analytics_events e WHERE e.path=analytics_page_stats.path AND event_type='time_on_page'
            ),0)");
            $pdo->exec('UPDATE analytics_page_stats SET avg_time_seconds=total_seconds*1.0/MAX(1,views_count)');
        }
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_analytics_sessions_visitor ON analytics_sessions(visitor_id, last_seen_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_analytics_sessions_campaign ON analytics_sessions(campaign_id, started_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_analytics_sessions_cluster ON analytics_sessions(cluster_id, last_seen_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_analytics_events_type_time ON analytics_events(event_type, created_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_analytics_events_path ON analytics_events(path, created_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_campaign_clicks_campaign ON campaign_clicks(campaign_id, clicked_at)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_visitor_memory_visitor ON visitor_memory(visitor_id, memory_key)');
    }

    private static function migrateV2Content(PDO $pdo): void
    {
        if ($pdo->query("SELECT 1 FROM site_settings WHERE setting_key = 'v2_content_migrated' LIMIT 1")->fetchColumn()) {
            return;
        }

        $pdo->beginTransaction();
        try {
        $now = date('c');

        $pages = [
            'home' => [
                'title' => 'Bosh sahifa',
                'excerpt' => 'Software Engineer - C++/Qt & Full-Stack Systems',
                'content' => 'Portfolio home.',
                'content_format' => 'plain',
                'seo_title' => 'Davlatbek Norqobulov - Software Engineer | C++, Qt & Full-Stack',
                'seo_description' => 'C++/Qt, PHP, SQLite and full-stack systems portfolio by Davlatbek Norqobulov.',
                'status' => 'published',
                'visibility' => 'public',
                'sort_order' => 0,
                'in_nav' => 1,
                'icon' => 'home',
            ],
            'galereya' => [
                'title' => 'Galereya',
                'excerpt' => 'Screenshots, UI studies and project media.',
                'content' => 'Media gallery is rendered by the Gallery module.',
                'content_format' => 'plain',
                'seo_title' => 'Galereya - Davlatbek Norqobulov',
                'seo_description' => 'Portfolio media and project visuals.',
                'status' => 'published',
                'visibility' => 'public',
                'sort_order' => 1,
                'in_nav' => 1,
                'icon' => 'gallery',
            ],
            'coding' => [
                'title' => 'Kod',
                'excerpt' => 'Engineering demos and code experiments.',
                'content' => 'Coding showcase is rendered by the Coding module.',
                'content_format' => 'plain',
                'seo_title' => 'Kod - Engineering demos',
                'seo_description' => 'Word Tracker, workflow demos and engineering experiments.',
                'status' => 'published',
                'visibility' => 'public',
                'sort_order' => 2,
                'in_nav' => 1,
                'icon' => 'code',
            ],
            'about' => [
                'title' => 'Men haqimda',
                'excerpt' => 'Systems-minded software engineer focused on C++/Qt and pragmatic full-stack products.',
                'content' => "# Muhandislik yondashuvim\n\nMen interfeysni alohida ekranlar yig'indisi deb emas, tizimning ko'rinadigan qismi deb bilaman. C++/Qt desktop dasturlari, PHP/SQLite asosidagi ixcham mahsulotlar va avtomatlashtirishga qiziqaman.\n\n## Qanday ishlayman\n\nAvval masalaning chegaralarini aniqlayman: qaysi ma'lumotga ishonish mumkin, qayerda xatolik yuz beradi, nimaning tezligi muhim va qanday holatda foydalanuvchiga aniq javob kerak. Shundan keyin domen qoidalari, saqlash qatlami va interfeysni ajrataman.\n\n## Texnik yo'nalish\n\nHozir C++/Qt, full-stack arxitektura, xavfsiz CMS jarayonlari va tushunarli muhandislik hujjatlariga e'tibor qarataman. Loyihalarda faqat natijani emas, qabul qilingan qarorlarning sababini ham ko'rsatishga harakat qilaman.\n\n## Hamkorlik\n\nAniq talablar, sinovga yaroqli xatti-harakat va keyin ham o'qilishi oson kod men uchun muhim. Murakkablikni yashirishdan ko'ra, uni boshqariladigan qismlarga ajratishni afzal ko'raman.",
                'content_format' => 'markdown',
                'seo_title' => 'Men haqimda - Davlatbek Norqobulov',
                'seo_description' => 'Engineering identity, technical direction and software philosophy of Davlatbek Norqobulov.',
                'status' => 'published',
                'visibility' => 'public',
                'sort_order' => 3,
                'in_nav' => 1,
                'icon' => 'user',
            ],
        ];

        $stmt = $pdo->prepare(
            'UPDATE pages SET title = :title, excerpt = :excerpt, content = :content, content_format = :content_format,
             seo_title = :seo_title, seo_description = :seo_description, status = :status, visibility = :visibility,
             sort_order = :sort_order, in_nav = :in_nav, icon = :icon, updated_at = :updated_at WHERE slug = :slug'
        );
        foreach ($pages as $slug => $data) {
            $stmt->execute($data + ['slug' => $slug, 'updated_at' => $now]);
        }

        $hide = ['music', 'links', 'yadro-fizikasi', 'limit-va-integral-animatsiya', 'my-life', 'davlatbek-norqobulov', 'info'];
        $hideStmt = $pdo->prepare("UPDATE pages SET status = 'draft', visibility = 'private', in_nav = 0, updated_at = :updated_at WHERE slug = :slug");
        foreach ($hide as $slug) {
            $hideStmt->execute(['slug' => $slug, 'updated_at' => $now]);
        }

        $projectStmt = $pdo->prepare(
            'UPDATE projects SET code_url = :code_url, demo_url = :demo_url, updated_at = :updated_at WHERE code = :code'
        );
        foreach (['sync', 'report-dashboard', 'docx-builder', 'dualizm'] as $code) {
            $projectStmt->execute(['code' => $code, 'code_url' => '', 'demo_url' => '', 'updated_at' => $now]);
        }
        $projectStmt->execute(['code' => 'quiz-platform', 'code_url' => '', 'demo_url' => 'https://quiz.dnorqobulov.uz/', 'updated_at' => $now]);
        $quizStmt = $pdo->prepare('UPDATE projects SET tagline = :tagline, description = :description, stack_json = :stack_json WHERE code = :code');
        $quizStmt->execute([
            'code' => 'quiz-platform',
            'tagline' => 'Brauzerda ishlaydigan test tajribasi',
            'description' => 'Statik savollar banki, tasodifiy tartib, jonli natija va yakuniy hisob. Hozirgi demo ballni brauzerda hisoblaydi; attestatsiya uchun backend tekshiruvi kerak.',
            'stack_json' => '["HTML","JavaScript","JSON"]',
        ]);
        $dualizmStmt = $pdo->prepare('UPDATE projects SET description = :description WHERE code = :code');
        $dualizmStmt->execute([
            'code' => 'dualizm',
            'description' => "Bitta kontent, ikki dunyo: kun va tun. PHP/SQLite CMS, Canvas va faqat kerak bo'lganda yuklanadigan Three.js tajribasi.",
        ]);

        $settings = [
            'home_contact_github_text' => 'github.com/gtlider',
            'home_contact_github_url' => 'https://github.com/gtlider',
            'home_contact_telegram_text' => '@norqobulov',
            'home_contact_telegram_url' => 'https://t.me/norqobulov',
            'home_contact_title' => 'Yangi tizimni boshlaymizmi?',
            'home_contact_note' => 'Eng tez javob - Telegram.',
        ];
        $settingStmt = $pdo->prepare(
            'INSERT INTO site_settings (setting_key, setting_value, updated_at)
             VALUES (:key, :value, :updated_at)
             ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value, updated_at = excluded.updated_at'
        );
        foreach ($settings as $key => $value) {
            $settingStmt->execute(['key' => $key, 'value' => $value, 'updated_at' => $now]);
        }
        $settingStmt->execute(['key' => 'v2_content_migrated', 'value' => '1', 'updated_at' => $now]);
        $pdo->commit();
        } catch (\Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
}

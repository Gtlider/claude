CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  name TEXT NOT NULL,
  username TEXT UNIQUE,
  email TEXT UNIQUE NOT NULL,
  password TEXT NOT NULL,
  created_at TEXT,
  updated_at TEXT
);

CREATE TABLE IF NOT EXISTS site_settings (
  setting_key TEXT PRIMARY KEY,
  setting_value TEXT,
  updated_at TEXT
);

CREATE TABLE IF NOT EXISTS admin_login_attempts (
  client_key TEXT PRIMARY KEY,
  attempts INTEGER NOT NULL,
  window_started INTEGER NOT NULL
);

CREATE TABLE IF NOT EXISTS pages (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT NOT NULL,
  slug TEXT UNIQUE NOT NULL,
  type TEXT DEFAULT 'page',
  excerpt TEXT,
  content TEXT,
  content_format TEXT DEFAULT 'plain',
  seo_title TEXT,
  seo_description TEXT,
  status TEXT DEFAULT 'published',
  visibility TEXT DEFAULT 'public',
  sort_order INTEGER DEFAULT 0,
  in_nav INTEGER DEFAULT 0,
  icon TEXT,
  created_at TEXT,
  updated_at TEXT
);

-- Umumiy izoh (comment) dvigateli: pages/blog/gallery_media uchun bitta jadval.
CREATE TABLE IF NOT EXISTS comments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  target_type TEXT NOT NULL,
  target_id INTEGER NOT NULL,
  parent_id INTEGER,
  name TEXT NOT NULL,
  description TEXT NOT NULL,
  status TEXT DEFAULT 'pending',
  created_at TEXT,
  updated_at TEXT
);
CREATE INDEX IF NOT EXISTS idx_comments_target ON comments(target_type, target_id, parent_id);

CREATE TABLE IF NOT EXISTS projects (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code TEXT UNIQUE NOT NULL,
  title TEXT NOT NULL,
  slug TEXT UNIQUE NOT NULL,
  tagline TEXT,
  description TEXT,
  stack_json TEXT,
  year INTEGER,
  demo_url TEXT,
  code_url TEXT,
  galaxy_x REAL,
  galaxy_y REAL,
  galaxy_z REAL,
  status TEXT DEFAULT 'published',
  sort_order INTEGER DEFAULT 0,
  created_at TEXT,
  updated_at TEXT
);

CREATE TABLE IF NOT EXISTS blog_posts (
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
);

CREATE TABLE IF NOT EXISTS gallery_media (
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
);

CREATE TABLE IF NOT EXISTS analytics_visitors (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  visitor_token TEXT UNIQUE NOT NULL,
  first_seen_at TEXT,
  last_seen_at TEXT,
  created_at TEXT,
  updated_at TEXT
);

CREATE TABLE IF NOT EXISTS analytics_clusters (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  first_seen_at TEXT,
  last_seen_at TEXT,
  confidence_note TEXT,
  created_at TEXT,
  updated_at TEXT
);

CREATE TABLE IF NOT EXISTS campaign_links (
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
);

CREATE TABLE IF NOT EXISTS analytics_sessions (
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
);

CREATE TABLE IF NOT EXISTS analytics_events (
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
);

CREATE TABLE IF NOT EXISTS campaign_clicks (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  campaign_id INTEGER NOT NULL,
  visitor_id INTEGER,
  session_id INTEGER,
  ip_hash TEXT,
  user_agent_hash TEXT,
  referrer TEXT,
  clicked_at TEXT
);

CREATE TABLE IF NOT EXISTS visitor_memory (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  visitor_id INTEGER,
  cluster_id INTEGER,
  memory_key TEXT NOT NULL,
  memory_value TEXT,
  updated_at TEXT
);

CREATE TABLE IF NOT EXISTS analytics_page_stats (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  path TEXT UNIQUE NOT NULL,
  views_count INTEGER DEFAULT 0,
  unique_count INTEGER DEFAULT 0,
  avg_time_seconds REAL DEFAULT 0,
  max_scroll_depth INTEGER DEFAULT 0,
  exits_count INTEGER DEFAULT 0,
  clicks_count INTEGER DEFAULT 0,
  updated_at TEXT
);

CREATE INDEX IF NOT EXISTS idx_analytics_sessions_visitor ON analytics_sessions(visitor_id, last_seen_at);
CREATE INDEX IF NOT EXISTS idx_analytics_sessions_campaign ON analytics_sessions(campaign_id, started_at);
CREATE INDEX IF NOT EXISTS idx_analytics_sessions_cluster ON analytics_sessions(cluster_id, last_seen_at);
CREATE INDEX IF NOT EXISTS idx_analytics_events_type_time ON analytics_events(event_type, created_at);
CREATE INDEX IF NOT EXISTS idx_analytics_events_path ON analytics_events(path, created_at);
CREATE INDEX IF NOT EXISTS idx_campaign_clicks_campaign ON campaign_clicks(campaign_id, clicked_at);
CREATE INDEX IF NOT EXISTS idx_visitor_memory_visitor ON visitor_memory(visitor_id, memory_key);


-- Encrypted long-form works and single-use reading access.
CREATE TABLE IF NOT EXISTS read_works (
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
);
CREATE TABLE IF NOT EXISTS read_chapters (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    work_id INTEGER NOT NULL REFERENCES read_works(id) ON DELETE CASCADE,
    chapter_no INTEGER NOT NULL,
    title TEXT NOT NULL,
    content_ciphertext TEXT NOT NULL,
    content_format TEXT NOT NULL DEFAULT 'markdown',
    created_at TEXT,
    updated_at TEXT,
    UNIQUE(work_id,chapter_no)
);
CREATE INDEX IF NOT EXISTS idx_read_chapters_work ON read_chapters(work_id,chapter_no);
CREATE TABLE IF NOT EXISTS read_codes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    work_id INTEGER NOT NULL REFERENCES read_works(id) ON DELETE CASCADE,
    code_hash TEXT UNIQUE NOT NULL,
    expires_at INTEGER NOT NULL,
    used_at INTEGER,
    created_at TEXT
);
CREATE INDEX IF NOT EXISTS idx_read_codes_work ON read_codes(work_id,expires_at);
CREATE TABLE IF NOT EXISTS read_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    work_id INTEGER NOT NULL REFERENCES read_works(id) ON DELETE CASCADE,
    token_hash TEXT UNIQUE NOT NULL,
    expires_at INTEGER NOT NULL,
    used_at INTEGER,
    created_at TEXT,
    access_revision TEXT NOT NULL DEFAULT '',
    was_private INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE IF NOT EXISTS read_attempts (
    client_key TEXT PRIMARY KEY,
    attempts INTEGER NOT NULL,
    window_started INTEGER NOT NULL
);

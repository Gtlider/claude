# dnorqobulov.uz V1 — public source snapshot

> Review copy of V1 at `6f0640b7e74a40e7331f8bc2ac7e2bca91a58db7`. Independent from production; no Git history, live database, private CMS notes, logs or production credentials. Original deployment/notification workflows are retained as `.yml.disabled` references, not executable Actions. Host identifiers are examples. Before running locally, create fresh secrets:
>
> ```sh
> export READ_ENCRYPTION_KEY="$(openssl rand -base64 32)"
> export LOGSDASH_HASH_KEY="$(openssl rand -hex 32)"
> php -S 127.0.0.1:8000 -t public public/index.php
> ```
> Save keys outside the repository and reuse them between runs. The seed creates a fresh SQLite database automatically. Do not deploy this copy to the existing V1 host or reuse its live database.


PHP 8.4, SQLite va vanilla JavaScript asosidagi muhandislik portfolio sayti. Asosiy sahifa, case study, kod demolari, galereya va CMS bir dastur ichida ishlaydi.

## Ishga tushirish

```bash
php -S 127.0.0.1:8000 -t public
```

Agar `8000` band bo‘lsa:

```bash
php -S 127.0.0.1:8001 -t public
```

## Data flow

Production runtime uchun asosiy manba SQLite:

```text
SQLite projects
-> PHP foreach
-> Home sahifadagi project plate/cardlar

SQLite projects
-> json_encode()
-> window.DUALIZM_PROJECTS
-> public/js/galaxy.js
```

`data/projects.json` faqat birinchi seed/import va legacy fallback uchun saqlandi. Admin panelda project tahrirlansa, home plate va galaxy data bir xil DBdan yangilanadi.

## Tuzilma

```text
public/
  index.php
  css/main.css
  js/main.js
  js/particles.js
  js/loader.js
  js/galaxy.js
  assets/
  uploads/

bootstrap/
  app.php
  routes.php

database/
  database.sqlite
  schema.sql
  seed.php

src/
  Core/
  Controllers/
  Repositories/
  Support/
  Views/
```

## Modullar

- Pages: SQLite CRUD, status, visibility, nav icon, SEO, plain/markdown/html rendering.
- Projects: SQLite CRUD, home cards, case study detail, galaxy data. Tasdiqlanmagan repo linklari ko'rsatilmaydi.
- Coding Showcase: `data/coding.json` metadata, `storage/coding` fayllari, safe/none preview modes, public/private visibility.
- Comments: shared tree engine, pending default, approve/reject/delete moderation.
- Blog MVP: SQLite `blog_posts`, cover upload, public index/detail, shared comments.
- Gallery MVP: SQLite `gallery_media`, physical media uploads, public masonry/dialog, shared comments.
- SEO: route-level meta, `/sitemap.xml`, `/robots.txt`.

## Admin

Admin panel: `/admin/login`

Birinchi ishga tushishda `admin` foydalanuvchisi uchun tasodifiy parol yaratiladi. Parol `database/.initial-admin-password` faylida saqlanadi; bu fayl public rootdan tashqarida. Ushbu ommaviy nusxada lokal baza, kalitlar, loglar va runtime ma’lumotlari Git'dan chiqarilgan. `ADMIN_PASSWORD` environment variable berilsa, seed shu qiymatdan foydalanadi.

Legacy migratsiya uchun zarur bo‘lsa `LEGACY_ADMIN_PASSWORD` alohida beriladi. Login limit: bitta IP uchun 15 daqiqada 6 ta xato urinish.

## Xavfsizlik

- `/admin/*` auth talab qiladi.
- Logout faqat `POST /admin/logout`.
- Barcha POST formalar CSRF token bilan himoyalangan.
- CSRF `hash_equals()` bilan tekshiriladi.
- Login qilinganda `session_regenerate_id(true)` ishlaydi.
- Session cookie `httponly`, `samesite=Lax`, HTTPS bo‘lsa `secure=true`.
- SQL querylar prepared statement bilan bajariladi.
- View outputlarda `e()` helper ishlatiladi.
- Sluglar avtomatik normalizatsiya qilinadi.
- Public user comments raw HTML ishlatmaydi; yangi izohlar avval `pending`.
- Public external linklar `safe_url()` orqali filtrlanadi.
- Coding HTML preview har doim opaque-origin `sandbox allow-scripts` bilan ochiladi; eski `trusted` qiymati `safe`ga o'tadi.
- Javoblarda `nosniff`, frame, referrer va permissions headerlari bor; HTTPS uchun HSTS yoqiladi.

## Tekshiruv

```bash
php tests/smoke.php
node tools/visual-smoke.mjs
```

Vizual smoke test uchun local server `127.0.0.1:8000` da ishlashi va Chrome o'rnatilgan bo'lishi kerak. Chrome boshqa joyda bo'lsa `CHROME_PATH`ni belgilang.

Smoke test qilingan route’lar:

- `/`
- `/galereya`
- `/coding`
- `/coding/{existing-slug}`
- `/blog`
- `/gallery`
- `/music` va `/links` - V2 da 404
- `/about`
- `/project/{existing-slug}`
- `/sitemap.xml`
- `/robots.txt`
- `/admin/login`
- `/admin`
- `/admin/pages`
- `/admin/projects`
- `/admin/coding`
- `/admin/blog`
- `/admin/gallery`
- `/admin/comments`

Backend smoke test migratsiya idempotentligini, nav, Quiz tavsifi, kod sandboxi va admin parolini tekshiradi. Browser smoke test mobil va desktop kenglikda overflow va asosiy heading joylashuvini tekshiradi.

## Production release notes

- Canonical URL default `https://dnorqobulov.uz`; boshqa domen uchun `APP_URL` sozlang.
- Web server document root `public/` bo'lishi kerak.
- Apache/shared hosting uchun `.htaccess`lar qo'shilgan:
  - `public/.htaccess` - tavsiya qilingan holat, domain root `public/`ga qaraganida ishlaydi.
  - root `.htaccess` - hosting faqat loyiha rootini ko'rsata olsa, requestlarni ichki `public/`ga rewrite qiladi.
  - `database/`, `data/`, `storage/`, `src/`, `bootstrap/`, `tools/` ichidagi `.htaccess`lar private fayllarni bloklaydi.
- `SetEnv APP_URL "https://dnorqobulov.uz"` root va `public/.htaccess` ichida `<IfModule mod_env.c>` bilan yoqilgan; boshqa domenga ko'chsangiz shu qatorni o'zgartiring.
- `database/`, `data/`, `storage/` va `public/uploads/` PHP user uchun writable bo'lishi kerak.
- Admin parolini birinchi kirishdan keyin yangilang va `database/.initial-admin-password` faylini o'chiring.
- `storage/coding` publicdan to'g'ridan-to'g'ri xizmat qilinmaydi; fayllar `/coding/file` orqali stream qilinadi.
- User-upload image whitelist: `png`, `jpg`, `jpeg`, `gif`, `webp`; SVG upload qabul qilinmaydi.
- Analytics raw IP saqlamaydi; IP/UA hash qilinadi, event type whitelist va basic rate-limit bor.
- Campaign redirect `/r/{code}` faqat ichki pathlarga redirect qiladi.
- Oxirgi smoke pass: login, CSRF 419, blog create/edit/delete, gallery upload/edit/delete, comments pending/approve/reply/delete, campaign create/redirect/pause/delete, `/analytics/event` valid/invalid payload.


## /read — shifrlangan asarlar kutubxonasi

- O‘quvchi: \`/read\` kartalari; public asar uchun POST orqali bir martalik (10 daqiqalik) URL \`/read/uid=<random-64-hex>\`, so‘ngra 30 daqiqalik sessiya.
- Private asar: bundan avval faqat Android/iOS User-Agent bilan 14 xonali, bir marta ishlatiladigan admin kodi (7 kunlik) so‘raladi. Noto‘g‘ri kod uchun IP+asar bo‘yicha 15 daqiqada 5 urinish limiti bor.
- Admin: \`/admin/read\` — asar yaratish/o‘zgartirish/o‘chirish, boblar (Markdown/plain), private kod yaratish/bekor qilish. Kod faqat yaratilgandan keyingi sahifada bir marta ko‘rsatiladi.
- **Reader kaliti:** yangi 32 baytlik maxfiy `READ_ENCRYPTION_KEY` (base64) o‘rnating. Asl V1 kaliti bu nusxada yo‘q.
- SQLite: \`read_works\`, \`read_chapters\`, \`read_codes\`, \`read_tokens\`, \`read_attempts\`; migration mavjud DB uchun idempotent. Boblarning to‘liq matni AES-256-GCM ciphertext ko‘rinishida.
- Himoya: faqat ruxsatli sessiya bob plaintextini serverda ochib HTMLga render qiladi; sahifa no-store/noindex/no-referrer; session revocation version tekshiruvi. JS/CSS nusxalash, tanlash, kontekst menyu va chop etishni cheklaydi.
- **Muhim cheklov:** User-Agent qurilmaning haqiqiyligini tasdiqlamaydi. Brauzer manba kodini o‘qish, skrinshot, boshqa kamera, developer tools yoki matnni qo‘lda ko‘chirishni veb-sayt orqali mutlaq taqiqlab bo‘lmaydi. Bu DRM emas; agar qat’iy device-attestation kerak bo‘lsa, native Android/iOS ilova va server-side attestation kerak.

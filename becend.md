Mavjud static DUALIZM frontend loyihaga PHP 8.4 + SQLite backend integratsiya qil.

Eng muhim prinsip:
data/projects.json backenddan keyin asosiy manba bo‘lmasin.
Asosiy manba SQLite bo‘lsin.

To‘g‘ri data flow:

SQLite projects
↓
PHP foreach
↓
Home sahifadagi project plate/cardlar

SQLite projects
↓
json_encode()
↓
window.DUALIZM_PROJECTS
↓
js/galaxy.js

Natija:
Admin paneldan project qo‘shilsa yoki tahrirlansa, L1 asosiy sayt ham, L2 Galaxy ham avtomatik yangilansin.
projects.json faqat bir martalik seed/import uchun ishlatilsin, production runtime’da unga tayanilmasin.

Hozirgi frontend structure:

- index.html
- css/main.css
- js/main.js
- js/particles.js
- js/loader.js
- js/galaxy.js
- data/projects.json
- assets/favicon.svg
- assets/og-image.png
- tools/build-plates.mjs
- tools/serve.mjs
- legacy/*

Maqsad:
Frontend dizayni, animatsiyalar, dual theme, particles, loader, galaxy flow va Lighthouse sifati buzilmasin.
Faqat static data layer PHP + SQLite CMSga aylantirilsin.

Backend stack:
- PHP 8.4 only
- SQLite
- Custom mini MVC
- Composer ishlatilmasin
- Laravel/Symfony ishlatilmasin
- Tailwind build qo‘shilmasin
- Mavjud CSS/JS imkon qadar 그대로 saqlansin

Final structure:

public/
  index.php
  css/main.css
  js/main.js
  js/particles.js
  js/loader.js
  js/galaxy.js
  assets/favicon.svg
  assets/og-image.png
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
    Router.php
    Database.php
    View.php
    Request.php
    Auth.php
    Csrf.php
    Session.php

  Controllers/
    HomeController.php
    PageController.php
    ProjectController.php
    AuthController.php
    AdminController.php

  Repositories/
    PageRepository.php
    ProjectRepository.php
    UserRepository.php

  Views/
    layouts/app.php
    layouts/admin.php

    public/home.php
    public/page.php
    public/project.php
    public/404.php

    admin/login.php
    admin/dashboard.php

    admin/pages/index.php
    admin/pages/form.php

    admin/projects/index.php
    admin/projects/form.php

Database schema:

users:
- id INTEGER PRIMARY KEY AUTOINCREMENT
- name TEXT NOT NULL
- email TEXT UNIQUE NOT NULL
- password TEXT NOT NULL
- created_at TEXT

pages:
- id INTEGER PRIMARY KEY AUTOINCREMENT
- title TEXT NOT NULL
- slug TEXT UNIQUE NOT NULL
- type TEXT DEFAULT 'page'
- excerpt TEXT
- content TEXT
- status TEXT DEFAULT 'published'
- sort_order INTEGER DEFAULT 0
- created_at TEXT
- updated_at TEXT

projects:
- id INTEGER PRIMARY KEY AUTOINCREMENT
- code TEXT UNIQUE NOT NULL
- title TEXT NOT NULL
- slug TEXT UNIQUE NOT NULL
- tagline TEXT
- description TEXT
- stack_json TEXT
- year INTEGER
- demo_url TEXT
- code_url TEXT
- galaxy_x REAL
- galaxy_y REAL
- galaxy_z REAL
- status TEXT DEFAULT 'published'
- sort_order INTEGER DEFAULT 0
- created_at TEXT
- updated_at TEXT

Migration:
- schema.sql har requestda qayta ishlamasin.
- Birinchi ishga tushishda database yaratiladi.
- database/.migrated marker yoki migrations table ishlat.
- Productionda har requestda CREATE TABLE yurmasin.

Seed:
- data/projects.json ni faqat bir martalik projects table’ga import qil.
- JSON field mapping:
  id        -> code
  nom       -> title
  id        -> slug
  tagline   -> tagline
  tavsif    -> description
  stack     -> stack_json
  yil       -> year
  links.demo -> demo_url
  links.code -> code_url
  galaxy.pos[0] -> galaxy_x
  galaxy.pos[1] -> galaxy_y
  galaxy.pos[2] -> galaxy_z

Default pages seed:
- home
- galereya
- coding
- music
- links
- about

Default admin:
- local/dev uchun vaqtincha admin yaratiladi.
- Login formda default password ko‘rsatilmasin.
- README’da production password yozilmasin.
- Default password production uchun xavfli ekani eslatilsin.

Frontend integration:

1. index.html ni src/Views/public/home.php ga aylantir.
2. Head, navbar, footer qismlarini src/Views/layouts/app.php ga ajrat.
3. CSS linklar:
   /css/main.css
4. JS linklar:
   /js/main.js
   modul importlar buzilmasin.
5. assets path:
   /assets/favicon.svg
   /assets/og-image.png
6. PLATES blok endi static HTML bo‘lmasin.
   projects table’dan PHP foreach orqali render qilinsin.
7. PHP render qilingan plate markup hozirgi build-plates.mjs chiqargan HTML bilan maksimal bir xil bo‘lsin.
8. tools/build-plates.mjs runtime uchun kerak bo‘lmasin. Uni legacy/tool sifatida qoldirish mumkin.
9. home.php ichida published projects olinadi:
   $projects = ProjectRepository::published()
10. Har project uchun:
   title
   tagline
   description
   stack
   year
   demo_url
   code_url
   galaxy position
   render qilinsin.

Galaxy integration:

Hozir js/galaxy.js data/projects.json ni fetch qilsa, uni o‘zgartir:

Avval:
window.DUALIZM_PROJECTS mavjudligini tekshir.

Agar mavjud bo‘lsa:
const projects = window.DUALIZM_PROJECTS;

Agar mavjud bo‘lmasa:
fallback sifatida fetch('/data/projects.json') ishlashi mumkin, lekin production flow SQLite -> PHP json_encode bo‘lsin.

home.php yoki layout’da quyidagicha data chiqar:

<script>
window.DUALIZM_PROJECTS = <?= json_encode($projectsForGalaxy, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
</script>

projectsForGalaxy structure eski projects.json bilan mos bo‘lsin:

[
  {
    id: code,
    nom: title,
    tagline: tagline,
    tavsif: description,
    stack: [...],
    yil: year,
    links: {
      demo: demo_url,
      code: code_url
    },
    galaxy: {
      pos: [galaxy_x, galaxy_y, galaxy_z]
    }
  }
]

Public routes:

GET /
- HomeController@index
- DB’dan published projects oladi.
- DB’dan home page content kerak bo‘lsa oladi.
- home.php render qiladi.

GET /galereya
GET /coding
GET /music
GET /links
GET /about
GET /{slug}
- PageController@show
- pages table’dan slug bo‘yicha topadi.
- status published bo‘lishi kerak.
- Topilmasa 404.
- public/page.php render qiladi.
- Agar maxsus typed view kerak bo‘lsa mavjud viewni ishlat, lekin DB content baribir uzatilsin.

GET /project/{slug}
- ProjectController@show
- projects table’dan slug bo‘yicha topadi.
- public/project.php render qiladi.

Admin routes:

GET /admin/login
POST /admin/login
POST /admin/logout

GET /admin
GET /admin/pages
GET /admin/pages/create
POST /admin/pages/store
GET /admin/pages/edit?id=1
POST /admin/pages/update?id=1
POST /admin/pages/delete?id=1

GET /admin/projects
GET /admin/projects/create
POST /admin/projects/store
GET /admin/projects/edit?id=1
POST /admin/projects/update?id=1
POST /admin/projects/delete?id=1

Admin requirements:

- /admin/* route auth talab qilsin.
- Login bo‘lmagan user /admin/login ga redirect bo‘lsin.
- Login qilinganda session_regenerate_id(true) bo‘lsin.
- Logout faqat POST bo‘lsin.
- GET /admin/logout ishlatilmasin.
- Barcha POST formalarda CSRF token bo‘lsin.
- CSRF token hash_equals() bilan tekshirilsin.
- Token noto‘g‘ri bo‘lsa 403 yoki 419 response qaytarilsin.

Security:

- Session cookie params session_start()dan oldin qo‘yilsin:
  httponly = true
  samesite = Lax
  secure = HTTPS bo‘lsa true

- Hamma SQL query prepared statement bilan bo‘lsin.
- View outputlarda e() helper ishlat:
  htmlspecialchars($value, ENT_QUOTES, 'UTF-8')
- Admin form inputlari validatsiya qilinsin.
- slug avtomatik normalizatsiya qilinsin:
  lowercase
  spaces -> -
  faqat a-z, 0-9, -
- Duplicate slug bo‘lsa error qaytarsin.
- stack formda comma-separated kiritiladi, DB’da JSON saqlanadi.

Encoding:

- Barcha fayllarni UTF-8 without BOM holatida saqla.
- Mojibake belgilar bo‘lmasin:
  вЂ
  В·
  рџ
- O‘zbek lotin matnlar buzilmasin.

Muhim:
Frontendni qayta dizayn qilma.
CSS classlarni almashtirma.
Animatsiya flow’ni buzma.
Loader, particles, theme toggle, galaxy imkon qadar avvalgidek ishlasin.
Faqat source of truth SQLite bo‘lsin.

Tekshiruv:

1. php -l barcha PHP fayllar.
2. Local server:
   php -S 127.0.0.1:8000 -t public
3. Smoke test:
   /
   /galereya
   /coding
   /music
   /links
   /about
   /admin/login
4. Admin panelda project edit qil:
   - home’dagi plate yangilanishi kerak.
   - galaxy ochilganda ham shu project yangilangan bo‘lishi kerak.
5. Admin panelda page edit qil:
   - /about yoki boshqa slug sahifada o‘zgarish ko‘rinishi kerak.
6. Browser console’da JS error bo‘lmasin.
7. Lighthouse ballari keskin tushmasin.

Oxirida hisobot ber:
- Yaratilgan fayllar
- Ko‘chirilgan frontend fayllar
- O‘zgartirilgan JS fayllar
- Data flow qanday ishlashi
- Admin login local/dev eslatmasi
- Qanday testlar o‘tdi
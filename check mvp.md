You are working inside my existing PHP portfolio/content-engine project.

Mission
>
Prepare this project for production release.

This is NOT a feature-building task.

This is a full code audit, cleanup, bug fix, security check, and production readiness pass.

You must inspect the project deeply, file by file, line by line where needed.

Do NOT rewrite the whole app.
Do NOT redesign UI.
Do NOT add new big features.
Do NOT introduce frameworks or dependencies.
Do NOT delete working functionality.
Do NOT change architecture unless there is a real bug or risk.

Goal
>
Make the current app clean, stable, safe, and production-ready.

Current app includes:
>
Mini MVC
SQLite
Auth
CSRF
Pages
Projects
Blog
Gallery
Coding Showcase
Comments
SEO
Dynamic sitemap.xml
robots.txt
LogsDash
Analytics
Campaign Links
Welcome Dialogs
Visitor Memory

==================================================
PHASE 1 — FULL PROJECT INSPECTION
==================================================

Read the whole project structure.

Inspect:

bootstrap/
public/index.php
src/Core/
src/Controllers/
src/Repositories/
src/Support/
src/Views/
database/
public/js/
public/css/
data/
storage/
tools/
README.md
FUTURE.md

For every important file, check:

- syntax
- unused imports
- broken routes
- wrong variable names
- unsafe output
- bad SQL
- missing CSRF
- missing auth
- duplicate logic
- stale debug code
- temporary files
- old test data
- inconsistent naming
- encoding/mojibake
- dead code
- broken links
- TODOs that affect production

Do not edit yet until you understand the structure.

==================================================
PHASE 2 — REMOVE TEMP / DEBUG / JUNK
==================================================

Find and remove or move non-production files.

Look for:
>
.tmp_*.php
debug probes
manual DB probe files
temporary insert scripts
test seed scripts outside database/seed.php
unused generated files
old local-only helper files

Rules:
>
If file is only a debug/probe script, remove it.
If useful for future debugging, move it to tools/debug/ and make it clearly non-production.
Do not leave root-level temporary files.
Do not leave test campaign/page/project data in production DB if it is clearly junk.

Clean test content:
>
nimadirdaaaa
nimadirdaaaa2
project/slug
test-link
debug-probe-xyz
any obvious test campaign/page/project

Either delete them safely or set status/private/draft depending on current app logic.

Do NOT remove real content.

==================================================
PHASE 3 — ROUTE AUDIT
==================================================

Inspect bootstrap/routes.php carefully.

Ensure:
>
Specific routes come before catch-all.
Admin routes require auth through controllers.
POST routes use CSRF where required.
Public analytics endpoint does not need CSRF but validates payload.
No route is shadowed accidentally.
No broken route points to missing controller/method.
No duplicate conflicting routes.

Test these routes:
>
/
/about
/galereya
/music
/links
/coding
/coding/{existing}
/blog
/gallery
/project/{existing}
/sitemap.xml
/robots.txt
/admin/login
/admin
/admin/pages
/admin/projects
/admin/coding
/admin/blog
/admin/gallery
/admin/comments
/admin/logsdash
/analytics/event
/r/{code}

==================================================
PHASE 4 — SECURITY AUDIT
==================================================

Check and fix:

Auth:
>
All admin controllers must call Auth::require().
No admin page should be accessible anonymously.

CSRF:
>
Every admin POST must verify CSRF.
Public analytics endpoint is exception.
Public comment submit should follow existing security design.

XSS:
>
All public user content must be escaped.
Public comments must not render raw HTML.
Admin trusted HTML may render only where intentionally designed.
Project/gallery/blog fields must not be injected with innerHTML unsafely.
JS rendering must use textContent or safe DOM creation.

Open Redirect:
>
/r/{code} must not redirect to arbitrary external URL unless explicitly allowed.
Default should be internal paths only.

File Upload:
>
Validate extension.
Validate size.
Do not allow PHP upload into public executable path.
Images/videos/gifs only where expected.
Generated coding files stay in storage and are streamed safely.

Path Traversal:
>
All file routes must sanitize filenames.
Use realpath containment checks where applicable.

Analytics:
>
Do not store raw IP.
Hash IP.
Whitelist event types.
Reject unknown fields.
Reject huge payloads.
Rate limit basic.

Headers:
>
Use nosniff where file streaming.
Preserve safe/trusted preview behavior.

==================================================
PHASE 5 — DATABASE AUDIT
==================================================

Inspect:
>
database/schema.sql
src/Core/Database.php
repositories

Check:
>
All needed tables exist.
Migrations are idempotent.
No destructive migration runs accidentally.
Indexes exist where needed.
Comments status flow works.
Private/draft/deleted content excluded from public queries.
Campaign deleted status preserves history.
Analytics tables do not grow with broken data due to invalid events.

Fix real DB bugs only.

Do not rewrite the DB layer unless necessary.

==================================================
PHASE 6 — REPOSITORY AUDIT
==================================================

Inspect every repository.

For each method:
>
Check SQL correctness.
Check prepared statements.
Check public/private filtering.
Check status filtering.
Check return shape.
Check null handling.
Check sort order.

Important:
>
Public queries must exclude private/draft/deleted content.
Admin queries may include all where appropriate.
Delete should not destroy history if status-based deletion is intended.

==================================================
PHASE 7 — CONTROLLER AUDIT
==================================================

Inspect every controller.

For each controller:
>
Check input validation.
Check redirects.
Check aborts.
Check missing records.
Check CSRF.
Check auth.
Check uploaded files.
Check route params.
Check response types.

Fix:
>
undefined indexes
wrong view names
wrong data keys
broken redirects
missing error handling
missing status checks

Do not change behavior unless current behavior is wrong.

==================================================
PHASE 8 — VIEW AUDIT
==================================================

Inspect all views.

Check:
>
all variables exist
all user-facing output escaped unless intentionally trusted
forms have CSRF
forms use correct routes
admin navigation links work
public layout meta works
analytics.js loads once
welcome dialog does not break pages
markdown/html/plain render correctly
gallery dialog works
comments partial works

Fix visual-breaking bugs, not redesign.

==================================================
PHASE 9 — JS AUDIT
==================================================

Inspect:

public/js/main.js
public/js/comments.js
public/js/galaxy.js
public/js/analytics.js
any inline JS in views

Check:
>
syntax
console errors
unsafe innerHTML
missing null checks
duplicate event listeners
performance issues
scroll throttling
sendBeacon fallback
localStorage failure handling
sessionStorage failure handling
mobile behavior

Fix:
>
DOM errors if element missing
unsafe injection
broken event tracking
broken welcome dialog
broken animation memory
broken comments dialog

Do not add heavy libraries.

==================================================
PHASE 10 — CSS / RESPONSIVE AUDIT
==================================================

Inspect public/css/main.css.

Check:
>
mobile layout
admin layout
gallery masonry
blog pages
coding pages
comments
logsdash
welcome dialog
markdown content

Fix only:
>
broken layouts
overflow
unreadable text
bad mobile issues
obvious spacing problems

Do not redesign globally.

==================================================
PHASE 11 — CONTENT RENDERING AUDIT
==================================================

Check:
>
plain rendering
markdown rendering
html trusted rendering
markdown image rendering
divider rendering
page image uploads
blog cover images
gallery media
coding preview modes

If markdown article layout needs improvement:
>
Add safe CSS-based newspaper/magazine mode only if it does not break existing pages.

Do not invent unsupported shortcode unless renderer supports it.

==================================================
PHASE 12 — SEO AUDIT
==================================================

Check:
>
dynamic title
description
canonical
og:title
og:description
og:image
og:type
robots.txt
sitemap.xml

Ensure sitemap excludes:
>
private
draft
deleted
test junk

Ensure production APP_URL/base URL can be configured.

If localhost appears only in local dev, OK.
If hardcoded localhost exists, fix it.

==================================================
PHASE 13 — PERFORMANCE AUDIT
==================================================

Keep Lighthouse strong.

Check:
>
No blocking analytics.
No large unnecessary JS.
No huge images loaded eagerly.
Lazy loading where appropriate.
No database-heavy repeated queries in loops if easy to fix.
Sitemap generation reasonable.
Analytics event handling lightweight.

Do not prematurely optimize.

==================================================
PHASE 14 — PRODUCTION CONFIG CHECK
==================================================

Ensure:
>
APP_URL or base URL configurable.
Database path correct.
Uploads folders exist or are auto-created.
Storage folders exist or are auto-created.
Admin credentials not hardcoded in public docs.
Debug output disabled.
PHP errors not printed in production if current system supports that.
README has deployment notes.

==================================================
PHASE 15 — TESTING
==================================================

Run:

1. PHP lint all PHP files.
2. JS syntax check all public JS files.
3. Start local PHP server.
4. Smoke test public routes.
5. Smoke test admin routes.
6. Test login.
7. Test CSRF missing returns 419.
8. Test private page not public.
9. Test private coding entry not public.
10. Test blog create/edit/delete.
11. Test gallery upload/delete.
12. Test comment pending/approve/reply/delete.
13. Test campaign create/edit/pause/delete.
14. Test /r/{code} redirect + UTM.
15. Test analytics/event valid and invalid payload.
16. Test sitemap.xml.
17. Test robots.txt.
18. Test markdown image/divider page.
19. Test welcome dialog.
20. Test mobile viewport manually if possible.

If a test fails:
>
Fix immediately.
Then re-test.

==================================================
PHASE 16 — FINAL REPORT
==================================================

After finishing, report:

CLEANED
>
What junk/temp/debug was removed or moved.

FIXED
>
All bugs/security issues fixed.

CHANGED FILES
>
List every changed file.

DATABASE
>
Any DB changes or cleanup.

TESTED
>
Exact tests passed.

NOT TOUCHED
>
Anything intentionally left alone.

KNOWN LIMITS
>
What remains for future.

RELEASE STATUS
>
Say one of:

READY FOR LOCAL CONTENT FILL
READY FOR DEPLOY
NOT READY — because...

Important:
>
Do not claim production-ready if tests were not run.
Be honest.
You are working inside my existing PHP portfolio/content-engine project.

Your mission:
>
Finish this project to at least 99% production-ready MVP.

Important:
>
Do NOT rewrite the whole app.
Do NOT redesign everything.
Do NOT delete working modules.
Do NOT introduce Laravel, Composer, npm build system, React, Vue, or external framework.
Do NOT rebuild from zero.

Use the current architecture.

This app already has:
>
Mini MVC core
Router
Views
SQLite
Auth
CSRF
Pages
Projects
Coding Showcase
Preview Trust System
Comments Engine
Admin panel

Your job:
>
Inspect first.
Then fix.
Then complete.
Then test.

Follow this order strictly.

PHASE 1 — INSPECTION
>
Read the current project fully before editing.

Inspect:
>
bootstrap/
public/index.php
src/Core
src/Controllers
src/Repositories
src/Support
src/Views
database/schema.sql
database/seed.php
public/css/main.css
public/js
data/
storage/

Confirm current modules:
>
Pages
Projects
Coding
Comments
Admin
Auth
Visibility
Markdown/HTML rendering
Preview Trust System

Do not assume.
Read files first.

PHASE 2 — STABILIZE EXISTING APP
>
Fix current real risks before adding anything new.

Required fixes:
>
1. Fix mojibake / broken Uzbek text where visible.
2. Fix possible XSS in galaxy/project rendering.
3. Validate external URLs before rendering.
4. Keep admin HTML trusted, but public user comments must stay safe.
5. Make comments safe against spam basics.
6. Ensure all POST actions use CSRF.
7. Ensure all admin routes require auth.
8. Ensure private content is hidden from public listings.
9. Ensure private content cannot be opened by public users.
10. Ensure coding file route cannot escape storage folder.
11. Ensure preview_mode safe/trusted/none works correctly.
12. Ensure no broken route is shadowed by catch-all slug.

Do not overengineer.
Fix only what is needed.

PHASE 3 — COMPLETE COMMENT ENGINE
>
The comment engine must be considered DONE after this.

Required:
>
Tree comments.
Reply to any comment.
Lazy load selected tree.
Comment stream.
See All.
Admin moderation.

Public comments:
>
name
description

Public comments are untrusted:
>
No raw HTML.
Escape output.
Plain text default.

Admin moderation:
>
List comments.
Filter by:
all
approved
pending
spam
deleted

Actions:
>
approve
reject
delete

If current system auto-approves comments, change to:
>
Default public comment status = pending

But keep simple:
>
Admin can approve.

Frontend:
>
Comment stream shows only approved comments.

Dialog:
>
Only selected comment tree.
Not full page tree.

PHASE 4 — COMPLETE PAGES
>
Pages must be DONE.

Admin pages:
>
create
edit
delete
status
visibility
slug
title
description
content
content_format
seo_title
seo_description
nav_icon
sort_order

Content formats:
>
plain
markdown
html

Rules:
>
plain = escaped with paragraphs
markdown = rendered markdown
html = trusted admin HTML preserved

Public page:
>
Render content correctly.
Render comments before footer.
Respect visibility.
Respect status.
Use SEO fields in layout if available.

PHASE 5 — COMPLETE PROJECTS
>
Projects must be stable.

Admin projects:
>
create
edit
delete
status
sort
slug
title
tagline
description
stack
year
links
galaxy coords if already used

Public:
>
Home plates work.
Galaxy works.
Project detail works.
No unsafe innerHTML injection.

If JS currently injects project data with innerHTML:
>
Replace with safe DOM textContent creation or sanitize properly.

PHASE 6 — COMPLETE CODING SHOWCASE
>
Coding module must be DONE.

Admin coding:
>
create
edit
delete
build mode
upload mode
optional image
description format
visibility
preview_mode

preview_mode:
>
safe
trusted
none

Default:
>
safe

Safe iframe:
>
sandbox allow-scripts
no same-origin

Trusted iframe:
>
sandbox allow-scripts allow-same-origin

None:
>
No iframe.
Show thumbnail or language logo.

Public:
>
/coding
/coding/{slug}
/coding/file

Requirements:
>
Physical code files stay in storage.
Metadata stays in data/coding.json unless current code uses another place.
Do not store source code in DB.
Private entries hidden from public.
Private file cannot be opened publicly.
Language logos fallback works.
HTML preview works.
Trusted localStorage test works.
Safe localStorage blocked test works.

PHASE 7 — ADD BLOG MVP
>
Add blog only as MVP, not huge future system.

Routes:
>
/admin/blog
/admin/blog/create
/admin/blog/store
/admin/blog/edit
/admin/blog/update
/admin/blog/delete
/blog
/blog/{slug}

Blog fields:
>
id
title
slug
description
content
content_format
cover_image
tags
seo_title
seo_description
status
visibility
created_at
updated_at

Content formats:
>
plain
markdown
html

Storage:
>
SQLite table blog_posts.
Uploaded cover image stored physically.
DB stores path only.

Public:
>
Blog index lists public published posts.
Blog detail renders content.
Blog detail uses shared comment engine.
Comments target_type = blog.

Admin:
>
CRUD similar to pages.
Do not overdesign.

PHASE 8 — ADD GALLERY MVP
>
Add gallery MVP, not full future animation monster.

Routes:
>
/admin/gallery
/admin/gallery/create
/admin/gallery/store
/admin/gallery/edit
/admin/gallery/update
/admin/gallery/delete
/gallery

Gallery fields:
>
id
title
description
file_path
media_type
tags
visibility
status
source_type
source_url
views_count
likes_count
dislikes_count
created_at
updated_at

Media types:
>
image
video
gif

Storage:
>
Physical upload folder.
DB stores metadata/path.

Public:
>
Pinterest-like masonry layout.
Lazy loading.
Click media opens dialog.
Dialog shows:
large media
title
description
tags
views
likes/dislikes
source info
source link if exists
comments

Gallery comments:
>
Use shared comment engine.
target_type = gallery_media.

Do NOT implement complex idle random replacement yet unless app is already stable.
Put it into FUTURE.md.

PHASE 9 — BASIC SEO ENGINE
>
Add simple automatic SEO.

Layout must support:
>
title
description
canonical
og:title
og:description
og:image
og:type

For pages/blog/project/coding/gallery:
>
Use explicit SEO fields first.
Fallback to title/description.

Add:
>
/sitemap.xml
/robots.txt

Sitemap includes:
>
home
public pages
public projects
public blog posts
public coding entries
public gallery if needed

Exclude:
>
private
draft
deleted

Do not overengineer JSON-LD now.
Put advanced schema into FUTURE.md.

PHASE 10 — FUTURE.md
>
Create or update FUTURE.md.

Move unfinished future ideas there:
>
Gallery idle random media replacement
Liquid hover advanced animation
Relation Engine
Advanced SEO JSON-LD
RSS
Analytics
AI generation
Role-based users
Rate limiting/CAPTCHA advanced
Full media library
Version history
Search engine
Import/export

Do not implement these now.

PHASE 11 — TESTING
>
Run full checks.

Required:
>
PHP lint all changed PHP files.
Start local PHP server.
Smoke test public routes:
/
/about
/galereya
/coding
/coding/{existing-slug}
/blog
/gallery
/project/{existing-slug}

Smoke test admin routes:
>
/admin/login
/admin
/admin/pages
/admin/projects
/admin/coding
/admin/blog
/admin/gallery
/admin/comments

Test forms:
>
Create page
Edit page
Create comment
Approve comment
Reply comment
Create coding entry build mode
Create coding entry upload mode
Preview safe
Preview trusted
Create blog post
Create gallery media

Test security:
>
Private page hidden and not accessible publicly.
Private coding entry hidden and file blocked publicly.
Public comment escapes HTML.
CSRF required on POST.
Admin routes redirect when logged out.

PHASE 12 — FINAL REPORT
>
After finishing, provide final report:

DONE
>
List finished modules.

CHANGED FILES
>
List all changed/created files.

DATABASE
>
List new/changed tables and migrations.

TESTED
>
List routes and actions tested.

KNOWN LIMITS
>
List what remains intentionally future.

DO NOT SAY EVERYTHING IS DONE IF YOU DID NOT TEST IT.

IMPORTANT ARCHITECTURE RULES
>
Use existing project style.
Use SQLite for metadata.
Use physical files for media/code.
Use shared comments system.
Keep admin HTML trusted.
Keep public user input untrusted.
Use LEGO approach.
Replace pieces, never rewrite the whole app.
Ship stable MVP first.

Start now by inspecting the current app, then proceed phase by phase.
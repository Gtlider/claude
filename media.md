You are working inside my existing PHP portfolio/content-engine project.

This is already a working MVP.

Your mission:
>
Build /admin/logsdash as a serious first-party analytics, campaign links, visitor memory and personalization control center.

Do NOT rewrite the whole app.
Do NOT redesign the whole app.
Do NOT introduce Laravel, Composer, npm, React, Vue, external analytics, Google Analytics, Meta Pixel, tracking scripts, or third-party dependencies.
Use the existing architecture.

Existing app already has:
>
Mini MVC
SQLite
Auth
CSRF
Pages
Projects
Coding Showcase
Blog
Gallery
Comments
SEO
Dynamic sitemap.xml
Dynamic robots.txt
Admin panel

Your job:
>
Add a new module:
LogsDash

Admin route:
>
/admin/logsdash

Public tracking endpoints:
>
POST /analytics/event
GET /r/{code}

Also update /admin/pages add/edit markdown editor with media insert tools:
>
Insert divider
Insert single image
Preview markdown media

IMPORTANT PHILOSOPHY
>
This is not evil tracking.
This is not surveillance.
This is not fingerprinting.
This is first-party product analytics.

Goal:
>
Understand what visitors do.
Know what content works.
Create campaign links.
Personalize welcome dialogs based on campaign source.
Avoid repeating animations unnecessarily.
Improve user experience on the next visit.

DO NOT:
>
Collect passwords.
Collect cookies.
Steal browser data.
Fingerprint aggressively.
Use canvas/audio/WebGL fingerprinting.
Track users across other websites.
Use third-party analytics.
Store raw IP.

DO:
>
Use first-party visitor_id in localStorage.
Use session_id in sessionStorage.
Hash IP.
Use coarse signals only.
Use anonymous visitor clusters.
Use privacy-aware analytics.

========================
PART 1 — INSPECT FIRST
========================

Before coding, inspect:

bootstrap/
bootstrap/routes.php
public/index.php
src/Core
src/Controllers
src/Repositories
src/Support
src/Views/layouts
src/Views/admin
src/Views/public
database/schema.sql
database/seed.php
public/js
public/css/main.css

Find current style and patterns.

Do not assume route names.
Do not assume database helpers.
Do not implement before reading.

========================
PART 2 — LOGSDASH CORE
========================

Create admin module:

/admin/logsdash

Only authenticated admin can access it.

It must include sections:

1. Overview
2. Visitors
3. Sessions
4. Events
5. Campaign Links
6. Page Performance
7. Content Performance
8. Visitor Journeys
9. Personalization / Welcome Dialogs
10. Visitor Memory

Keep admin UI consistent with existing admin style.

Do not overdesign with huge chart libraries.
Use tables, cards, small bars, simple summaries.

========================
PART 3 — DATABASE
========================

Add idempotent migrations through existing project style.

Create tables:

analytics_visitors
>
id
visitor_token
first_seen_at
last_seen_at
created_at
updated_at

analytics_clusters
>
id
first_seen_at
last_seen_at
confidence_note
created_at
updated_at

analytics_sessions
>
id
visitor_id
cluster_id
campaign_id
session_token
ip_hash
ip_prefix_hash
user_agent_hash
device_type
browser
os
language
timezone
screen_width
screen_height
screen_bucket
referrer
landing_page
current_path
utm_source
utm_medium
utm_campaign
utm_term
utm_content
started_at
last_seen_at
ended_at
created_at
updated_at

analytics_events
>
id
visitor_id
session_id
campaign_id
event_type
path
target_type
target_id
event_data_json
created_at

campaign_links
>
id
code
name
target_url
utm_source
utm_medium
utm_campaign
utm_term
utm_content
status
welcome_enabled
welcome_format
welcome_title
welcome_body
welcome_button_text
welcome_button_url
welcome_show_once
welcome_delay_ms
clicks_count
unique_count
created_at
updated_at

campaign_clicks
>
id
campaign_id
visitor_id
session_id
ip_hash
user_agent_hash
referrer
clicked_at

visitor_memory
>
id
visitor_id
cluster_id
memory_key
memory_value
updated_at

Optional aggregated table if useful:
analytics_page_stats
>
id
path
views_count
unique_count
avg_time_seconds
max_scroll_depth
updated_at

Important:
>
Use SQLite.
Do not store raw IP.
Do not store huge data.
Do not store sensitive data.

========================
PART 4 — VISITOR IDENTITY MODEL
========================

Use three levels:

visitor_id
>
Browser-level ID stored in localStorage.

session_id
>
Tab/session-level ID stored in sessionStorage.

cluster_id
>
Server-side anonymous probable visitor grouping.

Do not pretend cluster_id is exact identity.

It is only probabilistic.

If same person visits from:
>
Telegram browser
Yandex browser
Chrome

within 10 hours,

and IP/token changes,

we cannot guarantee exact match.

Use coarse matching only:

same campaign
same target/landing path
similar device type
same language
same timezone
similar screen bucket
similar user agent family
similar IP prefix hash if available
time window under 10 hours

If signals match:
>
Attach to existing cluster with confidence note.

Do not use aggressive fingerprinting.

Store:
>
confidence_note = "probable same visitor based on campaign + device + time window"

UX behavior based on confidence:

If localStorage says animation seen:
>
Do not repeat animation.

If cluster suggests probably seen:
>
Show short version.

If unknown:
>
Show full version.

Rules:
>
Full intro = new/unknown visitor
Short intro = probable returning visitor
No intro = same browser confirmed returning visitor

========================
PART 5 — FRONTEND ANALYTICS JS
========================

Create:

public/js/analytics.js

Load it in public layout with defer.

It must be tiny and non-blocking.

It should:

1. Create/get visitor_token in localStorage.
2. Create/get session_token in sessionStorage.
3. Store user-side memory:
   - seen_animations
   - seen_dialogs
   - campaign_history
   - last_pages
4. Send page_view.
5. Track time on page.
6. Track scroll depth.
7. Track important clicks.
8. Track outbound links.
9. Track gallery media open.
10. Track blog read.
11. Track coding preview open.
12. Track comment open.
13. Track comment submit.
14. Track visibility change.
15. Send session end using navigator.sendBeacon when possible.

Fallback:
>
fetch with keepalive if sendBeacon not supported.

Performance:
>
Do not block first paint.
Batch events when possible.
Throttle scroll events.
Debounce high-frequency events.
Reject sending too much data.

========================
PART 6 — ANALYTICS EVENT ENDPOINT
========================

Route:
>
POST /analytics/event

Behavior:
>
Accept JSON payload.
Validate strictly.
Whitelist event types.
Reject huge payload.
Reject unknown fields.
Rate limit basic by IP hash/session token.

Allowed event types:
>
page_view
session_start
session_end
scroll_depth
click
outbound_click
comment_open
comment_submit
coding_preview_open
blog_read
gallery_media_open
gallery_like
gallery_dislike
time_on_page
visibility_change
welcome_dialog_seen
welcome_dialog_click
animation_seen

Security:
>
No CSRF required because this is public analytics endpoint.
But validate payload strictly.
Never trust client values.
Escape output in admin.
Do not store raw HTML in event data.
Limit event_data_json size.

Response:
>
JSON ok:true

========================
PART 7 — CAMPAIGN LINKS
========================

Create campaign link manager inside /admin/logsdash.

Admin can:

Create campaign link.
Edit campaign link.
Pause campaign link.
Delete/disable campaign link.
Copy short link.
View clicks.
View unique visitors.
View resulting sessions.
View top pages after click.
View conversions-like actions.

Campaign link fields:
>
code
name
target_url
utm_source
utm_medium
utm_campaign
utm_term
utm_content
status

Short link route:
>
GET /r/{code}

Example:
>
/r/ig-bio
/r/tg-post-crm
/r/qr-banner
/r/github-profile
/r/resume-link

Flow:
>
User opens /r/{code}
Find campaign.
If inactive, show 404 or redirect home.
Log click.
Attach campaign_id to visitor/session.
Append UTM params to target_url.
Redirect to final URL.

Example final:
>
/coding/qalam-crm?utm_source=telegram&utm_medium=post&utm_campaign=crm_launch&utm_content=button_a

Important:
>
The short link must be updateable.

If /r/ig-bio currently points to /coding
and admin later changes target_url to /blog/its-my-life,
the same /r/ig-bio link must continue working and redirect to new target.

This is essential for:
>
Instagram bio
Telegram posts
QR banners
Resume links
GitHub profile links

========================
PART 8 — CAMPAIGN PERSONALIZATION
========================

Campaign links can have welcome dialogs.

Add fields:
>
welcome_enabled
welcome_format
welcome_title
welcome_body
welcome_button_text
welcome_button_url
welcome_show_once
welcome_delay_ms

welcome_format:
>
plain
markdown
html

Admin HTML in welcome dialog is trusted.

Public user content is not trusted.

Flow:
>
User opens /r/{code}
Campaign is stored in session/localStorage.
Target page opens.
analytics.js or small public personalization script checks active campaign.
If campaign welcome is enabled:
>
Show welcome dialog.

Dialog should be:
>
Clean
Fast
Non-annoying
Dismissible
Responsive

Example:
>
Telegramdan kelganingiz uchun rahmat.
Bu sahifa aynan shu post uchun tayyorlangan.

Welcome rules:
>
If welcome_show_once is true and this browser already saw this dialog:
>
Do not show again.

If browser unknown but cluster probably saw it:
>
Show smaller/shorter version or do not repeat depending on admin setting.

Track:
>
welcome_dialog_seen
welcome_dialog_click

Campaign-specific behavior:
>
Instagram visitor can see Instagram-style welcome.
Telegram visitor can see Telegram-context welcome.
Resume visitor can see professional welcome.
QR banner visitor can see quick service/contact welcome.

========================
PART 9 — VISITOR MEMORY
========================

User-side memory:
>
localStorage key:
dn_memory

Store:
>
seen_animations
seen_dialogs
campaign_history
last_pages
last_visit_at
content_preferences

Server-side memory:
>
visitor_memory table.

Use it for:
>
Do not repeat the same animation unnecessarily.
Do not show same welcome dialog repeatedly.
Know returning visitors anonymously.
Improve next experience.

Rules:
>
If same browser:
>
Use localStorage memory.

If browser changed:
>
Use cluster memory only as probable.

Never block content based on uncertain cluster.

Only use cluster for soft UX choices:
>
short intro instead of full intro
avoid duplicate welcome
suggest relevant content

========================
PART 10 — LOGSDASH DASHBOARD UI
========================

Overview cards:
>
Today visitors
Unique visitors
Page views
Average session duration
Returning visitors
Top campaign
Top page
Most opened gallery media
Most opened coding entry
Most read blog post
Pending comments

Visitor table:
>
anonymous visitor id
first seen
last seen
sessions
campaigns
top pages
device
browser
os

Session table:
>
session id
visitor
campaign
landing page
last path
duration
pages count
device
created_at

Events table:
>
event type
path
target
campaign
time

Campaign Links table:
>
code
name
target_url
utm_source
utm_medium
utm_campaign
status
clicks
unique
actions

Page Performance:
>
path
views
unique
avg time
max scroll depth
exits
clicks

Content Performance:
>
blog opens
gallery opens
coding opens
comments opened
comments submitted

Visitor Journey:
>
landing page
>
page 2
>
page 3
>
exit

UX Insights:
>
If page has high views but low time:
"Title attracts, content may not retain."

If page has high scroll depth:
"Content is engaging."

If campaign has high clicks but low session duration:
"Campaign promise may not match landing page."

If coding project has many opens:
"Feature it on home."

If gallery media has many opens:
"Use it as cover/hero candidate."

Keep insights simple rule-based.

========================
PART 11 — MARKDOWN PAGE MEDIA INSERT
========================

Update /admin/pages create/edit form.

When content_format = markdown:

Add editor helper buttons:

1. Insert Divider
>
Inserts:
---

2. Insert Single Image
>
Admin can upload image.
System stores image physically:
public/uploads/pages/<slug or temp>/

Then inserts markdown:
![alt text](/uploads/pages/image.webp)

If caption is provided:
>
Insert:

![alt text](/uploads/pages/image.webp)

*Caption text*

3. Insert Bridge / Break Section
>
Add a simple visual separator block.

Markdown output can be:
---

or custom supported block if renderer already supports it.

Keep it simple.

4. Preview
>
Markdown preview must show:
divider
image
caption

Rules:
>
Do not break existing plain/html formats.
Only show media insert helpers for markdown format.
Image upload must validate extension/size.
DB stores only path if needed.
Physical file stays physical.

Test:
>
Create markdown page.
Insert divider.
Insert image.
Save.
Open public page.
Confirm divider and image render.

========================
PART 12 — SECURITY
========================

Must be serious but not overengineered.

Analytics:
>
No raw IP.
Hash IP with server-side salt if possible.
Limit payload size.
Whitelist event types.
Sanitize strings.
Escape admin output.
Rate limit endpoint.

Campaign links:
>
Validate target_url.
Allow only internal paths by default.
External target allowed only if explicitly confirmed or if current project has URL validation helper.
Prevent open redirect vulnerabilities.

Welcome dialogs:
>
Admin content trusted.
But render carefully.
Public user content never raw.

Visitor memory:
>
Do not store personal names unless user submits comment.
Do not connect comment name to visitor identity automatically.
Do not expose analytics publicly.

Comments:
>
Leave current public comment safety in place.

========================
PART 13 — ROUTES
========================

Add routes carefully before catch-all.

Admin:
>
GET /admin/logsdash
GET /admin/logsdash/campaigns/create
POST /admin/logsdash/campaigns/store
GET /admin/logsdash/campaigns/edit
POST /admin/logsdash/campaigns/update
POST /admin/logsdash/campaigns/delete

Public:
>
POST /analytics/event
GET /r/{code}

Optional API:
>
GET /analytics/campaign-context

This can return active campaign welcome config based on session/localStorage token.

Do not break:
/sitemap.xml
/robots.txt
/coding/*
/blog/*
/gallery
/{slug}

========================
PART 14 — TESTING
========================

After implementation:

Run:
>
PHP lint on all changed PHP files.
JS syntax check on analytics.js and changed JS files.

Manual/smoke test:

1. Open home.
2. Confirm analytics.js loads without console error.
3. Confirm page_view saved.
4. Confirm scroll_depth saved.
5. Confirm click saved.
6. Create campaign link /r/test-link.
7. Open /r/test-link.
8. Confirm click logged.
9. Confirm redirect includes UTM params.
10. Confirm campaign appears in dashboard.
11. Confirm welcome dialog appears.
12. Confirm welcome dialog show_once works.
13. Confirm animation_seen memory saved.
14. Confirm reload does not repeat same animation.
15. Create markdown page.
16. Insert divider.
17. Insert image.
18. Save and open public page.
19. Confirm markdown image and divider work.
20. Confirm admin/logsdash requires auth.
21. Confirm analytics endpoint rejects huge/invalid payload.
22. Confirm external malicious redirect does not work.

========================
PART 15 — FINAL REPORT
========================

After finishing, report:

DONE
>
What was implemented.

CHANGED FILES
>
List files.

DATABASE
>
List tables/columns added.

ROUTES
>
List new routes.

TESTED
>
List exact tests passed.

KNOWN LIMITS
>
What is intentionally not done.

FUTURE
>
Move future advanced ideas to FUTURE.md:
advanced fingerprinting should NOT be added
charts library
advanced segmentation
A/B testing
conversion funnels
email capture
advanced personalization
server-side generated static reports

IMPORTANT FINAL RULES
>
Do not rewrite app.
Do not redesign UI globally.
Do not add external dependencies.
Do not use third-party analytics.
Do not store raw IP.
Do not implement aggressive fingerprinting.
Use LEGO approach.
Build stable MVP first.
Make it work.
Test it.
Report honestly.
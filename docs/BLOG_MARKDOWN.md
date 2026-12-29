# Blog: GitHub Markdown + SQLite (Blog v2)

## Yangi maqola
\`content/blog/maqola-nomi.md\` yarating. GitHub main branchga merge qiling.
Production deploy \`content/blog/*.md\` fayllarni chiqaradi. Saytga \`/blog\`,
\`/blog/maqola-nomi\` yoki \`/sitemap.xml\` so'rovi kelganda yangi slug
avtomatik SQLite bazasiga **published** holatida import qilinadi.
\`status: draft\` yozib, avtomatik publikatsiyani o'chirish mumkin.

\`\`\`md
---
title: "Maqola sarlavhasi"
description: "Qidiruv tizimlari uchun aniq qisqa tavsif"
tags: [php, seo, architecture]
status: published
visibility: public
seo_title: "Maqola sarlavhasi | Davlatbek Norqobulov"
seo_description: "Tushunarli qisqa tavsif"
cover_image: /uploads/blog/cover.jpg
---
Maqola matni Markdown formatida yoziladi.

## Ikkinchi sarlavha

Kod va havolalar ham Markdown'da.
\`\`\`

Front matter optional: \`# Sarlavha\` bilan boshlanadigan fayl ham
yangi maqola sifatida import qilinadi. Fayl nomi lotincha slug bo'lishi
shart (kichik a-z, 0-9, \`-\`). \`slug:\` berilsa fayl nomi bilan teng bo'lsin.
Markdown body bo'sh bo'lishi mumkin emas. 1 MB limit bor.

## Mavjud postlarni himoyalash
- DBda mavjud slugga birinchi marta fayl qo'shilsa va tarkib mos kelmasa,
  **avtomatik overwrite bo'lmaydi**.
- Oldin import qilingan Markdown yangilansa YOKI SQLite posti admin
  paneldan tahrirlansa, \`/admin/blog\` da konflikt chiqadi.
- **Fayl to'g'ri**: DBdagi title/body/meta/status fayldan olinadi.
- **DB to'g'ri**: DB saqlanadi; hozirgi fayl hash'i qabul qilinadi.
  GitHub faylining o'zi avtomatik qayta yozilmaydi.
- Ikkala variantda ham CSRF va yangilik hash tekshiruvi bor. Qayta edit
  bo'lsa yana savol chiqadi. Fayl o'chirilsa, DBdagi post o'chmaydi.
- Bir vaqtning o'zida bir xil yangi slugga ikki request kelsa,
  mavjud yozuv qayta tekshiriladi; UNIQUE slug saqlanadi.
- Yaratilgan yangi maqola avvaldan mavjud postning ustidan yozilmaydi.

## SEO va qidiruv tizimlari
- SSR individual URL: \`/blog/{slug}\`.
- Sahifada canonical, title, description, OG, BlogPosting JSON-LD.
- \`/sitemap.xml\`da publikatsiyadagi post URLlari va lastmod.
- \`/robots.txt\` sitemapga havola beradi.
- Bu indekslashni kafolatlamaydi. Google Search Console hamda
  Yandex Webmaster'da domenni tasdiqlang, sitemap topshiring;
  maqola bo'yicha URL Inspection/Проверка URL foydalaning.

## Deploy eslatmalari
- CI package faqat \`content/blog/*.md\` fayllarga ruxsat beradi; repo
  rootidagi ixtiyoriy boshqa .md'lar avtomatik maqola emas.
- SYSdc deploy stage/production jarayonlari shu katalogni faqat Gitga
  muvofiq sinxronlaydi. Boshqa runtime fayllari hamda SQLite DB
  deployment orqali almashtirilmaydi.
- Production deploy foydalanuvchining mavjud tasdiqlangan SYSdc
  himoyalangan jarayoniga bo'ysunadi. PRning o'zi productionga chiqmaydi.

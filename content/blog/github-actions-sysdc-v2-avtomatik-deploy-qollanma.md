---
title: "GitHub’dan SYSdc serveriga avtomatik deploy: V2 qo‘llanmasi"
description: "GitHub Actions, SSH, rsync, PHP CI va avtomatik deploy bo‘yicha amaliy tajriba va xavfsiz ish tartibi."
seo_title: "GitHub Actions bilan serverga avtomatik deploy — amaliy qo‘llanma"
seo_description: "GitHub Actions, ikki yo‘nalishli SSH, rsync, CI, rollback va serverga avtomatik deploy bo‘yicha texnik qo‘llanma."
tags: [GitHub, GitHub Actions, DevOps, SSH, CI/CD, PHP, deploy, xavfsizlik]
status: published
visibility: public
---

> **Ommaviy versiya.** Quyidagi IP, domen, GitHub repo, server foydalanuvchisi, fayl yo‘llari, secret nomlari va commit identifikatorlari **namunaviy qiymatlar**. Masalan, `0.0.0.0` — haqiqiy server manzili emas. Amalda ularni o‘z infratuzilmangizga moslang; private kalit, token va parollarni hech qachon ommaga chiqarmang.

**Loyiha:** dnorqobulov.uz V2  
**Tuzilgan sana:** 2026-yil 2-noyabr  
**Maqsad:** keyingi safar bunday sozlashni tezroq, tushunarliroq va xavfsizroq bajarish.  
**Manba:** ushbu sessiyadagi ishlar, GitHub’dagi haqiqiy workflow va server skriptlari, muvaffaqiyatli Actions loglari hamda rasmiy hujjatlar.

> Bu hujjatda maxfiy kalitlar, tokenlar yoki parollar yo‘q. Buyruqlarning ayrimlari yangi sozlash va o‘zgartirish kiritish uchun berilgan: mavjud ishlab turgan serverda ularni nima qilishini tushunmasdan takrorlamang.

## 1. Eng kerakli xulosa

- V2 **bitta GitHub repoda**: `example-org/my-project-v2`. U ikkita alohida repoga bo‘linmagan.
- Repo ichidagi **app/** frontend sifatida `frontend.mydomain.uz`’ga, **server/** backend sifatida `api.mydomain.uz`’ga joylanadi.
- main branch’ga push qilinganda GitHub Actions ishga tushadi. U serverga maxsus cheklangan SSH buyrug‘ini yuboradi; **server repo’ning eng so‘nggi main holatini GitHub’dan o‘zi oladi**.
- Dastlab ishlatilgan har daqiqalik V2 cron olib tashlangan. Alohida mavjud bo‘lgan server qayta yoqilganda ishlaydigan PM2 qoidasi qoldirilgan.
- Har deploy butun serverni qayta ishga tushirmaydi. PHP fayllari yangilanadi; OPcache sozlamasi va qayta tekshirish oralig‘i ularning qachon ko‘rinishiga ta’sir qiladi.
- V2 va V1’ning ishga tushish usuli o‘xshash, ammo himoya va paketlash tartibi bir xil emas. Avtomatik zaxira, izolyatsiyalangan test va rollback imkoniyatlarini har bir loyihada alohida tekshirish kerak.

### Muhim xavfsizlik eslatmasi

SSH kalitlari uchun misol nomlar: `github_readonly` va `actions_deploy`. Bular kalitning **nomi**, o‘zi emas. Private kalitni hech qachon terminal chiqishi, log, chat yoki skrinshotga chiqarmang. Kalit oshkor bo‘lsa, yangisini yaratib, eskisini bekor qiling. Xavfsiz tartib 11-bo‘limda.

## 2. Tekshirilgan natija va dalillar

- **V2 repo va branch** — **Namuna:** `example-org/my-project-v2` / `main`
- **Avtomatik ishga tushgan deploy** — **Natija:** GitHub Actions’da `push` run’i muvaffaqiyatli; run ID uchun namuna: `1234567890`
- **Shu run’dagi commit** — **Namuna SHA:** `0000000000000000000000000000000000000000`
- **Serverdagi deploy holati** — **Sessiya oxiridagi natija:** Sessiyada tekshirilganda shu SHA qayd etilgan
- **Alohida V2 CI** — **Natija:** PHP 8.4 CI run’i muvaffaqiyatli; namunaviy workflow: `.github/workflows/ci.yml`
- **Qo‘lda ishga tushirilgan oldingi deploy** — **Natija:** `workflow_dispatch` run’i muvaffaqiyatli; run ID uchun namuna: `1234567889`
- **V2 poller cron** — **Sessiya oxiridagi natija:** Serverda tekshirilganda yo‘q
- **Qolgan cron** — **Sessiya oxiridagi natija:** Mavjud @reboot pm2 resurrect qoidasi
- **V1** — **Namuna:** `example-org/my-project-v1`, alohida repo va deploy

Muvaffaqiyatli run logida server kutilgan commitni GitHub’dan olgani va **DEPLOY_OK** qaytargani ko‘rinadi. Deploy job frontend va backend manzillariga HTTP so‘rov ham yuborgan. Tekshirilgan run taxminan 29 soniyada tugagan; bu kelajakdagi har bir deploy vaqti uchun kafolat emas. Faqat hujjat o‘zgarishi bilan o‘tgan push test ilovaning barcha funksiyalari yoki ma’lumotlar bazasi ishlashini tasdiqlamaydi.

## 3. Oddiy tilda ishlash sxemasi

**Ishlash zanjiri:** `main` branch’ga push → GitHub Actions tekshiruvlari → cheklangan SSH deploy → serverda kod yangilanishi → frontend/backend tekshiruvi.

Server GitHub’ga ham ulanadi. Bu alohida ulanish: Actions serverga SSH orqali buyruq yuboradi, server esa boshqa, faqat o‘qish huquqiga ega kalit bilan GitHub’dan kodni oladi.

### Papkalar va manzillar

- **Frontend** — **Repo manbasi:** `app/`; **Server manzili:** `/var/www/deployuser/data/www/frontend.mydomain.uz/v2/app`; **ISPmanager public directory:** `/v2/app/web`
- **Backend** — **Repo manbasi:** `server/`; **Server manzili:** `/var/www/deployuser/data/www/api.mydomain.uz/v2/server`; **ISPmanager public directory:** `/v2/server/public`

- Frontend: [https://frontend.mydomain.uz/](https://frontend.mydomain.uz/) *(namuna)*
- Frontend hujjatlari: [https://frontend.mydomain.uz/api/docs](https://frontend.mydomain.uz/api/docs) *(namuna)*
- Backend tekshiruv manzili: [https://api.mydomain.uz/api](https://api.mydomain.uz/api) *(namuna)*
- Hosting foydalanuvchisi: `deployuser` *(namuna)*.
- Server IP: `0.0.0.0` *(to‘ldiriladigan joy, haqiqiy SSH manzili emas)*; Actions → server SSH porti: `22` *(odatiy misol)*.
- Server → GitHub SSH ulanishi: ssh.github.com, 443-port. Bu boshqa yo‘nalish.
- Bu qiymatlar vaqt o‘tishi bilan o‘zgarishi mumkin. Yangidan ulashda ISPmanager va hosting ma’lumotlari bilan qayta solishtiring.

## 4. Qaysi fayl nima qiladi?

- **V2 Actions workflow: `.github/workflows/deploy-v2.yml`** — **Vazifasi:** push, pull request va qo‘lda ishga tushirish; PHP va deploy tekshiruvlari; SSH ulanishi; ikki URL so‘rovi
- **V2 SSH launcher: `tools/deploy/ssh-entrypoint.sh`** — **Vazifasi:** Faqat `deploy-v2` va 40 belgili commit SHA ko‘rinishidagi buyruqni qabul qiladi; server deploy skriptini chaqiradi va holat SHA’sini tekshiradi
- **V2 server deploy skripti: `tools/deploy/deploy-sysdc.sh`** — **Vazifasi:** main’ni fetch qiladi, app va server’ni tayyorlaydi, avval backendni, keyin frontendni rsync qiladi va SHA’ni yozadi
- **Alohida PHP CI: `.github/workflows/ci.yml`** — **Vazifasi:** PHP 8.4, kengroq sintaksis va discovery/security testlarini tekshiradi
- **Repo’dagi server qaydlari: `docs/ops/SERVER_STAGING.md`** — **Vazifasi:** qisqa server holatini qayd etish

Muhim: deploy workflow’dagi `package-check` bilan alohida PHP 8.4 CI ikki xil workflow. Deploy job alohida CI muvaffaqiyatini majburiy kutishi uchun `needs` yoki `workflow_run` kabi mexanizmni loyiha talabiga mos sozlash kerak. `package-check` o‘tishi kengroq CI ham o‘tganini anglatmaydi.

## 5. Serverdagi asosiy yo‘llar

Quyidagi yo‘llar namunaviy `deployuser` hisobiga tegishli; boshqa serverda moslashtiring.

- **`$HOME/deploy/my-project-v2`** — **Nima saqlanadi:** Git checkout va server deploy skriptining ishchi nusxasi
- **`$HOME/deploy/.my-project-v2-main.sha`** — **Nima saqlanadi:** oxirgi muvaffaqiyatli fayl sinxronizatsiyasining commit SHA’si
- **`$HOME/deploy/.my-project-v2-deploy.lock`** — **Nima saqlanadi:** parallel deploy’larni cheklash uchun lock
- **`$HOME/.ssh/github_readonly`** — **Nima saqlanadi:** serverning GitHub’dan o‘qish uchun private kaliti
- **`$HOME/.ssh/known_hosts_github`** — **Nima saqlanadi:** server GitHub SSH hostini tekshirishda ishlatadigan host key’lar
- **`$HOME/deploy-control-v2/ssh-entrypoint.sh`** — **Nima saqlanadi:** serverga o‘rnatilgan cheklangan SSH launcher nusxasi
- **`$HOME/deploy-control-v2/id_ed25519`** — **Nima saqlanadi:** Actions → server private kalitining namunaviy xavfsiz joylashuvi. Kalit mazmuni maqolada berilmaydi
- **$HOME/.ssh/authorized_keys** — **Nima saqlanadi:** Serverga kirishi mumkin bo‘lgan public kalitlar va ularning cheklovlari
- **`$HOME/deploy/my-project-v2.log`** — **Nima saqlanadi:** oldingi poller logi; yangi Actions run’larining asosiy logi GitHub’da
- **`$HOME/deploy-control-v1`** — **Nima saqlanadi:** V1 boshqaruv fayllari; V2 katalogidan alohida
- **`$HOME/deploy-backups`** — **Nima saqlanadi:** zaxira arxivlari uchun katalog. Avtomatik zaxira bor-yo‘qligini alohida tekshirish kerak

**Nozik farq:** V2 skripti Git remote tracking ma’lumotini yangilaydi va commitdan arxiv oladi; u checkout ishchi daraxtini avtomatik ravishda main’ga ko‘chirib qo‘ymaydi. Shu sabab serverdagi git HEAD va deploy qilingan SHA turlicha bo‘lishi mumkin. Repo’dagi deploy skriptini o‘zgartirish ham serverdagi ishlatilayotgan nusxani avtomatik almashtirishini kafolatlamaydi. Launcher ham serverga alohida ko‘chirilgan nusxa: yangisini xavfsiz tekshirib, alohida o‘rnatish kerak.

## 6. Oddiy ish kuni: kodni qanday chiqarish kerak?

1. O‘zgartirishlarni lokal repoda ko‘ring. Git’ga maxfiy kalit, .env yoki serverdagi runtime fayllar tushmaganini tekshiring.
2. Kerakli fayllarni commit qiling.
3. main branch’ga push qiling yoki tasdiqlangan pull request’ni main’ga birlashtiring.
4. GitHub’dagi **Actions → `deploy-v2.yml`** sahifasida aynan o‘sha commit’ga tegishli run’ni oching.
5. package-check va deploy ikkalasi ham muvaffaqiyatli ekanini ko‘ring. Alohida PHP 8.4 CI natijasini ham ko‘ring.
6. demo va CDN manzillarini oching; o‘zgargan real funksiya yoki sahifani ham tekshiring.

Masalan, lokal repoda:

```bash
git status
git add path/to/changed-file
git diff --cached
git commit -m "O‘zgarish tavsifi"
git push origin main
```

GitHub Actions sahifasida yashil umumiy belgi bo‘lsa ham **deploy job skipped bo‘lmaganini** tekshiring. Gate o‘chiq bo‘lsa, package-check yashil bo‘lib, deploy bajarilmasligi mumkin.

Agar GitHub CLI o‘rnatilgan va tegishli hisobga ulangan bo‘lsa:

```bash
gh run list --repo example-org/my-project-v2 --workflow deploy-v2.yml --limit 5
gh run view RUN_ID --repo example-org/my-project-v2 --log-failed
```

RUN_ID o‘rniga haqiqiy raqamni qo‘ying. Ayrim avtomatik workflow’lar o‘zining GITHUB_TOKEN’i bilan push qilsa, GitHub odatda yangi push workflow’ini ishga tushirmaydi; bunday integratsiyada trigger’ni alohida loyihalash kerak.

## 7. Keyingi safar shunga o‘xshash sozlash: amaliy tartib

Bu bo‘lim yangi loyiha yoki qayta o‘rnatish uchun. Hozirgi tizim ishlayotgan bo‘lsa, yangi kalitlar va clone’larni shunchaki qayta yaratish shart emas.

### 7.1. Oldin inventar qiling

- To‘g‘ri GitHub repo, branch, server hisobi, domen va haqiqiy document root’larni aniqlang.
- Frontend va backend kodlari qaysi papkalardan chiqishini belgilang.
- PHP versiyasi, git, tar, rsync, flock, HTTPS va bo‘sh disk joyini tekshiring.
- Mavjud cron’lar, PM2 qoidalari, web server qoidalari va boshqa loyihalarni ko‘ring.
- Sayt fayllari, upload, konfiguratsiya va bazalar qayerdaligini aniqlang; tiklash mumkin bo‘lgan zaxirani oldindan tayyorlang.
- DNS, SSL va ISPmanager sayt sozlamalarini tekshiring.
- Qaysi fayl o‘chirilishi, qaysi biri saqlanishi kerakligini oldindan yozing. V2’dagi rsync --delete ko‘rsatilgan istisnolardan tashqari maqsad papkadagi ortiqcha fayllarni o‘chirishi mumkin.

Oddiy o‘qish buyruqlari:

```bash
id -un
printf 'HOME=%s\n' "$HOME"
command -v git
command -v rsync
command -v flock
command -v tar
php -v
crontab -l
```

PHP CLI versiyasi web handler konfiguratsiyasiga har doim aynan teng bo‘lmasligi mumkin. ISPmanager’dagi sayt uchun tanlangan PHP handler’ni alohida tekshiring.

### 7.2. Server → GitHub uchun alohida read-only kalit

Vazifa: server private repodan kodni o‘qiydi. Unga repo’ga yozish huquqi kerak emas.

1. Server hisobida alohida Ed25519 kalit juftligi yarating. Private qism serverda qoladi.
2. GitHub repo → Settings → Deploy keys → Add deploy key: faqat public qismni qo‘shing. **Allow write access** belgisini yoqmang.
3. GitHub SSH host key fingerprint’ini [GitHub rasmiy ro‘yxati](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/githubs-ssh-key-fingerprints) bilan tekshiring.
4. Serverda ishonchli host key’ni alohida known_hosts fayliga yozing.
5. GitHub’ga ulanish uchun ssh.github.com:443 ishlatilsa, repo URL va SSH sozlamasini ham shu nom va portga moslang.

Yangi loyiha uchun misol; fayl avvaldan bo‘lsa, ustiga yozmang:

```bash
install -d -m 700 "$HOME/.ssh"
ssh-keygen -t ed25519 -N '' \
  -f "$HOME/.ssh/github_readonly" \
  -C "my-project-v2-readonly"
```

GitHub’ga faqat shu buyruq ko‘rsatadigan **public** kalitni qo‘shing:

```bash
cat "$HOME/.ssh/github_readonly.pub"
```

Yangi known_hosts fayli uchun GitHub host key nomzodini oling:

```bash
candidate="$(mktemp)"
ssh-keyscan -T 10 -p 443 -t ed25519 ssh.github.com > "$candidate"
ssh-keygen -lf "$candidate"
```

Chiqqan fingerprint’ni yuqoridagi GitHub rasmiy ro‘yxatidagi **bir xil kalit turi** bilan solishtiring. Faqat mos bo‘lsa va maqsad fayl hali mavjud bo‘lmasa:

```bash
test ! -e "$HOME/.ssh/known_hosts_github" && \
  install -m 600 "$candidate" "$HOME/.ssh/known_hosts_github"
rm -f "$candidate"
```

Fayl allaqachon mavjud bo‘lsa, uni ko‘r-ko‘rona almashtirmang: avval mavjud pinlar va ulardan foydalanayotgan boshqa ishlarni tekshiring.

Private kalitni terminalga chiqarib, chatga yoki logga joylamang. Repo va host key tasdiqlangandan keyin clone misoli:

```bash
mkdir -p "$HOME/deploy"
GIT_SSH_COMMAND="ssh -i $HOME/.ssh/github_readonly -o IdentitiesOnly=yes -o BatchMode=yes -o StrictHostKeyChecking=yes -o UserKnownHostsFile=$HOME/.ssh/known_hosts_github -p 443" \
  git clone ssh://git@ssh.github.com:443/example-org/my-project-v2.git \
  "$HOME/deploy/my-project-v2"
```

Bu misol oldindan tekshirilgan known_hosts_github fayli mavjud bo‘lishini talab qiladi. Host kalitini shunchaki ssh-keyscan natijasidan ko‘chirib ishonchli deb qabul qilmang: fingerprint’ni mustaqil rasmiy manba bilan solishtiring. GitHub’ning 443-port usuli: [rasmiy yo‘riqnoma](https://docs.github.com/en/authentication/troubleshooting-ssh/using-ssh-over-the-https-port).

### 7.3. Frontend va backend yo‘llarini tayyorlang

1. ISPmanager → Sites bo‘limida kerakli domenlarni oching.
2. Har saytning mavjud asosiy papkasini va SSL’ini tekshiring.
3. V2 uchun frontend public directory’ni `/v2/app/web`, backendnikini `/v2/server/public` qilib belgilang.
4. Serverdagi real yo‘l ham, repo ichidagi kirish fayli ham mos ekanini tekshiring: app/web/index.php va server/public/index.php.
5. Ikki root’dagi .htaccess va web serverning uni qo‘llashi kerakli rejaga mosligini tekshiring.

V2 server skripti app va server papkalarini alohida chiqaradi. Ikki domen bo‘lishi ikki Git repo yaratilganini bildirmaydi. Birini alohida deploy yoki rollback qilish talab qilinsa, workflow va versiyalashni qo‘shimcha ajratish kerak.

### 7.4. GitHub Actions → server uchun ikkinchi kalit

Bu kalitning maqsadi serverga umumiy shell berish emas, bitta cheklangan deploy buyrug‘ini ruxsatlash.

1. Avval GitHub repo’dagi launcher faylini o‘qing va serverdagi V2 control katalogiga o‘rnating. Fayl egasi va yozish huquqlari cheklangan bo‘lsin.
2. Yangi, alohida SSH kalit juftligini xavfsiz muhitda yarating. Oldingi GitHub read-only kalitini boshqa yo‘nalish uchun qayta ishlatmang.
3. Server authorized_keys fayliga shu kalitning public qismini **restrict** va aniq launcher’ga bog‘langan **command=** bilan qo‘shing.
4. Private qismini faqat tegishli GitHub Actions secret’iga xavfsiz usulda kiriting.
5. GitHub repo → Settings → Secrets and variables → Actions bo‘limida secret va variable nomlarini workflow bilan moslang.
6. Dastlab deploy gate’ni o‘chiq tuting; barcha tayyorgarlikdan keyin yoqing va qo‘lda tekshiring.

Ushbu loyihada:
- Secret nomi: `DEPLOY_SSH_PRIVATE_KEY` *(namuna; qiymati GitHub Secrets’da saqlanadi)*.
- Repository variable: `ENABLE_PUSH_DEPLOY`; `true` bo‘lsa deploy job ruxsat etiladi.
- Actions environment: `staging-v2` *(namuna)*.
- Launcher: `$HOME/deploy-control-v2/ssh-entrypoint.sh` *(namuna)*.
- authorized_keys entry’sida restrict va shu launcher uchun forced command bor.
- SSH public kalit fingerprint’ini tekshirishda `ssh-keygen -lf` ishlatiladi; haqiqiy fingerprint bu ommaviy qo‘llanmada keltirilmaydi.

Yangi o‘rnatishda quyidagi misol launcher’ni serverga qo‘yadi, yangi juftlik yaratadi va cheklangan public kalitni qo‘shadi. Repo avval clone qilingan va uning origin/main ref’i ko‘rib chiqilgan bo‘lishi kerak. Misol mavjud launcher yoki id_ed25519 ustiga yozishdan to‘xtaydi:

```bash
(
  set -euo pipefail
  control="$HOME/deploy-control-v2"
  repo="$HOME/deploy/my-project-v2"
  install -d -m 700 "$control" "$HOME/.ssh"
  test ! -e "$control/ssh-entrypoint.sh"
  test ! -e "$control/id_ed25519"

  git -C "$repo" show \
    refs/remotes/origin/main:tools/deploy/ssh-entrypoint.sh \
    > "$control/ssh-entrypoint.sh"
  bash -n "$control/ssh-entrypoint.sh"
  chmod 700 "$control/ssh-entrypoint.sh"

  ssh-keygen -q -t ed25519 -N '' \
    -f "$control/id_ed25519" -C "my-project-v2-actions"
  touch "$HOME/.ssh/authorized_keys"
  chmod 600 "$HOME/.ssh/authorized_keys"
  public_key="$(cat "$control/id_ed25519.pub")"
  printf 'restrict,command="/bin/bash %s/ssh-entrypoint.sh" %s\n' \
    "$control" "$public_key" >> "$HOME/.ssh/authorized_keys"
)
```

Bu buyruq avtomatlashtirilgan kirish uchun parolsiz private kalit yaratadi; uni secret sifatida himoya qiling. Mavjud tizimda key rotation uchun 11-bo‘limga amal qiling va boshqa kalit yozuvlarini saqlang.

GitHub CLI o‘rnatilgan, shu repo secret’larini boshqarish huquqiga ega va private kalit joylashgan ishonchli muhitda secret’ni ekranga chiqarmasdan stdin orqali yuborish mumkin:

```bash
gh auth status
gh secret set DEPLOY_SSH_PRIVATE_KEY \
  --repo example-org/my-project-v2 \
  < "$HOME/deploy-control-v2/id_ed25519"
```

Yo‘lni o‘zingizdagi haqiqiy yangi private kalit yo‘li bilan almashtiring. GitHub CLI mavjud bo‘lmasa yoki huquq yetmasa, GitHub interfeysidagi Actions secret formasidan xavfsiz muhitda foydalaning. Kalitni chatga, Git repo’ga, shell tarixiga, URL’ga, screenshot’ga yoki oddiy o‘zgaruvchi sifatida kiritmang.

### 7.5. Server host key’ini pin qilish

Actions serverga ulanishidan oldin uning SSH host key fingerprint’ini tekshiradi. Quyidagi matn **namuna yorlig‘i**, haqiqiy fingerprint emas:

```text
SHA256:REPLACE_WITH_VERIFIED_SERVER_FINGERPRINT
```

Bu qiymat oldingi V1 known-hosts yozuvi bilan solishtirilgan. Yangi serverda IP va fingerprint’ni hosting ma’muri yoki boshqa ishonchli kanal orqali mustaqil oling. Keyscan’ning o‘zi host kimligini isbotlamaydi. Server kaliti qonuniy o‘zgarsa, avval yangi fingerprint’ni tasdiqlang, keyin workflow’dagi pin’ni yangilang.

### 7.6. Workflow’ni moslashtiring

Oldingi 4-bo‘limdagi uchta V2 faylni boshlang‘ich nusxa sifatida oling, keyin albatta quyidagilarni yangi loyiha uchun moslang:

- Repo va branch nomi, domenlar, server IP, foydalanuvchi va port.
- SSH host fingerprint’i, GitHub secret va variable nomlari.
- Repo’dagi frontend/backend papkalari va server maqsad papkalari.
- Konfiguratsiya, upload, kesh, paket va boshqa runtime fayllar uchun aniq exclude qoidalari.
- PHP versiyasi, kirish fayllari, kerakli build/dependency qadamlari.
- Haqiqiy health tekshiruvlari, zaxira va tiklash tartibi.

Hozirgi trigger tarkibi: main’ga push; main’ga pull request; qo‘lda workflow_dispatch. Pull request deploy qilmaydi. Qo‘lda ishga tushirganda **main** branch’ni tanlang.

Deploy job oldidan package-check bajariladi. U PHP sintaksisi, launcher sintaksisi va kirish fayllarini tekshiradi. Bu testlar barcha foydalanuvchi funksiyalari va live bazaning ishlashini isbotlamaydi.

### 7.7. Birinchi ishga tushirish

1. Kod va launcher’ni tekshirib, serverda to‘g‘ri yo‘llar mavjudligini tasdiqlang.
2. Secret va serverdagi cheklangan public kalit bir-biriga mos ekanini tasdiqlang.
3. Deploy gate’ni yoqing.
4. GitHub → Actions → V2 staging deploy → Run workflow → main → Run workflow.
5. package-check va deploy job’larini ochib, SSH, DEPLOY_OK va URL tekshiruvlarini ko‘ring.
6. Serverdagi holat SHA’sini GitHub’dagi o‘sha run SHA’si bilan taqqoslang.
7. Shundan keyin, agar eski V2 poller mavjud bo‘lsa, aynan unga tegishli cron satrini olib tashlang. Boshqa cron’larni saqlang.
8. Haqiqiy push bilan yana bir marta tekshiring. Faqat docs o‘zgarishi bilan tekshirish trigger’ni isbotlaydi, lekin barcha ilova funksiyalarini tekshirmaydi.

### 7.8. Existing cron’ni olib tashlash haqida

Avval crontab mazmunini nusxalab oling va aynan qaysi satr V2 poller ekanini aniqlang:

```bash
crontab -l
```

Oldingi poller cron misolida `tools/deploy/deploy-sysdc.sh` va `* * * * *` uchrashi mumkin. Uni Actions muvaffaqiyati tasdiqlangandan keyingina olib tashlang. Barcha crontab’ni tozalash yoki `@reboot` PM2 qatorini o‘chirish kerak emas. O‘zgarishdan keyin `crontab -l` bilan natijani yana tekshiring.

## 8. Server skripti nimani saqlaydi va nimani o‘chirishi mumkin?

Hozirgi server skripti GitHub’dagi commitdan faqat app/ va server/ daraxtlarini tayyorlaydi. Keyin rsync -a --delete --delay-updates bilan backend, so‘ng frontend papkasini yangilaydi. --delay-updates bu ikki domen bo‘yicha butun release’ni atomik almashtirish degani emas; qisqa vaqt eski/yangi versiyalar aralash bo‘lishi mumkin.

- **Frontend, app** — **Hozir rsync’dan chiqarilgan server tomondagi yo‘llar:** /.env
- **Backend, server** — **Hozir rsync’dan chiqarilgan server tomondagi yo‘llar:** /.env; /config/secrets/; /config/credentials/; /var/; /packages/

Boshqa server fayllari, shu jumladan frontend ichidagi boshqa runtime papkalar, **bu ro‘yxat bilan himoyalanmagan**. Ular Git’dagi manbada bo‘lmasa, --delete sabab o‘chishi mumkin. .htaccess ham manbada bo‘lsa yangilanishi mumkin. O‘zgarishdan oldin qoida va maqsad katalogni tekshiring. Mavjud loyiha uchun yangi exclude qoidasini faqat real fayllarni inventar qilgandan so‘ng kiriting.

Skript lock yordamida bir paytdagi deploy’larni cheklaydi. Ish tugaganda SHA faylga yoziladi. SHA fayli serverdagi oxirgi muvaffaqiyatli sync’ni qayd etadi; o‘zi yakka holda foydalanuvchiga aynan shu commit ko‘rsatilayotganini yoki ilova sog‘lomligini isbotlamaydi.

## 9. V1 va V2 o‘rtasidagi aniq farq

- **Repo** — **V1:** `example-org/my-project-v1`; **V2, sessiya yakunida:** `example-org/my-project-v2`
- **Trigger** — **V1:** GitHub Actions, main push; **V2, sessiya yakunida:** GitHub Actions, main push
- **Kod yetkazish** — **V1:** Actions ruxsat etilgan kod fayllaridan paket yaratib SSH orqali yuboradi; **V2, sessiya yakunida:** Actions SSH buyrug‘ini yuboradi; server GitHub’dan eng so‘nggi main’ni oladi
- **Oldindan tekshiruv** — **V1:** Paket tarkibi, skript, izolyatsiyalangan nusxa va baza nusxasi bilan tekshiruv; **V2, sessiya yakunida:** PHP/launcher sintaksisi, kirish fayllari; serverda app/server staging arxivi
- **Avtomatik zaxira** — **V1:** V1 remote deploy skripti sayt fayllari va SQLite zaxirasini oladi; **V2:** zaxira mexanizmini alohida loyihalash va tekshirish kerak
- **Ma’lumotlar bazasi** — **V1:** SQLite nusxasi va integrity check ko‘zda tutilgan; **V2:** live baza va uning backup holatini alohida tekshirish kerak
- **Jonli versiya** — **V1:** Public deployment-revision fayli bilan tekshiruv mavjud; **V2, sessiya yakunida:** Serverdagi SHA fayli va HTTP so‘rovlari; public commit marker yo‘q
- **Rollback** — **V1:** Zaxiralar va tiklash jarayoni mavjud; **V2:** rollback tartibi va qaytarish testi alohida talab etiladi

V1 namuna manbalari: `.github/workflows/deploy-v1.yml`, `tools/deploy/remote-deploy.sh`. V1 muvaffaqiyatli Actions run’i bo‘yicha tekshiruv o‘tkazilgan. V1 production va stage rejimlari alohida shartlarga bog‘langan; boshqa loyiha uchun ularni avtomatik qabul qilmang.

## 10. Tekshirish va nosozliklarni topish

### 10.1. Serverda tezkor, o‘qish uchun buyruqlar

```bash
printf 'Serverda yozilgan SHA: '
cat "$HOME/deploy/.my-project-v2-main.sha"

printf 'Oxirgi fetch qilingan origin/main: '
git -C "$HOME/deploy/my-project-v2" rev-parse refs/remotes/origin/main

crontab -l
```

origin/main ko‘rsatkichi oxirgi fetch paytidagi ma’lumotdir; GitHub’dagi hozirgi main bilan solishtirmasdan uni mutlaq eng yangi holat deb qabul qilmang. Git checkout’dagi HEAD bilan state fayli teng bo‘lishi shart emas.

HTTP tekshiruvi:

```bash
curl -fsSL --max-time 20 -o /dev/null -w 'demo: HTTP %{http_code}\n' \
  https://frontend.mydomain.uz/

curl -fsSL --max-time 20 -o /dev/null -w 'cdn: HTTP %{http_code}\n' \
  https://api.mydomain.uz/api
```

HTTP muvaffaqiyati yetarli emas: javob tarkibi, kerakli marshrutlar va foydalanuvchi funksiyasini ham tekshiring. Joriy Actions workflow curl --fail orqali so‘rovning xato bo‘lmasligini tekshiradi; u JSON tuzilmasini yoki har bir funksiyani tasdiqlamaydi.

### 10.2. Ko‘p uchraydigan holatlar

- **Pushdan keyin run yo‘q** — **Nimani ko‘rish kerak:** Branch main’mi; workflow yoqilganmi; push manbasi GITHUB_TOKEN bilan boshqa Actions ishimi; GitHub Actions cheklovlari va workflow sintaksisi
- **Run yashil, lekin deploy yo‘q** — **Nimani ko‘rish kerak:** deploy job skipped emasmi; `ENABLE_PUSH_DEPLOY` `true`’mi; hodisa pull request emasmi
- **Secret bo‘sh** — **Nimani ko‘rish kerak:** Secret nomi va repo/environment scope’ini tekshiring; secret qiymatini logga chiqarmang
- **SSH host key xatosi** — **Nimani ko‘rish kerak:** Server manzili va fingerprint’ni ishonchli manba bilan solishtiring; tekshirmay SSH himoyasini o‘chirmang
- **Permission denied (publickey)** — **Nimani ko‘rish kerak:** Actions private key va authorized_keys public key juftligi; restrict/command sintaksisi; fayl ruxsatlari
- **Rejected command** — **Nimani ko‘rish kerak:** Launcher faqat deploy-v2 va 40 belgili SHA qabul qiladi; boshqa buyruq yoki interaktiv shell rad etiladi
- **Server GitHub’ga ulana olmaydi** — **Nimani ko‘rish kerak:** Read-only Deploy Key, repo huquqi, ssh.github.com:443 va known_hosts_github sozlamasini tekshiring
- **Host authenticity prompt** — **Nimani ko‘rish kerak:** Sessiyada oddiy git fetch alohida pinned SSH sozlamasisiz ishlatilganda prompt paydo bo‘lgan. Fetch’ni deploy skriptidagi to‘g‘ri GIT_SSH_COMMAND bilan bajaring; yangi fingerprint’ni rasmiy manba bilan solishtirmasdan tasdiqlamang
- **SHA mos kelmaydi** — **Nimani ko‘rish kerak:** GitHub run SHA’si, server state va origin/main’ni solishtiring; tez ketma-ket push yoki parallel deploy bo‘lishi mumkin
- **Sayt eski ko‘rinadi** — **Nimani ko‘rish kerak:** Deploy job, document root, brauzer/CDN kesh va web handler OPcache’ni tekshiring
- **PHP warning: oci8/pdo_oci** — **Nimani ko‘rish kerak:** Sessiyada CLI Oracle kutubxonasi yo‘qligi haqida ogohlantirish bergan. Bu xabar o‘zi V2 deploy muvaffaqiyatsizligini isbotlamaydi; haqiqiy PHP xatosini logdan ajrating
- **Ish yurib turgan faylga qo‘lda o‘zgartirish kiritildi** — **Nimani ko‘rish kerak:** Keyingi rsync --delete uni almashtirishi yoki o‘chirishi mumkin. Kerakli kodni repo’da, runtime fayllarni tasdiqlangan exclude joyida saqlang

**Ketma-ket push cheklovi:** joriy server skripti run uchun berilgan SHA’ni emas, o‘sha vaqtdagi eng yangi main’ni oladi. Eski run ishga tushguncha yangi commit kelgan bo‘lsa, yangi commit deploy qilinib, eski run o‘z SHA’sini kutib xato ko‘rsatishi mumkin. Buni aniqlang; eski run’ni ko‘r-ko‘rona qayta ishlatish har doim to‘g‘ri yechim emas.

### 10.3. OPcache va qayta ishga tushirish

PHP OPcache’da validate_timestamps yoqilgan bo‘lsa, yangilangan skriptlar revalidate_freq oralig‘iga qarab tekshiriladi. Sessiyada timestamp validation yoqilgan deb ko‘rilgan, ammo aniq hozirgi web handler qiymatini ISPmanager yoki himoyalangan PHP diagnostikasi orqali qayta tasdiqlash kerak. CLI PHP sozlamasi web PHP bilan farq qilishi mumkin. Tekshiruv o‘chiq bo‘lsa, to‘g‘ri handler/cache’ni qayta yuklash usulini hosting hujjati bo‘yicha tanlang; serverni har push’da to‘liq reboot qilish shart emas.

## 11. Actions SSH kalitini xavfsiz almashtirish

Bu bo‘lim Actions → server kalitini xavfsiz almashtirish tartibiga taalluqli. Server → GitHub read-only Deploy Key boshqa kalitdir.

1. Repo va hostingga kirish huquqini tasdiqlang. Hozir ishlab turgan eski kalit yozuvini va yangi kalitga beriladigan ayni cheklovlarni aniqlang.
2. Ishonchli terminalda yangi Ed25519 juftlik yarating. Private qismni ekranga chiqarmang; faqat public qismini serverga kiriting.
3. Server authorized_keys faylida yangi public kalitga restrict va ayni V2 launcher uchun forced command qo‘ying. V1 yoki boshqa kalitlarni o‘chirmang.
4. GitHub repo’dagi `DEPLOY_SSH_PRIVATE_KEY` secret’ini yangi private kalit bilan almashtiring. Imkon bo‘lsa, 7.4-bo‘limdagi kabi GitHub CLI orqali fayldan stdin bilan yuboring. Private kalitni buyruq argumentiga, logga yoki chatga joylamang.
5. GitHub Actions’da main branch uchun qo‘lda deploy ishlating. package-check, deploy, server SHA va ikkala domenni tekshiring.
6. Yangi kalit ishlashi tasdiqlangach, serverdagi aynan eski public kalit yozuvini olib tashlang. Boshqa yozuvlarga tegmang.
7. Eski private nusxalar va ularni ko‘rsatgan sessiya/chiqishlar qayerda saqlanganini ko‘rib chiqing. Ularni xavfsiz boshqarish yoki olib tashlashni alohida bajaring.

Kalitni yashirish va kalitni almashtirish boshqa-boshqa ish: ekranni tozalash yoki Base64’ni yashirish eski kalitni yaroqsiz qilmaydi. Secret qiymatini GitHub keyin qayta ko‘rsatmaydi; o‘zgartirish zarur bo‘lsa yangi qiymat beriladi.

## 12. V2 uchun zaxira va qaytarish

### 12.1. Deploydan oldin V2 papkalarini zaxiralash

Bu **tavsiya etiladigan keyingi ish**, sessiyadagi V2 workflow’ning hozirgi funksiyasi emas. Quyidagi misol serverdagi V2 app va server papkalarini web root tashqarisida saqlaydi. Avval bo‘sh disk joyini, papkalar hajmini va to‘g‘ri yo‘llarni tekshiring.

```bash
umask 077
mkdir -p "$HOME/deploy-backups"
backup_dir="$HOME/deploy-backups/v2-$(date -u +%Y%m%dT%H%M%SZ)"
mkdir "$backup_dir"

tar -czf "$backup_dir/demo-app.tar.gz" \
  -C "$HOME/www/frontend.mydomain.uz/v2" app
tar -czf "$backup_dir/cdn-server.tar.gz" \
  -C "$HOME/www/api.mydomain.uz/v2" server

sha256sum "$backup_dir/demo-app.tar.gz" "$backup_dir/cdn-server.tar.gz" \
  > "$backup_dir/SHA256SUMS"
tar -tzf "$backup_dir/demo-app.tar.gz" >/dev/null
tar -tzf "$backup_dir/cdn-server.tar.gz" >/dev/null
printf 'Zaxira joyi: %s\n' "$backup_dir"
```

Zaxira ichida .env va boshqa maxfiy fayllar bo‘lishi mumkin: katalog va fayllarni faqat egasiga ochiq saqlang. Bu oddiy fayl arxivi tashqi MongoDB yoki boshqa bazaning izchil zaxirasi emas. Arxiv ochilishini tekshirish to‘liq restore mashqining o‘rnini bosmaydi. Faol fayllar yozilayotgan paytda olingan arxiv ham izchil snapshot bo‘lishiga kafolat yo‘q.

### 12.2. Muammo chiqqanda

1. GitHub Actions logida qaysi bosqich xato qilganini aniqlang.
2. Zarur bo‘lsa `ENABLE_PUSH_DEPLOY` qiymatini `false` qiling. Bu yangi deploy job’larni to‘xtatadi, ammo allaqachon ishlayotgan job’ni avtomatik bekor qilmaydi.
3. Muammoli kodni repo’da tekshiring. Oddiy kod xatosida ko‘rib chiqilgan revert commit yaratish va main’ga chiqarish ko‘pincha eng aniq yo‘l.
4. Gate o‘chiq turgan paytda revert push qilingan bo‘lsa, gate’ni yoqib main’da qo‘lda workflow ishga tushiring; aks holda o‘sha push’dagi deploy job o‘tkazib yuboriladi.
5. Yo‘qolgan runtime fayllar yoki bazani Git revert o‘zi tiklamaydi. Ular uchun alohida zaxira va tiklash tartibi kerak.
6. Ikki domen, real funksiya, ma’lumotlar va loglarni tekshiring.

## 13. Sessiyadan olingan saboqlar

1. Avval V1’ni o‘rganish foydali bo‘ldi: u push-triggerli Actions ekanligi aniqlandi.
2. V2 avval bitta repo ichidagi ikki papkadan ikki web root’ga chiqarildi.
3. Dastlab bir daqiqalik cron ishlatildi. Unda HOME va PATH’ni aniq berish talab qilindi; keyin cron haqiqiy bajarilgani ko‘rildi.
4. V1 uslubiga o‘tishda alohida workflow, server launcher, ikki yo‘nalish uchun alohida SSH kalitlari, host fingerprint va Actions secret ishlatildi.
5. Oldin qo‘lda, keyin haqiqiy push bilan Actions deploy tekshirildi; server SHA va domen javoblari ko‘rildi.
6. Muvaffaqiyatdan keyin V2 poller cron olib tashlandi va PM2 @reboot satri saqlandi.
7. Birinchi vaqtinchalik workflow run’i launcher fayli o‘sha commit’da hali yo‘qligi sabab xato bo‘lgan. Keyingi commit’larda launcher va PHP runtime sozlovi qo‘shilib, tekshiruv muvaffaqiyatli o‘tgan. Keyingi safar o‘zaro bog‘liq workflow va skriptlarni bir commit yoki branch’da birga tayyorlash ortiqcha muvaffaqiyatsiz run’ni kamaytiradi.
8. Oddiy git fetch noto‘g‘ri SSH host sozlamasi bilan ishlatilganda tasdiqlanmagan host prompt’i chiqdi. Keyingi urinish mavjud pinned konfiguratsiyali deploy skripti bilan bajarildi.
9. Maxfiy kalitlarni terminalga chiqarish xavfli. Kalit oshkor bo‘lsa, uni darhol yangisiga almashtirish kerak.
10. V2’dagi push test ishlagan bo‘lsa ham, uni V1’ning backup, paket va rollback xavfsizliklari bilan aynan teng deb aytish to‘g‘ri emas.

## 14. Tezkor checklist

### Ishlayotgan tizimni tekshirish

- [ ] To‘g‘ri repo va main branch tanlangan.
- [ ] Actions run’da package-check **va deploy** muvaffaqiyatli; deploy skipped emas.
- [ ] Run SHA va serverdagi state SHA taqqoslangan.
- [ ] Frontend, backend va o‘zgargan haqiqiy funksiya tekshirilgan.
- [ ] Alohida PHP CI natijasi ko‘rilgan.
- [ ] Kutilmagan V2 poller cron yo‘q; kerakli boshqa cron’lar saqlangan.

### Yangi loyiha

- [ ] Domen, repo, yo‘llar, PHP, DNS, TLS va mavjud ma’lumotlar inventar qilingan.
- [ ] Zaxira va tiklash rejasi tayyor; bazalar alohida hisobga olingan.
- [ ] Server → GitHub read-only kalit va GitHub → server cheklangan kaliti alohida.
- [ ] Ikkala yo‘nalishda host key mustaqil tekshirilgan.
- [ ] Maxfiy qiymatlar log, chat, terminal chiqishi va repo’ga chiqarilmagan.
- [ ] rsync --delete va exclude qoidalari konkret loyiha bilan solishtirilgan.
- [ ] Gate avval o‘chiq, keyin tayyorgarlik tugagach yoqilgan.
- [ ] Qo‘lda run va haqiqiy push natijalari tekshirilgan.
- [ ] Faqat muvaffaqiyatdan keyin eski poller olib tashlangan.

## 15. Keyingi yaxshilashlar: bajarilgan ish emas

1. Oshkor bo‘lgan Actions SSH kalitini zudlik bilan cheklangan yangi juftlikka almashtirish.
2. V2 uchun deploy oldidan himoyalangan, tekshiriladigan zaxira va tiklash mashqini qo‘shish.
3. Deploy’ni aniq run SHA’siga bog‘lash yoki tez push’lar uchun aniq navbat/superseded siyosati ishlab chiqish.
4. Alohida PHP CI muvaffaqiyatini deploy’dan oldin majburiy shart qilish.
5. Serverdagi launcher va deploy skripti versiyasini xavfsiz yangilash tartibini avtomatlashtirish.
6. Frontend/backend uchun mustaqil health, mazmun va versiya tekshiruvlarini kuchaytirish.
7. Backend va frontendni qaytarish tartibi, baza migratsiyasi va aralash versiyalar mosligini oldindan rejalash.
8. Har ikki target uchun runtime, upload va maxfiy fayllarni to‘liq inventar qilib exclude qoidalarini ko‘rib chiqish.

## 16. Rasmiy manbalar

- [GitHub Actions: workflow hodisalari](https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows)
- [GitHub Actions: deploy va environment](https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/control-deployments)
- [GitHub: deploy key’larni boshqarish](https://docs.github.com/en/authentication/connecting-to-github-with-ssh/managing-deploy-keys)
- [GitHub: SSH’ni 443-port orqali ishlatish](https://docs.github.com/en/authentication/troubleshooting-ssh/using-ssh-over-the-https-port)
- [GitHub: SSH host fingerprint’lari](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/githubs-ssh-key-fingerprints)
- [GitHub Actions secret’larining himoyasi va cheklovlari](https://docs.github.com/en/actions/concepts/security/secrets)
- [GitHub CLI: secret set](https://cli.github.com/manual/gh_secret_set)
- [GitHub: GITHUB_TOKEN va workflow trigger](https://docs.github.com/en/actions/concepts/security/github_token)
- [OpenSSH: authorized_keys command va restrict](https://man.openbsd.org/sshd.8)
- [PHP: OPcache runtime sozlamalari](https://www.php.net/manual/en/opcache.configuration.php)

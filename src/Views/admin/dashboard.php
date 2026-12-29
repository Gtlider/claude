<h1>Dashboard</h1>
<div class="grid">
  <div class="card">
    <h2>Pages</h2>
    <p class="muted"><?= e(count($pages)) ?> sahifa</p>
    <a class="btn" href="/admin/pages">Boshqarish</a>
  </div>
  <div class="card">
    <h2>Admins</h2>
    <p class="muted">Login, username va parollar</p>
    <a class="btn" href="/admin/users">Boshqarish</a>
  </div>
  <div class="card">
    <h2>Contact</h2>
    <p class="muted">Home sahifadagi kontakt section</p>
    <a class="btn" href="/admin/contact">Tahrirlash</a>
  </div>
  <div class="card">
    <h2>Rezyume</h2>
    <p class="muted">Bo‘limlar, keyslar va sahifa ko‘rinishi</p>
    <a class="btn" href="/admin/resume">Boshqarish</a>
  </div>
  <div class="card">
    <h2>Projects</h2>
    <p class="muted"><?= e(count($projects)) ?> loyiha</p>
    <a class="btn" href="/admin/projects">Boshqarish</a>
  </div>
  <div class="card">
    <h2>Coding</h2>
    <p class="muted"><?= e(count($coding ?? [])) ?> entry</p>
    <a class="btn" href="/admin/coding">Boshqarish</a>
  </div>
  <div class="card">
    <h2>Blog</h2>
    <p class="muted"><?= e(count($blog ?? [])) ?> post</p>
    <a class="btn" href="/admin/blog">Boshqarish</a>
  </div>
  <div class="card">
    <h2>Read / Asarlar</h2>
    <p class="muted">Shifrlangan boblar va bir martalik kirish kodlari</p>
    <a class="btn" href="/admin/read">Boshqarish</a>
  </div>
  <div class="card">
    <h2>Gallery</h2>
    <p class="muted"><?= e(count($gallery ?? [])) ?> media</p>
    <a class="btn" href="/admin/gallery">Boshqarish</a>
  </div>
  <div class="card">
    <h2>Comments</h2>
    <p class="muted"><?= e($commentCount ?? 0) ?> izoh</p>
    <a class="btn" href="/admin/comments">Moderatsiya</a>
  </div>
</div>

<div class="admin-top">
  <h1>Blog</h1>
  <a class="btn" href="/admin/blog/create">Yangi post</a>
</div>
<p class="muted">GitHub'dagi <code>content/blog/{slug}.md</code> yangi maqola bo‘lsa avtomatik import qilinadi. Mavjud maqolani o‘zgartirish uchun admin qarori shart. Git fayllar bu panel orqali o‘zgartirilmaydi.</p>
<?php $blogError = \App\Core\Session::flash('blog_error'); ?>
<?php if ($blogError): ?><div class="errors" role="alert"><?= e($blogError) ?></div><?php endif; ?>
<?php if (!empty($sync['errors'])): ?>
  <div class="errors"><strong>Markdown import xatolari:</strong>
  <ul><?php foreach ($sync['errors'] as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<?php if (!empty($sync['conflicts'])): ?>
  <section aria-labelledby="blog-conflict-heading">
    <h2 id="blog-conflict-heading">Ko‘rib chiqilishi kerak: <?= count($sync['conflicts']) ?> ta farq</h2>
    <?php foreach ($sync['conflicts'] as $conflict): ?>
      <div class="card" style="margin-bottom:18px">
        <h3><?= e($conflict['slug']) ?></h3>
        <p class="muted"><?= e($conflict['path']) ?> va SQLite versiyasi bir-biridan farq qiladi. Ikkalasini solishtirib, birini tanlang.</p>
        <div class="grid">
          <div>
            <h4>GitHub Markdown</h4>
            <p><strong><?= e($conflict['file']['title']) ?></strong></p>
            <p class="muted">status: <?= e($conflict['file']['status']) ?> · <?= e($conflict['file']['visibility']) ?></p>
            <?php foreach (['description', 'tags', 'seo_title', 'seo_description', 'cover_image'] as $field): ?>
              <p><strong><?= e($field) ?>:</strong> <?= e($conflict['file'][$field] ?? '') ?></p>
            <?php endforeach; ?>
            <details><summary>Fayl matni</summary><pre style="white-space:pre-wrap;overflow-wrap:anywhere"><?= e($conflict['file']['content']) ?></pre></details>
          </div>
          <div>
            <h4>Saytdagi DB</h4>
            <p><strong><?= e($conflict['db']['title']) ?></strong></p>
            <p class="muted">status: <?= e($conflict['db']['status']) ?> · <?= e($conflict['db']['visibility']) ?></p>
            <?php foreach (['description', 'tags', 'seo_title', 'seo_description', 'cover_image'] as $field): ?>
              <p><strong><?= e($field) ?>:</strong> <?= e($conflict['db'][$field] ?? '') ?></p>
            <?php endforeach; ?>
            <details><summary>DB matni</summary><pre style="white-space:pre-wrap;overflow-wrap:anywhere"><?= e($conflict['db']['content']) ?></pre></details>
          </div>
        </div>
        <form method="post" action="/admin/blog/resolve-file" style="margin-top:14px">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="slug" value="<?= e($conflict['slug']) ?>">
          <input type="hidden" name="file_hash" value="<?= e($conflict['file_hash']) ?>">
          <input type="hidden" name="db_hash" value="<?= e($conflict['db_hash']) ?>">
          <button class="btn" type="submit" name="choice" value="file" onclick="return confirm('DB maqolasi Markdown tarkibi bilan almashtirilsinmi?')">Fayl to‘g‘ri — DBga qo‘llash</button>
          <button class="btn secondary" type="submit" name="choice" value="db" onclick="return confirm('DB versiyasini saqlab qolishni tasdiqlaysizmi?')">DB to‘g‘ri — saqlab qolish</button>
        </form>
      </div>
    <?php endforeach; ?>
  </section>
<?php else: ?>
  <p class="muted">Markdown va DB o‘rtasida hal qilinmagan farqlar yo‘q.</p>
<?php endif; ?>
<?php if (empty($posts)): ?>
  <p class="muted">Hozircha post yo‘q.</p>
<?php else: ?>
<table>
  <thead><tr><th>Title</th><th>Slug</th><th>Status</th><th>Visibility</th><th>Tags</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($posts as $post): ?>
      <tr>
        <td><a href="/blog/<?= e($post['slug']) ?>" target="_blank" rel="noopener"><?= e($post['title']) ?></a></td>
        <td><?= e($post['slug']) ?></td>
        <td><?= e($post['status']) ?></td>
        <td><?= e($post['visibility']) ?></td>
        <td><?= e($post['tags'] ?? '') ?></td>
        <td>
          <a class="btn secondary" href="/admin/blog/edit?id=<?= e($post['id']) ?>">Edit</a>
          <form class="inline" method="post" action="/admin/blog/delete?id=<?= e($post['id']) ?>" onsubmit="return confirm('O‘chirasizmi?')">
            <?= \App\Core\Csrf::field() ?>
            <button class="btn danger" type="submit">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<section class="card" style="overflow:auto">
<h1>SEO · Ommaviy blog</h1>
<p><?= count($items) ?> ta maqola · <a href="/archive">Arxiv</a> · <a href="/sitemap.xml">Sitemap</a> · <a href="/llms.txt">AI katalog</a> · <a href="/markdown">Markdown</a> · <a href="/feed.json">JSON Feed</a> · <a href="https://search.google.com/search-console">Search Console</a></p>
<p>Bu jadval saytdagi ma’lumotlarni ko‘rsatadi. Google indeksi alohida tekshiriladi.</p>
<table><thead><tr><th>Maqola</th><th>Yangilangan</th><th>Tavsif</th><th>Eksport</th></tr></thead><tbody>
<?php foreach ($items as $item): ?>
<tr><td><a href="<?= e($item['url']) ?>"><?= e($item['title']) ?></a></td><td><?= e(substr($item['date_modified'],0,10)) ?></td>
<td><?= trim($item['summary']) === '' ? 'Yetishmaydi' : 'Bor' ?></td>
<td><a href="<?= e($item['_markdown']) ?>">MD</a> · <a href="<?= e($item['_json']) ?>">JSON</a></td></tr>
<?php endforeach; ?>
</tbody></table>
<h2>Robot nomi bilan kelgan so‘rovlar</h2>
<p>Faqat PHP ilovasiga yetgan so‘rovlar. User-Agent tasdiqlanmagan. Oxirgi javob kodi indekslanganlikni bildirmaydi.</p>
<?php if (!$visits): ?><p>Hali so‘rov qayd etilmadi.</p><?php else: ?>
<table><thead><tr><th>User-Agent</th><th>Bo‘lim</th><th>Jami</th><th>HTTP</th><th>Oxirgi tashrif (UTC)</th></tr></thead><tbody>
<?php foreach ($visits as $visit): ?>
<tr><?php foreach (['agent','section','hits','status','seen'] as $key): ?><td><?= e($visit[$key]) ?></td><?php endforeach; ?></tr>
<?php endforeach; ?></tbody></table>
<?php endif; ?>
</section>

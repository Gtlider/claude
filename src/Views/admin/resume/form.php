<?php
/** @var array $resume */
/** @var list<string> $errors */
$sections = is_array($resume['sections'] ?? null) ? $resume['sections'] : [];
$stageLabels = ['theory' => 'Nazariy bilim', 'practice' => 'Amaliy sinov', 'proven' => 'Tasdiqlangan natija'];
$renderCase = static function (array $case, string $sectionIndex, string $caseIndex) use ($stageLabels): void {
    $name = 'sections[' . $sectionIndex . '][cases][' . $caseIndex . ']';
    ?>
    <fieldset class="resume-case-editor" data-resume-case>
      <legend>Keys</legend>
      <input type="hidden" name="<?= e($name) ?>[id]" value="<?= e($case['id'] ?? '') ?>">
      <div class="resume-admin-row">
        <label class="resume-admin-grow">Keys nomi
          <input name="<?= e($name) ?>[title]" value="<?= e($case['title'] ?? '') ?>" maxlength="160" placeholder="Masalan: Nosozlikning tub sababini topish">
        </label>
        <label class="resume-admin-small">Tartib
          <input type="number" name="<?= e($name) ?>[sort]" value="<?= e($case['sort'] ?? 0) ?>">
        </label>
      </div>
      <label>Vaziyat / muammo
        <textarea name="<?= e($name) ?>[situation]" rows="2" maxlength="1200" placeholder="Vaziyat nimadan iborat edi?"><?= e($case['situation'] ?? '') ?></textarea>
      </label>
      <label>Yondashuv / qilgan ish
        <textarea name="<?= e($name) ?>[approach]" rows="3" maxlength="2200" placeholder="Qanday tahlil qildingiz va nima bajardingiz?"><?= e($case['approach'] ?? '') ?></textarea>
      </label>
      <label>Natija / xulosa
        <textarea name="<?= e($name) ?>[result]" rows="2" maxlength="1500" placeholder="Nima o‘zgardi? Natija bo‘lmasa, buni ham ayting."><?= e($case['result'] ?? '') ?></textarea>
      </label>
      <div class="resume-admin-row">
        <label class="resume-admin-grow">Dalil havolasi (ixtiyoriy)
          <input type="url" name="<?= e($name) ?>[proof_url]" value="<?= e($case['proof_url'] ?? '') ?>" placeholder="https://...">
        </label>
        <label class="resume-admin-grow">Keys holati
          <select name="<?= e($name) ?>[stage]">
            <?php foreach ($stageLabels as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= ($case['stage'] ?? 'theory') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="resume-admin-toolbar">
        <label class="mode-opt"><input type="checkbox" name="<?= e($name) ?>[visible]" value="1" <?= !empty($case['visible']) ? 'checked' : '' ?>> Keys ko‘rsatilsin</label>
        <button type="button" class="btn danger" data-resume-remove-case>Keysni olib tashlash</button>
      </div>
    </fieldset>
    <?php
};
$renderSection = static function (array $section, string $index) use ($renderCase): void {
    $name = 'sections[' . $index . ']';
    ?>
    <fieldset class="resume-section-editor" data-resume-section>
      <legend>Kompetensiya bo‘limi</legend>
      <input type="hidden" name="<?= e($name) ?>[id]" value="<?= e($section['id'] ?? '') ?>">
      <div class="resume-admin-row">
        <label class="resume-admin-grow">Bo‘lim nomi
          <input name="<?= e($name) ?>[title]" value="<?= e($section['title'] ?? '') ?>" maxlength="120" placeholder="Masalan: O‘qitish va tushuntirish">
        </label>
        <label class="resume-admin-small">Tartib
          <input type="number" name="<?= e($name) ?>[sort]" value="<?= e($section['sort'] ?? 0) ?>">
        </label>
      </div>
      <label>Bo‘lim tavsifi (ixtiyoriy)
        <textarea rows="2" name="<?= e($name) ?>[intro]" maxlength="600"><?= e($section['intro'] ?? '') ?></textarea>
      </label>
      <div class="resume-admin-toolbar">
        <label class="mode-opt"><input type="checkbox" name="<?= e($name) ?>[visible]" value="1" <?= !empty($section['visible']) ? 'checked' : '' ?>> Bo‘lim saytda ko‘rsatilsin</label>
        <button type="button" class="btn danger" data-resume-remove-section>Bo‘limni olib tashlash</button>
      </div>
      <div class="resume-case-list" data-resume-cases>
        <?php foreach (is_array($section['cases'] ?? null) ? $section['cases'] : [] as $i => $case): ?>
          <?php if (is_array($case)) $renderCase($case, $index, (string) $i); ?>
        <?php endforeach; ?>
      </div>
      <button type="button" class="btn secondary" data-resume-add-case>+ Keys qo‘shish</button>
    </fieldset>
    <?php
};
?>
<h1>Rezyume — kontent boshqaruvi</h1>
<p class="muted">Sahifa: <a href="/rezyume" target="_blank" rel="noopener">/rezyume</a>. Dizayn va filtrlash statik, matnlar, bo‘limlar, keyslar, tartib va ko‘rinish — shu paneldan boshqariladi. Hali tasdiqlanmagan amaliy natijalarni “Tasdiqlangan natija” sifatida belgilamang.</p>
<?php if ($errors !== []): ?><div class="errors" role="alert"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

<form class="resume-admin-form" method="post" action="/admin/resume/update" data-resume-admin>
  <?= \App\Core\Csrf::field() ?>
  <div class="card">
    <h2>Umumiy sozlamalar</h2>
    <div class="resume-admin-toolbar">
      <label class="mode-opt"><input type="checkbox" name="published" value="1" <?= !empty($resume['published']) ? 'checked' : '' ?>> Sahifa ommaga ochiq</label>
      <label class="mode-opt"><input type="checkbox" name="show_nav" value="1" <?= !empty($resume['show_nav']) ? 'checked' : '' ?>> Sayt menyusida ko‘rsatish</label>
    </div>
    <label>Ism
      <input name="name" maxlength="120" required value="<?= e($resume['name'] ?? '') ?>">
    </label>
    <label>Sarlavha
      <input name="headline" maxlength="180" required value="<?= e($resume['headline'] ?? '') ?>">
    </label>
    <label>Kirish matni
      <textarea name="intro" rows="4" maxlength="3000"><?= e($resume['intro'] ?? '') ?></textarea>
    </label>
    <div class="resume-admin-row">
      <label class="resume-admin-grow">Bog‘lanish tugmasi matni
        <input name="contact_label" maxlength="80" value="<?= e($resume['contact_label'] ?? '') ?>">
      </label>
      <label class="resume-admin-grow">Bog‘lanish URL
        <input name="contact_url" maxlength="400" value="<?= e($resume['contact_url'] ?? '') ?>">
      </label>
    </div>
  </div>

  <div class="resume-admin-head">
    <div>
      <h2>Bo‘limlar va keyslar</h2>
      <p class="muted">Bo‘sh yoki yashirilgan keyslar saytda chiqmaydi. Tartib raqami kichik bo‘lgan yuqorida turadi.</p>
    </div>
    <button class="btn secondary" type="button" data-resume-add-section>+ Bo‘lim qo‘shish</button>
  </div>
  <div data-resume-sections>
    <?php foreach ($sections as $i => $section): ?>
      <?php if (is_array($section)) $renderSection($section, (string) $i); ?>
    <?php endforeach; ?>
  </div>
  <div class="resume-admin-sticky">
    <span class="muted" data-resume-count aria-live="polite"></span>
    <button class="btn" type="submit">O‘zgarishlarni saqlash</button>
  </div>
</form>

<template id="resume-section-template"><?php $renderSection(['id' => '', 'title' => '', 'intro' => '', 'visible' => true, 'sort' => 0, 'cases' => []], '__S__'); ?></template>
<template id="resume-case-template"><?php $renderCase(['id' => '', 'title' => '', 'situation' => '', 'approach' => '', 'result' => '', 'proof_url' => '', 'stage' => 'theory', 'visible' => true, 'sort' => 0], '__S__', '__C__'); ?></template>

<style>
.resume-admin-form { display:grid;gap:20px; }
.resume-admin-form .card { margin-bottom:0; }
.resume-admin-form h2 { margin:0 0 12px; font-size:1.2rem; }
.resume-admin-form label { display:block; }
.resume-admin-form textarea { min-height:80px; }
.resume-admin-row { display:flex; gap:12px; flex-wrap:wrap; }
.resume-admin-grow { flex:1 1 260px; }
.resume-admin-small { flex:0 1 110px; }
.resume-admin-toolbar { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin:12px 0; }
.resume-admin-head { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; }
.resume-section-editor { background:white; border:1px solid #cbd5e1; border-radius:10px; padding:18px; margin:0 0 18px; min-width:0; }
.resume-section-editor legend { font-weight:700; padding:0 8px; }
.resume-case-list { display:grid; gap:14px; margin:18px 0; }
.resume-case-editor { border:1px dashed #94a3b8; border-radius:8px; padding:14px; min-width:0; background:#f8fafc; }
.resume-case-editor legend { font-weight:700; padding:0 6px; }
.resume-admin-sticky { position:sticky; bottom:10px; display:flex; align-items:center; justify-content:space-between; gap:12px; padding:14px 16px; border:1px solid #cbd5e1; border-radius:8px; background:#fff; box-shadow:0 8px 25px #0002; z-index:3; }
.resume-admin-form input[type=checkbox] { width:auto; }
</style>
<script defer src="<?= e(asset('/js/resume-admin.js')) ?>"></script>

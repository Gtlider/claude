<div class="footer-clock" data-footer-widget>
  <button class="footer-clock__trigger" type="button"
          data-clock-toggle aria-expanded="false" aria-controls="footer-clock-details"
          title="Sana va vaqt mintaqasini ko‘rish">
    <span class="footer-clock__spark" aria-hidden="true"></span>
    <span class="footer-clock__label">Toshkent</span>
    <time data-footer-clock="tashkent" datetime="">--:--</time>
    <span class="footer-clock__divider" aria-hidden="true">/</span>
    <span class="footer-clock__label">Siz</span>
    <time data-footer-clock="local" datetime="">--:--</time>
    <span class="footer-clock__chevron" aria-hidden="true">⌄</span>
  </button>
  <div class="footer-clock__details" id="footer-clock-details" data-clock-detail hidden>
    <span>Toshkent · <span data-footer-date="tashkent">…</span> · GMT+5</span>
    <span>Siz · <span data-footer-date="local">…</span> · <span data-footer-timezone>Qurilma</span></span>
  </div>
</div>
<script defer src="<?= e(asset('/js/footer-clock.js')) ?>"></script>

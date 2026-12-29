/* V1 navbar: on-demand module. Not requested before full window.load.
   User sensor permission is requested only inside direct click callbacks. */
export function mountNavbarPull() {
  if (document.getElementById('pull-switch')) return;
  const fallback = document.getElementById('theme-toggle');
  if (!fallback || !fallback.parentElement) return;
  const nav = fallback.parentElement;
  const pullTemplate = document.createElement('template');
  pullTemplate.innerHTML = "<!-- Mexanik on/off: simni tortish ham, korpusni bosish ham bir xil holatni almashtiradi. -->\n      <div class=\"pull-switch\" id=\"pull-switch\" data-position=\"off\">\n        <button id=\"theme-toggle\" class=\"pull-switch-fixture\" type=\"button\"\n                aria-label=\"Kun va tun rejimini almashtirish\" aria-pressed=\"false\"\n                title=\"Simni istalgan tomonga torting yoki kalitni bosing\">\n          <span class=\"pull-switch-fixture__screw pull-switch-fixture__screw--left\" aria-hidden=\"true\"></span>\n          <span class=\"pull-switch-fixture__screw pull-switch-fixture__screw--right\" aria-hidden=\"true\"></span>\n          <span class=\"pull-switch-fixture__track\" aria-hidden=\"true\">\n            <span class=\"pull-switch-fixture__slider\"></span>\n          </span>\n          <span class=\"pull-switch-fixture__pilot\" aria-hidden=\"true\"></span>\n          <span class=\"pull-switch-fixture__socket\" aria-hidden=\"true\"></span>\n        </button>\n        <svg class=\"pull-switch-rope\" data-pull-rope viewBox=\"-185 -170 370 410\"\n             xmlns=\"http://www.w3.org/2000/svg\" aria-hidden=\"true\">\n          <defs>\n            <linearGradient id=\"pull-cord-shade\" x1=\"0\" y1=\"0\" x2=\"1\" y2=\"0\">\n              <stop offset=\"0\" class=\"pull-cord-stop--edge\"/>\n              <stop offset=\".42\" class=\"pull-cord-stop--middle\"/>\n              <stop offset=\"1\" class=\"pull-cord-stop--edge\"/>\n            </linearGradient>\n            <linearGradient id=\"pull-handle-shade\" x1=\"0\" y1=\"0\" x2=\"1\" y2=\"1\">\n              <stop offset=\"0\" class=\"pull-handle-stop--top\"/>\n              <stop offset=\".38\" class=\"pull-handle-stop--middle\"/>\n              <stop offset=\"1\" class=\"pull-handle-stop--bottom\"/>\n            </linearGradient>\n            <clipPath id=\"pull-cord-collision-clip\" clipPathUnits=\"userSpaceOnUse\">\n              <rect x=\"-185\" y=\"0\" width=\"370\" height=\"240\"/>\n            </clipPath>\n            <filter id=\"pull-handle-shadow\" x=\"-70%\" y=\"-70%\" width=\"240%\" height=\"260%\">\n              <feDropShadow dx=\"0\" dy=\"2\" stdDeviation=\"1.8\" flood-color=\"var(--text-main)\" flood-opacity=\".18\"/>\n            </filter>\n          </defs>\n          <!-- Vizual zaxira himoya: sim fixture ustiga chizilmaydi. -->\n          <g clip-path=\"url(#pull-cord-collision-clip)\">\n            <path class=\"pull-switch-cord-shadow\" data-cord-shadow d=\"M 0 0 L 0 136\"/>\n            <path class=\"pull-switch-cord\" data-cord d=\"M 0 0 L 0 136\"/>\n            <path class=\"pull-switch-cord-highlight\" data-cord-highlight d=\"M 0 0 L 0 136\"/>\n            <path class=\"pull-switch-cord-hit\" data-rope-grab=\"cord\" data-cord-hit d=\"M 0 0 L 0 136\"/>\n          </g>\n          <g class=\"pull-switch-handle\" data-handle transform=\"translate(0 136)\">\n            <!-- Sim uchidagi bitta yaxlit ulagich: dasta kichrayganda ham\n                 alohida mo'ylov chiqmaydi va simdan ajralmaydi. -->\n            <path class=\"pull-switch-tip-ferrule\"\n                  d=\"M -1.5 -2.2 Q 0 -3.2 1.5 -2.2 L 1.5 4.2 Q 0 5.2 -1.5 4.2 Z\"/>\n            <g data-handle-art transform=\"scale(.62)\">\n              <path d=\"M -3.5 1 Q -6.5 5 -6.5 10 Q -6.5 19 0 22 Q 6.5 19 6.5 10 Q 6.5 5 3.5 1 Z\"\n                    fill=\"url(#pull-handle-shade)\" class=\"pull-switch-tip-outline\" stroke-width=\".7\" filter=\"url(#pull-handle-shadow)\"/>\n              <path d=\"M -3.5 6 Q -5 12 -2 17\" fill=\"none\" class=\"pull-switch-tip-highlight\" stroke-opacity=\".58\" stroke-width=\"1.2\" stroke-linecap=\"round\"/>\n              <circle cx=\"0\" cy=\"5.5\" r=\"1.1\" class=\"pull-switch-tip-pin\" opacity=\".85\"/>\n            </g>\n            <circle class=\"pull-switch-grip-hit\" data-rope-grab=\"handle\" cx=\"0\" cy=\"10\" r=\"22\" fill=\"transparent\"/>\n          </g>\n        </svg>\n        <span class=\"visually-hidden\" id=\"theme-hint\" role=\"status\">Simni tortib kun yoki tun rejimini tanlang</span>\n      </div>";
  const fixture = pullTemplate.content.querySelector('#pull-switch');
  if (!fixture) return;
  fallback.replaceWith(fixture);

  // Keep the original Galaxy button and its V1 click handler intact.
  const galaxy = document.getElementById('galaxy-open');
  if (galaxy) {
    galaxy.innerHTML = "<svg class=\"galaxy-icon\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\"\n             stroke-width=\"1.5\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\">\n          <path d=\"M12 12c2.7-3.2 6.1-4.1 8-2.5 2.8 2.4-.3 7.1-5.3 8\"/>\n          <path d=\"M12 12c-3.2-2.7-4.1-6.1-2.5-8 2.4-2.8 7.1.3 8 5.3\"/>\n          <path d=\"M12 12c-2.7 3.2-6.1 4.1-8 2.5-2.8-2.4.3-7.1 5.3-8\"/>\n          <path d=\"M12 12c3.2 2.7 4.1 6.1 2.5 8-2.4 2.8-7.1-.3-8-5.3\"/>\n          <circle cx=\"12\" cy=\"12\" r=\"2.1\" fill=\"currentColor\" stroke=\"none\"/>\n          <circle cx=\"19.9\" cy=\"4.1\" r=\".85\" fill=\"currentColor\" stroke=\"none\"/>\n          <path d=\"M4.7 3.5v3m-1.5-1.5h3M20 19.5v2m-1-1h2\"/>\n        </svg>";
    galaxy.setAttribute('aria-label', 'Galaktika');
    galaxy.setAttribute('title', 'Galaktika');
  }

  const overlay = document.createElement('template');
  overlay.innerHTML = "<button class=\"motion-permission\" id=\"motion-enable\" type=\"button\" hidden aria-label=\"Telefon harakat sensorini yoqish\">\n  <svg viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.7\" stroke-linecap=\"round\" stroke-linejoin=\"round\" aria-hidden=\"true\"><rect x=\"8\" y=\"4\" width=\"8\" height=\"16\" rx=\"2\"/><path d=\"M10.5 17h3M5 8c-1.5 2.4-1.5 5.6 0 8M19 8c1.5 2.4 1.5 5.6 0 8\"/></svg>\n  <span data-motion-label>Harakat sensorini yoqish</span>\n</button><span class=\"visually-hidden\" id=\"motion-status\" role=\"status\" aria-live=\"polite\"></span><dialog class=\"pull-discovery-dialog\" aria-labelledby=\"pull-discovery-title\" aria-describedby=\"pull-discovery-description\">\n  <span class=\"pull-discovery-eyebrow\">DUALIZM · YANGI TAJRIBA</span>\n  <h2 id=\"pull-discovery-title\">Salom, qadrli foydalanuvchi!</h2>\n  <p id=\"pull-discovery-description\">Dasturchi bir kecha xayoliga kelgan g‘oya uchun shu kichik tugma ustida <strong>2 soat</strong> ishladi. Uni to‘liq kashf etish uchun ushbu tugmani bosing va telefoningiz qanday burchakda turgani hamda silkinishini sezishga ruxsat bering.</p>\n  <p>Telefoningizni og‘diring, silkiting yoki simni torting — natijasini o‘zingiz ko‘rasiz.</p>\n  <p class=\"pull-discovery-privacy\">Faqat harakat va qiyalik sensori ishlatiladi. Telefonning haqiqiy balandligi yoki manzili aniqlanmaydi. Sensor ma’lumotlari serverga yuborilmaydi.</p>\n  <div class=\"pull-discovery-actions\">\n    <button type=\"button\" class=\"pull-discovery-allow\">Ruxsat berish va sinash</button>\n    <button type=\"button\" class=\"pull-discovery-later\">Hozir emas</button>\n  </div>\n</dialog>";
  document.body.append(overlay.content);
  const dialog = document.querySelector('.pull-discovery-dialog');
  const consent = dialog.querySelector('.pull-discovery-allow');
  const later = dialog.querySelector('.pull-discovery-later');

      // V1'dagi tema xotirasi va rang almashtirish saqlangan.
      var root = document.documentElement;
      var btn = document.getElementById('theme-toggle');
      var pull = document.getElementById('pull-switch');
      var rope = pull.querySelector('[data-pull-rope]');
      var cordPaths = [
        pull.querySelector('[data-cord-shadow]'),
        pull.querySelector('[data-cord]'),
        pull.querySelector('[data-cord-highlight]'),
        pull.querySelector('[data-cord-hit]')
      ];
      var handle = pull.querySelector('[data-handle]');
      var handleArt = pull.querySelector('[data-handle-art]');
      var motionButton = document.getElementById('motion-enable');
      var motionLabel = motionButton.querySelector('[data-motion-label]');
      var motionStatus = document.getElementById('motion-status');
      var reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

      function store(key, value) {
        try { localStorage.setItem(key, value); } catch (e) {}
      }
      function currentTheme() { return root.dataset.theme === 'dark' ? 'dark' : 'light'; }
      function setTheme(theme) {
        root.dataset.theme = theme;
        store('theme', theme);
        btn.setAttribute('aria-pressed', String(theme === 'dark'));
        pull.dataset.position = theme === 'dark' ? 'on' : 'off';
        window.dispatchEvent(new CustomEvent('themechange', { detail: { theme: theme } }));
      }
      function flipTheme() {
        setTheme(currentTheme() === 'dark' ? 'light' : 'dark');
        pull.classList.add('is-tripped');
        clearTimeout(flipTheme.timeout);
        flipTheme.timeout = setTimeout(function () {
          pull.classList.remove('is-tripped');
        }, 180);
        if (navigator.vibrate) navigator.vibrate(18);
      }
      btn.setAttribute('aria-pressed', String(currentTheme() === 'dark'));
      pull.dataset.position = currentTheme() === 'dark' ? 'on' : 'off';
      // Accessible native button: klik, Enter va Space.
      btn.addEventListener('click', flipTheme);

      // Elastik sim: segmentlar cheklangan darajada cho'ziladi,
      // qo'l qo'yib yuborilgach prujina kabi qaytadi va tebranadi.
      var COUNT = 23;
      var LENGTH = 6.1;
      // Korpus pastki sirtiga nisbatan sim faqat tashqarida (SVG +Y) yashaydi.
      // Anchor: (0,0), socket ichidan keyingi bo'g'inlar y >= 2.5.
      var SOCKET_CLEARANCE = 2.5;
      var stretch = 1;
      var stretchVelocity = 0;
      var requestedStretch = 1;
      var points = Array.from({ length: COUNT }, function (_, i) {
        return { x: 0, y: i * LENGTH, ox: 0, oy: i * LENGTH };
      });
      var dragged = -1;
      var pointerId = null;
      var pressStart = null;
      var target = { x: 0, y: 0 };
      var holdOffset = { x: 0, y: 0 };
      var velocity = { x: 0, y: 0 };
      var lastPointer = null;
      var switchedDuringDrag = false;
      var frameTime = performance.now();

      // Datchik koordinatalarini ekran koordinatalariga o'tkazamiz.
      // iOS akselerometr ishorasi ayrim Android brauzerlarinikiga teskari.
      var isIOS = /iPhone|iPad|iPod/i.test(navigator.userAgent) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
      // Faqat joriy tab sessiyasida ruxsat berilganini eslab qolamiz.
      // Browserning OS darajasidagi ruxsatini bu kalit o'zgartirmaydi.
      var motionSessionKey = 'navbar-motion-approved-v1';
      function getMotionSession() {
        try { return sessionStorage.getItem(motionSessionKey) === '1'; }
        catch (error) { return false; }
      }
      function saveMotionSession(approved) {
        try {
          if (approved) sessionStorage.setItem(motionSessionKey, '1');
          else sessionStorage.removeItem(motionSessionKey);
        } catch (error) {}
      }
      var sensor = {
        enabled: false, received: false, filtered: null, lastRaw: null,
        targetX: 0, targetY: .22, x: 0, y: .22,
        targetScale: .62, scale: .62,
        lastShake: 0
      };
      var clamp = function (v, low, high) { return Math.max(low, Math.min(high, v)); };
      function toScreenAxes(x, y) {
        var angle = Number(screen.orientation && screen.orientation.angle);
        if (!Number.isFinite(angle)) angle = Number(window.orientation) || 0;
        angle = ((angle % 360) + 360) % 360;
        if (angle === 90) return { x: -y, y: x };
        if (angle === 180) return { x: -x, y: -y };
        if (angle === 270) return { x: y, y: -x };
        return { x: x, y: y };
      }
      function onGravity(event) {
        if (document.visibilityState !== 'visible') return;
        var a = event.accelerationIncludingGravity;
        if (!a || ![a.x, a.y, a.z].every(Number.isFinite)) return;
        var sign = isIOS ? -1 : 1;
        var raw = { x: a.x * sign, y: a.y * sign, z: a.z * sign };
        if (!sensor.filtered) sensor.filtered = { x: raw.x, y: raw.y, z: raw.z };
        var smooth = sensor.filtered;
        var delta = {
          x: raw.x - smooth.x, y: raw.y - smooth.y, z: raw.z - smooth.z
        };
        var alpha = .16;
        smooth.x += delta.x * alpha;
        smooth.y += delta.y * alpha;
        smooth.z += delta.z * alpha;
        var len = Math.hypot(smooth.x, smooth.y, smooth.z);
        if (len < 2) return;
        var gravity = toScreenAxes(smooth.x, smooth.y);
        // Brauzer sensorining yonlama o'qi ekrandagi ko'rinishga teskari: X ni teskarilaymiz.
        sensor.targetX = clamp(-gravity.x / len * .27, -.27, .27);
        sensor.targetY = clamp(.095 + gravity.y / len * .19, -.11, .285);

        // Sensor ma'lumotidagi "face-down" z manfiy, "upside-down"
        // esa portret holatda y manfiy. Ikkinchisi ustuvor.
        var faceDown = clamp((-smooth.z / len - .22) / .68, 0, 1);
        var upsideDown = clamp((-smooth.y / len - .48) / .38, 0, 1);
        var scaleFactor = 1 + faceDown * .85;
        scaleFactor += (.50 - scaleFactor) * upsideDown;
        sensor.targetScale = .62 * scaleFactor;

        // Silkitish: gravitatsiyani low-pass orqali chiqarib tashlaymiz,
        // so'ng qisqa mexanik impulsni butun sim bo'ylab uzatamiz.
        var linear = event.acceleration;
        var impulse = linear && [linear.x,linear.y,linear.z].every(Number.isFinite)
          ? { x: linear.x * sign, y: linear.y * sign, z: linear.z * sign }
          : delta;
        var strength = Math.hypot(impulse.x, impulse.y, impulse.z);
        var time = performance.now();
        if (!reducedMotion.matches && strength > 2.6 && time - sensor.lastShake > 75 && dragged < 0) {
          sensor.lastShake = time;
          var screenImpulse = toScreenAxes(impulse.x, impulse.y);
          var wobbleX = clamp(screenImpulse.x * .38 + impulse.z * .17, -6, 6);
          var wobbleY = clamp(screenImpulse.y * .18 + Math.abs(impulse.z) * .10, -4, 4);
          for (var j = 1; j < COUNT; j++) {
            var weight = j / (COUNT - 1);
            points[j].ox -= wobbleX * weight;
            points[j].oy -= wobbleY * weight;
          }
          stretchVelocity += clamp(impulse.z * .0008, -.018, .018);
        }
        sensor.lastRaw = raw;
        if (!sensor.received) {
          sensor.received = true;
          saveMotionSession(true);
          motionButton.hidden = true;
          motionStatus.textContent = 'Telefon harakati sensori faol';
        }
      }
      function startMotion() {
        if (sensor.enabled) return;
        sensor.enabled = true;
        window.addEventListener('devicemotion', onGravity, { passive: true });
        motionStatus.textContent = 'Telefon harakati sensori yoqildi';
        // Agar brauzer sensordan ma'lumot bermasa, qayta urinish mumkin.
        setTimeout(function () {
          if (sensor.enabled && !sensor.received && document.visibilityState === 'visible') {
            // Avval ruxsat berilgan bo'lsa ham browser qayta so'rashi mumkin.
            // Uni chetlab o'tmaymiz: ruxsat tugmasini yana ko'rsatamiz.
            motionButton.hidden = false;
            motionLabel.textContent = 'Harakat sensorini yoqish';
            motionStatus.textContent = 'Brauzer harakat ma’lumotini uzatmayapti';
          }
        }, 2500);
      }
      function enableMotion() {
        if (typeof window.DeviceMotionEvent === 'undefined') {
          motionStatus.textContent = 'Bu brauzerda harakat sensori mavjud emas';
          motionButton.hidden = true;
          return;
        }
        var request = window.DeviceMotionEvent.requestPermission;
        if (typeof request === 'function') {
          // iOS: ruxsat so'rovi aynan foydalanuvchi bosgan paytda chaqiriladi.
          try {
            request.call(window.DeviceMotionEvent).then(function (answer) {
              if (answer === 'granted') {
                saveMotionSession(true);
                motionButton.hidden = true;
                startMotion();
              } else {
                saveMotionSession(false);
                motionButton.hidden = false;
                motionLabel.textContent = 'Harakat sensoriga ruxsat kerak';
                motionStatus.textContent = 'Ruxsat berilmadi';
              }
            }).catch(function () {
              motionLabel.textContent = 'Sensorni yoqib bo‘lmadi';
              motionStatus.textContent = 'Brauzerda harakat sensori cheklangan';
            });
          } catch (error) {
            motionStatus.textContent = 'Sensor ruxsati olinmadi';
          }
        } else startMotion();
      }

      // Hech qanday sensor ma'lumoti foydalanuvchining roziligisiz o'qilmaydi.
      // Oldin shu sessiyada ruxsat berilgan bo'lsa, qayta ochilganda
      // ruxsatni tekshirish uchun event listener bilan urinib ko'ramiz.
      motionButton.addEventListener('click', enableMotion);
      if (typeof window.DeviceMotionEvent !== 'undefined' && window.isSecureContext) {
        if (getMotionSession()) startMotion();
        else motionButton.hidden = false;
      }

      // SVG ichki koordinatalari har qanday oynada client koordinatalariga mos keladi.
      function svgPoint(event) {
        var pt = rope.createSVGPoint();
        pt.x = event.clientX;
        pt.y = event.clientY;
        var matrix = rope.getScreenCTM();
        return matrix ? pt.matrixTransform(matrix.inverse()) : { x: 0, y: 0 };
      }
      function grabIndexFor(position, atHandle) {
        if (atHandle) return COUNT - 1;
        var best = 1;
        var shortest = Infinity;
        // Yaqin segmentni topish: simning o'rtasidan ham tutish mumkin.
        for (var i = 1; i < COUNT; i++) {
          var dx = points[i].x - position.x;
          var dy = points[i].y - position.y;
          var sq = dx * dx + dy * dy;
          if (sq < shortest) { shortest = sq; best = i; }
        }
        return best;
      }
      function pointerTarget(position) {
        var x = position.x + holdOffset.x;
        var y = position.y + holdOffset.y;
        // Elastik chegarasi 28%: simni kuch bilan tortganda uzayadi.
        var maximum = dragged * LENGTH * 1.28;
        var distance = Math.hypot(x, y);
        if (distance > maximum && distance > 0) {
          x = x / distance * maximum;
          y = y / distance * maximum;
        }
        // Ko'rsatkich korpus ortiga o'tsa ham simning ushlangan uchi
        // yuqori qismga kira olmaydi. Radius cheklovini ham saqlaymiz.
        y = Math.max(SOCKET_CLEARANCE, y);
        if (y > maximum) { y = maximum; x = 0; }
        var horizontalLimit = Math.sqrt(Math.max(0, maximum * maximum - y * y));
        x = Math.max(-horizontalLimit, Math.min(horizontalLimit, x));
        target.x = x;
        target.y = y;
        var rest = Math.max(1, dragged * LENGTH);
        requestedStretch = Math.max(1, Math.min(1.28, Math.hypot(x, y) / rest));
      }
      rope.addEventListener('pointerdown', function (event) {
        if (pointerId !== null || (event.pointerType === 'mouse' && event.button !== 0)) return;
        var hit = event.target.closest('[data-rope-grab]');
        if (!hit) return;
        event.preventDefault();
        event.stopPropagation();
        var local = svgPoint(event);
        dragged = grabIndexFor(local, hit.dataset.ropeGrab === 'handle');
        pointerId = event.pointerId;
        holdOffset = {
          x: points[dragged].x - local.x,
          y: points[dragged].y - local.y
        };
        pressStart = { x: event.clientX, y: event.clientY };
        lastPointer = { x: local.x, y: local.y };
        velocity = { x: 0, y: 0 };
        switchedDuringDrag = false;
        pointerTarget(local);
        pull.classList.add('is-grabbing');
        rope.setPointerCapture(event.pointerId);
      });
      rope.addEventListener('pointermove', function (event) {
        if (event.pointerId !== pointerId || dragged < 0) return;
        event.preventDefault();
        var local = svgPoint(event);
        velocity.x = Math.max(-18, Math.min(18, local.x - lastPointer.x));
        velocity.y = Math.max(-18, Math.min(18, local.y - lastPointer.y));
        lastPointer = local;
        pointerTarget(local);
        // Istalgan yo'nalishga tortish yoqib/o'chirishga yetarli:
        // tortish paytidagi bosib o'tilgan yo'l o'lchanadi, faqat pastga emas.
        var pulled = Math.hypot(event.clientX - pressStart.x, event.clientY - pressStart.y);
        if (!switchedDuringDrag && pulled >= 36) {
          switchedDuringDrag = true; // bitta ushlashda faqat bitta klik
          flipTheme();
        }
      });
      function release(event) {
        if (event.pointerId !== pointerId) return;
        if (dragged >= 0) {
          // Qo'l qo'yib yuborgandagi tezlik simda qoladi va tebranadi.
          points[dragged].ox = points[dragged].x - velocity.x * 0.5;
          points[dragged].oy = points[dragged].y - velocity.y * 0.5;
        }
        dragged = -1;
        requestedStretch = 1;
        pointerId = null;
        pressStart = null;
        pull.classList.remove('is-grabbing');
        if (rope.hasPointerCapture(event.pointerId)) rope.releasePointerCapture(event.pointerId);
      }
      rope.addEventListener('pointerup', release);
      rope.addEventListener('pointercancel', release);
      rope.addEventListener('lostpointercapture', function () {
        pointerId = null;
        dragged = -1;
        requestedStretch = 1;
        pull.classList.remove('is-grabbing');
      });

      // Qattiq to'siq: simning hech bir fizik bo'g'ini rozetka korpusi
      // joylashgan y<0 hududga o'tolmaydi (telefon teskari tursa ham).
      function collideWithFixture() {
        for (var i = 1; i < COUNT; i++) {
          var p = points[i];
          if (p.y < SOCKET_CLEARANCE) {
            p.y = SOCKET_CLEARANCE;
            // To'qnashuvda yuqoriga yo'nalgan tezlikni yutamiz.
            // Tangensial (chap/o'ng) harakatni yo'qotmaymiz.
            if (p.oy > p.y) p.oy = p.y;
          }
        }
      }
      var handleTilt = 0;
      function shape() {
        // Quadratic midpoint spline: qattiq zigzag emas, egiluvchan sim.
        var d = 'M ' + points[0].x.toFixed(2) + ' ' + points[0].y.toFixed(2);
        for (var i = 1; i < COUNT - 1; i++) {
          var next = points[i + 1];
          d += ' Q ' + points[i].x.toFixed(2) + ' ' + points[i].y.toFixed(2)
             + ' ' + ((points[i].x + next.x) / 2).toFixed(2)
             + ' ' + ((points[i].y + next.y) / 2).toFixed(2);
        }
        var end = points[COUNT - 1];
        d += ' L ' + end.x.toFixed(2) + ' ' + end.y.toFixed(2);
        cordPaths.forEach(function (path) { path.setAttribute('d', d); });
        var before = points[COUNT - 2];
        // Dasta endi erkin 360° aylanmaydi: gravitatsiya bilan tik turadi,
        // faqat simning so‘nggi qismi bo‘ylab yengil og‘adi (maks. ±12°).
        var ropeAngle = Math.atan2(end.x - before.x, end.y - before.y) * 180 / Math.PI;
        var tilt = Math.max(-12, Math.min(12, ropeAngle * 0.25));
        handleTilt += (tilt - handleTilt) * 0.18;
        handle.setAttribute('transform', 'translate(' + end.x.toFixed(2) + ' ' + end.y.toFixed(2) + ') rotate(' + handleTilt.toFixed(2) + ')');
        // Head visual o'lchami qurilmaning fazodagi holatiga qarab o'zgaradi;
        // ko'rinmas sensorli ushlash maydoni esa o'z o'lchamida qoladi.
        sensor.scale += (sensor.targetScale - sensor.scale) * (reducedMotion.matches ? 1 : .105);
        handleArt.setAttribute('transform', 'scale(' + sensor.scale.toFixed(3) + ')');
      }
      function animate(now) {
        var dt = Math.max(0.5, Math.min(1.65, (now - frameTime) / 16.67));
        frameTime = now;
        // Hooke'ga yaqin spring + damping: kuchli tortishda cho'zilish,
        // qo'yib yuborilganda kichik overshoot va tabiiy qaytish.
        var stiffness = reducedMotion.matches ? 0.26 : 0.105;
        var springDamping = reducedMotion.matches ? 0.52 : 0.89;
        stretchVelocity = (stretchVelocity + (requestedStretch - stretch) * stiffness * dt) * Math.pow(springDamping, dt);
        stretch = Math.max(0.965, Math.min(1.29, stretch + stretchVelocity * dt));
        var segmentLength = LENGTH * stretch;
        var damping = Math.pow(reducedMotion.matches ? 0.48 : 0.987, dt);
        // Telefon qiyaligi simga haqiqiy yonlama gravitatsiya kuchi beradi.
        // Sensor ishlamasa eski .22 gravitatsiya o'zgarishsiz qoladi.
        sensor.x += (sensor.targetX - sensor.x) * Math.min(.3, .13 * dt);
        sensor.y += (sensor.targetY - sensor.y) * Math.min(.3, .13 * dt);
        for (var i = 1; i < COUNT; i++) {
          var p = points[i];
          var vx = (p.x - p.ox) * damping;
          var vy = (p.y - p.oy) * damping;
          p.ox = p.x;
          p.oy = p.y;
          var influence = i / (COUNT - 1);
          p.x += vx + sensor.x * influence * dt * dt;
          p.y += vy + sensor.y * dt * dt;
        }

        for (var iteration = 0; iteration < 12; iteration++) {
          points[0].x = 0;
          points[0].y = 0;
          if (dragged > 0) {
            points[dragged].x = target.x;
            points[dragged].y = target.y;
          }
          for (var j = 1; j < COUNT; j++) {
            var a = points[j - 1];
            var b = points[j];
            var dx = b.x - a.x;
            var dy = b.y - a.y;
            var distance = Math.hypot(dx, dy) || 0.001;
            var correction = (distance - segmentLength) / distance;
            if (j - 1 === 0 || j - 1 === dragged) {
              b.x -= dx * correction;
              b.y -= dy * correction;
            } else if (j === dragged) {
              a.x += dx * correction;
              a.y += dy * correction;
            } else {
              a.x += dx * correction * 0.5;
              a.y += dy * correction * 0.5;
              b.x -= dx * correction * 0.5;
              b.y -= dy * correction * 0.5;
            }
          }
          // Har iteratsiyada collision: uzunlik constraint'i nuqtani
          // korpus ichiga qaytarib yubormaydi.
          collideWithFixture();
        }
        points[0].x = 0;
        points[0].y = 0;
        if (dragged > 0) {
          points[dragged].x = target.x;
          points[dragged].y = target.y;
        }
        collideWithFixture();
        shape();
        requestAnimationFrame(animate);
      }
      shape();
      requestAnimationFrame(animate);


  const introKey = 'navbar-pull-intro-shown-v1';
  function storeIntroSeen() {
    try { sessionStorage.setItem(introKey, '1'); } catch (error) {}
  }
  function alreadyShown() {
    try { return sessionStorage.getItem(introKey) === '1'; }
    catch (error) { return false; }
  }
  consent.addEventListener('click', function () {
    storeIntroSeen();
    dialog.close();
    // Direct call within a real click keeps iOS user activation intact.
    if (typeof window.DeviceMotionEvent === 'undefined') {
      btn.focus();
      return;
    }
    enableMotion();
  });
  later.addEventListener('click', function () {
    storeIntroSeen();
    dialog.close();
  });
  dialog.addEventListener('close', storeIntroSeen);
  if (!alreadyShown()) {
    // The module mounts only after window.load; wait for fonts as well.
    Promise.all([window.DNIntro?.ready, document.fonts?.ready]).then(function () {
      function openAfterIntro() {
        if (!dialog.isConnected || dialog.open || alreadyShown()) return;
        if (document.getElementById('ds-loader') || document.documentElement.hasAttribute('data-intro-pending')) {
          setTimeout(openAfterIntro, 100);
          return;
        }
        if (document.querySelector('.dn-welcome-overlay, dialog[open]')) {
          setTimeout(openAfterIntro, 200);
          return;
        }
        try {
          dialog.showModal();
          // Birinchi ko'rinishning o'zidayoq belgilanadi. Aks holda foydalanuvchi
          // dialogni yopmasdan navigatsiya qilsa, keyingi sahifada yana chiqadi.
          storeIntroSeen();
        } catch (error) { /* browsers without native dialog still have the switch */ }
      }
      openAfterIntro();
    });
  }
}

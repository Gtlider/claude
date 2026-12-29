import { spawn } from 'node:child_process';
import { existsSync, mkdtempSync, readFileSync, realpathSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, sep } from 'node:path';

const chromePath = process.env.CHROME_PATH || 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const profile = mkdtempSync(join(tmpdir(), 'dn-v2-cdp-'));
const chrome = spawn(chromePath, [
  '--headless=new', ...(process.argv.includes('--intro-regression') ? ['--enable-unsafe-swiftshader', '--use-gl=angle', '--use-angle=swiftshader'] : ['--disable-gpu']), '--no-first-run', '--remote-debugging-port=0',
  '--remote-allow-origins=*', `--user-data-dir=${profile}`, 'about:blank',
], { stdio: 'ignore', windowsHide: true });

const pause = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
let ws;

try {
  const portFile = join(profile, 'DevToolsActivePort');
  for (let i = 0; i < 100 && !existsSync(portFile); i++) await pause(100);
  if (!existsSync(portFile)) throw new Error('Chrome DevTools port did not start');
  const [port] = readFileSync(portFile, 'utf8').split('\n');
  const tab = await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, { method: 'PUT' }).then((r) => r.json());
  ws = new WebSocket(tab.webSocketDebuggerUrl);
  await new Promise((resolve, reject) => {
    ws.addEventListener('open', resolve, { once: true });
    ws.addEventListener('error', reject, { once: true });
  });

  let nextId = 1;
  const pending = new Map();
  ws.addEventListener('message', (event) => {
    const reply = JSON.parse(event.data);
    if (!reply.id || !pending.has(reply.id)) return;
    const { resolve, reject } = pending.get(reply.id);
    pending.delete(reply.id);
    reply.error ? reject(new Error(reply.error.message)) : resolve(reply.result);
  });
  const send = (method, params = {}) => new Promise((resolve, reject) => {
    const id = nextId++;
    pending.set(id, { resolve, reject });
    ws.send(JSON.stringify({ id, method, params }));
  });

  await send('Page.enable');
  if (process.argv.includes('--intro-regression')) {
    await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 844, deviceScaleFactor: 1, mobile: true });
    await send('Page.addScriptToEvaluateOnNewDocument', { source: `
      window.introProof = { seen: false, overlap: false, after: false };
      function sample() {
        const loader = document.getElementById('ds-loader');
        const pending = document.documentElement?.hasAttribute('data-intro-pending');
        const dialog = document.querySelector('.pull-discovery-dialog[open], .dn-welcome-overlay');
        if (loader) window.introProof.seen = true;
        if ((loader || pending) && dialog) window.introProof.overlap = true;
        if (!loader && !pending && document.querySelector('.pull-discovery-dialog[open]')) window.introProof.after = true;
        requestAnimationFrame(sample);
      }
      requestAnimationFrame(sample);
    ` });
    const origin = process.env.INTRO_TEST_ORIGIN || 'https://dnorqobulov.uz';
    await send('Page.navigate', { url: origin + '/?intro=1&regression=' + Date.now() });
    let proof;
    for (let i = 0; i < 180; i++) {
      const result = await send('Runtime.evaluate', { expression: 'window.introProof', returnByValue: true });
      proof = result.result.value;
      if (proof?.overlap) throw new Error('Intro and dialog overlapped');
      if (proof?.seen && proof?.after) break;
      // A campaign dialog may be queued ahead of the sensor dialog; dismiss it only after intro.
      await send('Runtime.evaluate', { expression: "if (!document.getElementById('ds-loader') && !document.documentElement.hasAttribute('data-intro-pending')) document.querySelector('.dn-welcome-close')?.click()" });
      await pause(200);
    }
    if (!proof?.seen || !proof?.after || proof.overlap) throw new Error('Intro sequencing not verified: ' + JSON.stringify(proof));
    console.log('LIVE_MOBILE_INTRO_DIALOG_ORDER_OK', JSON.stringify(proof));
  } else if (process.argv.includes('--capture-quiz')) {
    await send('Emulation.setDeviceMetricsOverride', { width: 1280, height: 800, deviceScaleFactor: 1, mobile: false });
    await send('Page.navigate', { url: 'https://quiz.dnorqobulov.uz/' });
    let ready = false;
    for (let i = 0; i < 100; i++) {
      const check = await send('Runtime.evaluate', {
        expression: "document.querySelector('#quizScreen')?.classList.contains('active') === true",
        returnByValue: true,
      });
      if (check.result.value === true) { ready = true; break; }
      await pause(200);
    }
    if (!ready) throw new Error('Quiz demo did not reach its interactive screen');
    const shot = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
    writeFileSync(join('public', 'assets', 'quiz-demo.png'), Buffer.from(shot.data, 'base64'));
    console.log('Captured verified live quiz demo.');
  } else {
  const cases = process.argv.includes('--home-visual') ? [
    ['mobile-home', 390, 844, '/?theme=dark'],
    ['mobile-resume', 390, 844, '/rezyume?theme=dark'],
    ['mobile-read', 390, 844, '/read?theme=dark'],
    ['desktop-home', 1440, 900, '/?theme=dark'],
    ['desktop-resume', 1440, 900, '/rezyume?theme=dark'],
    ['desktop-read', 1440, 900, '/read?theme=dark'],
    ['mobile-small-blog-noir', 320, 760, '/blog?theme=light'],
    ['mobile-blog-noir', 390, 844, '/blog?theme=light'],
    ['desktop-blog-noir', 1440, 900, '/blog?theme=dark'],
    ['mobile-article', 390, 844, '/blog/vatanparvarlik-mehnat-migratsiyasi-va-munosib-ish?theme=dark'],
    ['desktop-article', 1440, 900, '/blog/vatanparvarlik-mehnat-migratsiyasi-va-munosib-ish?theme=dark'],
  ] : [
    ['mobile-home', 390, 844, '/?theme=dark'],
    ['mobile-projects', 390, 844, '/projects?theme=dark'],
    ['mobile-project', 390, 844, '/project/quiz-platform?theme=dark'],
    ['mobile-coding', 390, 844, '/coding?theme=dark'],
    ['mobile-blog', 390, 844, '/blog?theme=dark'],
    ['mobile-about', 390, 844, '/about?theme=dark'],
    ['desktop-home', 1440, 900, '/?theme=dark'],
    ['desktop-projects', 1440, 900, '/projects?theme=dark'],
  ];
  for (const [label, width, height, route] of cases) {
    await send('Emulation.setDeviceMetricsOverride', { width, height, deviceScaleFactor: 1, mobile: label.startsWith('mobile') });
    await send('Page.navigate', { url: `http://127.0.0.1:8000${route}` });
    let ready = false;
    for (let i = 0; i < 50; i++) {
      const check = await send('Runtime.evaluate', {
        expression: "document.readyState === 'complete' && !!document.querySelector('h1')",
        returnByValue: true,
      });
      if (check.result.value === true) { ready = true; break; }
      await pause(200);
    }
    if (!ready) throw new Error(`${label} page did not load`);
    const data = await send('Runtime.evaluate', {
      expression: `JSON.stringify({innerWidth, scrollWidth:document.documentElement.scrollWidth, mainWidth:document.querySelector('main').getBoundingClientRect().width, titleRight:document.querySelector('h1').getBoundingClientRect().right, ctaRight:document.querySelector('.hero-cta')?.getBoundingClientRect().right || 0})`,
      returnByValue: true,
    });
    const metrics = JSON.parse(data.result.value);
    // Track TTFB vs DOM readiness vs full load, including the two routes
    // reported slow by users. This is an observation, not a brittle hard limit.
    if (label.endsWith('resume') || label.endsWith('read')) {
      const timingResult = await send('Runtime.evaluate', {
        expression: `JSON.stringify((() => {
          const n = performance.getEntriesByType('navigation')[0];
          return n ? {
            ttfbMs: Math.round(n.responseStart - n.startTime),
            domReadyMs: Math.round(n.domContentLoadedEventEnd - n.startTime),
            loadedMs: Math.round(n.loadEventEnd - n.startTime),
            fontsBlocking: !!document.querySelector('head > link[rel="stylesheet"][href*="fonts.googleapis.com"]:not([data-dualizm-fonts])'),
            fontsDeferred: !!document.querySelector('script') &&
              [...document.querySelectorAll('script')].some(x => x.textContent.includes('requestFonts'))
          } : null;
        })())`,
        returnByValue: true,
      });
      const timing = JSON.parse(timingResult.result.value);
      console.log('navigation timing', label, timing);
      if (!timing || timing.fontsBlocking || !timing.fontsDeferred) {
        throw new Error('External fonts are blocking the initial render on ' + label);
      }
    }
    // All viewports: the navigation remains vertical and anchored to the right.
    // Mobile alone moves it to the lower-right corner and shrinks the buttons.
    const dockCheck = await send('Runtime.evaluate', {
      expression: `JSON.stringify((() => {
        const dock = document.querySelector('[data-dock]');
        const toggle = dock?.querySelector('.dock-toggle');
        const item = dock?.querySelector('.icon-content a');
        const label = dock?.querySelector('.icon-content .label');
        if (!dock || !toggle || !item || !label) return { error: 'dock missing' };
        const r = dock.getBoundingClientRect();
        const style = getComputedStyle(dock);
        const buttonWidth = item.getBoundingClientRect().width;
        toggle.click();
        const expanded = dock.classList.contains('open') &&
          toggle.getAttribute('aria-expanded') === 'true' &&
          getComputedStyle(label).display !== 'none';
        toggle.click();
        return {
          left: r.left, right: r.right, top: r.top, bottom: r.bottom,
          centerY: (r.top + r.bottom) / 2,
          direction: style.flexDirection,
          listDirection: getComputedStyle(dock.querySelector('ul')).flexDirection,
          toggleVisible: getComputedStyle(toggle).display !== 'none',
          buttonWidth,
          expanded,
          collapsed: !dock.classList.contains('open') && toggle.getAttribute('aria-expanded') === 'false'
        };
      })())`,
      returnByValue: true,
    });
    const dockUI = JSON.parse(dockCheck.result.value);
    const mobileDock = width <= 720;
    if (dockUI.error || dockUI.direction !== 'column' || dockUI.listDirection !== 'column' ||
        !dockUI.toggleVisible || !dockUI.expanded || !dockUI.collapsed ||
        (mobileDock && (dockUI.left < width * 0.55 || dockUI.right > width - 3 ||
          dockUI.bottom > height - 2 || height - dockUI.bottom > 65 ||
          dockUI.top < height * 0.35 || dockUI.buttonWidth > 42)) ||
        (!mobileDock && (Math.abs(dockUI.centerY - height / 2) > 6 ||
          dockUI.right < width - 25 || dockUI.right > width + 1 ||
          dockUI.buttonWidth < 43 || dockUI.buttonWidth > 90))) {
      throw new Error(`Responsive right-side dock regression on ${label}: ${JSON.stringify(dockUI)}`);
    }
    console.log('responsive dock', label, dockUI);
    const shot = await send('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
    writeFileSync(join('storage', `v2-cdp-${label}.png`), Buffer.from(shot.data, 'base64'));
    console.log(label, metrics);
    if (label.endsWith('home')) {
      const navigation = await send('Runtime.evaluate', {
        expression: "JSON.stringify({projectUrl:document.querySelector('.hero-cta a')?.getAttribute('href'),blog:!!document.querySelector('a[href=\"/blog\"]'),coding:!!document.querySelector('a[href=\"/coding\"]'),rails:document.querySelectorAll('[data-showcase-rail]').length})",
        returnByValue: true,
      });
      const links = JSON.parse(navigation.result.value);
      if (links.projectUrl !== '/projects' || !links.blog || !links.coding) {
        throw new Error('Homepage navigation links are missing or fragment-only');
      }
      console.log('home navigation & showcase rails', links);
      const visual = await send('Runtime.evaluate', {
        expression: `JSON.stringify((() => {
          const rail = document.querySelector('[data-showcase-rail]');
          const track = rail?.querySelector('[data-rail-track]');
          const card = rail?.querySelector('.showcase-card');
          const visual = rail?.querySelector('.showcase-visual');
          const dock = document.querySelector('.dock-nav');
          const trackStyle = track ? getComputedStyle(track) : null;
          return {
            stylesheet: !![...document.styleSheets].find(x => x.href?.includes('showcase-layout-v2.css')),
            railCount: document.querySelectorAll('[data-showcase-rail]').length,
            trackDisplay: trackStyle?.display,
            trackScrollSnap: trackStyle?.scrollSnapType,
            cardWidth: card?.getBoundingClientRect().width,
            visualHeight: visual?.getBoundingClientRect().height,
            dockTop: dock?.getBoundingClientRect().top,
            dockRight: dock?.getBoundingClientRect().right,
            overflow: document.documentElement.scrollWidth > innerWidth + 1
          };
        })())`,
        returnByValue: true,
      });
      const ui = JSON.parse(visual.result.value);
      console.log('home computed style', label, ui);
      if (!ui.stylesheet || ui.railCount < 1 || ui.trackDisplay !== 'flex' ||
          !ui.trackScrollSnap?.includes('mandatory') ||
          !ui.cardWidth || ui.cardWidth > 345 ||
          !ui.visualHeight || ui.visualHeight > 190 || ui.overflow ||
          (width <= 720 && (ui.dockTop < height * 0.55 || ui.dockRight > width + 2))) {
        throw new Error(`Home CSS regression on ${label}: ${JSON.stringify(ui)}`);
      }
    }
    if (label.endsWith('article')) {
      const quoteTest = await send('Runtime.evaluate', {
        expression: `new Promise((resolve) => {
          const p = document.querySelector('.content-body > p');
          const selection = getSelection();
          if (!p || !selection) return resolve(JSON.stringify({ error: 'missing content or selection' }));
          const range = document.createRange();
          range.selectNodeContents(p);
          selection.removeAllRanges();
          selection.addRange(range);
          document.dispatchEvent(new Event('selectionchange'));
          const started = performance.now();
          const finish = (shown) => {
            const dialog = document.querySelector('dialog.comments-dialog');
            const quote = dialog?.querySelector('.comment-selected-quote')?.textContent || '';
            if (shown && (!dialog?.open || !quote) && performance.now() - started < 6500) {
              setTimeout(() => finish(shown), 70);
              return;
            }
            resolve(JSON.stringify({
              shown,
              modalOpen: !!dialog?.open,
              quoted: quote.startsWith('“') && quote.length > 10,
              progress: !!document.querySelector('[data-blog-progress]'),
              prompt: !!document.querySelector('.blog-dialogue-prompt')
            }));
          };
          const awaitToolbar = () => {
            const tool = document.querySelector('[data-selection-comment]');
            if (tool && !tool.hidden) {
              tool.click();
              finish(true);
            } else if (performance.now() - started < 6500) {
              setTimeout(awaitToolbar, 70);
            } else {
              finish(false);
            }
          };
          awaitToolbar();
        })`,
        awaitPromise: true,
        returnByValue: true,
      });
      const result = JSON.parse(quoteTest.result.value);
      console.log('blog discussion interaction', label, result);
      if (!result.shown || !result.modalOpen || !result.quoted || !result.progress || !result.prompt) {
        throw new Error(`Blog conversation UI regression: ${JSON.stringify(result)}`);
      }
    }
    if (label.endsWith('resume')) {
      const expResult = await send('Runtime.evaluate', {
        expression: `new Promise(resolve => {
          const stage = document.querySelector('[data-resume-experience]');
          if (!stage) return resolve(JSON.stringify({ error: 'missing experience' }));
          stage.scrollIntoView({ behavior: 'instant', block: 'start' });
          const started = performance.now();
          const check = () => {
            if (stage.dataset.ready === 'true' || performance.now() - started > 6500) {
              const fallback = stage.querySelector('[data-resume-fallback]');
              const cases = document.querySelectorAll('[data-resume-case]').length;
              const print = !!document.querySelector('[data-resume-print]');
              const canvas = !!stage.querySelector('[data-resume-book-canvas]');
              const css = !!document.querySelector('link[data-resume-experience-css]');
              const actual = {
                loaded: stage.dataset.ready === 'true',
                fallback: fallback?.children.length,
                cases, print, canvas, css,
                engine: stage.dataset.engine || 'pending',
                overflow: document.documentElement.scrollWidth > innerWidth + 1
              };
              return resolve(JSON.stringify(actual));
            }
            setTimeout(check, 65);
          };
          check();
        })`,
        awaitPromise: true,
        returnByValue: true,
      });
      const experience = JSON.parse(expResult.result.value);
      console.log('resume experience', label, experience);
      if (!experience.loaded || experience.fallback !== 2 || !experience.print ||
          !experience.canvas || !experience.css || experience.overflow) {
        throw new Error(`Resume 3D progressive enhancement regression: ${JSON.stringify(experience)}`);
      }
    }
    if (label.endsWith('blog-noir')) {
      const result = await send('Runtime.evaluate', {
        expression: `JSON.stringify((() => {
          const cards = [...document.querySelectorAll('[data-noir-card]')];
          const first = cards[0];
          const title = first?.querySelector('h2');
          const rect = first?.getBoundingClientRect();
          const wave = first?.querySelector('.noir-card-wave');
          const stylesheet = [...document.styleSheets].some(x => x.href?.includes('blog-noir.css'));
          const bg = first ? getComputedStyle(first).backgroundImage : '';
          return {
            count: cards.length,
            stylesheet,
            js: !!document.querySelector('script[src*="blog-noir.js"]'),
            hasWave: !!wave && wave.children.length === 12,
            cta: !!first?.querySelector('a.noir-card-open[href^="/blog/"]'),
            discuss: !!first?.querySelector('a.noir-card-discuss[href$="#comments"]'),
            width: rect?.width || 0,
            titleWidth: title?.getBoundingClientRect().width || 0,
            template: getComputedStyle(document.querySelector('.noir-blog-list')).gridTemplateColumns,
            bg,
            overflow: document.documentElement.scrollWidth > innerWidth + 1
          };
        })())`,
        returnByValue: true,
      });
      const noir = JSON.parse(result.result.value);
      console.log('Noir blog cards', label, noir);
      if (!noir.count || !noir.stylesheet || !noir.js || !noir.hasWave ||
          !noir.cta || !noir.discuss || !noir.width || !noir.titleWidth ||
          !noir.bg.includes('gradient') || noir.overflow ||
          (width <= 900 && noir.template.trim().split(' ').length !== 1)) {
        throw new Error(`Noir blog regression: ${JSON.stringify(noir)}`);
      }
    }
    if (metrics.innerWidth !== width || metrics.scrollWidth > width + 1 || metrics.mainWidth > width + 1 || metrics.titleRight > width + 1 || metrics.ctaRight > width + 1) {
      process.exitCode = 1;
    }
  }
  }
} finally {
  ws?.close();
  chrome.kill();
  await new Promise((resolve) => {
    if (chrome.exitCode !== null) return resolve();
    chrome.once('exit', resolve);
    setTimeout(resolve, 3000);
  });
  await pause(500);
  const resolved = realpathSync(profile);
  const tempRoot = realpathSync(tmpdir()) + sep;
  if (resolved.startsWith(tempRoot)) {
    try { rmSync(resolved, { recursive: true, force: true, maxRetries: 10, retryDelay: 300 }); }
    catch { console.warn(`Chrome profile remains at ${resolved}`); }
  }
}

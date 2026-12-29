import { spawn } from 'node:child_process';
import { existsSync, mkdtempSync, readFileSync, realpathSync, rmSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, sep } from 'node:path';

const chromePath = process.env.CHROME_PATH || '/usr/bin/google-chrome';
const profile = mkdtempSync(join(tmpdir(), 'dn-logs-visual-'));
const chrome = spawn(chromePath, [
  '--headless=new', '--disable-gpu', '--no-first-run', '--remote-debugging-port=0',
  '--remote-allow-origins=*', `--user-data-dir=${profile}`, 'about:blank',
], { stdio: 'ignore', windowsHide: true });

const sleep = (ms) => new Promise(resolve => setTimeout(resolve, ms));
let ws;
try {
  const portFile = join(profile, 'DevToolsActivePort');
  for (let i = 0; i < 100 && !existsSync(portFile); i++) await sleep(100);
  if (!existsSync(portFile)) throw new Error('Chrome CDP did not start');
  const [port] = readFileSync(portFile, 'utf8').split('\n');
  const tab = await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, { method: 'PUT' }).then(r => r.json());
  ws = new WebSocket(tab.webSocketDebuggerUrl);
  await new Promise((resolve, reject) => {
    ws.addEventListener('open', resolve, { once: true });
    ws.addEventListener('error', reject, { once: true });
  });

  let id = 1;
  const pending = new Map();
  ws.addEventListener('message', event => {
    const data = JSON.parse(event.data);
    if (!data.id || !pending.has(data.id)) return;
    const { resolve, reject } = pending.get(data.id);
    pending.delete(data.id);
    data.error ? reject(new Error(data.error.message)) : resolve(data.result);
  });
  const send = (method, params = {}) => new Promise((resolve, reject) => {
    const next = id++;
    pending.set(next, { resolve, reject });
    ws.send(JSON.stringify({ id: next, method, params }));
  });
  await send('Page.enable');

  for (const [width, height] of [[320, 720], [390, 844], [1440, 900]]) {
    await send('Emulation.setDeviceMetricsOverride', {
      width, height, deviceScaleFactor: 1, mobile: width < 720,
    });
    await send('Page.navigate', { url: 'http://127.0.0.1:8000/_logsdash-browser-fixture.html' });
    let ready = false;
    for (let i = 0; i < 60; i++) {
      const r = await send('Runtime.evaluate', {
        expression: "document.readyState === 'complete' && document.querySelector('[data-ld-zone]')?.textContent.includes('Qurilmangiz vaqti:')",
        returnByValue: true,
      });
      if (r.result.value === true) { ready = true; break; }
      await sleep(150);
    }
    if (!ready) throw new Error(`LogsDash script failed to load at ${width}px`);
    await send('Runtime.evaluate', {
      expression: 'window.scrollTo(0, document.documentElement.scrollHeight); true',
      returnByValue: true,
    });
    await sleep(150);
    const r = await send('Runtime.evaluate', {
      expression: `JSON.stringify((() => {
        const header = document.querySelector('.admin-top');
        const nav = document.querySelector('.admin-nav');
        const firstTime = document.querySelector('#memory td:nth-child(3) time[data-local-time]');
        const firstMemory = document.querySelector('#memory td:nth-child(3)');
        const path = document.querySelector('#memory tbody tr:nth-child(2) td:nth-child(3)');
        const selected = nav.querySelector('a[aria-current="page"]');
        const navBounds = nav.getBoundingClientRect();
        const selectedBounds = selected?.getBoundingClientRect();
        const clockWidget = document.querySelector('[data-footer-widget]');
        const clockToggle = clockWidget?.querySelector('[data-clock-toggle]');
        const clockDetail = clockWidget?.querySelector('[data-clock-detail]');
        const collapsedHeight = clockWidget?.getBoundingClientRect().height || 0;
        const initiallyClosed = !!clockDetail?.hidden && clockToggle?.getAttribute('aria-expanded') === 'false';
        clockToggle?.click();
        const opensOnClick = clockDetail?.hidden === false && clockToggle?.getAttribute('aria-expanded') === 'true';
        clockToggle?.click();
        const closesOnClick = clockDetail?.hidden === true && clockToggle?.getAttribute('aria-expanded') === 'false';
        const box = header.getBoundingClientRect();
        const style = getComputedStyle(header);
        return {
          viewport: innerWidth,
          scrollY, docHeight: document.documentElement.scrollHeight,
          headerTop: box.top, headerBottom: box.bottom, headerHeight: box.height,
          sticky: style.position === 'sticky',
          navbarVisible: nav.getBoundingClientRect().top < innerHeight,
          selectedTabVisible: !!selectedBounds && selected.getAttribute('href') === '/admin/logsdash' && selectedBounds.left >= navBounds.left - 3 && selectedBounds.right <= navBounds.right + 3,
          tashkentClock: document.querySelector('[data-footer-clock="tashkent"]')?.textContent || '',
          localClock: document.querySelector('[data-footer-clock="local"]')?.textContent || '',
          timezone: document.querySelector('[data-footer-timezone]')?.textContent || '',
          date: document.querySelector('[data-footer-date="local"]')?.textContent || '',
          clockHeight: collapsedHeight,
          cardCount: document.querySelectorAll('.footer-clock-card').length,
          clockInteractive: initiallyClosed && opensOnClick && closesOnClick,
          clockDisplay: getComputedStyle(clockWidget).display,
          mobileNavScrollable: nav.scrollWidth > nav.clientWidth,
          convertedValue: firstTime?.textContent || '',
          firstMemory: firstMemory?.textContent?.trim() || '',
          rawIsoPresent: firstMemory?.textContent?.includes('2026-10-23T') || false,
          pathPreserved: path?.textContent?.includes('/blog/qoriqchini-kim-qoriqlaydi'),
          overflow: document.documentElement.scrollWidth > innerWidth + 1,
        };
      })())`,
      returnByValue: true,
    });
    const v = JSON.parse(r.result.value);
    console.log('LogsDash sticky/mobile', width, v);
    if (!v.sticky || v.scrollY < height || v.headerTop < -3 || v.headerTop > 35 ||
        !v.navbarVisible || !v.selectedTabVisible || v.rawIsoPresent || !v.convertedValue || !v.pathPreserved ||
        v.overflow || !/^\d{2}:\d{2}$/.test(v.tashkentClock) ||
        !/^\d{2}:\d{2}$/.test(v.localClock) || !v.timezone ||
        !/^\d{1,2}-[a-z]+, [a-z]+ · \d{4}$/.test(v.date) ||
        v.cardCount !== 0 || !v.clockInteractive || v.clockHeight > 36 || v.clockHeight < 20 ||
        (width < 720 && v.headerHeight > 115) ||
        (width < 720 && !v.mobileNavScrollable)) {
      throw new Error(`LogsDash regression at ${width}px: ${JSON.stringify(v)}`);
    }
  }
} finally {
  ws?.close();
  chrome.kill();
  await new Promise(resolve => {
    if (chrome.exitCode !== null) return resolve();
    chrome.once('exit', resolve);
    setTimeout(resolve, 3000);
  });
  const resolved = realpathSync(profile);
  if (resolved.startsWith(realpathSync(tmpdir()) + sep)) {
    try { rmSync(resolved, { recursive: true, force: true, maxRetries: 10, retryDelay: 300 }); }
    catch { /* CI cleans up */ }
  }
}

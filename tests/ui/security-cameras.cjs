// UI and real HLS decoding with synthetic cameras; never contacts a DVR/database.
const { chromium, expect } = require('@playwright/test');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '../..');
const runtime = path.join(root, 'tools/runtime');
const assets = new Map([
  ['/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css', 'bootstrap-security.min.css'],
  ['/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js', 'bootstrap-security.bundle.min.js'],
  ['/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css', 'bootstrap-security-icons.css'],
  ['/npm/bootstrap-icons@1.11.3/font/fonts/bootstrap-icons.woff2', 'bootstrap-security-icons.woff2'],
  ['/npm/hls.js@1.6.13/dist/hls.min.js', 'hls-security.min.js'],
]);
(async () => {
  const browser = await chromium.launch(process.env.UI_BROWSER_CHANNEL ? { channel: process.env.UI_BROWSER_CHANNEL } : {});
  try {
    const context = await browser.newContext();
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    let scenario = '', broken = false;
    await page.route('**/*', async route => {
      const url = new URL(route.request().url());
      if (url.hostname === 'cdn.jsdelivr.net') {
        const file = assets.get(url.pathname);
        return file && fs.existsSync(path.join(runtime, file)) ? route.fulfill({ path: path.join(runtime, file) }) : route.continue();
      }
      if (url.hostname === 'test-streams.mux.dev') {
        if (broken) return route.fulfill({ status: 503, body: 'Unavailable' });
        if (!fs.existsSync(path.join(runtime, 'security-reference.ts'))) return route.continue();
        if (url.pathname.endsWith('.m3u8')) return route.fulfill({ contentType: 'application/vnd.apple.mpegurl', body: '#EXTM3U\n#EXT-X-VERSION:3\n#EXT-X-TARGETDURATION:10\n#EXT-X-MEDIA-SEQUENCE:0\n#EXTINF:10.000,\nreference.ts\n#EXT-X-ENDLIST\n' });
        return route.fulfill({ path: path.join(runtime, 'security-reference.ts'), contentType: 'video/mp2t' });
      }
      if (url.hostname !== 'devioz.test') return route.abort();
      if (url.pathname.endsWith('/security/camaras.php')) return route.fulfill({ contentType: 'text/html', body: execFileSync(process.env.PHP_BIN || 'php', [path.join(root, 'tests/fixtures/security-cameras-ui.php'), scenario], { encoding: 'utf8' }) });
      if (url.pathname.endsWith('/camera-webrtc.js')) return route.fulfill({ contentType: 'application/javascript', body: `window.rtcInstances=[];window.DeviozCameraWebRTC=class{constructor(options){this.disposed=false;this.options=options;window.rtcInstances.push(this);options.onState('WebRTC de prueba');}dispose(){this.disposed=true;}};` });
      if (url.pathname.endsWith('/notificaciones.php')) return route.fulfill({ json: { items: [], unread_count: 0, read_count: 0 } });
      if (url.pathname.endsWith('/security/grabaciones.php')) return route.fulfill({ json: url.searchParams.get('action') === 'calendar'
        ? { month: '2026-11', days: [], latest_date: null }
        : { items: [], total: 0, day_total: 0, hours: Array.from({ length: 24 }, (_, hour) => ({ hour, count: 0 })), page_size: 20, has_more: false } });
      if (url.pathname.startsWith('/devioz-parking-php/frontend/assets/')) return route.fulfill({ path: path.join(root, url.pathname.replace('/devioz-parking-php/', '')) });
      throw new Error(`Unexpected request: ${url.pathname}`);
    });
    const video = id => page.locator(`video[data-camera-id="${id}"]`);
    const state = id => video(id).locator('xpath=ancestor::article').locator('[data-camera-state]');
    for (const width of [1440, 390]) {
      await page.setViewportSize({ width, height: 1000 });
      for (const theme of ['light', 'dark']) {
        await page.goto('http://devioz.test/devioz-parking-php/frontend/security/camaras.php');
        await page.evaluate(theme => localStorage.setItem('devioz_theme', theme), theme);
        await page.reload();
        await page.waitForFunction(() => document.querySelector('video[data-camera-id="1"]').readyState >= 2, { timeout: 20000 });
        await expect(state(1)).toContainText('Vídeo de referencia');
        await expect(state(2)).toContainText('Vídeo de referencia');
        await expect(state(3)).toHaveText('Cámara inactiva.');
        assert.equal(await video(3).getAttribute('src'), null);
        assert.equal(await page.evaluate(() => window.rtcInstances.length), 1);
        await expect(state(4)).toHaveText('WebRTC de prueba');
        await video(4).locator('xpath=ancestor::article').locator('[data-camera-reference]').click();
        await expect(state(4)).toContainText('Vídeo de referencia');
        assert(await page.evaluate(() => window.rtcInstances[0].disposed));
        await page.locator('#reconnect-cameras').click();
        await expect(state(4)).toHaveText('WebRTC de prueba');
        await page.waitForFunction(() => document.querySelector('video[data-camera-id="1"]').readyState >= 2);
        assert(await video(1).evaluate(el => el.videoWidth > 0 && el.videoHeight > 0));
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        await page.locator('[data-security-tab="recordings"]').click();
        await expect(page.locator('[data-library-empty]')).toHaveText('No hay grabaciones guardadas para este día.');
        await page.locator('[data-security-tab="live"]').click();
        await page.waitForFunction(() => document.querySelector('video[data-camera-id="1"]').readyState >= 2);
        // Capture an actual decoded frame instead of the sample's black opening.
        await video(1).evaluate(el => new Promise(resolve => {
          el.addEventListener('seeked', () => { el.pause(); resolve(); }, { once: true });
          el.currentTime = 5;
        }));
        await page.evaluate(() => { document.activeElement.blur(); window.scrollTo({ top: 0, behavior: 'instant' }); });
        fs.mkdirSync(path.join(root, 'test-results/security-cameras'), { recursive: true });
        await page.screenshot({ path: path.join(root, `test-results/security-cameras/${theme}-${width}.png`), fullPage: true });
        console.log(`PASS ${theme} ${width}px: decoded HLS video, reference labels, RTC routing, reconnect, inactive and recordings`);
      }
    }
    broken = true;
    await page.locator('#reconnect-cameras').click();
    await expect(state(1)).toContainText('Sin señal', { timeout: 20000 });
    broken = false;
    await page.locator('#reconnect-cameras').click();
    await page.waitForFunction(() => document.querySelector('video[data-camera-id="1"]').readyState >= 2);
    scenario = 'empty';
    await page.reload();
    await expect(page.locator('#security-camera-grid')).toContainText('No hay cámaras configuradas.');
    assert.deepEqual(errors, []);
    console.log('PASS HLS error/recovery and empty state. No database or DVR requests; WebRTC mocked.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

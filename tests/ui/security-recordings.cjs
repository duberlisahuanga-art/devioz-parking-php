// Synthetic read-only recording library with real layout/styles and WebM playback.
const { chromium, expect } = require('@playwright/test');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const http = require('node:http');
const AxeBuilder = require('@axe-core/playwright').default;
const root = path.resolve(__dirname, '../..');
const assets = new Map([
  ['/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css', 'bootstrap-security.min.css'],
  ['/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js', 'bootstrap-security.bundle.min.js'],
  ['/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css', 'bootstrap-security-icons.css'],
  ['/npm/bootstrap-icons@1.11.3/font/fonts/bootstrap-icons.woff2', 'bootstrap-security-icons.woff2'],
  ['/npm/hls.js@1.6.13/dist/hls.min.js', 'hls-security.min.js'],
]);
(async () => {
  const browser = await chromium.launch(process.env.UI_BROWSER_CHANNEL ? { channel: process.env.UI_BROWSER_CHANNEL } : {});
  let downloadServer;
  try {
    const context = await browser.newContext({ acceptDownloads: true });
    const page = await context.newPage();
    // Generate a short, disposable video without reading real camera recordings.
    const localFfmpeg = path.join(root, 'tools/runtime/ffmpeg-9.0.2/ffmpeg.exe');
    const ffmpeg = process.env.FFMPEG_BIN || (fs.existsSync(localFfmpeg) ? localFfmpeg : 'ffmpeg');
    const media = execFileSync(ffmpeg, ['-hide_banner', '-loglevel', 'error', '-f', 'lavfi', '-i', 'color=c=blue:s=160x90:d=1', '-c:v', 'libvpx-vp9', '-f', 'webm', 'pipe:1']);
    // Browser downloads need a real response rather than Playwright route.fulfill.
    downloadServer = http.createServer((request, response) => {
      const url = new URL(request.url, 'http://127.0.0.1');
      if (url.pathname.endsWith('/security/grabaciones.php') && url.searchParams.get('action') === 'download') {
        response.writeHead(200, { 'Content-Type': 'video/webm', 'Content-Length': media.length, 'Content-Disposition': 'attachment; filename="synthetic.webm"' });
        response.end(media);
      } else { response.writeHead(404); response.end(); }
    });
    await new Promise(resolve => downloadServer.listen(0, '127.0.0.1', resolve));
    const origin = `http://127.0.0.1:${downloadServer.address().port}`;
    let broken = false, empty = false;
    const errors = [], requests = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/*', async route => {
      const url = new URL(route.request().url());
      if (url.hostname === 'cdn.jsdelivr.net') {
        const cached = assets.get(url.pathname);
        return cached && fs.existsSync(path.join(root, 'tools/runtime', cached)) ? route.fulfill({ path: path.join(root, 'tools/runtime', cached) }) : route.continue();
      }
      if (url.hostname !== '127.0.0.1') return route.abort();
      assert.equal(route.request().method(), 'GET', 'library must only make read requests');
      if (url.pathname.endsWith('/security/camaras.php')) return route.fulfill({ contentType: 'text/html', body: execFileSync(process.env.PHP_BIN || 'php', [path.join(root, 'tests/fixtures/security-cameras-ui.php')], { encoding: 'utf8' }) });
      if (url.pathname.endsWith('/security/grabaciones.php')) {
        requests.push(url.href);
        const action = url.searchParams.get('action');
        if (action === 'download') return route.continue();
        if (action === 'play') return route.fulfill({ contentType: 'video/webm', body: media });
        if (broken) return route.fulfill({ status: 503, json: { error: 'Servicio de prueba no disponible.' } });
        if (action === 'calendar') {
          const month = url.searchParams.get('month') || '2026-11';
          return route.fulfill({ json: { month, timezone: 'America/Lima', latest_date: empty ? null : month + '-24', days: empty ? [] : [{ date: month + '-24', count: 23 }] } });
        }
        const date = url.searchParams.get('date'), hour = url.searchParams.get('hour'), pageNumber = Number(url.searchParams.get('page'));
        const dayTotal = !empty && date.endsWith('-24') ? 23 : 0;
        const total = hour === null || hour === '14' ? dayTotal : 0;
        const count = Math.max(0, Math.min(20, total - (pageNumber - 1) * 20));
        return route.fulfill({ json: { date, hour: hour === null ? null : Number(hour), page: pageNumber, page_size: 20, total, day_total: dayTotal,
          has_more: pageNumber * 20 < total, hours: Array.from({ length: 24 }, (_, hour) => ({ hour, count: hour === 14 ? dayTotal : 0 })),
          items: Array.from({ length: count }, (_, index) => ({ id: 'synthetic-' + (index + (pageNumber - 1) * 20), started_at: date + 'T14:42:11-05:00', ended_at: date + 'T14:42:12-05:00', duration_ms: 1000, byte_size: media.length, format: 'webm',
            play_url: '/devioz-parking-php/frontend/admin/grabaciones.php?action=play&id=forbidden', download_url: '/devioz-parking-php/frontend/admin/grabaciones.php?action=download&id=forbidden' })) } });
      }
      // Live playback is covered separately by security-cameras.cjs.
      if (url.pathname.endsWith('/security-cameras.js')) return route.fulfill({ contentType: 'application/javascript', body: '/* live playback isolated */' });
      if (url.pathname.endsWith('/notificaciones.php')) return route.fulfill({ json: { items: [], unread_count: 0, read_count: 0 } });
      if (url.pathname.startsWith('/devioz-parking-php/frontend/assets/')) return route.fulfill({ path: path.join(root, url.pathname.replace('/devioz-parking-php/', '')) });
      throw new Error('Unauthorized/unexpected request: ' + url.href);
    });
    const go = () => page.goto(origin + '/devioz-parking-php/frontend/security/camaras.php?camera_section=recordings');
    for (const width of [1440, 768, 390, 320]) {
      await page.setViewportSize({ width, height: 1000 });
      for (const theme of ['light', 'dark']) {
        await go(); await page.evaluate(theme => localStorage.setItem('devioz_theme', theme), theme); await page.reload();
        await expect(page.locator('[data-library-list] article')).toHaveCount(20);
        await expect(page.locator('[data-library-days] button')).toHaveCount(30);
        await expect(page.locator('[data-library-hours] button')).toHaveCount(25);
        await page.locator('[data-library-hour="0"]').click();
        await expect(page.locator('[data-library-empty]')).toHaveText('Esta hora no tiene grabaciones guardadas.');
        await page.reload();
        await expect(page.locator('[data-library-hour="0"]')).toHaveAttribute('aria-pressed', 'true');
        await page.locator('[data-library-hour="14"]').click();
        await expect(page.locator('[data-library-list] article')).toHaveCount(20);
        await page.locator('[data-security-recording-action="next-page"]').click();
        await expect(page.locator('[data-library-list] article')).toHaveCount(3);
        await page.reload(); await expect(page.locator('[data-library-page]')).toHaveText('Página 2 de 2');
        await page.locator('[data-library-list] button').first().click();
        await page.waitForFunction(() => document.querySelector('[data-library-video]').readyState >= 2, null, { timeout: 10000 }).catch(async error => {
          console.error(await page.locator('[data-library-video]').evaluate(el => ({ src: el.src, state: el.readyState, error: el.error?.message, bytes: el.networkState })));
          throw error;
        });
        assert.match(await page.locator('[data-library-video]').getAttribute('src'), /\/security\/grabaciones\.php\?action=play/);
        const downloadEvent = page.waitForEvent('download'); await page.locator('[data-library-list] a').first().click();
        const download = await downloadEvent;
        assert.match(download.url(), /\/security\/grabaciones\.php\?action=download/);
        assert.equal(await download.failure(), null);
        await page.locator('[data-security-tab="recordings"]').focus(); await page.keyboard.press('ArrowLeft');
        await expect(page.locator('#security-panel-recordings')).toBeHidden();
        assert.equal(await page.locator('[data-library-video]').getAttribute('src'), null);
        await page.keyboard.press('ArrowRight'); await expect(page.locator('#security-panel-recordings')).toBeVisible();
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        const result = await new AxeBuilder({ page }).include('#security-panel-recordings').withRules(['color-contrast', 'button-name', 'label', 'aria-valid-attr', 'aria-valid-attr-value']).analyze();
        assert.deepEqual(result.violations.map(item => ({ id: item.id, targets: item.nodes.map(node => node.target) })), []);
        await page.evaluate(() => { document.activeElement.blur(); window.scrollTo({ top: 0, behavior: 'instant' }); });
        fs.mkdirSync(path.join(root, 'test-results/security-recordings'), { recursive: true });
        await page.screenshot({ path: path.join(root, `test-results/security-recordings/${theme}-${width}.png`), fullPage: true });
        console.log(`PASS ${theme} ${width}px: calendar, hour, pagination, bookmarks, WebM playback, download, tabs, contrast, overflow`);
      }
    }
    await page.locator('[data-library-day="2026-11-23"]').click(); await expect(page.locator('[data-library-empty]')).toBeVisible();
    await page.locator('[data-security-recording-action="previous-month"]').click(); await expect(page.locator('[data-library-month]')).toHaveValue('2026-10');
    await page.locator('[data-security-recording-action="next-month"]').click(); await expect(page.locator('[data-library-month]')).toHaveValue('2026-11');
    await expect(page.locator('[data-library-list] article')).toHaveCount(20);
    broken = true; await page.locator('[data-security-recording-action="refresh"]').click();
    await expect(page.locator('[data-library-error]')).toContainText('Servicio de prueba no disponible.');
    await expect(page.locator('[data-library-list] article')).toHaveCount(0);
    broken = false; await page.locator('[data-security-recording-action="refresh"]').click(); await expect(page.locator('[data-library-list] article')).toHaveCount(20);
    empty = true; await page.locator('[data-security-recording-action="refresh"]').click(); await expect(page.locator('[data-library-calendar-status]')).toContainText('Este mes no tiene grabaciones');
    await expect(page.locator('[data-library-empty]')).toBeVisible();
    assert(requests.every(url => new URL(url).pathname.endsWith('/security/grabaciones.php')));
    assert.deepEqual(errors, []);
    console.log('PASS month/day navigation, error/recovery, empty calendar. Read-only security requests; no database/DVR access.');
  } finally { await browser.close(); if (downloadServer) await new Promise(resolve => downloadServer.close(resolve)); }
})().catch(error => { console.error(error); process.exitCode = 1; });

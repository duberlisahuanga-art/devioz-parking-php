// DVR-only view: never request or display the local webcam recording library.
const { chromium, expect } = require('@playwright/test');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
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
  try {
    const context = await browser.newContext();
    const page = await context.newPage();
    const errors = [], recordingRequests = [];
    page.on('pageerror', error => errors.push(error.message));
    await page.route('**/*', async route => {
      const url = new URL(route.request().url());
      if (url.hostname === 'cdn.jsdelivr.net') {
        const cached = assets.get(url.pathname);
        return cached && fs.existsSync(path.join(root, 'tools/runtime', cached)) ? route.fulfill({ path: path.join(root, 'tools/runtime', cached) }) : route.continue();
      }
      if (url.hostname !== 'devioz.test') return route.abort();
      if (url.pathname.endsWith('/security/camaras.php')) return route.fulfill({ contentType: 'text/html', body: execFileSync(process.env.PHP_BIN || 'php', [path.join(root, 'tests/fixtures/security-cameras-ui.php')], { encoding: 'utf8' }) });
      if (url.pathname.endsWith('/grabaciones.php')) {
        recordingRequests.push(url.href);
        return route.fulfill({ status: 500, json: { error: 'Webcam recordings must not be queried.' } });
      }
      if (url.pathname.endsWith('/security-cameras.js')) return route.fulfill({ contentType: 'application/javascript', body: '/* live playback covered by security-cameras.cjs */' });
      if (url.pathname.endsWith('/notificaciones.php')) return route.fulfill({ json: { items: [], unread_count: 0, read_count: 0 } });
      if (url.pathname.startsWith('/devioz-parking-php/frontend/assets/')) return route.fulfill({ path: path.join(root, url.pathname.replace('/devioz-parking-php/', '')) });
      throw new Error('Unexpected request: ' + url.href);
    });
    for (const width of [1440, 390, 320]) {
      await page.setViewportSize({ width, height: 1000 });
      for (const theme of ['light', 'dark']) {
        await page.goto('http://devioz.test/devioz-parking-php/frontend/security/camaras.php?camera_section=recordings');
        await page.evaluate(theme => localStorage.setItem('devioz_theme', theme), theme); await page.reload();
        await expect(page.locator('[data-library-empty]')).toBeVisible();
        await expect(page.locator('.camera-library__note')).toContainText('El historial del DVR aún no está integrado.');
        assert.equal(await page.locator('[data-library-list] article').count(), 0);
        assert.equal(await page.locator('[data-library-list] a').count(), 0);
        assert.equal(await page.locator('[data-library-video]').getAttribute('src'), null);
        await page.locator('[data-library-hour="14"]').click();
        await expect(page.locator('[data-library-empty]')).toHaveText('Esta hora no tiene grabaciones guardadas.');
        await page.locator('[data-security-recording-action="refresh"]').click();
        await expect(page.locator('[data-library-list] article')).toHaveCount(0);
        const month = await page.locator('[data-library-month]').inputValue();
        await page.locator('[data-security-recording-action="previous-month"]').click();
        await expect(page.locator('[data-library-month]')).not.toHaveValue(month);
        await page.locator('[data-security-recording-action="next-month"]').click();
        await expect(page.locator('[data-library-month]')).toHaveValue(month);
        await page.reload(); await expect(page.locator('[data-library-empty]')).toBeVisible();
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth));
        const result = await new AxeBuilder({ page }).include('#security-panel-recordings').withRules(['color-contrast', 'button-name', 'label', 'aria-valid-attr']).analyze();
        assert.deepEqual(result.violations.map(item => item.id), []);
        await page.evaluate(() => window.scrollTo({ top: 0, behavior: 'instant' }));
        fs.mkdirSync(path.join(root, 'test-results/security-recordings'), { recursive: true });
        await page.screenshot({ path: path.join(root, `test-results/security-recordings/${theme}-${width}.png`), fullPage: true });
        console.log(`PASS ${theme} ${width}px: no webcam recordings, no playback/download, DVR integration message, empty calendar, contrast`);
      }
    }
    assert.deepEqual(recordingRequests, []);
    assert.deepEqual(errors, []);
    console.log('PASS no local webcam recording requests, no database access.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

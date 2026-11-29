// Isolated browser checks: node tests/ui/security-spaces.cjs (no database/server).
const { chromium, expect } = require('@playwright/test');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const AxeBuilder = require('@axe-core/playwright').default;
const root = path.resolve(__dirname, '../..');
const fixture = scenario => execFileSync(process.env.PHP_BIN || 'php', [path.join(root, 'tests/fixtures/security-spaces-ui.php'), scenario], { encoding: 'utf8' });
const cachedAssets = new Map([
  ['/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css', 'bootstrap-security.min.css'],
  ['/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js', 'bootstrap-security.bundle.min.js'],
  ['/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css', 'bootstrap-security-icons.css'],
  ['/npm/bootstrap-icons@1.11.3/font/fonts/bootstrap-icons.woff2', 'bootstrap-security-icons.woff2'],
]);

(async () => {
  const browser = await chromium.launch(process.env.UI_BROWSER_CHANNEL ? { channel: process.env.UI_BROWSER_CHANNEL } : {});
  try {
    const context = await browser.newContext();
    const page = await context.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    let scenario = '';
    let failRefresh = false;
    await page.route('**/*', async route => {
      const url = new URL(route.request().url());
      if (url.hostname === 'cdn.jsdelivr.net') {
        const cached = cachedAssets.get(url.pathname);
        return cached && fs.existsSync(path.join(root, 'tools/runtime', cached))
          ? route.fulfill({ path: path.join(root, 'tools/runtime', cached) }) : route.continue();
      }
      if (url.hostname !== 'devioz.test') return route.abort();
      if (url.pathname.endsWith('/security/espacios.php')) {
        if (failRefresh) return route.fulfill({ status: 503, body: 'Unavailable' });
        return route.fulfill({ contentType: 'text/html', body: fixture(scenario) });
      }
      if (url.pathname.endsWith('/notificaciones.php')) return route.fulfill({ json: { items: [], unread_count: 0, read_count: 0 } });
      if (url.pathname.startsWith('/devioz-parking-php/frontend/assets/')) {
        return route.fulfill({ path: path.join(root, url.pathname.replace('/devioz-parking-php/', '')) });
      }
      throw new Error(`Unexpected request: ${url.pathname}`);
    });
    const space = id => page.locator(`[data-space-id="${id}"]`);
    const noOverflow = () => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth);
    for (const width of [1920, 1440, 768, 390, 320]) {
      await page.setViewportSize({ width, height: 1000 });
      for (const theme of ['light', 'dark']) {
        await page.goto('http://devioz.test/devioz-parking-php/frontend/security/espacios.php');
        await page.evaluate(theme => localStorage.setItem('devioz_theme', theme), theme);
        await page.reload();
        await expect(page.locator('html')).toHaveAttribute('data-theme', theme);
        assert(await page.evaluate(() => !!getComputedStyle(document.querySelector('.btn')).getPropertyValue('--bs-btn-padding-x')), 'Bootstrap loaded');
        assert.equal(await page.locator('.js-admin-space').count(), 40);
        assert.deepEqual(await page.locator('.parking-row').evaluateAll(rows => rows.map(row => row.querySelectorAll('button').length)), [13, 13, 14]);
        await expect(page.locator('#spaceDetailEmpty')).toBeVisible();
        await space(1).click();
        await expect(page.locator('#detailDriverName')).toHaveText('Conductor <script>alert(1)</script>');
        await expect(page.locator('#detailVehiclePlate')).toHaveText('DAC-358');
        await expect(page.locator('#detailStartsOn')).toHaveText('29/11/2026');
        await expect(page.locator('#detailEndsOn')).toHaveText('28/12/2026');
        await expect(page.locator('#detailAmount')).toHaveText('S/ 100.00');
        await expect(page.locator('#detailReservationId')).toHaveText('#21');
        await expect(page.locator('#detailPaymentStatus')).toHaveText('Pagado');
        await expect(space(1)).toHaveAttribute('aria-pressed', 'true');
        await space(2).focus();
        await page.keyboard.press('Enter');
        await expect(page.locator('#detailSpaceStatus')).toHaveText('Ocupada');
        await expect(space(1)).toHaveAttribute('aria-pressed', 'false');
        await expect(space(2)).toHaveAttribute('aria-pressed', 'true');
        await space(3).click();
        await expect(page.locator('#spaceAvailableMessage')).toContainText('Plaza en mantenimiento');
        await expect(page.locator('#spaceDetailContent')).toBeHidden();
        await expect(page.locator('#spaceDetailFooter')).toBeHidden();
        await space(4).click();
        await expect(page.locator('#spaceAvailableMessage')).toContainText('Plaza disponible');
        await space(14).click();
        await expect(page.locator('#detailPaymentStatus')).toHaveText('Pendiente');
        await space(27).click();
        assert.equal(await space(27).locator('svg.vehicle-motorcycle-icon').count(), 1);
        assert.equal(await page.locator('.parking-slot.selected').count(), 1);
        assert(await noOverflow(), 'no page overflow');
        const results = await new AxeBuilder({ page }).include('.security-spaces')
          .withRules(['color-contrast', 'button-name', 'aria-valid-attr', 'aria-valid-attr-value']).analyze();
        assert.deepEqual(results.violations.map(v => ({ id: v.id, nodes: v.nodes.map(n => n.target) })), []);
        await space(1).click();
        await page.evaluate(() => { document.activeElement.blur(); window.scrollTo({ top: 0, behavior: 'instant' }); });
        await page.waitForFunction(() => scrollY === 0);
        fs.mkdirSync(path.join(root, 'test-results/security-spaces'), { recursive: true });
        await page.screenshot({ path: path.join(root, `test-results/security-spaces/${theme}-${width}.png`), fullPage: true });
        console.log(`PASS ${theme} ${width}px: croquis, detail, keyboard, states, contrast, overflow`);
      }
    }
    scenario = 'refresh';
    // Visibility refresh exercises the same function as the 30-second interval.
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
    await expect(page.locator('[data-live-status]')).toContainText('Datos actualizados');
    await expect(page.locator('#detailSpaceStatus')).toHaveText('Ocupada');
    await expect(space(1)).toHaveAttribute('aria-pressed', 'true');
    await expect(page.locator('.spaces-kpi-card.is-occupied strong')).toHaveText('3');
    failRefresh = true;
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
    await expect(page.locator('[data-live-status]')).toContainText('No se pudo actualizar');
    await expect(page.locator('#detailSpaceCode')).toHaveText('P-01');
    failRefresh = false;
    await page.evaluate(() => document.dispatchEvent(new Event('visibilitychange')));
    await expect(page.locator('[data-live-status]')).toContainText('Datos actualizados');
    console.log('PASS refresh preserves selection and updates detail/counters; network failure and recovery');
    scenario = 'empty';
    await page.reload();
    assert.equal(await page.locator('.js-admin-space').count(), 0);
    await expect(page.locator('.security-spaces')).toContainText('No hay plazas registradas.');
    assert(await noOverflow());
    assert.deepEqual(errors, []);
    console.log('PASS empty state, no JavaScript errors. No database access.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

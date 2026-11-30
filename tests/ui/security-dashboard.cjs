// Run with node tests/ui/security-dashboard.cjs; no web server or database required.
const { chromium } = require('playwright');
const { execFileSync } = require('node:child_process');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const AxeBuilder = require('@axe-core/playwright').default;
const root = path.resolve(__dirname, '../..');
const php = process.env.PHP_BIN || 'php';
const fixture = scenario => execFileSync(php, [path.join(root, 'tests/fixtures/security-dashboard-ui.php'), scenario], { encoding: 'utf8' });
const assets = new Map([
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
    await page.route('**/*', async route => {
      const url = new URL(route.request().url());
      if (url.hostname === 'cdn.jsdelivr.net') {
        const cached = assets.get(url.pathname);
        if (cached && fs.existsSync(path.join(root, 'tools/runtime', cached))) {
          return route.fulfill({ path: path.join(root, 'tools/runtime', cached) });
        }
        return route.continue();
      }
      if (url.hostname !== 'devioz.test') return route.abort();
      if (url.pathname.endsWith('/security/dashboard.php')) return route.fulfill({ contentType: 'text/html', body: fixture(scenario) });
      if (url.pathname.endsWith('/notificaciones.php')) return route.fulfill({ json: { items: [], unread_count: 0, read_count: 0 } });
      if (url.pathname.startsWith('/devioz-parking-php/frontend/assets/')) {
        const asset = path.join(root, url.pathname.replace('/devioz-parking-php/', ''));
        return route.fulfill({ path: asset });
      }
      throw new Error(`Unexpected request: ${url.pathname}`);
    });
    for (const width of [1440, 1024, 768, 390, 320]) {
      await page.setViewportSize({ width, height: 1000 });
      for (const theme of ['light', 'dark']) {
        await page.goto('http://devioz.test/devioz-parking-php/frontend/security/dashboard.php');
        await page.evaluate(theme => localStorage.setItem('devioz_theme', theme), theme);
        await page.reload();
        assert.equal(await page.locator('html').getAttribute('data-theme'), theme);
        assert(await page.evaluate(() => !!getComputedStyle(document.querySelector('.btn')).getPropertyValue('--bs-btn-padding-x')), 'Bootstrap loaded');
        assert.equal(await page.locator('[data-ops-space]').count(), 40);
        assert.equal(await page.locator('[data-ops-movement]').count(), 2);
        assert.equal(await page.locator('.ops-status').first().innerText(), 'Salida registrada');
        assert.equal(await page.locator('.ops-status').last().innerText(), 'Vehículo dentro');
        const reserved = page.locator('[data-ops-filter="reserved"]');
        await reserved.click();
        assert.equal(await page.locator('[data-ops-space]:visible').count(), 4);
        assert.equal(await reserved.getAttribute('aria-pressed'), 'true');
        const first = page.locator('[data-ops-space]').first();
        await first.focus();
        await page.keyboard.press('Enter');
        assert.equal(await first.getAttribute('aria-pressed'), 'true');
        assert.match(await page.locator('[data-ops-detail]').innerText(), /P-01 · Reservada · Piso 1/);
        assert.equal(await first.evaluate(el => getComputedStyle(el).backgroundColor), 'rgb(37, 99, 235)');
        assert.equal(await page.locator('[data-ops-filter]').count(), 3);
        assert.equal(await page.locator('[data-ops-filter="maintenance"]').count(), 0);
        await page.locator('[data-ops-filter="occupied"]').click();
        assert.equal(await page.locator('[data-ops-space]:visible').count(), 1);
        assert.equal(await first.getAttribute('aria-pressed'), 'false');
        await page.locator('[data-ops-reset]').click();
        assert.equal(await page.locator('[data-ops-space]:visible').count(), 40);
        await reserved.click();
        await reserved.click();
        assert.equal(await page.locator('[data-ops-space]:visible').count(), 40);
        const search = page.locator('[data-ops-search]');
        await search.fill('JOSE');
        assert.equal(await page.locator('[data-ops-movement]:visible').count(), 1);
        await search.fill('missing');
        assert.equal(await page.locator('[data-ops-movements-empty]').isVisible(), true);
        await search.fill('');
        assert.equal(await page.locator('[data-ops-movement]:visible').count(), 2);
        assert(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth), 'no horizontal overflow');
        assert.equal(await page.locator('.ops-shortcuts a').count(), 4);
        const shortcutPaths = await page.locator('.ops-shortcuts a').evaluateAll(links => links.map(link => new URL(link.href).pathname));
        assert.deepEqual(shortcutPaths, ['reservas.php', 'espacios.php', 'vehiculos.php', 'camaras.php'].map(file => `/devioz-parking-php/frontend/security/${file}`));
        const results = await new AxeBuilder({ page }).include('.security-dashboard')
          .withRules(['color-contrast', 'button-name', 'label', 'aria-valid-attr', 'aria-valid-attr-value']).analyze();
        assert.deepEqual(results.violations.map(v => ({ id: v.id, nodes: v.nodes.map(n => n.target) })), []);
        fs.mkdirSync(path.join(root, 'test-results/security-dashboard'), { recursive: true });
        await page.evaluate(() => { document.activeElement.blur(); window.scrollTo({ top: 0, behavior: 'instant' }); });
        await page.waitForFunction(() => window.scrollY === 0);
        await page.screenshot({ path: path.join(root, `test-results/security-dashboard/${theme}-${width}.png`), fullPage: true });
        console.log(`PASS ${theme} ${width}px: filters, keyboard selection, search, states, contrast, overflow`);
      }
    }
    scenario = 'empty';
    await page.reload();
    assert.equal(await page.locator('[data-ops-space]').count(), 0);
    assert.equal(await page.locator('[data-ops-map-empty]').isVisible(), true);
    assert.equal(await page.locator('[data-ops-movements-empty]').isVisible(), true);
    assert.equal(await page.locator('.ops-donut strong').innerText(), '0');
    assert.deepEqual(errors, []);
    console.log('PASS empty state; zero JavaScript errors. Synthetic data; no database access.');
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });

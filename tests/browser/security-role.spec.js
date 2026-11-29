const { test, expect } = require('@playwright/test');

async function login(page) {
  await page.goto('/devioz-parking-php/frontend/login.php');
  await page.getByLabel(/correo/i).fill('security@browser.invalid');
  await page.getByLabel(/contraseña/i).fill('Testing123!');
  await page.getByRole('button', { name: /iniciar sesión/i }).click();
}

test('personal de seguridad accede al panel operativo y no a módulos administrativos', async ({ page }) => {
  await login(page);
  await expect(page).toHaveURL(/\/frontend\/security\/dashboard\.php$/);
  await expect(page.getByText('Personal de seguridad').first()).toBeVisible();
  await expect(page.getByRole('link', { name: 'Reservas' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Espacios' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Vehículos' })).toBeVisible();
  await expect(page.getByRole('link', { name: 'Cámaras' })).toBeVisible();
  for (const route of ['pagos.php', 'usuarios.php', 'finanzas.php', 'auditoria.php']) {
    const response = await page.goto(`/devioz-parking-php/frontend/admin/${route}`);
    expect(response.status()).toBe(403);
  }
});

test('personal de seguridad consulta módulos operativos', async ({ page }) => {
  await login(page);
  for (const route of ['reservas.php', 'espacios.php', 'vehiculos.php', 'camaras.php']) {
    const response = await page.goto(`/devioz-parking-php/frontend/security/${route}`);
    expect(response.status()).toBe(200);
  }
});

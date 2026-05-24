import { test, expect } from '@playwright/test';

test('add form display works again', async ({ page }) => {
  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);

  // pure toggle pages
  await page.goto('http://localhost:8000/barang', { waitUntil: 'networkidle' });
  await page.locator('[data-toggle-target="#barang-form-inline"]').click();
  await expect(page.locator('#barang-form-inline')).toBeVisible();

  await page.goto('http://localhost:8000/kategori', { waitUntil: 'networkidle' });
  await page.locator('[data-toggle-target="#kategori-form-inline"]').click();
  await expect(page.locator('#kategori-form-inline')).toBeVisible();

  // open_form pages
  await page.goto('http://localhost:8000/barang-masuk?open_form=1', { waitUntil: 'networkidle' });
  await expect(page.locator('#barang-masuk-form-inline')).toBeVisible();

  await page.goto('http://localhost:8000/barang-keluar?open_form=1', { waitUntil: 'networkidle' });
  await expect(page.locator('#penarikan-form-inline')).toBeVisible();

  await page.goto('http://localhost:8000/stok-opname?open_form=1', { waitUntil: 'networkidle' });
  await expect(page.locator('#stok-opname-form-inline')).toBeVisible();
});

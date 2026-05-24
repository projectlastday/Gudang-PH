import { test, expect } from '@playwright/test';

test('kategori loads after external css js cleanup', async ({ page }) => {
  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);

  await page.goto('http://localhost:8000/kategori', { waitUntil: 'networkidle' });
  await expect(page.locator('#kategori-table-area')).toBeVisible();
  await page.getByRole('button', { name: 'Tambah Kategori' }).click();
  await expect(page.locator('#kategori-form-inline')).toBeVisible();

  const detailLink = page.locator('a.table-action.table-action--neutral', { hasText: 'Detail' }).first();
  if (await detailLink.count()) {
    await detailLink.click();
    await page.waitForLoadState('networkidle');
    await expect(page.locator('.kategori-detail-tag')).toBeVisible();
    await expect(page.locator('form[data-confirm-message]').first()).toBeAttached();
  }
});

import { test, expect } from '@playwright/test';

test('log pages filters auto-activate without Enter', async ({ page }) => {
  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);

  // log tambah text input
  await page.goto('http://localhost:8000/log-tambah', { waitUntil: 'networkidle' });
  await page.fill('input[name="data"]', 'barang');
  await page.waitForTimeout(1200);
  await expect(page).toHaveURL(/log-tambah\?(.+&)?data=barang/);

  // log edit checkbox/date style instant submit
  await page.goto('http://localhost:8000/log-edit', { waitUntil: 'networkidle' });
  await page.getByLabel('Barang').first().check();
  await page.waitForTimeout(500);
  await expect(page).toHaveURL(/log-edit\?(.+&)?tipe%5B%5D=barang/);

  // log hapus text input
  await page.goto('http://localhost:8000/log-hapus', { waitUntil: 'networkidle' });
  await page.fill('input[name="catatan"]', 'hapus');
  await page.waitForTimeout(1200);
  await expect(page).toHaveURL(/log-hapus\?(.+&)?catatan=hapus/);
});

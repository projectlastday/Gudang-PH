import { test, expect } from '@playwright/test';

const pages = [
  '/dasbor',
  '/kategori',
  '/barang',
  '/barang-masuk',
  '/barang-keluar',
  '/stok-opname',
  '/ruangan',
  '/pindah-barang',
  '/log-tambah',
  '/log-edit',
  '/log-hapus',
  '/akun',
  '/akun/edit',
  '/akun/pengaturan',
  '/akun/log-reset',
  '/akun/log-hapus',
  '/website/pengaturan',
];

test('main pages load after external css/js cleanup', async ({ page }) => {
  page.on('pageerror', e => { throw e; });

  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);

  for (const path of pages) {
    await page.goto(`http://localhost:8000${path}`, { waitUntil: 'networkidle' });
    await expect(page.locator('body')).not.toContainText('Internal Server Error');
    await expect(page.locator('body')).not.toContainText('Symfony\\Component');
    await expect(page.locator('body')).not.toContainText('ParseError');
    await expect(page.locator('main')).toBeVisible();
  }
});

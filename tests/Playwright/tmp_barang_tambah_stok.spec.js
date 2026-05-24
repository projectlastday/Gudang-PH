import { test, expect } from '@playwright/test';

test('barang simpan + tambah stok redirects to barang masuk prefilled', async ({ page }) => {
  const suffix = Date.now().toString().slice(-6);
  const namaBarang = `Barang QA ${suffix}`;

  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);

  await page.goto('http://localhost:8000/barang/tambah', { waitUntil: 'networkidle' });
  await page.fill('input[name="nama_barang"]', namaBarang);
  await page.click('button[name="aksi_lanjut"][value="tambah_stok"]');

  await page.waitForURL(url => url.toString().includes('/barang-masuk') && url.toString().includes('open_form=1'));
  await expect(page.locator('body')).not.toContainText('Internal Server Error');
  await expect(page.locator('input[name*="[barang_nama]"]').first()).toHaveValue(namaBarang);
});

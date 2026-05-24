import { test, expect } from '@playwright/test';

test('ruangan and pindah barang still load after external js cleanup', async ({ page }) => {
  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);

  await page.goto('http://localhost:8000/ruangan', { waitUntil: 'networkidle' });
  await expect(page.locator('body')).not.toContainText('Internal Server Error');
  await expect(page.locator('#ruangan-form-inline')).toBeAttached();

  await page.goto('http://localhost:8000/pindah-barang?open_form=1', { waitUntil: 'networkidle' });
  await expect(page.locator('body')).not.toContainText('Internal Server Error');
  await expect(page.locator('[data-items-wrapper]')).toBeVisible();
});

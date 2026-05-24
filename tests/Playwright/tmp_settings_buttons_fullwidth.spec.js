import { test, expect } from '@playwright/test';

test('website settings page loads after full-width button change', async ({ page }) => {
  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);
  await page.goto('http://localhost:8000/website/pengaturan', { waitUntil: 'networkidle' });
  await expect(page.locator('body')).not.toContainText('Internal Server Error');
  await expect(page.getByRole('heading', { name: 'Pengaturan Website' })).toBeVisible();
});

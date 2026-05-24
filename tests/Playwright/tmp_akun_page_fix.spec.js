import { test, expect } from '@playwright/test';

test('akun page loads after role column rename', async ({ page }) => {
  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);

  await page.goto('http://localhost:8000/akun', { waitUntil: 'networkidle' });
  await expect(page.locator('body')).not.toContainText('Internal Server Error');
  await expect(page.locator('main, #content, .content-wrapper').first()).toBeVisible();
});

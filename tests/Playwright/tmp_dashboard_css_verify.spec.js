import { test, expect } from '@playwright/test';

test('dashboard loads after css refactor', async ({ page }) => {
  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);

  await page.goto('http://localhost:8000/dasbor', { waitUntil: 'networkidle' });
  await expect(page.locator('#dashboard-dana-chart')).toBeVisible();
  await expect(page.locator('.dashboard-stat-card').first()).toBeVisible();
  await expect(page.locator('.dashboard-card').first()).toBeVisible();
});

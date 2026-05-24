import { test, expect } from '@playwright/test';

test('dashboard external js works', async ({ page }) => {
  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);

  await page.goto('http://localhost:8000/dasbor', { waitUntil: 'networkidle' });
  await expect(page.locator('#dashboard-dana-chart')).toBeVisible();
  await expect(page.locator('#dashboard-dana-chart [data-chart-hover]')).toHaveCount(12);
  await page.selectOption('#dashboard-chart-mode-select', 'bulanan');
  await expect(page.locator('#dashboard-chart-mode-label')).toHaveText('Bulanan');
});

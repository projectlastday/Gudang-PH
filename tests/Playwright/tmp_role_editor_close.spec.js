import { test, expect } from '@playwright/test';

test('role editor close button hides edit panel', async ({ page }) => {
  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);

  await page.goto('http://localhost:8000/website/pengaturan', { waitUntil: 'networkidle' });
  await page.getByRole('button', { name: 'Tambah Role' }).click();
  await page.locator('[data-role-edit-trigger][data-role-name="Admin"]').click();
  const panel = page.locator('#role-edit-panel');
  await expect(panel).toBeVisible();
  await page.locator('[data-role-edit-close]').click();
  await expect(panel).toBeHidden();
});

import { test, expect } from '@playwright/test';

async function login(page, user) {
  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', user);
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForLoadState('networkidle');
}

test('pengaturan website filter only visible to superadmin', async ({ browser }) => {
  const ctx1 = await browser.newContext();
  const superPage = await ctx1.newPage();
  await login(superPage, 'superadmin');
  await superPage.goto('http://localhost:8000/log-edit', { waitUntil: 'networkidle' });
  await expect(superPage.locator('input[name="tipe[]"][value="pengaturan_website"]')).toHaveCount(1);
  await ctx1.close();

  const ctx2 = await browser.newContext();
  const managerPage = await ctx2.newPage();
  await login(managerPage, 'manager');
  await managerPage.goto('http://localhost:8000/log-edit', { waitUntil: 'networkidle' });
  await expect(managerPage.locator('input[name="tipe[]"][value="pengaturan_website"]')).toHaveCount(0);
  await ctx2.close();
});

import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const credentials = {
  username: 'superadmin',
  password: 'password'
};

test.describe('Form Discovery', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto(`${BASE_URL}/login`);
    await page.fill('input[name="login"]', credentials.username);
    await page.fill('input[name="password"]', credentials.password);
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(`${BASE_URL}/dasbor`);
  });

  const pages = [
    { name: 'Kategori', path: '/kategori', btn: 'button:has-text("Tambah Kategori")' },
    { name: 'Barang', path: '/barang', btn: 'button:has-text("Tambah Barang")' },
    { name: 'Ruangan', path: '/ruangan', btn: 'button:has-text("Tambah Ruangan")' }
  ];

  for (const pageInfo of pages) {
    test(`Form: ${pageInfo.name}`, async ({ page }) => {
      console.log(`Getting form for ${pageInfo.name}...`);
      await page.goto(`${BASE_URL}${pageInfo.path}`, { waitUntil: 'networkidle' });
      
      const btn = page.locator(pageInfo.btn);
      await expect(btn).toBeVisible();
      await btn.click();
      await page.waitForTimeout(500);
      
      const inputs = await page.evaluate(() => {
        // Find visible inputs
        return Array.from(document.querySelectorAll('input, select, textarea'))
          .filter(el => {
              const style = window.getComputedStyle(el);
              return style.display !== 'none' && style.visibility !== 'hidden' && el.type !== 'hidden';
          })
          .map(el => ({
            tag: el.tagName,
            name: el.getAttribute('name'),
            id: el.getAttribute('id'),
            placeholder: el.getAttribute('placeholder'),
            label: el.labels ? el.labels[0]?.innerText.trim() : null
          }));
      });
      
      console.log(`Visible inputs for ${pageInfo.name}:`, JSON.stringify(inputs, null, 2));
    });
  }
});

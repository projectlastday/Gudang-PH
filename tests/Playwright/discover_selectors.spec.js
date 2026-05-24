import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const credentials = {
  username: 'superadmin',
  password: 'password'
};

test.describe('Selector Discovery', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto(`${BASE_URL}/login`);
    await page.fill('input[name="login"]', credentials.username);
    await page.fill('input[name="password"]', credentials.password);
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(`${BASE_URL}/dasbor`);
  });

  const pages = [
    { name: 'Kategori', path: '/kategori' },
    { name: 'Barang', path: '/barang' },
    { name: 'Ruangan', path: '/ruangan' }
  ];

  for (const pageInfo of pages) {
    test(`Discover: ${pageInfo.name}`, async ({ page }) => {
      console.log(`Discovering ${pageInfo.name}...`);
      await page.goto(`${BASE_URL}${pageInfo.path}`, { waitUntil: 'networkidle' });
      
      const tambahBtn = page.locator('a:has-text("Tambah"), button:has-text("Tambah")').first();
      await expect(tambahBtn).toBeVisible();
      await tambahBtn.click();
      await page.waitForLoadState('networkidle');
      
      console.log(`URL after clicking Tambah: ${page.url()}`);
      
      const inputs = await page.evaluate(() => {
        return Array.from(document.querySelectorAll('input, select, textarea')).map(el => ({
          tag: el.tagName,
          name: el.getAttribute('name'),
          id: el.getAttribute('id'),
          type: el.getAttribute('type'),
          placeholder: el.getAttribute('placeholder'),
          label: el.labels ? el.labels[0]?.innerText : null
        }));
      });
      
      console.log(`Inputs for ${pageInfo.name}:`, JSON.stringify(inputs, null, 2));
      await page.screenshot({ path: `tests/Playwright/discovery_${pageInfo.name}.png` });
    });
  }
});

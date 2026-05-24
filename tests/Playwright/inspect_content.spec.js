import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const credentials = {
  username: 'superadmin',
  password: 'password'
};

test.describe('Content Discovery', () => {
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
    test(`Inspect: ${pageInfo.name}`, async ({ page }) => {
      console.log(`Inspecting ${pageInfo.name}...`);
      await page.goto(`${BASE_URL}${pageInfo.path}`, { waitUntil: 'networkidle' });
      
      // Look for buttons in main or content area
      const buttons = await page.evaluate(() => {
        const content = document.querySelector('main') || document.querySelector('#content') || document.body;
        return Array.from(content.querySelectorAll('a, button')).map(el => ({
          tag: el.tagName,
          text: el.innerText.trim(),
          id: el.getAttribute('id'),
          class: el.getAttribute('class'),
          href: el.getAttribute('href')
        })).filter(b => b.text.length > 0);
      });
      
      console.log(`Buttons on ${pageInfo.name} content:`, JSON.stringify(buttons, null, 2));
    });
  }
});

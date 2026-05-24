import { test } from '@playwright/test';

test('debug barang runtime', async ({ page }) => {
  page.on('pageerror', e => console.log('PAGEERROR:', e.message));
  page.on('console', msg => console.log('CONSOLE:', msg.type(), msg.text()));

  await page.goto('http://localhost:8000/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await page.click('button[type="submit"]');
  await page.waitForURL(/dasbor|barang-keluar/);
  await page.goto('http://localhost:8000/barang', { waitUntil: 'networkidle' });

  const info = await page.evaluate(() => ({
    hasInit: typeof window.initInlineTogglePanels,
    hasPageEnhancements: typeof window.initPageEnhancements,
    buttonReady: document.querySelector('[data-toggle-target="#barang-form-inline"]')?.dataset.toggleReady || null,
    panelHidden: document.querySelector('#barang-form-inline')?.classList.contains('hidden'),
  }));

  console.log('INFO', JSON.stringify(info));
});

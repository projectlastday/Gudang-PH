import { test } from '@playwright/test';

test('inspect barang masuk panel timing', async ({ page }) => {
  await page.goto('/login');
  await page.fill('input[name="login"]', 'superadmin');
  await page.fill('input[name="password"]', 'password');
  await Promise.all([
    page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
    page.click('button[type="submit"]')
  ]);

  await page.goto('/barang-masuk', { waitUntil: 'commit' });

  const checkpoints = [0, 50, 100, 150, 250, 400, 700, 1000];
  let prev = 0;
  for (const ms of checkpoints) {
    if (ms > prev) await page.waitForTimeout(ms - prev);
    prev = ms;
    const data = await page.evaluate(() => {
      const panels = [...document.querySelectorAll('.column-visibility-panel')].map((panel, i) => ({
        i,
        optionCount: panel.querySelectorAll('[data-column-index]').length,
        text: panel.textContent.replace(/\s+/g, ' ').trim(),
        display: getComputedStyle(panel).display,
      }));
      return {
        readyState: document.readyState,
        panelCount: panels.length,
        panels,
        tableRows: document.querySelectorAll('#barang-masuk-table-area tbody tr').length,
      };
    });
    console.log('CHECKPOINT', ms, JSON.stringify(data));
  }

  await page.screenshot({ path: 'test-results/barang-masuk-panel.png' });
});

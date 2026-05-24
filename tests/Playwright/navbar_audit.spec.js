import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const credentials = {
  username: 'superadmin',
  password: 'password'
};

const pagesToAudit = [
  { path: '/dasbor', name: 'Dasbor' },
  { path: '/kategori', name: 'Kategori' },
  { path: '/barang', name: 'Barang' },
  { path: '/barang-masuk', name: 'Barang Masuk' },
  { path: '/barang-keluar', name: 'Barang Keluar' },
  { path: '/stok-opname', name: 'Stok Opname' },
  { path: '/ruangan', name: 'Ruangan' },
  { path: '/pindah-barang', name: 'Pindah Barang' },
  { path: '/log-tambah', name: 'Log Tambah' },
  { path: '/log-edit', name: 'Log Edit' },
  { path: '/log-hapus', name: 'Log Hapus' },
  { path: '/akun', name: 'Akun' },
  { path: '/akun/edit', name: 'Akun Edit' },
  { path: '/akun/log-reset', name: 'Akun Log Reset' },
  { path: '/akun/log-hapus', name: 'Akun Log Hapus' },
  { path: '/akun/pengaturan', name: 'Pengaturan Akun' },
  { path: '/website/pengaturan', name: 'Pengaturan Sistem' },
];

test.describe('Navbar Sequential Audit', () => {
  let auditResults = [];

  test('Perform Audit Loop', async ({ page }) => {
    page.on('dialog', async dialog => {
        await dialog.accept();
    });

    console.log('Logging in...');
    await page.goto(`${BASE_URL}/login`);
    
    if (!page.url().includes('/dasbor')) {
        await page.fill('input[name="login"]', credentials.username);
        await page.fill('input[name="password"]', credentials.password);
        await page.click('button[type="submit"]');
        await page.waitForURL(`${BASE_URL}/dasbor`);
    }

    for (const pageInfo of pagesToAudit) {
      console.log(`--- Auditing: ${pageInfo.name} (${pageInfo.path}) ---`);
      const result = {
        name: pageInfo.name,
        path: pageInfo.path,
        errors: [],
        checklist: {
          load: 'fail',
          console: 'fail',
          network: 'fail',
          buttons: 'n/a',
          filters: 'n/a',
          table: 'n/a',
          detail: 'n/a',
        }
      };

      const consoleErrors = [];
      const consoleListener = msg => { if (msg.type() === 'error') consoleErrors.push(msg.text()); };
      page.on('console', consoleListener);

      const networkErrors = [];
      const requestfailedListener = request => { 
          const failure = request.failure();
          if (failure) networkErrors.push(`${request.method()} ${request.url()}: ${failure.errorText}`);
      };
      page.on('requestfailed', requestfailedListener);

      try {
        await page.goto(`${BASE_URL}${pageInfo.path}`, { waitUntil: 'networkidle' });
        result.checklist.load = 'pass';
        await page.waitForTimeout(500);

        result.checklist.console = consoleErrors.length === 0 ? 'pass' : 'fail';
        result.checklist.network = networkErrors.length === 0 ? 'pass' : 'fail';
        
        if (consoleErrors.length > 0) result.errors.push(...consoleErrors.map(e => ({ action: 'Page Load', expected: 'No console errors', actual: e, severity: 'medium' })));
        if (networkErrors.length > 0) result.errors.push(...networkErrors.map(e => ({ action: 'Page Load', expected: 'No network errors', actual: e, severity: 'high' })));

        if (await page.locator('table').count() > 0) result.checklist.table = 'pass';
        if (await page.locator('button:has-text("Filter"), .btn-filter').count() > 0) result.checklist.filters = 'pass';
        if (await page.locator('a:has-text("Tambah"), button:has-text("Tambah")').count() > 0) result.checklist.buttons = 'pass';

        // Try to click Detail if exists in first row
        const detailBtn = page.locator('table tr td a:has-text("Detail"), table tr td a:has-text("Review")').first();
        if (await detailBtn.count() > 0 && await detailBtn.isVisible()) {
            await detailBtn.click();
            await page.waitForLoadState('networkidle');
            result.checklist.detail = 'pass';
            // Check for errors on detail page too
            if (consoleErrors.length > result.errors.filter(e => e.action === 'Page Load').length) result.checklist.console = 'fail';
            await page.goBack();
        }

        console.log(`Finished ${pageInfo.name}`);
      } catch (e) {
        result.errors.push({ action: 'Audit', expected: 'Successful navigation', actual: e.message, severity: 'critical' });
      }

      auditResults.push(result);
      page.removeListener('console', consoleListener);
      page.removeListener('requestfailed', requestfailedListener);
    }

    console.log('FINAL_AUDIT_RESULTS:' + JSON.stringify(auditResults));
  });
});

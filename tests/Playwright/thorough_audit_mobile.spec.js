import { test, expect, devices } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const USERS = {
  superadmin: { username: 'superadmin', password: 'password' },
};

async function login(page, user) {
  await page.goto(`${BASE_URL}/login`);
  await page.fill('input[name="login"]', user.username);
  await page.fill('input[name="password"]', user.password);
  await page.click('button[type="submit"]');
  await expect(page).toHaveURL(/.*dasbor/);
}

const TIMESTAMP = Date.now().toString().slice(-6);
const PREFIX = `MB${TIMESTAMP}_`;

test.use({ ...devices['Pixel 5'] });

test.describe('Mobile Responsive Checks', () => {
    test.beforeEach(async ({ page }) => {
        await login(page, USERS.superadmin);
    });

    test('Mobile Navigation & Layout (Pixel 5)', async ({ page }) => {
        await page.goto(`${BASE_URL}/barang`);
        const menuToggle = page.locator('button#sidebar-toggle, .navbar-toggler, button:has-text("Menu")').first();
        if (await menuToggle.isVisible()) {
            await menuToggle.click();
            await expect(page.locator('#sidebar')).toBeVisible();
        }
        const scrollWidth = await page.evaluate(() => document.documentElement.scrollWidth);
        const clientWidth = await page.evaluate(() => document.documentElement.clientWidth);
        expect(scrollWidth).toBeLessThanOrEqual(clientWidth + 5);
    });

    test('Mobile CRUD Smoke: Ruangan', async ({ page }) => {
        await page.goto(`${BASE_URL}/ruangan`);
        await page.click('button:has-text("Tambah Ruangan")');
        await page.fill('input[name="nama_ruangan"]', `${PREFIX}R`);
        await page.selectOption('select[name="tipe_ruangan"]', 'ruang_kelas');
        await page.click('button:has-text("Simpan Ruangan")');
        await page.waitForSelector('text=Ruangan berhasil ditambahkan', { state: 'visible' });
        
        const filterToggle = page.locator('button:has-text("Filter"), .filter-panel-toggle').first();
        if (await filterToggle.isVisible()) {
            await filterToggle.click();
            await page.waitForTimeout(500);
        }

        const searchInput = page.locator('input[placeholder*="Cari"], input[name="search"]').first();
        if (await searchInput.isVisible()) {
            await searchInput.fill(`${PREFIX}R`);
            await page.waitForTimeout(1000);
        }
        
        const mainTable = page.locator('table.brand-table').filter({ hasText: 'No' }).first();
        await expect(mainTable).toContainText(`${PREFIX}R`);
        
        // Cleanup
        await mainTable.locator('tr', { hasText: `${PREFIX}R` }).locator('button:has-text("Detail"), a:has-text("Detail")').first().click();
        // Updated Hapus button text based on blade template
        const hapusBtn = page.locator('button:has-text("Hapus + Kembalikan Stok"), button:has-text("Hapus Ruangan")').first();
        await expect(hapusBtn).toBeVisible();
        page.on('dialog', dialog => dialog.accept());
        await hapusBtn.click();
        await page.waitForSelector('text=Ruangan berhasil dihapus', { state: 'visible' });
    });
});

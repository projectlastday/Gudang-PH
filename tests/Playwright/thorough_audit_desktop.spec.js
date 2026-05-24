import { test, expect, devices } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const USERS = {
  superadmin: { username: 'superadmin', password: 'password' },
  manager: { username: 'manager', password: 'password' },
  guru: { username: 'guru', password: 'password' },
};

const MAIN_PAGES = [
  { path: '/dasbor', title: 'Dashboard' },
  { path: '/barang', title: 'Barang' },
  { path: '/kategori', title: 'Kategori' },
  { path: '/barang-masuk', title: 'Barang Masuk' },
  { path: '/barang-keluar', title: 'Barang Keluar' },
  { path: '/stok-opname', title: 'Stok Opname' },
  { path: '/ruangan', title: 'Ruangan' },
  { path: '/pindah-barang', title: 'Pindah Barang' },
  { path: '/log-tambah', title: 'Log Tambah' },
  { path: '/log-edit', title: 'Log Edit' },
  { path: '/log-hapus', title: 'Log Hapus' },
  { path: '/akun', title: 'Manajemen Akun' },
  { path: '/akun/edit', title: 'Log Audit Akun' },
  { path: '/akun/log-reset', title: 'Log Reset Password' },
  { path: '/akun/log-hapus', title: 'Log Hapus Akun' },
  { path: '/website/pengaturan', title: 'Pengaturan Website' },
];

async function login(page, user) {
  await page.goto(`${BASE_URL}/login`);
  await page.fill('input[name="login"]', user.username);
  await page.fill('input[name="password"]', user.password);
  await page.click('button[type="submit"]');
  await page.waitForURL(url => url.toString().includes('dasbor') || url.toString().includes('barang-keluar'));
}

const TIMESTAMP = Date.now().toString().slice(-6);
const PREFIX = `DT${TIMESTAMP}_`;

test.describe('1. Navigation & Page Check (Superadmin)', () => {
  test.beforeEach(async ({ page }) => {
    await login(page, USERS.superadmin);
  });

  for (const p of MAIN_PAGES) {
    test(`Page Loads: ${p.path}`, async ({ page }) => {
      await page.goto(`${BASE_URL}${p.path}`, { waitUntil: 'networkidle' });
      const title = await page.title();
      expect(title).not.toContain('403');
      expect(title).not.toContain('404');
      await expect(page.locator('main, #content, .content-wrapper').first()).toBeVisible();
    });
  }
});

test.describe('2. Detail & Panel Checks', () => {
  test.beforeEach(async ({ page }) => {
    await login(page, USERS.superadmin);
  });

  test('Barang Masuk Detail URL', async ({ page }) => {
    await page.goto(`${BASE_URL}/barang-masuk`);
    const firstRow = page.locator('table tbody tr').first();
    const detailBtn = firstRow.locator('button[onclick*="showDetail"], a[href*="detail="]').first();
    if (await detailBtn.count() > 0) {
        await detailBtn.click();
        await expect(page.locator('h2:has-text("Edit Barang Masuk"), .brand-card-title:has-text("Edit Barang Masuk")')).toBeVisible();
    }
  });
});

test.describe('3. CRUD Checks (Superadmin)', () => {
    test.beforeEach(async ({ page }) => {
        await login(page, USERS.superadmin);
    });

    test('CRUD: Kategori', async ({ page }) => {
        await page.goto(`${BASE_URL}/kategori`);
        
        await page.click('button:has-text("Tambah Kategori"), #toggle-kategori-form');
        await page.fill('input[name="nama_kategori"]', `${PREFIX}K`);
        await page.click('button:has-text("Simpan")');
        await page.waitForSelector('text=Kategori berhasil ditambahkan', { state: 'visible' });

        const searchInput = page.locator('input[placeholder*="Cari"], input[name="search"]').first();
        if (await searchInput.isVisible()) {
            await searchInput.fill(`${PREFIX}K`);
            await page.waitForTimeout(1000);
        }
        
        // Use a more specific selector to avoid strict mode violation
        const mainTable = page.locator('table.brand-table').filter({ hasText: 'No' }).first();
        const row = mainTable.locator('tr', { hasText: `${PREFIX}K` }).first();
        await row.locator('button:has-text("Detail"), a:has-text("Detail")').first().click();
        
        await expect(page.locator('input[name="nama_kategori"]').last()).toBeVisible();
        await page.locator('input[name="nama_kategori"]').last().fill(`${PREFIX}K_U`);
        await page.click('button:has-text("Update Kategori")');
        await page.waitForSelector('text=Kategori berhasil diperbarui', { state: 'visible' });
        
        if (await searchInput.isVisible()) {
            await searchInput.fill(`${PREFIX}K_U`);
            await page.waitForTimeout(1000);
        }
        await expect(mainTable).toContainText(`${PREFIX}K_U`);

        page.on('dialog', dialog => dialog.accept());
        await page.click('button:has-text("Hapus Kategori")');
        await page.waitForSelector('text=Kategori berhasil dihapus', { state: 'visible' });
        await expect(mainTable).not.toContainText(`${PREFIX}K_U`);
    });
});

test.describe('4. Hak Akses / Visibility Check', () => {
  test('Guru Restricted Menu Visibility', async ({ page }) => {
    await login(page, USERS.guru);
    await expect(page).toHaveURL(/.*barang-keluar/);
    await page.goto(`${BASE_URL}/website/pengaturan`);
    await expect(page.locator('body')).toContainText(/403|Unauthorized|Access Denied|tidak punya hak akses/i);
  });
});

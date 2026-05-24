import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const credentials = {
  username: 'superadmin',
  password: 'password'
};

test.describe.configure({ mode: 'serial' });

test.describe('Deep Transaction CRUD Audit', () => {
  let barangList = [];
  let ruanganList = [];

  test.beforeAll(async ({ browser }) => {
    const page = await browser.newPage();
    page.on('console', msg => {
        if (msg.type() === 'error') console.log(`BROWSER ERROR: ${msg.text()}`);
    });
    // Login
    await page.goto(`${BASE_URL}/login`);
    await page.fill('input[name="login"]', credentials.username);
    await page.fill('input[name="password"]', credentials.password);
    await page.click('button[type="submit"]');
    await page.waitForURL(`${BASE_URL}/dasbor`);

    // Fetch some Barang
    await page.goto(`${BASE_URL}/barang`);
    const headers = await page.locator('table thead th').allInnerTexts();
    const barangColIdx = headers.findIndex(h => h.includes('Barang')) + 1;
    barangList = await page.locator(`table tbody tr td:nth-child(${barangColIdx})`).allInnerTexts();
    barangList = barangList.map(t => t.trim()).filter(t => t.length > 0).slice(0, 3);

    // Fetch some Ruangan
    await page.goto(`${BASE_URL}/ruangan`);
    const rHeaders = await page.locator('table thead th').allInnerTexts();
    const ruanganColIdx = rHeaders.findIndex(h => h.includes('Ruangan')) + 1;
    ruanganList = await page.locator(`table tbody tr td:nth-child(${ruanganColIdx})`).allInnerTexts();
    ruanganList = ruanganList.map(t => t.trim()).filter(t => t.length > 0).slice(0, 3);

    await page.close();
    console.log('Reference Data:', { barangList, ruanganList });
  });

  async function login(page) {
    page.on('dialog', async dialog => {
        console.log(`Dialog: ${dialog.message()}`);
        await dialog.accept();
    });
    page.on('console', msg => {
        if (msg.type() === 'error') console.log(`BROWSER ERROR: ${msg.text()}`);
    });

    await page.goto(`${BASE_URL}/login`);
    if (page.url().includes('/login')) {
        await page.fill('input[name="login"]', credentials.username);
        await page.fill('input[name="password"]', credentials.password);
        await page.click('button[type="submit"]');
        await page.waitForURL(url => url.toString().includes('/dasbor') || url.toString().includes('/onboarding'));
        if (page.url().includes('/onboarding')) {
            await page.goto(`${BASE_URL}/dasbor`);
        }
    }
  }

  test('Barang Masuk Audit', async ({ page }) => {
    await login(page);
    await page.goto(`${BASE_URL}/barang-masuk?open_form=1`);

    // 1. Sanity
    await expect(page).toHaveTitle(/Barang Masuk/);
    
    // 3. Create Flow
    const form = page.locator('#barang-masuk-form-inline form');
    await expect(form).toBeVisible();

    // Fill form
    const testSumber = 'Test Toko ' + Math.random().toString(36).substring(7);
    await form.locator('input[name="sumber"]').fill(testSumber);
    
    // Items
    const itemsWrapper = form.locator('[data-items-wrapper]');
    const firstItem = itemsWrapper.locator('[data-item-row]').first();
    
    const barangInput = firstItem.locator('input[name*="[barang_nama]"]');
    await barangInput.fill(barangList[0]);
    await page.waitForTimeout(800);
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('Enter');

    await firstItem.locator('input[name*="[jumlah_baik]"]').fill('10');
    
    // Submit
    await form.locator('button[type="submit"]').click();
    await expect(page.locator(':text("berhasil")').first()).toBeVisible();

    // 4. Verify in table
    const row = page.locator(`tr:has-text("${testSumber}")`).first();
    await expect(row).toBeVisible();
    await expect(row).toContainText('Pending');

    // 5. Review/Approve
    await row.locator('a:has-text("Review"), a:has-text("Detail")').first().click();
    await page.waitForLoadState('networkidle');
    
    // On detail page
    const approveBtn = page.locator('#submit-approve-btn');
    if (await approveBtn.isVisible()) {
        await approveBtn.click();
        await expect(page.locator(':text("disetujui"), :text("berhasil")').first()).toBeVisible();
    }

    // 6. Cleanup (Delete)
    await page.goto(`${BASE_URL}/barang-masuk`);
    // Toggle bulk to show checkboxes
    const bulkToggle = page.locator('button[data-bulk-toggle="barang-masuk"]');
    if (await bulkToggle.isVisible()) {
        await bulkToggle.click();
    }
    
    const updatedRow = page.locator(`tr:has-text("${testSumber}")`).first();
    const checkbox = updatedRow.locator('input[type="checkbox"]');
    await checkbox.scrollIntoViewIfNeeded();
    await checkbox.check();
    
    // The bulk panel should now be visible or at least the form button
    const bulkForm = page.locator('#barang-masuk-bulk-delete-form');
    await expect(bulkForm).toBeVisible();
    await bulkForm.locator('button[type="submit"]').click();
    
    await expect(page.locator(':text("berhasil"), :text("dihapus")').first()).toBeVisible();
  });

  test('Barang Keluar Audit', async ({ page }) => {
    await login(page);
    await page.goto(`${BASE_URL}/barang-keluar?open_form=1`);

    // 1. Sanity
    await expect(page).toHaveTitle(/Barang Keluar/);

    // 2. Create Flow
    const form = page.locator('#penarikan-form-inline form');
    await expect(form).toBeVisible();
    
    const testUlasan = 'Test Keluar ' + Math.random().toString(36).substring(7);
    await form.locator('textarea[name="ulasan"]').fill(testUlasan);
    
    // Select Ruangan
    const ruanganInput = form.locator('input[name="ruangan_nama"], .autocomplete-ruangan input').first();
    await ruanganInput.fill(ruanganList[0]);
    await page.waitForTimeout(800);
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('Enter');

    // Select Barang
    const itemsWrapper = form.locator('[data-items-wrapper]');
    const firstItem = itemsWrapper.locator('[data-item-row]').first();
    const barangInput = firstItem.locator('input[name*="[barang_nama]"]');
    await barangInput.fill(barangList[0]);
    await page.waitForTimeout(800);
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('Enter');

    await firstItem.locator('input[name*="[jumlah_baik]"]').fill('1');
    
    await form.locator('button[type="submit"]').click();
    await expect(page.locator(':text("berhasil")').first()).toBeVisible();

    // 3. Verify and Approve
    const row = page.locator(`tr:has-text("${testUlasan}")`).first();
    await expect(row).toBeVisible();
    
    await row.locator('a:has-text("Review"), a:has-text("Detail")').first().click();
    const approveBtn = page.locator('#submit-approve-btn');
    if (await approveBtn.isVisible()) {
        await approveBtn.click();
        await expect(page.locator(':text("disetujui"), :text("berhasil")').first()).toBeVisible();
    }

    // 4. Cleanup
    await page.goto(`${BASE_URL}/barang-keluar`);
    const bulkToggle = page.locator('button[data-bulk-toggle="penarikan"], button[data-bulk-toggle="barang-keluar"]');
    if (await bulkToggle.isVisible()) await bulkToggle.click();

    const updatedRow = page.locator(`tr:has-text("${testUlasan}")`).first();
    const checkbox = updatedRow.locator('input[type="checkbox"]');
    await checkbox.scrollIntoViewIfNeeded();
    await checkbox.check();

    const bulkForm = page.locator('#penarikan-bulk-delete-form, #barang-keluar-bulk-delete-form');
    await bulkForm.locator('button[type="submit"]').click();
    await expect(page.locator(':text("berhasil"), :text("dihapus")').first()).toBeVisible();
  });

  test('Stok Opname Audit', async ({ page }) => {
    await login(page);
    await page.goto(`${BASE_URL}/stok-opname?open_form=1`);

    // 1. Sanity
    await expect(page).toHaveTitle(/Stok Opname/);

    // 2. Create Flow
    const form = page.locator('#stok-opname-form-inline form');
    await expect(form).toBeVisible();
    
    // For Stok Opname, usually it's a select for Barang or autocomplete
    const barangInput = form.locator('select[name="barang_id"], input[placeholder*="Barang"]').first();
    if (await barangInput.tagName() === 'SELECT') {
        await barangInput.selectOption({ label: barangList[0] });
    } else {
        await barangInput.fill(barangList[0]);
        await page.waitForTimeout(800);
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('Enter');
    }

    await form.locator('select[name="dari_kondisi"]').selectOption('baik');
    await form.locator('select[name="ke_kondisi"]').selectOption('kurang_baik');
    await form.locator('input[name="qty"]').fill('1');
    
    await form.locator('button[type="submit"]').click();
    await expect(page.locator(':text("berhasil")').first()).toBeVisible();

    // 3. Cleanup
    const bulkToggle = page.locator('button[data-bulk-toggle="stok-opname"]');
    if (await bulkToggle.isVisible()) {
        await bulkToggle.click();
        const row = page.locator(`tr:has-text("${barangList[0]}")`).first();
        await row.locator('input[type="checkbox"]').check();
        const bulkForm = page.locator('#stok-opname-bulk-delete-form');
        await bulkForm.locator('button[type="submit"]').click();
    } else {
        const row = page.locator(`tr:has-text("${barangList[0]}")`).first();
        const deleteBtn = row.locator('button:has-text("Hapus"), a:has-text("Hapus")').first();
        await deleteBtn.click();
    }
    await expect(page.locator(':text("berhasil"), :text("dihapus")').first()).toBeVisible();
  });

  test('Pindah Barang Audit', async ({ page }) => {
    await login(page);
    await page.goto(`${BASE_URL}/pindah-barang?open_form=1`);

    // 1. Sanity
    await expect(page).toHaveTitle(/Pindah Barang/);

    // 2. Create Flow
    const form = page.locator('#pindah-barang-form-inline form');
    await expect(form).toBeVisible();
    
    const testCatatan = 'Test Pindah ' + Math.random().toString(36).substring(7);
    await form.locator('textarea[name="catatan"]').fill(testCatatan);
    
    // Asal
    const asalInput = form.locator('select[name="ruangan_asal_id"], input[placeholder*="Asal"]').first();
    if (await asalInput.tagName() === 'SELECT') {
        const options = await asalInput.locator('option').allInnerTexts();
        const match = options.find(o => o.includes(ruanganList[0]));
        if (match) await asalInput.selectOption({ label: match });
        else await asalInput.selectOption({ index: 1 });
    } else {
        await asalInput.fill(ruanganList[0]);
        await page.waitForTimeout(800);
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('Enter');
    }

    // Tujuan
    const tujuanInput = form.locator('select[name="ruangan_tujuan_id"], input[placeholder*="Tujuan"]').first();
    if (await tujuanInput.tagName() === 'SELECT') {
        const options = await tujuanInput.locator('option').allInnerTexts();
        const match = options.find(o => o.includes(ruanganList[1]));
        if (match) await tujuanInput.selectOption({ label: match });
        else await tujuanInput.selectOption({ index: 2 });
    } else {
        await tujuanInput.fill(ruanganList[1]);
        await page.waitForTimeout(800);
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('Enter');
    }

    // Items
    const itemsWrapper = form.locator('[data-items-wrapper]');
    const firstItem = itemsWrapper.locator('[data-item-row]').first();
    const barangInput = firstItem.locator('input[name*="[barang_nama]"]');
    await barangInput.fill(barangList[0]);
    await page.waitForTimeout(800);
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('Enter');

    await firstItem.locator('input[name*="[jumlah_baik]"]').fill('1');
    
    await form.locator('button[type="submit"]').click();
    await expect(page.locator(':text("berhasil")').first()).toBeVisible();

    // 3. Verify
    const row = page.locator(`tr:has-text("${testCatatan}")`).first();
    await expect(row).toBeVisible();

    // 4. Cleanup
    const bulkToggle = page.locator('button[data-bulk-toggle="pindah-barang"]');
    if (await bulkToggle.isVisible()) await bulkToggle.click();

    await row.locator('input[type="checkbox"]').check();
    const bulkForm = page.locator('#pindah-barang-bulk-delete-form');
    await bulkForm.locator('button[type="submit"]').click();
    await expect(page.locator(':text("berhasil"), :text("dihapus")').first()).toBeVisible();
  });
});

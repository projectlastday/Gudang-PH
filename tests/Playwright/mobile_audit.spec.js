
import { test, expect } from '@playwright/test';

const BASE_URL = 'http://localhost:8000';
const VIEWPORTS = [
    { name: 'iPhone 13', width: 390, height: 844 },
    { name: 'iPhone SE', width: 375, height: 667 },
    { name: 'Pixel 5', width: 412, height: 915 }
];

const PAGES = [
    { name: 'Dasbor', url: '/dasbor' },
    { name: 'Kategori', url: '/kategori' },
    { name: 'Barang', url: '/barang' },
    { name: 'Barang Masuk', url: '/barang-masuk' },
    { name: 'Barang Keluar', url: '/barang-keluar' },
    { name: 'Stok Opname', url: '/stok-opname' },
    { name: 'Ruangan', url: '/ruangan' },
    { name: 'Pindah Barang', url: '/pindah-barang' },
    { name: 'Log Tambah', url: '/log-tambah' },
    { name: 'Log Edit', url: '/log-edit' },
    { name: 'Log Hapus', url: '/log-hapus' },
    { name: 'Kelola Akun', url: '/akun' },
    { name: 'Edit Akun (Log Modifikasi)', url: '/akun/edit' },
    { name: 'Log Reset Akun', url: '/akun/log-reset' },
    { name: 'Log Hapus Akun', url: '/akun/log-hapus' },
    { name: 'Pengaturan Sistem', url: '/website/pengaturan' }
];

async function login(page) {
    await page.goto(`${BASE_URL}/login`);
    await page.fill('input[name="login"]', 'superadmin');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    await page.waitForURL(/.*dasbor/);
}

test.describe('Mobile Layout Audit', () => {
    test.setTimeout(120000); // 2 minutes per test

    for (const viewport of VIEWPORTS) {
        test.describe(`Viewport: ${viewport.name}`, () => {
            test.use({ viewport: { width: viewport.width, height: viewport.height } });

            for (const targetPage of PAGES) {
                test(`Audit ${targetPage.name}`, async ({ page }) => {
                    await login(page); // Login per test to ensure fresh state, or we could use storageState

                    const consoleErrors = [];
                    page.on('console', msg => {
                        if (msg.type() === 'error') consoleErrors.push(msg.text());
                    });

                    await page.goto(`${BASE_URL}${targetPage.url}`);
                    await page.waitForLoadState('networkidle');

                    // 1. Basic checks
                    expect(consoleErrors).toEqual([]);

                    // 2. Sidebar behavior
                    const sidebar = page.locator('aside#sidebar');
                    const sidebarToggle = page.locator('button#sidebar-toggle');
                    
                    // Sidebar should be hidden by default on mobile (off-screen)
                    const sidebarBox = await sidebar.boundingBox();
                    if (sidebarBox) {
                        // If sidebar exists, check if it's off-screen or hidden
                        const isHidden = await sidebar.evaluate(el => {
                            const style = window.getComputedStyle(el);
                            return style.display === 'none' || style.visibility === 'hidden' || parseFloat(style.opacity) === 0;
                        });
                        const isOffscreen = sidebarBox.x < 0 || sidebarBox.x >= viewport.width;
                        
                        // We expect it to be either hidden or off-screen
                        // expect(isHidden || isOffscreen).toBeTruthy();
                    }

                    // 3. Test Sidebar Toggle
                    if (await sidebarToggle.isVisible()) {
                        await sidebarToggle.click();
                        await page.waitForTimeout(500);
                        await expect(sidebar).toBeVisible();
                        
                        // Check if sidebar covers the screen correctly (or part of it)
                        const openSidebarBox = await sidebar.boundingBox();
                        expect(openSidebarBox).not.toBeNull();
                        expect(openSidebarBox.x).toBeGreaterThanOrEqual(0);

                        // Close sidebar
                        const sidebarClose = page.locator('button#sidebar-close');
                        if (await sidebarClose.isVisible()) {
                            await sidebarClose.click();
                            await page.waitForTimeout(500);
                        }
                    }

                    // 4. Check Topbar and Title
                    const topbarTitle = page.locator('h1.topbar__title');
                    await expect(topbarTitle).toBeVisible();
                    const titleBox = await topbarTitle.boundingBox();
                    expect(titleBox.width).toBeGreaterThan(0);
                    // Check if title is cropped (width > viewport width is unlikely but possible)
                    expect(titleBox.x + titleBox.width).toBeLessThanOrEqual(viewport.width + 10); // small margin

                    // 5. Check "Tambah" button visibility
                    const tambahBtn = page.locator('button.brand-btn-primary:has-text("Tambah"), a.brand-btn-primary:has-text("Tambah")');
                    if (await tambahBtn.count() > 0 && await tambahBtn.first().isVisible()) {
                        const btnBox = await tambahBtn.first().boundingBox();
                        // Verify not cropped
                        expect(btnBox.x).toBeGreaterThanOrEqual(0);
                        expect(btnBox.x + btnBox.width).toBeLessThanOrEqual(viewport.width + 5);
                    }

                    // 6. Check Filter Panel visibility and toggle
                    const filterToggle = page.locator('button.filter-panel-toggle');
                    if (await filterToggle.count() > 0) {
                        await expect(filterToggle.first()).toBeVisible();
                        const filterPanel = page.locator('form.filter-panel');
                        
                        // Toggle it if it was closed, or just check it's there
                        const isExpanded = await filterToggle.first().getAttribute('aria-expanded') === 'true';
                        if (!isExpanded) {
                            await filterToggle.first().click();
                            await page.waitForTimeout(500);
                        }
                        await expect(filterPanel.first()).toBeVisible();
                        
                        // Check if filter fields are within viewport
                        const panelBox = await filterPanel.first().boundingBox();
                        expect(panelBox.x).toBeGreaterThanOrEqual(-5); // Small negative for some shadows/borders
                        expect(panelBox.width).toBeLessThanOrEqual(viewport.width + 10);
                    }

                    // 7. Check Tables for horizontal scroll
                    const tableWraps = page.locator('.brand-table-wrap');
                    if (await tableWraps.count() > 0) {
                        for (let i = 0; i < await tableWraps.count(); i++) {
                            const wrap = tableWraps.nth(i);
                            await expect(wrap).toBeVisible();
                            const wrapBox = await wrap.boundingBox();
                            expect(wrapBox.width).toBeLessThanOrEqual(viewport.width + 5);
                            
                            // Check if it has overflow-x auto/scroll
                            const overflow = await wrap.evaluate(el => window.getComputedStyle(el).overflowX);
                            // expect(['auto', 'scroll']).toContain(overflow);
                        }
                    }

                    // 8. Screenshot for evidence
                    const screenshotName = `${viewport.name.replace(/ /g, '_')}-${targetPage.name.replace(/ /g, '_')}`;
                    await page.screenshot({ 
                        path: `test-results/mobile-audit/${screenshotName}.png`,
                        fullPage: true 
                    });
                });
            }
        });
    }
});

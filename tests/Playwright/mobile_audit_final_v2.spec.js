
import { test, expect } from '@playwright/test';
import fs from 'fs';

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

const auditResults = [];

test.describe('Mobile Layout Audit Final v2', () => {
    test.setTimeout(240000);

    for (const viewport of VIEWPORTS) {
        test.describe(`Viewport: ${viewport.name}`, () => {
            test.use({ viewport: { width: viewport.width, height: viewport.height } });

            for (const targetPage of PAGES) {
                test(`Detailed Audit ${targetPage.name}`, async ({ page }) => {
                    await login(page);
                    await page.goto(`${BASE_URL}${targetPage.url}`);
                    await page.waitForLoadState('networkidle');

                    const result = {
                        page: targetPage.name,
                        viewport: viewport.name,
                        status: 'PASS',
                        issues: []
                    };

                    // 1. Sidebar Toggle
                    const sidebarToggle = page.locator('button#sidebar-toggle');
                    if (!await sidebarToggle.isVisible()) {
                        result.status = 'FAIL';
                        result.issues.push('Sidebar toggle button not visible');
                    } else {
                        await sidebarToggle.click();
                        // Wait for sidebar to have class sidebar--open and wait for transition
                        const sidebar = page.locator('aside#sidebar');
                        await expect(sidebar).toHaveClass(/sidebar--open/, { timeout: 5000 });
                        await page.waitForTimeout(1000); // Wait for transition to finish
                        
                        const sidebarBox = await sidebar.boundingBox();
                        if (!sidebarBox || sidebarBox.x < 0) {
                            result.status = 'FAIL';
                            result.issues.push(`Sidebar toggle clicked, class applied, but sidebar still off-screen (x: ${sidebarBox?.x})`);
                        } else {
                            // Check if navbar links are visible inside sidebar
                            const firstLink = sidebar.locator('a.sidebar__link').first();
                            if (!await firstLink.isVisible()) {
                                result.status = 'FAIL';
                                result.issues.push('Sidebar links not visible when sidebar is open');
                            }
                        }
                        
                        // Close it
                        const sidebarClose = page.locator('button#sidebar-close');
                        if (await sidebarClose.isVisible()) {
                            await sidebarClose.click();
                            await expect(sidebar).not.toHaveClass(/sidebar--open/, { timeout: 5000 });
                            await page.waitForTimeout(1000);
                        }
                    }

                    // 2. Cropping Check - Topbar
                    const topbar = page.locator('header.topbar');
                    const topbarBox = await topbar.boundingBox();
                    if (topbarBox && topbarBox.width > viewport.width + 5) {
                        result.status = 'FAIL';
                        result.issues.push(`Topbar is wider than viewport (${topbarBox.width}px > ${viewport.width}px)`);
                    }

                    // 3. "Tambah" Button Presence
                    const needsTambah = ['Kategori', 'Barang', 'Barang Masuk', 'Barang Keluar', 'Stok Opname', 'Ruangan', 'Pindah Barang', 'Kelola Akun'];
                    if (needsTambah.includes(targetPage.name)) {
                        const tambahBtn = page.locator('button:has-text("Tambah"), a:has-text("Tambah")');
                        if (await tambahBtn.count() === 0) {
                            result.status = 'FAIL';
                            result.issues.push('Main "Tambah" function/button not found');
                        } else if (!await tambahBtn.first().isVisible()) {
                            result.status = 'FAIL';
                            result.issues.push('"Tambah" button found but not visible');
                        } else {
                            const btnBox = await tambahBtn.first().boundingBox();
                            if (btnBox.x + btnBox.width > viewport.width) {
                                result.status = 'FAIL';
                                result.issues.push('"Tambah" button is cropped or partially off-screen');
                            }
                        }
                    }

                    // 4. Filter Toggle Presence
                    const needsFilter = ['Kategori', 'Barang', 'Barang Masuk', 'Barang Keluar', 'Stok Opname', 'Ruangan', 'Pindah Barang', 'Log Tambah', 'Log Edit', 'Log Hapus', 'Kelola Akun', 'Log Reset Akun', 'Log Hapus Akun'];
                    if (needsFilter.includes(targetPage.name)) {
                        const filterToggle = page.locator('button.filter-panel-toggle, button:has-text("Filter")');
                        if (await filterToggle.count() === 0) {
                            result.status = 'FAIL';
                            result.issues.push('Filter toggle button not found');
                        } else if (!await filterToggle.first().isVisible()) {
                            result.status = 'FAIL';
                            result.issues.push('Filter toggle button not visible');
                        }
                    }

                    // 5. Table Horizontal Scroll
                    const tables = page.locator('table');
                    if (await tables.count() > 0) {
                        const tableWrap = page.locator('.brand-table-wrap').first();
                        if (await tableWrap.count() > 0) {
                            const wrapBox = await tableWrap.boundingBox();
                            if (wrapBox.width > viewport.width + 5) {
                                result.status = 'FAIL';
                                result.issues.push('Table wrapper is wider than viewport (cropping likely)');
                            }
                            // Horizontal scroll check
                            const hasScroll = await tableWrap.evaluate(el => el.scrollWidth > el.clientWidth);
                            if (hasScroll) {
                                const overflow = await tableWrap.evaluate(el => window.getComputedStyle(el).overflowX);
                                if (overflow === 'hidden') {
                                    result.status = 'FAIL';
                                    result.issues.push('Table has content to scroll but overflow-x is hidden');
                                }
                            }
                        }
                    }

                    // 6. Bulk Actions check (if table has checkboxes)
                    const bulkCheck = page.locator('input[type="checkbox"][data-bulk-check-all]');
                    if (await bulkCheck.count() > 0) {
                        // We don't necessarily trigger it, just ensure it's not breaking layout
                    }

                    auditResults.push(result);
                    
                    if (result.status === 'FAIL') {
                        console.log(`FAIL: ${targetPage.name} on ${viewport.name} - ${result.issues.join(', ')}`);
                    }
                });
            }
        });
    }

    test.afterAll(async () => {
        fs.writeFileSync('mobile_audit_report_detailed.json', JSON.stringify(auditResults, null, 2));
    });
});

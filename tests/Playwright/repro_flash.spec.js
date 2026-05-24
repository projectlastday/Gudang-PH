import { test, expect } from '@playwright/test';

test('aggressive black flash detection', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 720 });

    page.on('console', msg => {
        if (msg.text().includes('FLASH_DETECTED')) {
            console.warn(`[REPRO] ${msg.text()}`);
        }
    });

    await page.addInitScript(() => {
        const isBlack = (color) => color === 'rgb(0, 0, 0)' || color === 'black' || color === '#000000';
        
        const checkAll = () => {
            const elements = document.querySelectorAll('*');
            elements.forEach(el => {
                const style = window.getComputedStyle(el);
                if (isBlack(style.backgroundColor)) {
                    if (style.display !== 'none' && style.visibility !== 'hidden' && el.offsetWidth > 100) {
                        console.log(`FLASH_DETECTED: ${el.tagName}.${el.className} has black background`);
                    }
                }
            });
        };

        const observer = new MutationObserver(checkAll);
        observer.observe(document.documentElement, { attributes: true, subtree: true, childList: true });
        
        setInterval(checkAll, 50); // Periodic check too
    });

    // Login
    await page.goto('http://localhost:8000/login');
    await page.fill('input[name="login"]', 'superadmin');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');

    await expect(page).toHaveURL(/.*dasbor/, { timeout: 15000 });

    const routes = [
        'barang-keluar',
        'barang-masuk',
        'stok-opname',
        'log-tambah',
        'log-edit'
    ];

    for (let i = 0; i < 3; i++) {
        for (const route of routes) {
            console.log(`Navigating to ${route} (iteration ${i + 1})`);
            const sidebarLink = page.locator(`.sidebar__link[href*="${route}"]`);
            await sidebarLink.click();
            await page.waitForLoadState('load');
            await page.waitForTimeout(100);
        }
    }
});

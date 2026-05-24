import { test, expect } from '@playwright/test';

test('fouc detection', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 720 });

    page.on('console', msg => {
        if (msg.text().includes('FOUC_DETECTED')) {
            console.warn(`[REPRO] ${msg.text()}`);
        }
    });

    await page.addInitScript(() => {
        const check = () => {
            const sidebar = document.getElementById('sidebar');
            if (sidebar && window.innerWidth >= 1024) {
                const style = window.getComputedStyle(sidebar);
                if (style.transform.includes('matrix') && !style.transform.includes('1, 0, 0, 1, 0, 0')) {
                    console.log(`FOUC_DETECTED: Sidebar has transform ${style.transform} at ${window.location.pathname}`);
                }
            }
        };
        const observer = new MutationObserver(check);
        observer.observe(document.documentElement, { attributes: true, subtree: true, childList: true });
    });

    await page.goto('http://localhost:8000/login');
    await page.fill('input[name="login"]', 'superadmin');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');

    await expect(page).toHaveURL(/.*dasbor/);

    const targetRoute = 'barang-keluar';
    const sidebarLink = page.locator(`.sidebar__link[href*="${targetRoute}"]`);
    await sidebarLink.click();
    await page.waitForLoadState('load');
});

import { test, expect } from '@playwright/test';

test('repro flash with slow network', async ({ browser }) => {
    const context = await browser.newContext({
        javaScriptEnabled: true,
        // No built-in networkConditions in newContext options in standard Playwright API for some versions,
        // but let's use the standard way if available or just use route delay.
    });
    
    // Alternative: use route to delay everything
    await context.route('**/*', async (route) => {
        await new Promise(resolve => setTimeout(resolve, 500));
        await route.continue();
    });

    const page = await context.newPage();
    await page.setViewportSize({ width: 1280, height: 720 });

    await page.goto('http://localhost:8000/login');
    await page.fill('input[name="login"]', 'superadmin');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    
    await expect(page).toHaveURL(/.*dasbor/, { timeout: 30000 });

    const targetRoute = 'barang-keluar';
    console.log(`Navigating to ${targetRoute} with slow network...`);
    
    const sidebarLink = page.locator(`.sidebar__link[href*="${targetRoute}"]`);
    await sidebarLink.click();
    
    // Rapidly take screenshots
    for (let i = 0; i < 30; i++) {
        await page.screenshot({ path: `test-results/slow-frames/frame-${i}.png` });
        await page.waitForTimeout(50);
    }
});

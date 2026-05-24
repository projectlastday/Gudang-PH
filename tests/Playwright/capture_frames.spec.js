import { test, expect } from '@playwright/test';
import fs from 'fs';

test('capture page load frames', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 720 });

    // Login first
    await page.goto('http://localhost:8000/login');
    await page.fill('input[name="login"]', 'superadmin');
    await page.fill('input[name="password"]', 'password');
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/.*dasbor/);

    const targetRoute = 'barang-keluar';
    console.log(`Navigating to ${targetRoute} and capturing frames...`);

    // We use a separate page or just trigger navigation
    // To capture frames during navigation, we can use a loop of screenshots
    
    const sidebarLink = page.locator(`.sidebar__link[href*="${targetRoute}"]`);
    
    // Trigger navigation but don't wait for it yet
    await sidebarLink.click();
    
    // Rapidly take screenshots for 1 second
    for (let i = 0; i < 20; i++) {
        await page.screenshot({ path: `test-results/frames/frame-${i}.png` });
        await page.waitForTimeout(50);
    }
    
    console.log('Frames captured in test-results/frames/');
});

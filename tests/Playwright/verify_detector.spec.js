import { test, expect } from '@playwright/test';

test('verify black flash detection', async ({ page }) => {
    await page.setViewportSize({ width: 1280, height: 720 });

    let flashDetected = false;
    page.on('console', msg => {
        if (msg.text().includes('FLASH_DETECTED')) {
            console.warn(`[REPRO] ${msg.text()}`);
            flashDetected = true;
        }
    });

    await page.addInitScript(() => {
        const check = () => {
            const bodyBg = window.getComputedStyle(document.body).backgroundColor;
            if (bodyBg === 'rgb(0, 0, 0)' || bodyBg === 'black') {
                console.log(`FLASH_DETECTED: body=${bodyBg} at ${window.location.pathname}`);
            }
        };
        const observer = new MutationObserver(check);
        observer.observe(document.documentElement, { attributes: true, subtree: true, childList: true });
        window.addEventListener('DOMContentLoaded', check);
    });

    await page.goto('http://localhost:8000/login');
    
    // Inject a fake black flash
    await page.evaluate(() => {
        document.body.style.backgroundColor = 'black';
        setTimeout(() => {
            document.body.style.backgroundColor = '';
        }, 50);
    });

    expect(flashDetected).toBe(true);
});

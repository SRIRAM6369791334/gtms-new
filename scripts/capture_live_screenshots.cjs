const { chromium } = require('@playwright/test');
const fs = require('fs');
const path = require('path');

(async () => {
    const outDir = path.join(__dirname, '..', 'docs', 'images', 'live');
    if (!fs.existsSync(outDir)) {
        fs.mkdirSync(outDir, { recursive: true });
    }

    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } });
    const page = await context.newPage();

    console.log('Navigating to login page...');
    await page.goto('http://127.0.0.1:8000/login');
    await page.waitForLoadState('networkidle');
    await page.screenshot({ path: path.join(outDir, '01_login.png') });
    console.log('Captured 01_login.png');

    await page.fill('input[name="email"]', 'admin@gtms.com');
    await page.fill('input[name="password"]', 'admin123');
    await page.click('button[type="submit"]');

    await page.waitForURL('**/dashboard', { timeout: 10000 });
    await page.waitForTimeout(1500); // Wait for chart and counters
    await page.screenshot({ path: path.join(outDir, '02_dashboard.png') });
    console.log('Captured 02_dashboard.png');

    await browser.close();
    console.log('Done!');
})();

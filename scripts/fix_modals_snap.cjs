const { chromium } = require('@playwright/test');
const fs = require('fs');
const path = require('path');

const outDir = path.join(__dirname, '..', 'docs', 'images', 'raw_live');

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({
        viewport: { width: 1440, height: 900 },
        deviceScaleFactor: 1.5
    });
    const page = await context.newPage();

    async function cleanupPage() {
        await page.evaluate(() => {
            document.querySelectorAll('#preloader, .preloader, [class*="lds-"]').forEach(el => el.remove());
            document.body.classList.remove('loading');
            const mainWrapper = document.getElementById('main-wrapper');
            if (mainWrapper) {
                mainWrapper.classList.remove('menu-toggle');
                mainWrapper.setAttribute('data-sidebar-style', 'full');
            }
        });
    }

    // Login
    await page.goto('http://127.0.0.1:8000/login', { waitUntil: 'networkidle' });
    await page.fill('input[name="email"]', 'admin@gtms.com');
    await page.fill('input[name="password"]', 'admin123');
    await page.click('button[type="submit"]');
    await page.waitForURL('**/dashboard');
    await page.waitForTimeout(1000);

    // 1. Branch Modal
    console.log('Capturing 04_branch_create_modal.png...');
    await page.goto('http://127.0.0.1:8000/branch', { waitUntil: 'networkidle' });
    await cleanupPage();
    await page.waitForTimeout(600);
    const branchBtn = await page.$('button[data-bs-target="#branchModal"]');
    if (branchBtn) {
        await branchBtn.click();
        await page.waitForTimeout(800);
        await cleanupPage();
        await page.screenshot({ path: path.join(outDir, '04_branch_create_modal.png') });
        console.log('Saved 04_branch_create_modal.png');
        
        // inspect modal dialog bounding box
        const m = await page.$('#branchModal .modal-content');
        if (m) {
            const b = await m.boundingBox();
            console.log('branchModal scaled:', {
                x: Math.round(b.x * 920 / 1440),
                y: Math.round(b.y * 560 / 900),
                w: Math.round(b.width * 920 / 1440),
                h: Math.round(b.height * 560 / 900)
            });
        }
    }

    // 2. Roles modal
    console.log('Capturing 06_roles_create_modal.png...');
    await page.goto('http://127.0.0.1:8000/roles', { waitUntil: 'networkidle' });
    await cleanupPage();
    await page.waitForTimeout(600);
    const roleBtn = await page.$('button[data-bs-target="#roleModal"]');
    if (roleBtn) {
        await roleBtn.click();
        await page.waitForTimeout(800);
        await cleanupPage();
        await page.screenshot({ path: path.join(outDir, '06_roles_create_modal.png') });
        console.log('Saved 06_roles_create_modal.png');
    }

    // 3. User modal
    console.log('Capturing 08_users_create_modal.png...');
    await page.goto('http://127.0.0.1:8000/user', { waitUntil: 'networkidle' });
    await cleanupPage();
    await page.waitForTimeout(600);
    const userBtn = await page.$('button[data-bs-target="#userModal"]');
    if (userBtn) {
        await userBtn.click();
        await page.waitForTimeout(800);
        await cleanupPage();
        await page.screenshot({ path: path.join(outDir, '08_users_create_modal.png') });
        console.log('Saved 08_users_create_modal.png');
    }

    await browser.close();
    console.log('All modals captured successfully!');
})();

const { chromium } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { getHtmlTemplate } = require('./composite_template.cjs');

async function main() {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ viewport: { width: 1340, height: 700 } });

    const rawPath = path.resolve('docs/images/raw_live/01_login.png');
    const imgBase64 = fs.readFileSync(rawPath).toString('base64');
    const imgSrc = 'data:image/png;base64,' + imgBase64;

    const callouts = [
        { num: 1, label: 'GTMS Logo & Brand', desc: 'Portal logo & quarry backdrop', color: '#E67E22', box: { x: 45, y: 195, w: 90, h: 65 } },
        { num: 2, label: 'Portal Highlights', desc: 'Guided Process & Tracking', color: '#E67E22', box: { x: 40, y: 275, w: 260, h: 125 } },
        { num: 3, label: 'Portal Status Badge', desc: 'GTMS Mining Statutory Portal', color: '#0284C7', box: { x: 505, y: 180, w: 125, h: 28 } },
        { num: 4, label: 'Email or Employee ID', desc: 'Enter registered email or ID', color: '#0284C7', box: { x: 505, y: 262, w: 125, h: 26 } },
        { num: 5, label: 'Password Field', desc: 'Enter your account password', color: '#0284C7', box: { x: 505, y: 310, w: 125, h: 26 } },
        { num: 6, label: 'Show / Hide Password', desc: 'Eye icon to reveal password', color: '#E67E22', box: { x: 595, y: 310, w: 35, h: 26 } },
        { num: 7, label: 'Remember Me', desc: 'Stay signed in on this device', color: '#0284C7', box: { x: 495, y: 345, w: 60, h: 22 } },
        { num: 8, label: 'Forgot Password?', desc: 'View admin reset instructions', color: '#E67E22', box: { x: 565, y: 345, w: 65, h: 22 } },
        { num: 9, label: 'Sign In & Help Footer', desc: 'Submit button & Contact Admin', color: '#0284C7', box: { x: 505, y: 375, w: 125, h: 70 } }
    ];

    const html = getHtmlTemplate({
        imgSrc,
        topTitle: 'GTMS Mining Statutory Portal - Complete User Guide',
        guideTitle: 'UI Element Reference',
        caption: 'Figure 1.1 — GTMS Login Page UI Components (#1 – #9)',
        callouts
    });

    await page.setContent(html);
    fs.mkdirSync('docs/images/final_figures', { recursive: true });
    const outPath = path.resolve('docs/images/final_figures/figure_1_1_login.png');
    await page.screenshot({ path: outPath });
    await browser.close();
    console.log('Saved:', outPath, 'size:', fs.statSync(outPath).size);
}

main().catch(console.error);

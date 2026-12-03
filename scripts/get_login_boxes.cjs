const { chromium } = require('@playwright/test');

(async () => {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ viewport: { width: 1440, height: 900 } });
    await page.goto('http://127.0.0.1:8000/login');
    await page.waitForTimeout(1000);

    const paneW = 920;
    const paneH = 560;
    const scaleX = paneW / 1440;
    const scaleY = paneH / 900;

    const queries = [
        { num: 1, label: 'GTMS Logo & Brand', sel: '.login-art img' },
        { num: 2, label: 'Portal Highlights', sel: '.login-art .login-feature:first-of-type, .login-art .login-feature' },
        { num: 3, label: 'Portal Status Badge', sel: '.portal-badge' },
        { num: 4, label: 'Email or Employee ID', sel: '.auth-input-group:has(#loginEmail)' },
        { num: 5, label: 'Password Field', sel: '.auth-input-group:has(#loginPassword)' },
        { num: 6, label: 'Show / Hide Password', sel: '#togglePasswordBtn' },
        { num: 7, label: 'Remember Me', sel: '.form-check:has(#rememberMe)' },
        { num: 8, label: 'Forgot Password?', sel: 'a[data-bs-target="#forgotPasswordModal"]' },
        { num: 9, label: 'Sign In & Help Footer', sel: '#submitBtn' }
    ];

    // For highlights, let's get the box wrapping both .login-feature elements
    const features = await page.$$('.login-feature');
    if (features.length >= 2) {
        const b1 = await features[0].boundingBox();
        const b2 = await features[1].boundingBox();
        const combined = {
            x: Math.min(b1.x, b2.x),
            y: Math.min(b1.y, b2.y),
            width: Math.max(b1.x + b1.width, b2.x + b2.width) - Math.min(b1.x, b2.x),
            height: Math.max(b1.y + b1.height, b2.y + b2.height) - Math.min(b1.y, b2.y)
        };
        console.log('Combined features raw:', combined);
        console.log('Combined features scaled:', {
            x: Math.round(combined.x * scaleX),
            y: Math.round(combined.y * scaleY),
            w: Math.round(combined.width * scaleX),
            h: Math.round(combined.height * scaleY)
        });
    }

    for (const q of queries) {
        const el = await page.$(q.sel);
        if (el) {
            const b = await el.boundingBox();
            if (b) {
                const scaled = {
                    num: q.num,
                    label: q.label,
                    raw: { x: Math.round(b.x), y: Math.round(b.y), w: Math.round(b.width), h: Math.round(b.height) },
                    box: {
                        x: Math.round(b.x * scaleX),
                        y: Math.round(b.y * scaleY),
                        w: Math.round(b.width * scaleX),
                        h: Math.round(b.height * scaleY)
                    }
                };
                console.log(JSON.stringify(scaled));
            }
        }
    }

    // Also get the full email input group including its label
    const emailGroup = await page.$('div:has(#loginEmail)');
    if (emailGroup) {
        const eb = await emailGroup.boundingBox();
        console.log('Email with label scaled:', {
            x: Math.round(eb.x * scaleX),
            y: Math.round(eb.y * scaleY),
            w: Math.round(eb.width * scaleX),
            h: Math.round(eb.height * scaleY)
        });
    }

    // Also get password group
    const pwGroup = await page.$('div:has(#loginPassword)');
    if (pwGroup) {
        const pb = await pwGroup.boundingBox();
        console.log('Password with label scaled:', {
            x: Math.round(pb.x * scaleX),
            y: Math.round(pb.y * scaleY),
            w: Math.round(pb.width * scaleX),
            h: Math.round(pb.height * scaleY)
        });
    }

    // Also get the submit button + footer combined
    const submitEl = await page.$('#submitBtn');
    const footerEl = await page.$('.auth-trust-footer');
    if (submitEl && footerEl) {
        const sb = await submitEl.boundingBox();
        const fb = await footerEl.boundingBox();
        const combinedFooter = {
            x: Math.min(sb.x, fb.x),
            y: Math.min(sb.y, fb.y),
            width: Math.max(sb.x + sb.width, fb.x + fb.width) - Math.min(sb.x, fb.x),
            height: Math.max(sb.y + sb.height, fb.y + fb.height) - Math.min(sb.y, fb.y)
        };
        console.log('Submit + Footer combined scaled:', {
            x: Math.round(combinedFooter.x * scaleX),
            y: Math.round(combinedFooter.y * scaleY),
            w: Math.round(combinedFooter.width * scaleX),
            h: Math.round(combinedFooter.height * scaleY)
        });
    }

    await browser.close();
})();

const { chromium } = require('@playwright/test');
const fs = require('fs');
const path = require('path');

const outDir = path.join(__dirname, '..', 'docs', 'images', 'raw_live');
if (!fs.existsSync(outDir)) {
    fs.mkdirSync(outDir, { recursive: true });
}

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({
        viewport: { width: 1440, height: 900 },
        deviceScaleFactor: 1.5
    });
    const page = await context.newPage();

    async function cleanupPage() {
        await page.evaluate(() => {
            // Remove preloader elements
            document.querySelectorAll('#preloader, .preloader, [class*="lds-"]').forEach(el => el.remove());
            document.body.classList.remove('loading');
            
            // Expand sidebar
            const mainWrapper = document.getElementById('main-wrapper');
            if (mainWrapper) {
                mainWrapper.classList.remove('menu-toggle');
                mainWrapper.setAttribute('data-sidebar-style', 'full');
            }
        });
    }

    async function snap(url, filename, waitSelector = null, actionBeforeSnap = null) {
        try {
            console.log(`Navigating to ${url} -> ${filename}...`);
            await page.goto(url, { waitUntil: 'networkidle', timeout: 20000 });
            if (waitSelector) {
                await page.waitForSelector(waitSelector, { timeout: 6000 }).catch(() => {});
            }
            await page.waitForTimeout(1000);
            await cleanupPage();
            if (actionBeforeSnap) {
                await actionBeforeSnap(page);
                await page.waitForTimeout(600);
                await cleanupPage();
            }
            const filePath = path.join(outDir, filename);
            await page.screenshot({ path: filePath });
            console.log(`Saved: ${filename}`);
        } catch (err) {
            console.error(`Failed ${url}: ${err.message}`);
        }
    }

    // 1. Login Page
    await snap('http://127.0.0.1:8000/login', '01_login.png');

    // Perform Login
    console.log('Logging in...');
    await page.fill('input[name="email"]', 'admin@gtms.com');
    await page.fill('input[name="password"]', 'admin123');
    await page.click('button[type="submit"]');
    await page.waitForURL('**/dashboard', { timeout: 10000 });
    await page.waitForTimeout(1500);
    await cleanupPage();

    // 2. Dashboard
    await snap('http://127.0.0.1:8000/dashboard', '02_dashboard.png');

    // 3. Department
    await snap('http://127.0.0.1:8000/branch', '03_branch_directory.png');
    await snap('http://127.0.0.1:8000/branch', '04_branch_create_modal.png', null, async (p) => {
        const btn = await p.$('button[data-bs-target="#addDepartmentModal"], button:has-text("Department"), a:has-text("Department")');
        if (btn) await btn.click();
    });

    // 4. Roles
    await snap('http://127.0.0.1:8000/roles', '05_roles_directory.png');
    await snap('http://127.0.0.1:8000/roles', '06_roles_create_modal.png', null, async (p) => {
        const btn = await p.$('button[data-bs-target="#addRoleModal"], button:has-text("Role"), a:has-text("Role")');
        if (btn) await btn.click();
    });

    // 5. Users
    await snap('http://127.0.0.1:8000/user', '07_users_directory.png');
    await snap('http://127.0.0.1:8000/user', '08_users_create_modal.png', null, async (p) => {
        const btn = await p.$('button[data-bs-target="#addUserModal"], button:has-text("User"), a:has-text("User")');
        if (btn) await btn.click();
    });

    // 6. Customers & Tracking
    await snap('http://127.0.0.1:8000/customers', '09_customers_directory.png');
    await snap('http://127.0.0.1:8000/customer-tracking', '10_customer_tracking.png');

    // 7. Lease Applications
    await snap('http://127.0.0.1:8000/application', '11_lease_application_directory.png');
    await snap('http://127.0.0.1:8000/step1', '12_lease_step1.png');
    await snap('http://127.0.0.1:8000/step2', '13_lease_step2.png');
    await snap('http://127.0.0.1:8000/step3', '14_lease_step3.png');
    await snap('http://127.0.0.1:8000/step4', '15_lease_step4.png');
    await snap('http://127.0.0.1:8000/step5', '16_lease_step5.png');
    await snap('http://127.0.0.1:8000/step6', '17_lease_step6.png');
    await snap('http://127.0.0.1:8000/step7', '18_lease_step7.png');
    await snap('http://127.0.0.1:8000/step8', '19_lease_step8.png');
    await snap('http://127.0.0.1:8000/viewapplication?id=1', '20_lease_viewapplication.png');

    // 8. Mining Portal
    await snap('http://127.0.0.1:8000/miningplan', '21_mining_plan_directory.png');
    for (let step = 1; step <= 9; step++) {
        await snap(`http://127.0.0.1:8000/newapplication?step=${step}`, `22_mining_step${step}.png`);
    }
    await snap('http://127.0.0.1:8000/projectfolder', '23_projectfolder_index.png');
    await snap('http://127.0.0.1:8000/projectfolder?id=1', '24_projectfolder_dossier.png');
    await snap('http://127.0.0.1:8000/document', '25_document_checklist.png');
    await snap('http://127.0.0.1:8000/process', '26_mining_process_directory.png');
    await snap('http://127.0.0.1:8000/process?id=1', '27_mining_process_stepper.png');

    // 9. Environment Clearance
    await snap('http://127.0.0.1:8000/eviron', '28_environment_directory.png');
    await snap('http://127.0.0.1:8000/eviron/create', '29_environment_create.png');
    await snap('http://127.0.0.1:8000/eviron/1', '30_environment_dossier.png');
    await snap('http://127.0.0.1:8000/ec-certificate', '31_ec_certificate.png');
    await snap('http://127.0.0.1:8000/ec-compliance', '32_ec_compliance.png');

    // 10. PPT Department
    await snap('http://127.0.0.1:8000/ppt-department', '33_ppt_directory.png');
    await snap('http://127.0.0.1:8000/ppt-department/step/1', '34_ppt_step1.png');
    await snap('http://127.0.0.1:8000/ppt-department/1', '35_ppt_dossier.png');

    // 11. DGPS Survey
    await snap('http://127.0.0.1:8000/dgps-survey', '36_dgps_directory.png');
    await snap('http://127.0.0.1:8000/dgps-survey/step/1', '37_dgps_step1.png');
    await snap('http://127.0.0.1:8000/dgps-survey/1', '38_dgps_dossier.png');

    // 12. Drone Survey
    await snap('http://127.0.0.1:8000/drone-survey', '39_drone_directory.png');
    await snap('http://127.0.0.1:8000/drone-survey/step/1', '40_drone_step1.png');
    await snap('http://127.0.0.1:8000/drone-survey/1', '41_drone_dossier.png');

    // 13. Accounts Module
    await snap('http://127.0.0.1:8000/accounts/quotations', '42_accounts_quotations.png');
    await snap('http://127.0.0.1:8000/accounts/quotations/create', '43_accounts_quotation_create.png');
    await snap('http://127.0.0.1:8000/accounts/payments/create', '44_accounts_payment_collect.png');
    await snap('http://127.0.0.1:8000/accounts/receipts', '45_accounts_receipts.png');
    await snap('http://127.0.0.1:8000/accounts/ledger', '46_accounts_ledger.png');
    await snap('http://127.0.0.1:8000/accounts/reports', '47_accounts_reports.png');

    // 14. Master Pipeline
    await snap('http://127.0.0.1:8000/master-pipeline', '48_master_pipeline.png');
    await snap('http://127.0.0.1:8000/master-pipeline/timeline/1', '49_master_pipeline_timeline.png');

    await browser.close();
    console.log('All fresh screenshots captured successfully from scratch!');
})();

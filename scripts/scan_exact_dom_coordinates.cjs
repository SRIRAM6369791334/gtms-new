const { chromium } = require('@playwright/test');
const fs = require('fs');
const path = require('path');

const PANE_W = 920;
const PANE_H = 560;
const VIEW_W = 1440;
const VIEW_H = 900;
const SCALE_X = PANE_W / VIEW_W; // 0.638888
const SCALE_Y = PANE_H / VIEW_H; // 0.622222

function scaleBox(b) {
    if (!b) return null;
    return {
        x: Math.max(0, Math.min(PANE_W - 10, Math.round(b.x * SCALE_X))),
        y: Math.max(0, Math.min(PANE_H - 10, Math.round(b.y * SCALE_Y))),
        w: Math.max(10, Math.min(PANE_W, Math.round(b.width * SCALE_X))),
        h: Math.max(10, Math.min(PANE_H, Math.round(b.height * SCALE_Y)))
    };
}

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({
        viewport: { width: VIEW_W, height: VIEW_H },
        deviceScaleFactor: 1.5
    });
    const page = await context.newPage();

    async function cleanup() {
        await page.evaluate(() => {
            document.querySelectorAll('#preloader, .preloader, [class*="lds-"]').forEach(el => el.remove());
            document.body.classList.remove('loading');
            const mw = document.getElementById('main-wrapper');
            if (mw) {
                mw.classList.remove('menu-toggle');
                mw.setAttribute('data-sidebar-style', 'full');
            }
        });
    }

    async function getBox(sel) {
        try {
            const el = await page.$(sel);
            if (!el) return null;
            const b = await el.boundingBox();
            return scaleBox(b);
        } catch (e) {
            return null;
        }
    }

    // Login
    await page.goto('http://127.0.0.1:8000/login', { waitUntil: 'networkidle' });
    await page.fill('input[name="email"]', 'admin@gtms.com');
    await page.fill('input[name="password"]', 'admin123');
    await page.click('button[type="submit"]');
    await page.waitForURL('**/dashboard');
    await page.waitForTimeout(1000);
    await cleanup();

    const results = {};

    // 1. Dashboard
    console.log('Scanning Dashboard...');
    await page.goto('http://127.0.0.1:8000/dashboard', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(800);
    
    // Header
    const dashHeader = await getBox('.header .header-content, .header');
    const dashSidebar = await getBox('.dlabnav');
    // Top 4 KPI cards (Active, Pending, Approved, Archived)
    const kpiRow1 = await page.$$('.row:has(.card) .col-xl-3, .row:has(.card) .col-sm-6');
    const bKpi1 = kpiRow1[0] ? scaleBox(await kpiRow1[0].boundingBox()) : null;
    const bKpi2 = kpiRow1[1] ? scaleBox(await kpiRow1[1].boundingBox()) : null;
    const bKpi3 = kpiRow1[2] ? scaleBox(await kpiRow1[2].boundingBox()) : null;
    const bKpi4 = kpiRow1[3] ? scaleBox(await kpiRow1[3].boundingBox()) : null;
    // Monthly chart card
    const chartCard = await getBox('.card:has(canvas), .card:has(#chart), .card:has(.chart)');
    // Recent applications table
    const recentTable = await getBox('.card:has(table)');

    results['figure_2_1_dashboard'] = {
        topNav: dashHeader || { x: 175, y: 0, w: 745, h: 48 },
        sidebar: dashSidebar || { x: 0, y: 0, w: 175, h: 560 },
        kpi1: bKpi1,
        kpi2: bKpi2,
        kpi3: bKpi3,
        kpi4: bKpi4,
        chart: chartCard,
        table: recentTable
    };
    console.log('Dashboard measured:', results['figure_2_1_dashboard']);

    // 2. Branch Directory
    console.log('Scanning Branch Directory...');
    await page.goto('http://127.0.0.1:8000/branch', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_3_1_branch_directory'] = {
        sidebarActive: await getBox('.dlabnav li.mm-active, .dlabnav .sub-menu a.mm-active'),
        addBtn: await getBox('button[data-bs-target="#branchModal"]'),
        filter: await getBox('.dataTables_filter, input[type="search"], .input-group:has(input)'),
        table: await getBox('table, .table-responsive'),
        actions: await getBox('table tbody tr:first-child td:last-child')
    };
    console.log('Branch Directory measured:', results['figure_3_1_branch_directory']);

    // 3. Roles Directory
    console.log('Scanning Roles Directory...');
    await page.goto('http://127.0.0.1:8000/roles', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_3_3_roles_directory'] = {
        sidebarActive: await getBox('.dlabnav li.mm-active, .dlabnav .sub-menu a.mm-active'),
        addBtn: await getBox('button[data-bs-target="#roleModal"]'),
        filter: await getBox('.dataTables_filter, input[type="search"]'),
        table: await getBox('table, .table-responsive'),
        actions: await getBox('table tbody tr:first-child td:last-child')
    };
    console.log('Roles Directory measured:', results['figure_3_3_roles_directory']);

    // 4. Users Directory
    console.log('Scanning Users Directory...');
    await page.goto('http://127.0.0.1:8000/user', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_3_4_users_directory'] = {
        sidebarActive: await getBox('.dlabnav li.mm-active, .dlabnav .sub-menu a.mm-active'),
        addBtn: await getBox('button[data-bs-target="#userModal"]'),
        filter: await getBox('.dataTables_filter, input[type="search"]'),
        table: await getBox('table, .table-responsive'),
        roleCol: await getBox('table tbody tr:first-child td:nth-child(4)'),
        actions: await getBox('table tbody tr:first-child td:last-child')
    };
    console.log('Users Directory measured:', results['figure_3_4_users_directory']);

    // 5. Customers Directory
    console.log('Scanning Customers Directory...');
    await page.goto('http://127.0.0.1:8000/customers', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_4_1_customers_directory'] = {
        sidebarActive: await getBox('.dlabnav li.mm-active, .dlabnav a[href*="customer"]'),
        addBtn: await getBox('button:has-text("Customer"), a:has-text("Customer")'),
        filter: await getBox('.dataTables_filter, input[type="search"]'),
        table: await getBox('table, .table-responsive'),
        actions: await getBox('table tbody tr:first-child td:last-child')
    };
    console.log('Customers Directory measured:', results['figure_4_1_customers_directory']);

    // 6. Customer Tracking
    console.log('Scanning Customer Tracking...');
    await page.goto('http://127.0.0.1:8000/customer-tracking', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_4_2_customer_tracking'] = {
        clientSelect: await getBox('select, .select2, input[type="search"]'),
        summaryCard: await getBox('.card:first-of-type'),
        tabsOrProjects: await getBox('.nav-tabs, .card:has(table)'),
        financialCard: await getBox('.card:has-text("Payment"), .card:has-text("Receipt"), .card:last-of-type')
    };
    console.log('Customer Tracking measured:', results['figure_4_2_customer_tracking']);

    // 7. Lease Applications Directory
    console.log('Scanning Lease Applications...');
    await page.goto('http://127.0.0.1:8000/application', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_5_1_lease_directory'] = {
        sidebarActive: await getBox('.dlabnav a[href*="application"]'),
        newBtn: await getBox('a[href*="step1"], a:has-text("Application"), button:has-text("Application")'),
        filter: await getBox('.dataTables_filter, input[type="search"]'),
        table: await getBox('table, .table-responsive'),
        actions: await getBox('table tbody tr:first-child td:last-child')
    };
    console.log('Lease Directory measured:', results['figure_5_1_lease_directory']);

    // 8. Lease Step 1
    console.log('Scanning Lease Step 1...');
    await page.goto('http://127.0.0.1:8000/step1', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_5_2_lease_step1'] = {
        stepper: await getBox('.step-wizard, .nav-pills, .step-progress, .card:first-of-type'),
        customerSelect: await getBox('select[name="customer_id"], .form-group:has(select)'),
        inputsRow: await getBox('.card-body .row:first-of-type'),
        submitBtn: await getBox('button[type="submit"]')
    };
    console.log('Lease Step 1 measured:', results['figure_5_2_lease_step1']);

    // 9. Lease Dossier
    console.log('Scanning Lease Dossier...');
    await page.goto('http://127.0.0.1:8000/viewapplication?id=1', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_5_10_lease_dossier'] = {
        header: await getBox('.card:first-of-type, .project-header'),
        tabs: await getBox('.nav-tabs'),
        content: await getBox('.tab-content, .card-body'),
        actions: await getBox('.btn-group, button:has-text("Approve"), .card-footer')
    };
    console.log('Lease Dossier measured:', results['figure_5_10_lease_dossier']);

    // 10. Mining Directory
    console.log('Scanning Mining Directory...');
    await page.goto('http://127.0.0.1:8000/miningplan', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_6_1_mining_directory'] = {
        sidebarActive: await getBox('.dlabnav a[href*="mining"]'),
        newBtn: await getBox('a[href*="newapplication"], button:has-text("Mining")'),
        filter: await getBox('.dataTables_filter, input[type="search"]'),
        table: await getBox('table, .table-responsive'),
        actions: await getBox('table tbody tr:first-child td:last-child')
    };
    console.log('Mining Directory measured:', results['figure_6_1_mining_directory']);

    // 11. Environment Directory
    console.log('Scanning Environment Directory...');
    await page.goto('http://127.0.0.1:8000/eviron', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_7_1_environment_directory'] = {
        sidebarActive: await getBox('.dlabnav a[href*="eviron"]'),
        newBtn: await getBox('a[href*="create"], button:has-text("EC")'),
        filter: await getBox('.dataTables_filter, input[type="search"]'),
        table: await getBox('table, .table-responsive'),
        actions: await getBox('table tbody tr:first-child td:last-child')
    };
    console.log('Environment Directory measured:', results['figure_7_1_environment_directory']);

    // 12. PPT Directory
    console.log('Scanning PPT Directory...');
    await page.goto('http://127.0.0.1:8000/ppt-department', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_8_1_ppt_directory'] = {
        sidebarActive: await getBox('.dlabnav a[href*="ppt"]'),
        newBtn: await getBox('a[href*="step/1"], button:has-text("PPT")'),
        filter: await getBox('.dataTables_filter, input[type="search"]'),
        table: await getBox('table, .table-responsive'),
        actions: await getBox('table tbody tr:first-child td:last-child')
    };
    console.log('PPT Directory measured:', results['figure_8_1_ppt_directory']);

    // 13. DGPS Directory
    console.log('Scanning DGPS Directory...');
    await page.goto('http://127.0.0.1:8000/dgps-survey', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_9_1_dgps_directory'] = {
        sidebarActive: await getBox('.dlabnav a[href*="dgps"]'),
        newBtn: await getBox('a[href*="step/1"], button:has-text("DGPS")'),
        filter: await getBox('.dataTables_filter, input[type="search"]'),
        table: await getBox('table, .table-responsive'),
        actions: await getBox('table tbody tr:first-child td:last-child')
    };
    console.log('DGPS Directory measured:', results['figure_9_1_dgps_directory']);

    // 14. Drone Directory
    console.log('Scanning Drone Directory...');
    await page.goto('http://127.0.0.1:8000/drone-survey', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_10_1_drone_directory'] = {
        sidebarActive: await getBox('.dlabnav a[href*="drone"]'),
        newBtn: await getBox('a[href*="step/1"], button:has-text("Drone")'),
        filter: await getBox('.dataTables_filter, input[type="search"]'),
        table: await getBox('table, .table-responsive'),
        actions: await getBox('table tbody tr:first-child td:last-child')
    };
    console.log('Drone Directory measured:', results['figure_10_1_drone_directory']);

    // 15. Accounts Quotations
    console.log('Scanning Accounts Quotations...');
    await page.goto('http://127.0.0.1:8000/accounts/quotations', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_11_1_accounts_quotations'] = {
        sidebarActive: await getBox('.dlabnav a[href*="accounts"]'),
        newBtn: await getBox('a[href*="create"], button:has-text("Quotation")'),
        kpi: await getBox('.card:first-of-type, .row:has(.card)'),
        table: await getBox('table, .table-responsive'),
        actions: await getBox('table tbody tr:first-child td:last-child')
    };
    console.log('Accounts Quotations measured:', results['figure_11_1_accounts_quotations']);

    // 16. Master Pipeline
    console.log('Scanning Master Pipeline...');
    await page.goto('http://127.0.0.1:8000/master-pipeline', { waitUntil: 'networkidle' });
    await cleanup();
    await page.waitForTimeout(600);
    results['figure_12_1_master_pipeline'] = {
        sidebarActive: await getBox('.dlabnav a[href*="master-pipeline"]'),
        newBtn: await getBox('a:has-text("Project"), button:has-text("Project")'),
        filter: await getBox('.dataTables_filter, input[type="search"]'),
        table: await getBox('table, .table-responsive'),
        actions: await getBox('table tbody tr:first-child td:last-child')
    };
    console.log('Master Pipeline measured:', results['figure_12_1_master_pipeline']);

    // Save measured coordinates to json file
    fs.writeFileSync('scripts/measured_dom_coordinates.json', JSON.stringify(results, null, 2));
    console.log('ALL MEASUREMENTS SAVED TO scripts/measured_dom_coordinates.json!');

    await browser.close();
})();

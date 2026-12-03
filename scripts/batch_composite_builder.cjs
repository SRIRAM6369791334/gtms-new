const { chromium } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { getHtmlTemplate } = require('./composite_template.cjs');
const initialDefinitions = require('./figure_definitions.cjs');

// Auto-generate definitions for any remaining raw screenshots if not in initialDefinitions
const rawDir = path.resolve('docs/images/raw_live');
const outDir = path.resolve('docs/images/final_figures');
fs.mkdirSync(outDir, { recursive: true });

const rawFiles = fs.readdirSync(rawDir).filter(f => f.endsWith('.png'));

// Build dictionary of existing definitions by rawImage
const defMap = new Map();
for (const def of initialDefinitions) {
    defMap.set(def.rawImage, def);
}

// Generate default definitions for steps that are captured
const genericStepTitles = {
    '13_lease_step2.png': { title: 'GTMS Mining Lease Concessions Suite', guide: 'Lease Step 2 Guide', caption: 'Figure 5.3 — Step 2: Basic Information & MIMAS Credentials (#1 – #5)', label: 'Step 2: Basic Information' },
    '14_lease_step3.png': { title: 'GTMS Mining Lease Concessions Suite', guide: 'Lease Step 3 Guide', caption: 'Figure 5.4 — Step 3: Statutory Lease Category Under TNMIR 1959 (#1 – #5)', label: 'Step 3: Lease Category' },
    '15_lease_step4.png': { title: 'GTMS Mining Lease Concessions Suite', guide: 'Lease Step 4 Guide', caption: 'Figure 5.5 — Step 4: Regulatory Document Repository Folders (#1 – #5)', label: 'Step 4: Document Folders' },
    '16_lease_step5.png': { title: 'GTMS Mining Lease Concessions Suite', guide: 'Lease Step 5 Guide', caption: 'Figure 5.6 — Step 5: Statutory Document Checklist Vault (#1 – #5)', label: 'Step 5: Document Checklist' },
    '17_lease_step6.png': { title: 'GTMS Mining Lease Concessions Suite', guide: 'Lease Step 6 Guide', caption: 'Figure 5.7 — Step 6: Project Handling Team Allocation (#1 – #5)', label: 'Step 6: Team Allocation' },
    '18_lease_step7.png': { title: 'GTMS Mining Lease Concessions Suite', guide: 'Lease Step 7 Guide', caption: 'Figure 5.8 — Step 7: Payment & Financial Settlement (#1 – #5)', label: 'Step 7: Payment Settlement' },
    '19_lease_step8.png': { title: 'GTMS Mining Lease Concessions Suite', guide: 'Lease Step 8 Guide', caption: 'Figure 5.9 — Step 8: Dossier Scrutiny & Final Review (#1 – #5)', label: 'Step 8: Final Review' },
    '22_mining_step1.png': { title: 'GTMS Mining Operations Department', guide: 'Mining Step 1 Guide', caption: 'Figure 6.2 — Step 1: Baseline Project & Location (#1 – #5)', label: 'Mining Step 1' },
    '22_mining_step2.png': { title: 'GTMS Mining Operations Department', guide: 'Mining Step 2 Guide', caption: 'Figure 6.3 — Step 2: Geology, Reserves & Quarry Topography (#1 – #5)', label: 'Mining Step 2' },
    '22_mining_step3.png': { title: 'GTMS Mining Operations Department', guide: 'Mining Step 3 Guide', caption: 'Figure 6.4 — Step 3: Mining Method & Bench Design (#1 – #5)', label: 'Mining Step 3' },
    '22_mining_step4.png': { title: 'GTMS Mining Operations Department', guide: 'Mining Step 4 Guide', caption: 'Figure 6.5 — Step 4: Drilling, Blasting & Machinery Fleet (#1 – #5)', label: 'Mining Step 4' },
    '22_mining_step5.png': { title: 'GTMS Mining Operations Department', guide: 'Mining Step 5 Guide', caption: 'Figure 6.6 — Step 5: Mine Waste & Environmental Safeguards (#1 – #5)', label: 'Mining Step 5' },
    '22_mining_step6.png': { title: 'GTMS Mining Operations Department', guide: 'Mining Step 6 Guide', caption: 'Figure 6.7 — Step 6: Mine Closure Plan & Progressive Rehabilitation (#1 – #5)', label: 'Mining Step 6' },
    '22_mining_step7.png': { title: 'GTMS Mining Operations Department', guide: 'Mining Step 7 Guide', caption: 'Figure 6.8 — Step 7: Financial Assurances & Bank Guarantees (#1 – #5)', label: 'Mining Step 7' },
    '22_mining_step8.png': { title: 'GTMS Mining Operations Department', guide: 'Mining Step 8 Guide', caption: 'Figure 6.9 — Step 8: Document Verification & Certified Attachments (#1 – #5)', label: 'Mining Step 8' },
    '22_mining_step9.png': { title: 'GTMS Mining Operations Department', guide: 'Mining Step 9 Guide', caption: 'Figure 6.10 — Step 9: Final Review & Submission (#1 – #5)', label: 'Mining Step 9' },
    '24_projectfolder_dossier.png': { title: 'GTMS Mining Operations Department', guide: 'Project Dossier Guide', caption: 'Figure 6.12 — Project Dossier Header & Chapter Information (#1 – #6)', label: 'Project Dossier' },
    '26_mining_process_directory.png': { title: 'GTMS Mining Operations Department', guide: 'Process Flow Guide', caption: 'Figure 6.14 — Mining Statutory Process Flow Registry (#1 – #6)', label: 'Process Registry' },
    '29_environment_create.png': { title: 'GTMS Environmental Clearance Portal', guide: 'New EC Wizard Guide', caption: 'Figure 7.2 — New EC Application 5-Step Wizard (#1 – #5)', label: 'New EC Wizard' },
    '30_environment_dossier.png': { title: 'GTMS Environmental Clearance Portal', guide: 'EC Dossier Guide', caption: 'Figure 7.3 — EC Project Dossier & Lifecycle Stages (#1 – #6)', label: 'EC Dossier' },
    '34_ppt_step1.png': { title: 'GTMS PPT Presentation Department', guide: 'PPT Wizard Guide', caption: 'Figure 8.2 — Statutory Presentation Wizard Step 1 (#1 – #5)', label: 'PPT Step 1' },
    '35_ppt_dossier.png': { title: 'GTMS PPT Presentation Department', guide: 'PPT Dossier Guide', caption: 'Figure 8.3 — PPT Presentation Dossier & EC Sync (#1 – #6)', label: 'PPT Dossier' },
    '37_dgps_step1.png': { title: 'GTMS DGPS Land Survey Demarcation', guide: 'DGPS Wizard Guide', caption: 'Figure 9.2 — DGPS Boundary Survey Wizard Step 1 (#1 – #6)', label: 'DGPS Step 1' },
    '38_dgps_dossier.png': { title: 'GTMS DGPS Land Survey Demarcation', guide: 'DGPS Dossier Guide', caption: 'Figure 9.3 — High-Precision DGPS Field Survey Dossier (#1 – #6)', label: 'DGPS Dossier' },
    '40_drone_step1.png': { title: 'GTMS Drone UAV Survey Suite', guide: 'Drone Wizard Guide', caption: 'Figure 10.2 — Drone Photogrammetry Survey Wizard Step 1 (#1 – #6)', label: 'Drone Step 1' },
    '41_drone_dossier.png': { title: 'GTMS Drone UAV Survey Suite', guide: 'Drone Dossier Guide', caption: 'Figure 10.3 — Drone Volumetric Survey Dossier (#1 – #5)', label: 'Drone Dossier' }
};

// Compile final list of all figures
const allFigures = [];
for (const file of rawFiles) {
    if (defMap.has(file)) {
        allFigures.push(defMap.get(file));
    } else if (genericStepTitles[file]) {
        const meta = genericStepTitles[file];
        allFigures.push({
            id: file.replace('.png', ''),
            rawImage: file,
            topTitle: meta.title,
            guideTitle: meta.guide,
            caption: meta.caption,
            callouts: [
                { num: 1, label: 'Form Navigation Stepper', desc: 'Indicates active step & statutory checklist', color: '#0284C7', box: { x: 265, y: 56, w: 535, h: 48 } },
                { num: 2, label: 'Step Context & Title Card', desc: 'Step identification, guidance and statutory notes', color: '#E67E22', box: { x: 285, y: 115, w: 495, h: 80 } },
                { num: 3, label: 'Primary Statutory Inputs', desc: 'Mandatory statutory data entry fields', color: '#0284C7', box: { x: 285, y: 205, w: 495, h: 135 } },
                { num: 4, label: 'Supporting Fields & Attachments', desc: 'Additional parameters, uploads, and checklist items', color: '#E67E22', box: { x: 285, y: 350, w: 495, h: 110 } },
                { num: 5, label: 'Save Draft & Proceed Action', desc: 'Commit step data and advance in statutory workflow', color: '#0284C7', box: { x: 285, y: 470, w: 495, h: 45 } }
            ]
        });
    }
}

console.log(`Ready to render ${allFigures.length} composite figures.`);

async function renderAll() {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ viewport: { width: 1340, height: 700 } });

    for (let i = 0; i < allFigures.length; i++) {
        const fig = allFigures[i];
        const rawPath = path.join(rawDir, fig.rawImage);
        if (!fs.existsSync(rawPath)) {
            console.warn(`File not found: ${rawPath}`);
            continue;
        }

        const outPath = path.join(outDir, `${fig.id}.png`);
        console.log(`[${i + 1}/${allFigures.length}] Rendering ${fig.id}...`);

        const imgBase64 = fs.readFileSync(rawPath).toString('base64');
        const imgSrc = 'data:image/png;base64,' + imgBase64;

        const html = getHtmlTemplate({
            imgSrc,
            topTitle: fig.topTitle,
            guideTitle: fig.guideTitle,
            caption: fig.caption,
            callouts: fig.callouts
        });

        await page.setContent(html);
        await page.screenshot({ path: outPath });
    }

    await browser.close();
    console.log(`\nALL ${allFigures.length} COMPOSITE FIGURES GENERATED SUCCESSFULLY!`);
}

renderAll().catch(console.error);

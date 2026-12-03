const { chromium } = require('@playwright/test');
const fs = require('fs');
const path = require('path');
const { getHtmlTemplate } = require('../scripts/composite_template.cjs');
const initialDefinitions = require('../scripts/figure_definitions.cjs');

(async () => {
    const rawPath = path.resolve('docs/images/raw_live/01_login.png');
    const outPath = path.resolve('docs/images/final_figures/figure_1_1_login.png');

    const fig = initialDefinitions.find(f => f.id === 'figure_1_1_login');

    const imgBase64 = fs.readFileSync(rawPath).toString('base64');
    const imgSrc = 'data:image/png;base64,' + imgBase64;

    const html = getHtmlTemplate({
        imgSrc,
        topTitle: fig.topTitle,
        guideTitle: fig.guideTitle,
        caption: fig.caption,
        callouts: fig.callouts
    });

    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ viewport: { width: 1340, height: 700 } });
    await page.setContent(html);
    await page.screenshot({ path: outPath });
    await browser.close();

    console.log('Saved test render using figure_definitions.cjs:', outPath);
})();

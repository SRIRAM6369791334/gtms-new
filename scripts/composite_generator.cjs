const { chromium } = require('@playwright/test');
const fs = require('fs');
const path = require('path');

async function createCompositeGuide({
    screenshotPath,
    outputPath,
    guideTitle,
    callouts, // array of { num: 1, label: "...", desc: "...", color: "#f97316", box: { x, y, w, h } }
    canvasWidth = 1340,
    canvasHeight = 680
}) {
    const browser = await chromium.launch({ headless: true });
    const page = await browser.newPage({ viewport: { width: canvasWidth, height: canvasHeight } });

    // Read screenshot as base64
    const imgData = fs.readFileSync(screenshotPath).toString('base64');
    const imgSrc = `data:image/png;base64,${imgData}`;

    // Generate HTML
    const html = `
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="utf-8">
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body {
                width: ${canvasWidth}px;
                height: ${canvasHeight}px;
                background: #f8fafc;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 16px;
                font-family: 'Inter', sans-serif;
            }
            .composite-frame {
                width: 100%;
                height: 100%;
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 16px;
                box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05);
                display: flex;
                padding: 14px;
                gap: 14px;
                position: relative;
                overflow: hidden;
            }
            .screen-pane {
                flex: 1;
                height: 100%;
                position: relative;
                border-radius: 10px;
                overflow: hidden;
                border: 1px solid #cbd5e1;
                background: #f1f5f9;
            }
            .screen-pane img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                object-position: top left;
                display: block;
            }
            .guide-pane {
                width: 310px;
                background: #ffffff;
                border: 1.5px solid #e2e8f0;
                border-radius: 12px;
                padding: 14px 16px;
                display: flex;
                flex-direction: column;
                box-shadow: 0 2px 8px rgba(0,0,0,0.02);
            }
            .guide-title {
                font-family: 'Plus Jakarta Sans', sans-serif;
                font-size: 13px;
                font-weight: 800;
                color: #0f172a;
                letter-spacing: -0.01em;
                margin-bottom: 12px;
                padding-bottom: 8px;
                border-bottom: 1.5px solid #f1f5f9;
                display: flex;
                align-items: center;
                justify-content: space-between;
            }
            .guide-list {
                display: flex;
                flex-direction: column;
                gap: 10px;
                overflow-y: hidden;
            }
            .guide-item {
                display: flex;
                align-items: flex-start;
                gap: 10px;
            }
            .guide-badge {
                width: 24px;
                height: 24px;
                border-radius: 50%;
                color: #ffffff;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 11px;
                font-weight: 800;
                flex-shrink: 0;
                box-shadow: 0 2px 4px rgba(0,0,0,0.15);
            }
            .guide-text {
                display: flex;
                flex-direction: column;
                gap: 1px;
                min-width: 0;
            }
            .guide-text-title {
                font-size: 12px;
                font-weight: 700;
                color: #0f172a;
                line-height: 1.25;
            }
            .guide-text-desc {
                font-size: 10.5px;
                color: #64748b;
                line-height: 1.2;
            }
            
            /* SVG Overlay for Callouts & Connectors */
            .overlay-svg {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                pointer-events: none;
                z-index: 10;
            }
        </style>
    </head>
    <body>
        <div class="composite-frame">
            <div class="screen-pane" id="screenPane">
                <img src="${imgSrc}" />
                <svg class="overlay-svg">
                    ${callouts.map(c => `
                        <rect x="${c.box.x}" y="${c.box.y}" width="${c.box.w}" height="${c.box.h}" 
                              rx="6" ry="6"
                              fill="${c.color || '#f97316'}" fill-opacity="0.08" 
                              stroke="${c.color || '#f97316'}" stroke-width="2.5" />
                        <circle cx="${c.box.x + 14}" cy="${c.box.y + 14}" r="11" fill="${c.color || '#f97316'}" />
                        <text x="${c.box.x + 14}" y="${c.box.y + 18}" font-family="Plus Jakarta Sans, sans-serif" font-size="11" font-weight="800" fill="#ffffff" text-anchor="middle">${c.num}</text>
                    `).join('')}
                </svg>
            </div>
            <div class="guide-pane">
                <div class="guide-title">
                    <span>${guideTitle}</span>
                </div>
                <div class="guide-list">
                    ${callouts.map(c => `
                        <div class="guide-item">
                            <div class="guide-badge" style="background: ${c.color || '#0F1E4D'};">
                                ${c.num}
                            </div>
                            <div class="guide-text">
                                <span class="guide-text-title">${c.label}</span>
                                <span class="guide-text-desc">${c.desc}</span>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
        </div>
    </body>
    </html>
    `;

    await page.setContent(html);
    await page.waitForLoadState('networkidle');
    await page.screenshot({ path: outputPath });
    await browser.close();
    console.log(`Generated composite guide: ${outputPath}`);
}

module.exports = { createCompositeGuide };

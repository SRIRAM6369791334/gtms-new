const { chromium } = require('@playwright/test');
const fs = require('fs');
const path = require('path');

function getHtmlTemplate({ imgSrc, topTitle, guideTitle, caption, callouts }) {
    const paneWidth = 920;
    const paneHeight = 560;

    // Calculate Y positions for right guide items
    const itemCount = callouts.length;
    const itemHeight = Math.min(52, Math.floor((paneHeight - 50) / Math.max(itemCount, 1)));

    return `
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="utf-8">
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <style>
            * { box-sizing: border-box; margin: 0; padding: 0; }
            body {
                width: 1340px;
                height: 700px;
                background: #f8fafc;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                font-family: 'Inter', sans-serif;
                padding: 16px 20px;
            }
            .header-bar {
                width: 100%;
                display: flex;
                justify-content: flex-start;
                font-size: 12.5px;
                font-weight: 600;
                color: #64748b;
                margin-bottom: 8px;
                letter-spacing: 0.2px;
                font-family: 'Plus Jakarta Sans', sans-serif;
            }
            .composite-frame {
                width: 100%;
                height: 590px;
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                box-shadow: 0 4px 16px rgba(15, 23, 42, 0.04);
                display: flex;
                padding: 12px;
                gap: 14px;
                position: relative;
            }
            .screen-pane {
                width: ${paneWidth}px;
                height: 100%;
                position: relative;
                border-radius: 8px;
                overflow: hidden;
                border: 1px solid #cbd5e1;
                background: #0f172a;
            }
            .screen-pane img {
                width: 100%;
                height: 100%;
                object-fit: fill;
                display: block;
            }
            .overlay-svg {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                pointer-events: none;
                z-index: 10;
            }
            .guide-pane {
                flex: 1;
                background: #ffffff;
                border: 1.5px solid #e2e8f0;
                border-radius: 10px;
                padding: 12px 14px;
                display: flex;
                flex-direction: column;
                box-shadow: 0 1px 4px rgba(0,0,0,0.02);
            }
            .guide-title {
                font-family: 'Plus Jakarta Sans', sans-serif;
                font-size: 13px;
                font-weight: 800;
                color: #0f172a;
                margin-bottom: 8px;
                padding-bottom: 6px;
                border-bottom: 1.5px solid #f1f5f9;
            }
            .guide-list {
                display: flex;
                flex-direction: column;
                gap: ${itemCount > 8 ? '4px' : '6px'};
                overflow: hidden;
            }
            .guide-item {
                display: flex;
                align-items: flex-start;
                gap: 8px;
                min-height: ${itemHeight - 4}px;
            }
            .guide-badge {
                width: 22px;
                height: 22px;
                border-radius: 50%;
                color: #ffffff;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 11px;
                font-weight: 800;
                flex-shrink: 0;
                margin-top: 1px;
                font-family: 'Plus Jakarta Sans', sans-serif;
            }
            .guide-text {
                display: flex;
                flex-direction: column;
                min-width: 0;
            }
            .guide-text-title {
                font-size: 11.5px;
                font-weight: 700;
                color: #0f172a;
                line-height: 1.2;
            }
            .guide-text-desc {
                font-size: 10px;
                color: #64748b;
                line-height: 1.2;
                margin-top: 1px;
            }
            .caption-bar {
                width: 100%;
                text-align: center;
                font-size: 12px;
                font-style: italic;
                color: #475569;
                margin-top: 8px;
                font-family: 'Inter', sans-serif;
            }
        </style>
    </head>
    <body>
        <div class="header-bar">${topTitle}</div>
        <div class="composite-frame">
            <div class="screen-pane">
                <img src="${imgSrc}" />
                <svg class="overlay-svg" viewBox="0 0 ${paneWidth} ${paneHeight}">
                    ${callouts.map((c, idx) => {
                        const targetY = 32 + idx * itemHeight + 12;
                        const badgeX = c.badgeX !== undefined ? c.badgeX : (c.box.x + c.box.w);
                        const badgeY = c.badgeY !== undefined ? c.badgeY : (c.box.y + c.box.h / 2);
                        const startX = Math.max(badgeX, c.box.x + c.box.w);
                        const bendX = Math.min(startX + 20 + (idx % 3) * 12, paneWidth - 16);

                        return `
                            <rect x="${c.box.x}" y="${c.box.y}" width="${c.box.w}" height="${c.box.h}" 
                                  rx="6" ry="6"
                                  fill="${c.color || '#E67E22'}" fill-opacity="0.08" 
                                  stroke="${c.color || '#E67E22'}" stroke-width="2.2" />
                            <circle cx="${badgeX}" cy="${badgeY}" r="8.5" fill="${c.color || '#E67E22'}" stroke="#ffffff" stroke-width="1.5" />
                            <text x="${badgeX}" y="${badgeY + 3.5}" font-family="Plus Jakarta Sans, sans-serif" font-size="9" font-weight="800" fill="#ffffff" text-anchor="middle">${c.num}</text>
                            <path d="M ${badgeX} ${badgeY} L ${bendX} ${badgeY} L ${bendX} ${targetY} L ${paneWidth} ${targetY}" 
                                  fill="none" stroke="${c.color || '#E67E22'}" stroke-width="1.5" stroke-dasharray="3,3" opacity="0.85" />
                        `;
                    }).join('')}
                </svg>
            </div>
            <div class="guide-pane">
                <div class="guide-title">${guideTitle}</div>
                <div class="guide-list">
                    ${callouts.map(c => `
                        <div class="guide-item">
                            <div class="guide-badge" style="background: ${c.color || '#E67E22'};">${c.num}</div>
                            <div class="guide-text">
                                <span class="guide-text-title">${c.label}</span>
                                <span class="guide-text-desc">${c.desc}</span>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>
        </div>
        <div class="caption-bar">${caption}</div>
    </body>
    </html>
    `;
}

module.exports = { getHtmlTemplate };

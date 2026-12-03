const { createCompositeGuide } = require('./composite_generator.cjs');
const path = require('path');

(async () => {
    const screenshot = path.join(__dirname, '..', 'docs', 'images', 'live', '02_dashboard.png');
    const output = path.join(__dirname, '..', 'docs', 'images', 'live', 'figure_1_2_dashboard.png');

    await createCompositeGuide({
        screenshotPath: screenshot,
        outputPath: output,
        guideTitle: 'Dashboard Cockpit Guide',
        callouts: [
            { num: 1, label: 'Sidebar Navigation', desc: 'Core modules navigation drawer', color: '#0F1E4D', box: { x: 10, y: 10, w: 180, h: 580 } },
            { num: 2, label: 'Header & Greeting', desc: 'Jurisdiction badge & live timestamp', color: '#f59e0b', box: { x: 210, y: 15, w: 450, h: 65 } },
            { num: 3, label: 'Quick Action Ribbon', desc: 'Rapid workflow launch buttons', color: '#3b82f6', box: { x: 210, y: 88, w: 740, h: 38 } },
            { num: 4, label: 'Primary Statutory KPIs', desc: 'Active, pending, approved, archived', color: '#10b981', box: { x: 210, y: 135, w: 740, h: 90 } },
            { num: 5, label: 'Technical Survey KPIs', desc: 'DGPS, Drone, EC & Compliance counts', color: '#8b5cf6', box: { x: 210, y: 235, w: 740, h: 90 } },
            { num: 6, label: 'Recent Applications Table', desc: 'Direct access to concession dossiers', color: '#0284c7', box: { x: 210, y: 335, w: 480, h: 250 } },
            { num: 7, label: 'Operations Donut Chart', desc: 'Statutory distribution & live legend', color: '#ec4899', box: { x: 705, y: 335, w: 245, h: 250 } }
        ]
    });
})();

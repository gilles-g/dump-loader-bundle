const { chromium } = require('playwright');
const fs = require('fs');
const path = require('path');

const [baseUrl, outDir] = process.argv.slice(2);
const viewport = { width: 1100, height: 780 };

const cursor = `
    window.addEventListener('DOMContentLoaded', () => {
        const last = JSON.parse(sessionStorage.getItem('cursor') || '[550, 400]');
        const dot = document.createElement('div');
        dot.id = 'demo-cursor';
        dot.style.cssText = 'position:fixed;z-index:9999;width:18px;height:18px;margin:-9px 0 0 -9px;border-radius:50%;'
            + 'background:rgba(49,58,70,.35);border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.4);pointer-events:none;'
            + 'transition:transform .1s;left:' + last[0] + 'px;top:' + last[1] + 'px';
        document.body.appendChild(dot);
        document.addEventListener('mousemove', (e) => {
            dot.style.left = e.clientX + 'px';
            dot.style.top = e.clientY + 'px';
            sessionStorage.setItem('cursor', JSON.stringify([e.clientX, e.clientY]));
        });
        document.addEventListener('mousedown', () => { dot.style.transform = 'scale(.7)'; });
        document.addEventListener('mouseup', () => { dot.style.transform = ''; });
    });
`;

async function click(page, locator) {
    const box = await locator.boundingBox();
    await page.mouse.move(box.x + Math.min(box.width / 2, 40), box.y + box.height / 2, { steps: 25 });
    await page.waitForTimeout(250);
    await page.mouse.down();
    await page.waitForTimeout(90);
    await page.mouse.up();
}

async function still(page, name) {
    await page.evaluate(() => { document.getElementById('demo-cursor').style.visibility = 'hidden'; });
    await page.screenshot({ path: path.join(outDir, name) });
    await page.evaluate(() => { document.getElementById('demo-cursor').style.visibility = ''; });
}

(async () => {
    const browser = await chromium.launch();
    const context = await browser.newContext({ viewport, recordVideo: { dir: outDir, size: viewport } });
    await context.addInitScript(cursor);
    const page = await context.newPage();
    page.on('dialog', (dialog) => setTimeout(() => dialog.accept(), 700));

    await page.goto(baseUrl + '/dump-loader/');
    await still(page, 'dashboard.png');
    await page.waitForTimeout(1200);

    await click(page, page.locator('#dump-loader-dump'));
    await page.locator('#dump-loader-dump').selectOption('shop-prod-2026-12-17.sql.gz');
    await page.waitForTimeout(500);
    await click(page, page.locator('label[for="dump-loader-option-anonymize_customers"]'));
    await page.waitForTimeout(400);
    await click(page, page.locator('label[for="dump-loader-confirm"]'));
    await page.waitForTimeout(400);
    await click(page, page.locator('form button[type="submit"]'));

    await page.waitForURL('**/dump-loader/monitor/**');
    await page.waitForSelector('.step-running');
    await page.waitForTimeout(3000);
    await click(page, page.locator('.step-running .journal summary'));
    await page.waitForTimeout(3000);
    await still(page, 'monitor-running.png');

    await page.waitForSelector('[data-terminal="1"]', { state: 'attached', timeout: 120000 });
    await page.mouse.move(1000, 120, { steps: 20 });
    await page.waitForTimeout(800);
    await still(page, 'monitor-completed.png');
    await page.waitForTimeout(2500);

    const video = page.video();
    await context.close();
    fs.renameSync(await video.path(), path.join(outDir, 'web.webm'));
    await browser.close();
})();

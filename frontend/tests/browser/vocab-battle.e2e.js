'use strict';

const {chromium} = require('playwright-core');

const baseUrl = process.env.BATTLE_E2E_BASE_URL || 'http://127.0.0.1:8085/index-test.php';
const chromePath = process.env.CHROME_BINARY || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

function assert(condition, message) {
    if (!condition) throw new Error(message);
}

(async () => {
    const browser = await chromium.launch({executablePath: chromePath, headless: true});
    try {
        for (const viewport of [{width: 375, height: 812}, {width: 1311, height: 871}]) {
            const page = await browser.newPage({viewport});
            await page.goto(`${baseUrl}?r=browser-test%2Fbattle`, {waitUntil: 'networkidle'});

            assert(await page.locator('h1').textContent() === 'Vocab Battle', 'Battle heading is missing.');
            assert(await page.locator('[data-battle-level]').count() === 6, 'Expected six CEFR choices.');
            assert(await page.locator('[data-battle-quick-match]').isVisible(), 'Quick match action is hidden.');
            assert(await page.locator('[data-battle-cancel-search]').count() === 1, 'Cancel matchmaking action is missing.');

            const layout = await page.evaluate(() => ({
                viewport: window.innerWidth,
                scrollWidth: document.documentElement.scrollWidth,
            }));
            assert(layout.scrollWidth <= layout.viewport, `Battle page overflows: ${JSON.stringify(layout)}`);

            await page.locator('[data-battle-join-room]').click();
            assert(await page.locator('[data-battle-room-dialog]').isVisible(), 'Room-code dialog did not open.');
            await page.locator('[data-battle-dialog-close]').click();
            await page.close();
        }
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exit(1);
});

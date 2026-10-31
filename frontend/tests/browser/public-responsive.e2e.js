'use strict';

const {chromium} = require('playwright-core');

const baseUrl = process.env.PUBLIC_E2E_BASE_URL || 'http://127.0.0.1:8085/index.php';
const chromePath = process.env.CHROME_BINARY || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
const routes = [
    '',
    '?r=site%2Fabout',
    '?r=course%2Findex',
    '?r=practice%2Findex',
    '?r=grammar%2Findex',
    '?r=site%2Fcontact',
];
const viewports = [
    {width: 320, height: 720},
    {width: 375, height: 812},
    {width: 414, height: 896},
    {width: 768, height: 1024},
    {width: 1024, height: 768},
];

function assert(condition, message) {
    if (!condition) throw new Error(message);
}

(async () => {
    const browser = await chromium.launch({executablePath: chromePath, headless: true});

    try {
        for (const viewport of viewports) {
            const context = await browser.newContext({viewport});
            const page = await context.newPage();

            for (const route of routes) {
                await page.goto(`${baseUrl}${route}`, {waitUntil: 'networkidle'});

                const layout = await page.evaluate(() => {
                    const viewportWidth = window.innerWidth;
                    const offenders = Array.from(document.querySelectorAll('body *')).filter((element) => {
                        const style = getComputedStyle(element);
                        if (style.position === 'fixed' || style.position === 'sticky' || style.display === 'none') return false;
                        const rect = element.getBoundingClientRect();
                        return rect.width > 0 && (rect.right > viewportWidth + 1 || rect.left < -1);
                    }).slice(0, 8).map((element) => {
                        const rect = element.getBoundingClientRect();
                        return {
                            tag: element.tagName,
                            className: String(element.className),
                            left: Math.round(rect.left),
                            right: Math.round(rect.right),
                        };
                    });

                    return {
                        viewportWidth,
                        scrollWidth: document.documentElement.scrollWidth,
                        headerVisible: getComputedStyle(document.querySelector('.site-desktop-header')).display !== 'none',
                        offenders,
                    };
                });

                assert(layout.headerVisible, `Header is hidden at ${viewport.width}px on ${route || 'home'}.`);
                assert(layout.scrollWidth <= layout.viewportWidth, `Horizontal overflow at ${viewport.width}px on ${route || 'home'}: ${JSON.stringify(layout)}`);

                if (viewport.width < 768) {
                    const toggle = page.locator('.js-site-mobile-menu-toggle');
                    assert(await toggle.isVisible(), `Mobile menu toggle is hidden on ${route || 'home'}.`);
                    await toggle.click();
                    assert(await page.locator('.site-desktop-header').evaluate((header) => header.classList.contains('is-mobile-menu-open')), `Mobile menu did not open on ${route || 'home'}.`);
                    await page.keyboard.press('Escape');
                }
            }

            await context.close();
        }
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exit(1);
});

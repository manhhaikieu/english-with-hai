'use strict';

const {chromium} = require('playwright-core');

const baseUrl = process.env.GRAMMAR_E2E_BASE_URL || 'http://127.0.0.1:8085/index.php';
const chromePath = process.env.CHROME_BINARY || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

function assert(condition, message) {
    if (!condition) throw new Error(message);
}

(async () => {
    const browser = await chromium.launch({executablePath: chromePath, headless: true});
    const context = await browser.newContext({viewport: {width: 390, height: 844}});
    const page = await context.newPage();
    try {
        await page.goto(`${baseUrl}?r=grammar%2Findex`, {waitUntil: 'networkidle'});
        assert(await page.locator('.grammar-topic-card').count() === 27, 'Full scope must show 27 topics.');
        assert(await page.locator('.grammar-topic-card').first().evaluate((card) => card.tagName === 'A' && card.hasAttribute('href')), 'The entire topic card must be clickable.');
        assert(await page.getByText('Sắp ra mắt', {exact: true}).count() === 0, 'Published curriculum must not show coming-soon cards.');
        const lessonTotals = await page.locator('.grammar-topic-card-footer > span:first-child').allTextContents();
        assert(lessonTotals.every((text) => /\/[34] bài/.test(text)), 'Every topic card must expose its complete 3–4 lesson pathway.');
        assert((await page.locator('.grammar-catalog-stats').innerText()).includes('/ 27'), 'Full-scope statistics are incorrect.');
        assert((await page.locator('.grammar-status-filters .grammar-filter').first().innerText()).includes('27'), 'All-status count must match visible cards.');
        assert(await page.locator('.grammar-search-form #grammar-group-filter').count() === 0, 'The group filter is still nested inside the search form.');
        assert(await page.locator('.grammar-group-filter-form #grammar-group-filter').count() === 1, 'The group filter does not have its own form.');
        assert(await page.locator('.grammar-group-filter-form .select2-selection--single').count() === 1, 'The group filter must render exactly one visible control.');
        assert(await page.locator('.grammar-group-filter-form > .material-symbols-outlined').count() === 0, 'The redundant outer filter card is still present.');
        const controlHeights = await page.evaluate(() => ({
            search: document.querySelector('.grammar-search-form').getBoundingClientRect().height,
            filter: document.querySelector('.grammar-group-filter-form .select2-selection--single').getBoundingClientRect().height,
        }));
        assert(Math.abs(controlHeights.search - controlHeights.filter) < 1, `Search and filter heights differ: ${JSON.stringify(controlHeights)}`);
        assert(await page.locator('.grammar-search-form').evaluate((form) => form.getBoundingClientRect().width <= 880), 'The search field is wider than its intended desktop limit.');
        const horizontalOverflow = await page.evaluate(() => ({
            scrollWidth: document.documentElement.scrollWidth,
            viewportWidth: window.innerWidth,
            elements: Array.from(document.querySelectorAll('body *')).filter((element) => {
                const rect = element.getBoundingClientRect();
                return rect.right > window.innerWidth + 1 || rect.left < -1;
            }).slice(0, 10).map((element) => ({
                tag: element.tagName,
                className: element.className,
                left: element.getBoundingClientRect().left,
                right: element.getBoundingClientRect().right,
            })),
        }));
        assert(horizontalOverflow.scrollWidth <= horizontalOverflow.viewportWidth, `Page scrolls horizontally at 390px: ${JSON.stringify(horizontalOverflow)}`);

        const siteHeader = await page.locator('.site-desktop-header').elementHandle();
        const groupResponse = page.waitForResponse((response) => response.request().headers()['x-pjax'] === 'true');
        await page.locator('.grammar-group-filter-form .select2-selection--single').click();
        await page.getByRole('option', {name: 'Nền tảng', exact: true}).click();
        await groupResponse;
        await page.waitForFunction(() => document.querySelectorAll('.grammar-topic-card').length === 4);
        assert(await page.locator('#grammar-group-filter.select2-hidden-accessible').count() === 1, 'Select2 was not re-initialized after filtering by group.');
        assert(await page.locator('#grammar-catalog-pjax .select2-container').count() === 1, 'Select2 container is missing after the first PJAX update.');
        assert(await siteHeader.evaluate((element) => element.isConnected), 'Group filtering replaced the full page instead of the PJAX region.');
        assert(page.url().includes('group='), 'Group filtering did not update the browser URL.');
        const resetGroupResponse = page.waitForResponse((response) => response.request().headers()['x-pjax'] === 'true');
        await page.locator('.grammar-group-filter-form .select2-selection--single').click();
        await page.getByRole('option', {name: 'Tất cả nhóm', exact: true}).click();
        await resetGroupResponse;
        await page.waitForFunction(() => document.querySelectorAll('.grammar-topic-card').length === 27);
        assert(await page.locator('#grammar-group-filter.select2-hidden-accessible').count() === 1, 'Select2 was not re-initialized after resetting the group.');
        assert(await page.locator('#grammar-catalog-pjax .select2-container').count() === 1, 'Select2 container is missing after the second PJAX update.');

        const coreButton = page.getByRole('tab', {name: 'Thông dụng 6'});
        assert(await coreButton.evaluate((button) => button.getBoundingClientRect().height >= 44), 'Scope tab is smaller than 44px.');
        const catalogContainer = await page.locator('#grammar-catalog-pjax').elementHandle();
        const scopeResponse = page.waitForResponse((response) => response.url().includes('grammar%2Fset-scope') || response.url().includes('grammar/set-scope'));
        await coreButton.click();
        await scopeResponse;
        assert(await catalogContainer.evaluate((element) => element.isConnected), 'Scope switching replaced the catalog container.');
        assert(page.url().endsWith('#grammar-tenses-core'), 'Core scope must be represented by a URL hash.');
        assert(await page.locator('.grammar-topic-card:visible').count() === 20, 'Core scope must show 20 topics.');
        assert(await page.locator('.grammar-topic-card').count() === 27, 'Scope switching must reuse the pre-rendered topic cards.');
        assert((await page.locator('.grammar-status-filters .grammar-filter').first().innerText()).includes('20'), 'Core status count must match visible cards.');
        await page.reload({waitUntil: 'networkidle'});
        assert(await page.locator('.grammar-topic-card:visible').count() === 20, 'Guest scope cookie was not retained.');

        await page.goto(`${baseUrl}?r=grammar%2Findex&q=hien%20tai`, {waitUntil: 'networkidle'});
        assert(await page.locator('.grammar-topic-card').count() >= 3, 'Accent-insensitive Vietnamese search failed.');
        await page.goto(`${baseUrl}?r=grammar%2Findex&q=continuous`, {waitUntil: 'networkidle'});
        assert(await page.locator('.grammar-topic-card').count() === 6, 'Search must include all six continuous topics.');
        assert(await page.locator('.grammar-scope-control').count() === 0, 'Scope control must be hidden while searching.');
    } finally {
        await browser.close();
    }
})().catch((error) => {
    console.error(error);
    process.exit(1);
});

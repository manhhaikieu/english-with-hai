'use strict';

const {chromium} = require('playwright-core');

const baseUrl = process.env.LEARNER_DASHBOARD_E2E_BASE_URL
    || 'http://127.0.0.1:8085/index-test.php';
const chromePath = process.env.CHROME_BINARY
    || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

function assert(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

(async () => {
    const browser = await chromium.launch({executablePath: chromePath, headless: true});
    const page = await browser.newPage();
    try {
        await page.goto(`${baseUrl}?r=browser-test%2Fdashboard`, {waitUntil: 'networkidle'});
        await page.waitForSelector('#learner-dashboard');
        assert(await page.locator('.learner-profile-row').count() === 3, 'Skill profiles were not generated from attempts.');
        assert(await page.locator('.learner-review-item').count() >= 2, 'Weak skills and recurring errors were not queued.');
        assert((await page.textContent('.learner-errors-panel')).includes('Grammar'), 'Recurring learner errors were not displayed.');
        assert(await page.locator('.learner-error-highlight').count() >= 2, 'The error span was not highlighted in both dashboard sections.');
        const highlightedText = await page.locator('.learner-error-highlight').allTextContents();
        assert(highlightedText.some((text) => text.trim() === 'glass'), 'Vocabulary fallback did not identify and highlight glass.');

        await page.click('.learner-history-link');
        await page.waitForSelector('.history-row');
        assert(await page.locator('.history-row').count() === 3, 'Attempt history did not show all learner attempts.');

        await page.evaluate(() => {
            window.__historyAjaxMarker = 'still-on-the-same-page';
        });
        const [filterResponse] = await Promise.all([
            page.waitForResponse((response) => {
                const requestUrl = new URL(response.url());
                return requestUrl.searchParams.get('r') === 'practice/history'
                    && response.request().headers()['x-requested-with'] === 'XMLHttpRequest';
            }),
            page.selectOption('#history-skill', 'reading'),
        ]);
        assert(filterResponse.ok(), 'History filtering AJAX request failed.');
        assert(await page.locator('.history-row').count() === 1, 'History AJAX filter did not update the result rows.');
        assert(
            await page.evaluate(() => window.__historyAjaxMarker) === 'still-on-the-same-page',
            'History filtering reloaded the entire page.'
        );
        assert(new URL(page.url()).searchParams.get('skill') === 'reading', 'History AJAX filter did not update the URL.');

        await Promise.all([
            page.waitForResponse((response) => {
                const requestUrl = new URL(response.url());
                return requestUrl.searchParams.get('r') === 'practice/history'
                    && response.request().headers()['x-requested-with'] === 'XMLHttpRequest';
            }),
            page.click('.history-clear-link'),
        ]);
        assert(await page.locator('.history-row').count() === 3, 'Clearing history filters did not restore all attempts.');

        await page.click('.history-row:first-child .history-detail-link');
        await page.waitForSelector('.attempt-detail-page');
        assert((await page.textContent('.attempt-answer-card')).includes('answer'), 'Attempt detail did not restore the saved answer.');

        await page.goto(`${baseUrl}?r=practice%2Findex`, {waitUntil: 'networkidle'});
        assert(
            await page.getAttribute('.learner-recommendation', 'data-recommendation-skill') === 'reading',
            'The deterministic recommendation was not preserved on the practice page.'
        );

        const forbiddenResponse = await page.request.get(`${baseUrl}?r=browser-test%2Fforeign-attempt`, {maxRedirects: 5});
        assert(forbiddenResponse.status() === 404, 'A learner could access another learner\'s attempt.');

        await page.goto(`${baseUrl}?r=browser-test%2Fdashboard`, {waitUntil: 'networkidle'});
        const initialQueueSize = await page.locator('.learner-review-item').count();
        await page.click('.learner-review-item:first-child button[type="submit"]');
        await page.waitForFunction(
            (expectedCount) => document.querySelectorAll('.learner-review-item').length === expectedCount,
            initialQueueSize - 1
        );
        assert(
            await page.locator('.learner-review-item').count() === initialQueueSize - 1,
            'Completed review item remained immediately due.'
        );

        console.log('Learner dashboard E2E passed: dashboard insights, practice recommendation, history, detail, and ownership.');
    } finally {
        await page.goto(`${baseUrl}?r=browser-test%2Fcleanup`).catch(() => {});
        await browser.close();
    }
})().catch((error) => {
    console.error(error.stack || error.message || error);
    process.exit(1);
});

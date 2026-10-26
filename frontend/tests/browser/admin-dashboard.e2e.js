'use strict';

const {chromium} = require('playwright-core');

const baseUrl = process.env.ADMIN_E2E_BASE_URL
    || 'http://127.0.0.1:8086/index-test.php';
const chromePath = process.env.CHROME_BINARY
    || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

function assert(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

(async () => {
    const browser = await chromium.launch({executablePath: chromePath, headless: true});
    try {
        const guest = await browser.newPage({viewport: {width: 1200, height: 800}});
        await guest.goto(`${baseUrl}/site/index`, {waitUntil: 'networkidle'});
        await guest.waitForSelector('#login-form');
        assert(
            (await guest.textContent('.admin-login-brand')).includes('EnglishWithHai'),
            'Guest access did not redirect to the branded admin login page.'
        );
        await guest.close();

        const page = await browser.newPage({viewport: {width: 1440, height: 1000}});
        await page.goto(`${baseUrl}/browser-test/dashboard`, {waitUntil: 'networkidle'});
        await page.waitForSelector('[data-admin-dashboard]');

        assert(
            await page.getAttribute('html', 'lang') === 'vi-VN',
            'Admin dashboard did not use Vietnamese as its default language.'
        );
        assert(
            (await page.textContent('.admin-page-heading h1')).includes('Chào mừng'),
            'Vietnamese dashboard copy was not rendered.'
        );
        assert(
            await page.locator('.admin-language-option.is-active[value="vi-VN"]').count() === 1,
            'Vietnamese language option was not marked active.'
        );

        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.click('.admin-language-option[value="en-US"]')
        ]);
        assert(
            await page.getAttribute('html', 'lang') === 'en-US',
            'Admin language switch did not activate English.'
        );
        assert(
            (await page.textContent('.admin-page-heading h1')).includes('Good to see you'),
            'English dashboard copy was not rendered after switching.'
        );
        assert(
            await page.locator('.admin-language-option.is-active[value="en-US"]').count() === 1,
            'English language option was not marked active.'
        );

        const undersizedDesktopText = await page.locator('body *:visible').evaluateAll((elements) => elements
            .filter((element) => element.textContent.trim() !== '' && parseFloat(getComputedStyle(element).fontSize) < 13)
            .slice(0, 10)
            .map((element) => `${element.tagName}.${element.className}:${getComputedStyle(element).fontSize}`));
        assert(undersizedDesktopText.length === 0, `Desktop text below 13px: ${undersizedDesktopText.join(', ')}`);

        assert(
            (await page.textContent('.admin-brand')).includes('EnglishWithHai'),
            'Admin layout did not render the EnglishWithHai brand.'
        );
        assert(
            await page.locator('.admin-kpi-card').count() === 6,
            'Admin dashboard did not render all six KPI cards.'
        );
        assert(await page.locator('[data-chart-point]').count() === 14, 'Attempt chart did not render all 14 data points.');
        assert(await page.locator('.admin-column-value').count() === 14, 'Attempt totals were not attached to each column.');
        assert(await page.locator('[data-chart-point] > strong').count() === 0, 'The detached attempt total row is still present.');
        assert(await page.locator('[data-chart-legend]').count() === 4, 'Attempt chart did not render all four skill legends.');
        assert(await page.locator('[data-skill-value]').count() === 56, 'Attempt chart did not render a four-skill breakdown for every day.');
        const tooltipSegment = page.locator('[data-chart-point]:not(.is-older) [data-skill-value]:not([data-skill-value="0"])').first();
        await tooltipSegment.evaluate((element) => element.dispatchEvent(new MouseEvent('mouseover', {bubbles: true})));
        assert(await page.locator('[data-chart-tooltip].is-visible').count() === 1, 'Skill tooltip did not appear on hover.');
        assert((await page.textContent('[data-chart-tooltip]')).includes('Reading'), 'Skill tooltip did not include its title.');
        assert((await page.textContent('[data-chart-tooltip]')).includes('attempt'), 'Skill tooltip did not include its attempt count.');
        await tooltipSegment.evaluate((element) => element.dispatchEvent(new MouseEvent('mouseout', {bubbles: true})));
        assert(await page.locator('[data-chart-tooltip].is-visible').count() === 0, 'Skill tooltip did not close after hover ended.');
        assert(await page.locator('[data-chart-point]:visible').count() === 7, 'Attempt chart did not default to 7 days.');
        await page.click('[data-chart-period="14"]');
        assert(await page.locator('[data-chart-point]:visible').count() === 14, '14-day chart switch did not reveal the full series.');
        await page.click('[data-chart-period="7"]');
        assert(await page.locator('[data-chart-point]:visible').count() === 7, '7-day chart switch did not restore the compact series.');
        assert(
            await page.locator('.admin-score-row').count() === 4,
            'Average score chart did not render all four skills.'
        );
        assert(
            await page.locator('[data-activity-skill]').count() === 4,
            'Activity inventory did not render all four skills.'
        );
        assert(await page.locator('.admin-inventory-table tfoot').count() === 1, 'Content inventory total row was not rendered.');
        assert(await page.locator('.admin-view-all').count() === 2, 'Dashboard drill-down links were not rendered.');
        assert(await page.locator('[data-dashboard-refresh]').count() === 1, 'Dashboard refresh action was not rendered.');
        const learnerAvatar = page.locator('[data-learner-avatar]').first();
        assert(await learnerAvatar.count() === 1, 'A learner avatar was not rendered in recent attempts.');
        assert(
            await learnerAvatar.evaluate((image) => image.complete && image.naturalWidth > 0),
            'The learner avatar route did not return a valid image.'
        );
        assert(
            (await learnerAvatar.getAttribute('src')).includes('/site/avatar'),
            'The learner avatar did not use the protected admin route.'
        );

        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.locator('.admin-view-all').first().click()
        ]);
        assert(await page.locator('.admin-readonly-page').count() === 1, 'Attempt drill-down page did not open.');
        assert((await page.textContent('h1')).includes('All learner attempts'), 'Attempt drill-down rendered the wrong page.');
        await page.goBack({waitUntil: 'networkidle'});

        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.locator('.admin-view-all').nth(1).click()
        ]);
        assert(await page.locator('.admin-readonly-page').count() === 1, 'Activity drill-down page did not open.');
        assert((await page.textContent('h1')).includes('All skill activities'), 'Activity drill-down rendered the wrong page.');
        await page.goBack({waitUntil: 'networkidle'});
        assert(
            await page.locator('.admin-completion-table tbody tr').count() === 4,
            'CEFR completion table did not render all four skills.'
        );
        assert(
            await page.locator('[data-ai-status].is-disabled').count() === 1,
            'AI health card did not fail safely when AI is disabled in test.'
        );
        assert(
            await page.locator('img[src*="ui-avatars.com"]').count() === 0,
            'Admin layout still depends on the external avatar service.'
        );
        assert(
            await page.locator('.admin-avatar-fallback').count() === 1,
            'Internal avatar fallback was not rendered.'
        );

        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.click('.admin-nav-link[href*="ai-operations"]')
        ]);
        assert(await page.locator('.admin-ai-ops').count() === 1, 'AI Operations page did not open.');
        assert((await page.textContent('body')).includes('165'), 'AI token usage was not rendered from the usage log.');
        assert((await page.textContent('body')).includes('fixture-model'), 'AI model usage was not rendered.');
        assert(!(await page.textContent('body')).includes('/api/v1/system/capabilities'), 'System capability checks were counted as AI usage.');
        assert(await page.locator('.admin-ai-settings-form select:disabled').count() === 2, 'Model switches were not disabled while AI is unavailable.');
        assert(!(await page.textContent('body')).includes('test-internal-key'), 'AI Operations exposed the internal API key.');
        await page.goBack({waitUntil: 'networkidle'});

        const pageText = await page.textContent('body');
        assert(!pageText.includes('Bearer '), 'Dashboard exposed an authorization header.');
        assert(
            !pageText.includes('english-with-hai-local-internal-key'),
            'Dashboard exposed the internal API key.'
        );

        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.click('[data-dashboard-refresh]')
        ]);
        assert(await page.locator('[data-admin-dashboard]').count() === 1, 'Refresh action did not return to the dashboard.');

        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.click('.admin-language-option[value="vi-VN"]')
        ]);
        assert(
            await page.getAttribute('html', 'lang') === 'vi-VN',
            'Admin language switch did not return to Vietnamese.'
        );

        await page.evaluate(() => window.scrollTo(0, 0));
        await page.screenshot({path: '/tmp/english-with-hai-admin-dashboard.png', fullPage: true});

        await page.setViewportSize({width: 390, height: 844});
        const undersizedMobileText = await page.locator('body *:visible').evaluateAll((elements) => elements
            .filter((element) => element.textContent.trim() !== '' && parseFloat(getComputedStyle(element).fontSize) < 13)
            .slice(0, 10)
            .map((element) => `${element.tagName}.${element.className}:${getComputedStyle(element).fontSize}`));
        assert(undersizedMobileText.length === 0, `Mobile text below 13px: ${undersizedMobileText.join(', ')}`);
        assert(
            await page.isVisible('[data-admin-language-switcher]'),
            'Language switch was not visible on a mobile viewport.'
        );
        await page.click('[data-admin-sidebar-toggle]');
        assert(
            await page.locator('#admin-shell.is-sidebar-open').count() === 1,
            'Responsive sidebar did not open on a mobile viewport.'
        );
        assert(
            await page.getAttribute('[data-admin-sidebar-toggle]', 'aria-expanded') === 'true',
            'Responsive sidebar did not expose its open state to assistive technology.'
        );
        await page.click('.admin-sidebar-overlay');
        assert(
            await page.locator('#admin-shell.is-sidebar-open').count() === 0,
            'Responsive sidebar overlay did not close navigation.'
        );

        console.log('Admin dashboard browser E2E passed: language switch, refresh, 7/14-day chart, drill-downs, access control, AI fallback, and responsive navigation.');
    } finally {
        const cleanup = await browser.newPage();
        await cleanup.goto(`${baseUrl}/browser-test/cleanup`).catch(() => {});
        await browser.close();
    }
})().catch((error) => {
    console.error(error.stack || error.message || error);
    process.exit(1);
});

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

        assert(
            (await page.textContent('.admin-brand')).includes('EnglishWithHai'),
            'Admin layout did not render the EnglishWithHai brand.'
        );
        assert(
            await page.locator('.admin-kpi-card').count() === 6,
            'Admin dashboard did not render all six KPI cards.'
        );
        assert(
            await page.locator('.admin-mini-bar-row').count() === 14,
            'Attempt history chart did not render a 14-day series.'
        );
        assert(
            await page.locator('.admin-score-row').count() === 4,
            'Average score chart did not render all four skills.'
        );
        assert(
            await page.locator('[data-activity-skill]').count() === 4,
            'Activity inventory did not render all four skills.'
        );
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

        const pageText = await page.textContent('body');
        assert(!pageText.includes('Bearer '), 'Dashboard exposed an authorization header.');
        assert(
            !pageText.includes('english-with-hai-local-internal-key'),
            'Dashboard exposed the internal API key.'
        );

        await page.screenshot({path: '/tmp/english-with-hai-admin-dashboard.png', fullPage: true});

        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.click('.admin-language-option[value="vi-VN"]')
        ]);
        assert(
            await page.getAttribute('html', 'lang') === 'vi-VN',
            'Admin language switch did not return to Vietnamese.'
        );

        await page.setViewportSize({width: 390, height: 844});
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

        console.log('Admin dashboard browser E2E passed: VN/EN switch, access control, branding, KPI, charts, AI fallback, secret safety, and responsive navigation.');
    } finally {
        const cleanup = await browser.newPage();
        await cleanup.goto(`${baseUrl}/browser-test/cleanup`).catch(() => {});
        await browser.close();
    }
})().catch((error) => {
    console.error(error.stack || error.message || error);
    process.exit(1);
});

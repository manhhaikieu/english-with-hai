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
            (await page.textContent('.admin-topbar-page-title h1')).includes('Chào mừng'),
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
            (await page.textContent('.admin-topbar-page-title h1')).includes('Good to see you'),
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
        assert(await page.locator('[data-admin-sidebar-collapse]:visible').count() === 1, 'Desktop sidebar collapse control was not rendered.');
        await page.click('[data-admin-sidebar-collapse]');
        assert(await page.locator('#admin-shell.is-sidebar-collapsed').count() === 1, 'Desktop sidebar did not collapse.');
        await page.waitForFunction(() => Math.round(document.querySelector('.admin-sidebar').getBoundingClientRect().width) === 92);
        assert(await page.locator('.admin-sidebar').evaluate((element) => Math.round(element.getBoundingClientRect().width)) === 92, 'Collapsed sidebar did not use its compact width.');
        assert(await page.getAttribute('[data-admin-sidebar-collapse]', 'aria-expanded') === 'false', 'Collapsed sidebar did not expose its accessibility state.');
        assert(await page.evaluate(() => window.localStorage.getItem('englishWithHai.adminSidebarCollapsed')) === '1', 'Collapsed sidebar state was not persisted.');
        await page.reload({waitUntil: 'networkidle'});
        assert(await page.locator('#admin-shell.is-sidebar-collapsed').count() === 1, 'Collapsed sidebar state was not restored after reload.');
        await page.click('[data-admin-sidebar-collapse]');
        assert(await page.locator('#admin-shell.is-sidebar-collapsed').count() === 0, 'Desktop sidebar did not expand again.');
        assert(await page.evaluate(() => window.localStorage.getItem('englishWithHai.adminSidebarCollapsed')) === '0', 'Expanded sidebar state was not persisted.');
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
        assert(await page.locator('.admin-data-grid-panel').count() === 1, 'Attempt drill-down page did not open.');
        assert((await page.textContent('.admin-topbar-page-title h1')).includes('Learner attempts'), 'Attempt title was not moved to the shared header.');
        await page.goBack({waitUntil: 'networkidle'});

        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.locator('.admin-view-all').nth(1).click()
        ]);
        assert(await page.locator('[data-activity-manager]').count() === 1, 'Activity content management page did not open.');
        assert((await page.textContent('.admin-topbar-page-title h1')).includes('Content management'), 'Content title was not moved to the shared header.');
        assert(await page.locator('[data-activity-manager] > .admin-section-heading h1:visible').count() === 0, 'Content page still repeats its title in the body.');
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
            page.click('.admin-nav-link[href*="user/index"]')
        ]);
        assert((await page.textContent('.admin-topbar-page-title h1')).includes('Learners'), 'Legacy learner title was not moved to the shared header.');
        assert(await page.locator('.user-index > h1:visible').count() === 0, 'Legacy learner page still repeats its title in the body.');
        assert(await page.locator('[data-learner-manager]').count() === 1, 'New learner directory layout did not render.');
        assert(await page.locator('.admin-learner-filter-pill').count() === 6, 'Learner status and role filter pills are incomplete.');
        assert(await page.locator('.admin-learner-table-meta').count() === 1, 'Learner table summary and security notice are missing.');
        await page.evaluate(() => { window.__learnerTopbar = document.querySelector('.admin-topbar'); });
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/user/index')
                && response.request().headers()['x-pjax'] === 'true'),
            page.locator('.admin-learner-filter-layout fieldset').last().locator('.admin-learner-filter-pill').nth(2).click()
        ]);
        assert(await page.evaluate(() => window.__learnerTopbar === document.querySelector('.admin-topbar')), 'Learner role filter replaced the full page instead of using AJAX.');
        assert(await page.locator('.admin-learner-role.is-admin').count() === 0, 'Learner role filter returned an administrator.');
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/user/index')
                && response.request().headers()['x-pjax'] === 'true'),
            page.locator('.admin-learner-filter-layout fieldset').last().locator('.admin-learner-filter-pill').first().click()
        ]);
        await page.screenshot({path: '/tmp/english-with-hai-admin-learners.png', fullPage: true});
        const learnerPageText = await page.textContent('body');
        ['Auth Key', 'Password Hash', 'Password Reset Token', 'Verification Token'].forEach((secretLabel) => {
            assert(!learnerPageText.includes(secretLabel), `Learner list exposed sensitive field: ${secretLabel}`);
        });
        const fixtureLearnerRow = page.locator('tr').filter({hasText: 'e2e_admin_avatar_learner'}).first();
        assert(await fixtureLearnerRow.count() === 1, 'Day 9 learner fixture was not listed.');
        assert(await fixtureLearnerRow.locator('[data-user-status-toggle]').count() === 1, 'Learner status is not a separate toggle.');
        assert(await fixtureLearnerRow.locator('[data-user-lock-toggle]').count() === 1, 'Block action is not shown beside the learner view action.');
        let statusConfirmation = '';
        page.once('dialog', async (dialog) => {
            statusConfirmation = dialog.message();
            await dialog.accept();
        });
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/user/toggle-status') && response.request().method() === 'POST'),
            page.waitForResponse((response) => response.url().includes('/user/index') && response.request().headers()['x-pjax'] === 'true'),
            fixtureLearnerRow.locator('[data-user-status-toggle]').click()
        ]);
        assert(statusConfirmation.includes('inactive'), 'Changing learner status did not show the inactive access warning.');
        assert((await fixtureLearnerRow.textContent()).includes('Inactive'), 'Learner status did not change to inactive.');
        page.once('dialog', (dialog) => dialog.accept());
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/user/toggle-status') && response.request().method() === 'POST'),
            page.waitForResponse((response) => response.url().includes('/user/index') && response.request().headers()['x-pjax'] === 'true'),
            fixtureLearnerRow.locator('[data-user-status-toggle]').click()
        ]);
        assert((await fixtureLearnerRow.textContent()).includes('Active'), 'Learner status was not restored to active.');
        let blockConfirmation = '';
        page.once('dialog', async (dialog) => {
            blockConfirmation = dialog.message();
            await dialog.accept();
        });
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/user/toggle-lock') && response.request().method() === 'POST'),
            page.waitForResponse((response) => response.url().includes('/user/index') && response.request().headers()['x-pjax'] === 'true'),
            fixtureLearnerRow.locator('[data-user-lock-toggle]').click()
        ]);
        assert(blockConfirmation.includes('cannot sign in'), 'Blocking a learner did not show the access warning.');
        assert((await fixtureLearnerRow.textContent()).includes('Blocked'), 'Learner was not marked blocked after blocking.');
        page.once('dialog', (dialog) => dialog.accept());
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/user/toggle-lock') && response.request().method() === 'POST'),
            page.waitForResponse((response) => response.url().includes('/user/index') && response.request().headers()['x-pjax'] === 'true'),
            fixtureLearnerRow.locator('[data-user-lock-toggle]').click()
        ]);
        assert((await fixtureLearnerRow.textContent()).includes('Active'), 'Learner was not restored after unblocking.');
        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            fixtureLearnerRow.locator('a[href*="user/view"]').click()
        ]);
        assert(await page.locator('.admin-learner-kpis').count() === 1, 'Learner journey summary did not render.');
        assert((await page.textContent('body')).includes('Enrolled courses'), 'Learner enrollments were not rendered.');
        assert((await page.textContent('body')).includes('Skill profiles'), 'Learner skill profile was not rendered.');
        assert((await page.textContent('body')).includes('Learning progress'), 'Learner progress was not rendered.');
        assert((await page.textContent('body')).includes('Recent attempts'), 'Learner attempts were not rendered.');
        page.once('dialog', (dialog) => dialog.accept());
        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.locator('a[href*="user/toggle-lock"]').click()
        ]);
        assert((await page.textContent('body')).includes('Unlock account'), 'Learner lock action did not update account status.');
        page.once('dialog', (dialog) => dialog.accept());
        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.locator('a[href*="user/toggle-lock"]').click()
        ]);
        assert((await page.textContent('body')).includes('Lock account'), 'Learner unlock action did not restore account access.');
        await page.screenshot({path: '/tmp/english-with-hai-admin-learner.png', fullPage: true});
        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.locator('.admin-detail-section').last().locator('a[href*="skill-attempt/view"]').first().click()
        ]);
        assert(await page.locator('.admin-json-panel').count() === 3, 'Safe attempt detail did not render its structured sections.');
        assert(!(await page.textContent('body')).includes('must-never-render'), 'Attempt detail exposed a sensitive AI metadata value.');
        await page.goto(`${baseUrl}/skill-progress/index`, {waitUntil: 'networkidle'});
        assert(await page.locator('.admin-data-grid-panel').count() === 1, 'Skill progress management page did not render.');
        assert(await page.locator('a[href*="skill-progress/rebuild"]').count() > 0, 'Progress rebuild action is missing.');
        assert(await page.locator('a[href*="skill-progress/export"]').count() === 1, 'Progress CSV export action is missing.');
        const [progressDownload] = await Promise.all([
            page.waitForEvent('download'),
            page.locator('a[href*="skill-progress/export"]').click()
        ]);
        assert((await progressDownload.suggestedFilename()).startsWith('progress-'), 'Progress export did not return a CSV download.');
        page.once('dialog', (dialog) => dialog.accept());
        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.locator('a[href*="skill-progress/rebuild"]').first().click()
        ]);
        assert((await page.textContent('body')).includes('Learner progress rebuilt'), 'Progress rebuild did not complete successfully.');
        await page.screenshot({path: '/tmp/english-with-hai-admin-progress.png', fullPage: true});
        await page.goto(`${baseUrl}/user/index`, {waitUntil: 'networkidle'});
        assert(await page.locator('a[href*="user/export"]').count() === 1, 'Learner CSV export action is missing.');

        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.click('.admin-nav-link[href*="skill-activity"]')
        ]);
        assert(await page.locator('[data-activity-manager]').count() === 1, 'Content management page did not open.');
        assert((await page.textContent('.admin-topbar-page-title small')).includes('Four-skill library'), 'Content eyebrow was not moved to the shared header.');
        assert(await page.locator('.admin-content-skill-tab').count() === 5, 'Content management did not render all skill summary tabs.');
        assert(await page.locator('.admin-content-filter-grid select').count() === 4, 'Content management did not render the primary filters.');
        assert(await page.locator('[data-content-row]').count() > 0, 'Content management did not render activities.');
        assert(await page.locator('[data-content-row]').count() <= 10, 'Content management did not use the compact ten-row page size.');
        await page.evaluate(() => { window.__contentTopbar = document.querySelector('.admin-topbar'); });
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/skill-activity/index')
                && response.request().headers()['x-pjax'] === 'true'),
            page.click('.admin-content-skill-tab.is-reading')
        ]);
        assert(await page.evaluate(() => window.__contentTopbar === document.querySelector('.admin-topbar')), 'Skill filter replaced the full page instead of using AJAX.');
        assert(await page.locator('[data-content-row]').count() > 0, 'Reading skill filter returned no activities.');
        assert(await page.locator('[data-content-row] .admin-content-skill-chip:not(.is-reading)').count() === 0, 'Skill tab did not filter the activity query.');
        await page.goto(`${baseUrl}/skill-activity/index`, {waitUntil: 'networkidle'});
        await page.evaluate(() => { window.__contentTopbar = document.querySelector('.admin-topbar'); });
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/skill-activity/index')
                && response.request().headers()['x-pjax'] === 'true'),
            page.locator('select[name="SkillActivitySearch[level]"]').selectOption('A1')
        ]);
        assert(await page.evaluate(() => window.__contentTopbar === document.querySelector('.admin-topbar')), 'Select filter replaced the full page instead of using AJAX.');
        assert(await page.locator('[data-content-row] .admin-content-level-chip').evaluateAll((chips) => chips.every((chip) => chip.textContent.trim() === 'A1')), 'AJAX level filter returned the wrong activities.');
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/skill-activity/index')
                && response.request().headers()['x-pjax'] === 'true'),
            page.locator('select[name="SkillActivitySearch[level]"]').selectOption('')
        ]);
        assert(await page.locator('a[href*="skill-activity/create"]').count() === 1, 'Manual activity authoring action is missing.');
        assert(await page.locator('a[href*="skill-activity/generate"]').count() === 1, 'AI activity generation action is missing.');
        await page.locator('[data-activity-select]').nth(0).check();
        await page.locator('[data-activity-select]').nth(1).check();
        assert((await page.textContent('[data-content-selection-label]')).includes('2'), 'Bulk toolbar did not report the selected activity count.');
        assert(await page.locator('[data-content-row].is-selected').count() === 2, 'Selected activity rows were not highlighted.');
        await page.screenshot({path: '/tmp/english-with-hai-admin-content.png', fullPage: true});
        await page.setViewportSize({width: 390, height: 844});
        assert(await page.locator('.admin-content-filter-grid select:visible').count() === 4, 'Content filters were not usable on mobile.');
        assert(await page.locator('.admin-content-table-scroll').evaluate((element) => element.scrollWidth > element.clientWidth), 'Content table did not become horizontally scrollable on mobile.');
        await page.setViewportSize({width: 1440, height: 1000});
        await page.click('[data-clear-selection]');
        assert(await page.locator('[data-activity-select]:checked').count() === 0, 'Clear selection did not reset bulk selection.');

        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.locator('a[href*="skill-activity/generate"]').click()
        ]);
        assert(await page.locator('#skillactivitygenerateform-course_id').count() === 0, 'AI generation still exposed a course selector.');
        await page.goto(`${baseUrl}/skill-activity/index`, {waitUntil: 'networkidle'});

        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.locator('a[href*="skill-activity/create"]').click()
        ]);
        assert(await page.locator('#skillactivityform-course_id').count() === 0, 'Manual authoring still exposed a course selector.');
        await page.fill('#skillactivityform-title', 'E2E Admin Content Activity');
        await page.fill('#skillactivityform-instruction', 'Read the short text and choose the correct answer.');
        await page.fill('#skillactivityform-body_text', 'Anna studies English at the community library every Saturday morning.');
        await page.fill('#skillactivityform-focus_words', 'studies, library, Saturday');
        await page.fill('#skillactivityform-question_rows', 'Where does Anna study? | At the library | At the hospital | 1 | The text says Anna studies at the community library.');
        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.click('.admin-activity-editor button[type="submit"]')
        ]);
        assert(await page.locator('.admin-learner-preview-card').count() === 1, 'New activity did not open in learner preview.');
        assert((await page.textContent('h1')).includes('E2E Admin Content Activity'), 'New activity title was not saved.');
        page.once('dialog', (dialog) => dialog.accept());
        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.locator('a[href*="publish"]').click()
        ]);
        assert((await page.textContent('.admin-preview-badges')).toLowerCase().includes('active'), 'Publishing did not activate the activity.');
        const publishedPreviewUrl = page.url();
        await page.goto(`${baseUrl}/skill-activity/index?SkillActivitySearch%5Btitle%5D=E2E%20Admin%20Content%20Activity`, {waitUntil: 'networkidle'});
        const createdActivityRow = page.locator('[data-content-row]').filter({hasText: 'E2E Admin Content Activity'}).first();
        assert(await createdActivityRow.count() === 1, 'Published E2E activity was not found in content management.');
        let cancelledConfirmation = '';
        page.once('dialog', async (dialog) => {
            cancelledConfirmation = dialog.message();
            await dialog.dismiss();
        });
        await createdActivityRow.locator('[data-status-toggle]').click();
        assert(cancelledConfirmation.includes('no longer appear'), 'Status toggle did not ask for confirmation before changing.');
        assert((await createdActivityRow.textContent()).toLowerCase().includes('active'), 'Cancelling the confirmation still changed the activity status.');

        let disableConfirmation = '';
        page.once('dialog', async (dialog) => {
            disableConfirmation = dialog.message();
            await dialog.accept();
        });
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/skill-activity/toggle-status')
                && response.request().method() === 'POST'),
            page.waitForResponse((response) => response.url().includes('/skill-activity/index')
                && response.request().headers()['x-pjax'] === 'true'),
            createdActivityRow.locator('[data-status-toggle]').click()
        ]);
        assert(disableConfirmation.includes('no longer appear'), 'Disabling an activity did not show the learner visibility confirmation.');
        assert((await createdActivityRow.textContent()).toLowerCase().includes('inactive'), 'Status toggle did not mark the activity inactive.');

        let enableConfirmation = '';
        page.once('dialog', async (dialog) => {
            enableConfirmation = dialog.message();
            await dialog.accept();
        });
        await Promise.all([
            page.waitForResponse((response) => response.url().includes('/skill-activity/toggle-status')
                && response.request().method() === 'POST'),
            page.waitForResponse((response) => response.url().includes('/skill-activity/index')
                && response.request().headers()['x-pjax'] === 'true'),
            createdActivityRow.locator('[data-status-toggle]').click()
        ]);
        assert(enableConfirmation.includes('available in learner practice'), 'Reactivating an activity did not show the learner visibility confirmation.');
        assert((await createdActivityRow.textContent()).toLowerCase().includes('active'), 'Status toggle did not reactivate the activity.');

        await page.goto(publishedPreviewUrl, {waitUntil: 'networkidle'});
        page.once('dialog', (dialog) => dialog.accept());
        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.locator('a[href*="duplicate"]').click()
        ]);
        assert((await page.inputValue('#skillactivityform-title')).includes('(Copy)'), 'Duplicate did not create an editable draft copy.');
        assert(await page.locator('#skillactivityform-status').inputValue() === 'draft', 'Duplicate was not saved as a draft.');
        await page.goto(`${baseUrl}/skill-activity/index`, {waitUntil: 'networkidle'});

        await page.locator('.admin-content-row-menu summary').first().click();
        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.locator('.admin-row-actions a[href*="preview"]').first().click()
        ]);
        assert(await page.locator('.admin-learner-preview-card').count() === 1, 'Learner activity preview did not render.');
        await page.goto(`${baseUrl}/site/index`, {waitUntil: 'networkidle'});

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

        await page.goto(`${baseUrl}/skill-progress/index`, {waitUntil: 'networkidle'});
        assert((await page.textContent('.admin-topbar-page-title h1')).includes('Tiến độ kỹ năng'), 'Trang tiến độ chưa dùng tiếng Việt.');
        assert((await page.textContent('body')).includes('Tái tạo'), 'Thao tác tái tạo tiến độ chưa được dịch sang tiếng Việt.');
        assert(!(await page.textContent('body')).includes('Multiple Choice'), 'Loại bài trong tiến độ vẫn hiển thị tiếng Anh ở chế độ tiếng Việt.');

        await page.goto(`${baseUrl}/skill-activity/index`, {waitUntil: 'networkidle'});
        const vietnameseActivityTypes = await page.locator('select[name="SkillActivitySearch[activity_type]"] option').allTextContents();
        ['Trắc nghiệm', 'Nghe và chọn', 'Dịch câu', 'Viết đoạn văn', 'Đọc thành tiếng', 'Trả lời ngắn', 'Đóng vai'].forEach((label) => {
            assert(vietnameseActivityTypes.includes(label), `Vietnamese activity type label is missing: ${label}`);
        });
        assert(
            await page.locator('[data-content-row] td:nth-child(5)').evaluateAll((cells) => cells.every((cell) => !/Multiple Choice|Listen And Choose|Sentence Translation|Paragraph|Read Aloud|Short Answer|Role Play/.test(cell.textContent))),
            'Content table still displayed English activity type labels in Vietnamese mode.'
        );
        await page.goto(`${baseUrl}/site/index`, {waitUntil: 'networkidle'});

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

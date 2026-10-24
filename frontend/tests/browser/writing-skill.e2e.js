'use strict';

const {chromium} = require('playwright-core');

const baseUrl = process.env.WRITING_E2E_BASE_URL
    || 'http://127.0.0.1:8085/index-test.php';
const chromePath = process.env.CHROME_BINARY
    || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

function assert(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

async function completeActivity(page, mode, answer) {
    await page.goto(`${baseUrl}?r=browser-test%2Fwriting&mode=${mode}`, {waitUntil: 'networkidle'});
    await page.waitForSelector('#writing-skill-form');

    await page.click('.writing-hint-button[data-hint-level="3"]');
    await page.waitForSelector('#writing-hint-panel:not([hidden])');
    const hint = await page.textContent('#writing-hint-panel');
    assert(hint.includes('…'), `${mode} level-three hint did not return a partial scaffold.`);
    assert(!hint.includes(answer), `${mode} hint leaked the complete reference answer.`);

    await page.fill('#writing-skill-answer', answer);
    await page.click('#writing-skill-form button[type="submit"]');
    await page.waitForSelector('#writing-skill-result .writing-result');
    assert(
        (await page.textContent('#writing-skill-result .reading-score-ring')).includes('100'),
        `${mode} perfect answer was not scored 100.`
    );
    assert(
        await page.locator('#writing-skill-result .is-improvement').count() === 0,
        `${mode} perfect answer incorrectly displayed Areas to improve.`
    );

    await page.reload({waitUntil: 'networkidle'});
    await page.waitForSelector('#writing-skill-result .writing-result');
    assert(
        (await page.textContent('#writing-skill-result .writing-submitted-answer')).includes(answer),
        `${mode} latest result was not restored after reload.`
    );
}

(async () => {
    const browser = await chromium.launch({executablePath: chromePath, headless: true});
    const page = await browser.newPage();
    try {
        await completeActivity(
            page,
            'sentence',
            'I usually drink a glass of water in the morning.'
        );
        await completeActivity(
            page,
            'paragraph',
            'At the weekend, I usually spend time with my family. We cook together and sometimes go for a walk. I enjoy these simple activities because they help me relax.'
        );
        console.log('Writing browser E2E passed: sentence, paragraph, hints, evaluation, and reload.');
    } finally {
        await page.goto(`${baseUrl}?r=browser-test%2Fcleanup`).catch(() => {});
        await browser.close();
    }
})().catch((error) => {
    console.error(error.stack || error.message || error);
    process.exit(1);
});

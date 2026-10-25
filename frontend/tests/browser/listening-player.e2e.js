'use strict';

const {chromium} = require('playwright-core');

const baseUrl = process.env.LISTENING_E2E_BASE_URL
    || 'http://127.0.0.1:8085/index-test.php';
const chromePath = process.env.CHROME_BINARY
    || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';

function assert(condition, message) {
    if (!condition) {
        throw new Error(message);
    }
}

(async () => {
    const browser = await chromium.launch({
        executablePath: chromePath,
        headless: true,
        args: ['--autoplay-policy=no-user-gesture-required']
    });
    const page = await browser.newPage();
    let speechRequests = 0;
    let mediaRequests = 0;
    let mediaUrl = null;

    page.on('request', (request) => {
        const url = request.url();
        if (url.includes('practice%2Fajax-listening-speech') || url.includes('practice/ajax-listening-speech')) {
            speechRequests++;
        }
        if (url.includes('practice%2Faudio') || url.includes('practice/audio')) {
            mediaRequests++;
            mediaUrl = url;
        }
    });

    try {
        await page.goto(`${baseUrl}?r=browser-test%2Flistening`, {waitUntil: 'networkidle'});
        await page.waitForSelector('#listening-play-button');

        assert(await page.inputValue('#listening-rate-select') === '1', 'Default listening speed must be 1x.');
        assert(await page.locator('.listening-transcript-result').count() === 0, 'Transcript leaked before submission.');

        await page.click('#listening-play-button');
        await page.waitForFunction(() => {
            const audio = document.getElementById('listening-audio-player');
            return audio && !audio.paused && audio.readyState >= 2 && audio.currentTime > 0;
        }, null, {timeout: 10000});
        await page.waitForFunction(() => document.getElementById('listening-play-count-label').textContent === '1');

        await page.waitForFunction(() => document.getElementById('listening-audio-player').ended, null, {timeout: 10000});
        await page.click('#listening-play-button');
        await page.waitForFunction(() => document.getElementById('listening-play-count-label').textContent === '2');

        assert(speechRequests === 1, `Replay generated/prepared audio ${speechRequests} times instead of once.`);
        assert(mediaRequests >= 1, 'The browser never requested the private media action.');
        assert(mediaUrl, 'The private media URL was not captured.');

        const rangeResponse = await page.request.get(mediaUrl, {
            headers: {Range: 'bytes=0-99'}
        });
        const rangeBody = await rangeResponse.body();
        assert(rangeResponse.status() === 206, `Expected HTTP 206, received ${rangeResponse.status()}.`);
        assert(rangeResponse.headers()['accept-ranges'] === 'bytes', 'Media response does not advertise byte ranges.');
        assert(rangeResponse.headers()['content-type'].startsWith('audio/'), 'Media response has an invalid MIME type.');
        assert(rangeBody.length === 100, `Expected 100 range bytes, received ${rangeBody.length}.`);

        await page.check('.listening-question input[value="London"]');
        await page.fill('#listening-dictation', 'Hi, I am Anna. I live in London and I like reading books.');
        await page.click('#listening-attempt-form button[type="submit"]');
        await page.waitForSelector('#listening-result .listening-result');
        assert(
            (await page.textContent('.listening-transcript-result')).includes('Hi, I am Anna.'),
            'Transcript was not revealed after submission.'
        );

        await page.reload({waitUntil: 'networkidle'});
        await page.waitForSelector('#listening-result .listening-result');
        assert(await page.inputValue('#listening-rate-select') === '1', 'Reload changed the default speed.');

        const topicValues = await page.locator('#listening-topic-filter option').evaluateAll(
            (options) => options.map((option) => option.value)
        );
        for (const topic of [
            'Daily Life',
            'Health & Medicine',
            'Science & Technology',
            'Education & Career',
            'Sports & Lifestyle',
            'Culture & Society'
        ]) {
            assert(topicValues.includes(topic), `Missing listening topic filter option: ${topic}.`);
        }

        await Promise.all([
            page.waitForNavigation({waitUntil: 'networkidle'}),
            page.selectOption('#listening-topic-filter', 'Science & Technology')
        ]);
        assert(
            (await page.textContent('.practice-workspace-count')).includes('10'),
            'The selected topic does not expose its ten seeded listening activities.'
        );
        assert(
            await page.inputValue('#listening-topic-filter') === 'Science & Technology'
                && await page.locator('.practice-panel-badges .practice-panel-badge').count() === 2,
            'The selected listening topic badge was not displayed.'
        );
        assert(
            await page.locator('.listening-question').count() === 3,
            'The seeded A1 listening activity must contain three questions.'
        );

        console.log('Listening browser E2E passed: media range, replay cache, evaluation, reload, and topic library.');
    } finally {
        await page.goto(`${baseUrl}?r=browser-test%2Fcleanup`).catch(() => {});
        await browser.close();
    }
})().catch((error) => {
    console.error(error.stack || error.message || error);
    process.exit(1);
});

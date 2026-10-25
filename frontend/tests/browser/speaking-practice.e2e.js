'use strict';

const {chromium} = require('playwright-core');
const fs = require('fs');
const path = require('path');

const baseUrl = process.env.SPEAKING_E2E_BASE_URL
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
    try {
        const unsupported = await browser.newPage();
        await unsupported.addInitScript(() => {
            Object.defineProperty(window, 'MediaRecorder', {
                get: () => undefined,
                configurable: true
            });
            Object.defineProperty(Navigator.prototype, 'mediaDevices', {
                get: () => undefined,
                configurable: true
            });
        });
        await unsupported.goto(`${baseUrl}?r=browser-test%2Fspeaking`, {waitUntil: 'networkidle'});
        await unsupported.waitForSelector('#speaking-attempt-form');
        assert(
            await unsupported.isDisabled('#speaking-record-button'),
            'Unsupported-browser fallback did not disable microphone recording.'
        );
        await unsupported.fill(
            '#speaking-transcript',
            'My name is Lan. I live in Hanoi and I enjoy reading books.'
        );
        await unsupported.check('#speaking-transcript-confirmed');
        await unsupported.click('#speaking-attempt-form button[type="submit"]');
        await unsupported.waitForSelector('#speaking-result .speaking-result.is-pending');
        assert(
            (await unsupported.textContent('#speaking-result')).includes('My name is Lan.'),
            'AI-unavailable fallback did not save and render the confirmed transcript.'
        );
        await unsupported.reload({waitUntil: 'networkidle'});
        await unsupported.waitForSelector('#speaking-result .speaking-result');
        assert(
            (await unsupported.textContent('#speaking-result')).includes('My name is Lan.'),
            'Speaking result was not restored after reload.'
        );

        const denied = await browser.newPage();
        await denied.addInitScript(() => {
            class FakeRecorder {}
            FakeRecorder.isTypeSupported = () => false;
            Object.defineProperty(window, 'MediaRecorder', {value: FakeRecorder, configurable: true});
            Object.defineProperty(navigator, 'mediaDevices', {
                configurable: true,
                value: {getUserMedia: () => Promise.reject(new DOMException('Denied', 'NotAllowedError'))}
            });
        });
        await denied.goto(`${baseUrl}?r=browser-test%2Fspeaking`, {waitUntil: 'networkidle'});
        await denied.check('#speaking-consent');
        await denied.click('#speaking-record-button');
        await denied.waitForFunction(() => {
            const status = document.getElementById('speaking-recorder-status');
            return status && status.classList.contains('is-warning');
        });
        assert(
            (await denied.textContent('#speaking-recorder-status')).length > 20,
            'Permission-denied state did not provide a manual fallback message.'
        );

        const fixtureBase64 = fs.readFileSync(
            path.join(__dirname, '../_data/listening-sample.wav')
        ).toString('base64');
        const recorded = await browser.newPage();
        await recorded.addInitScript((audioBase64) => {
            const bytes = Uint8Array.from(atob(audioBase64), (character) => character.charCodeAt(0));
            class FakeRecorder {
                constructor() {
                    this.mimeType = 'audio/wav';
                    this.state = 'inactive';
                    this.ondataavailable = null;
                    this.onstop = null;
                }
                start() {
                    this.state = 'recording';
                }
                stop() {
                    this.state = 'inactive';
                    if (this.ondataavailable) {
                        this.ondataavailable({data: new Blob([bytes], {type: 'audio/wav'})});
                    }
                    if (this.onstop) {
                        this.onstop();
                    }
                }
            }
            FakeRecorder.isTypeSupported = () => false;
            Object.defineProperty(window, 'MediaRecorder', {value: FakeRecorder, configurable: true});
            Object.defineProperty(navigator, 'mediaDevices', {
                configurable: true,
                value: {getUserMedia: () => Promise.resolve({getTracks: () => [{stop: () => {}}]})}
            });
        }, fixtureBase64);
        await recorded.goto(`${baseUrl}?r=browser-test%2Fspeaking`, {waitUntil: 'networkidle'});
        await recorded.check('#speaking-consent');
        await recorded.click('#speaking-record-button');
        await recorded.waitForFunction(() => !document.getElementById('speaking-stop-button').disabled);
        await recorded.click('#speaking-stop-button');
        await recorded.waitForSelector('#speaking-audio-preview:not([hidden])');
        await recorded.waitForFunction(() => {
            const status = document.getElementById('speaking-recorder-status');
            return status && status.classList.contains('is-warning');
        });
        assert(
            !(await recorded.isDisabled('#speaking-retain-audio')),
            'A completed recording did not enable private opt-in retention.'
        );
        await recorded.fill(
            '#speaking-transcript',
            'My name is Lan. I live in Hanoi and I enjoy reading books.'
        );
        await recorded.check('#speaking-transcript-confirmed');
        await recorded.check('#speaking-retain-audio');
        await recorded.click('#speaking-attempt-form button[type="submit"]');
        await recorded.waitForSelector('#speaking-result .speaking-saved-audio audio');
        const audioUrl = await recorded.getAttribute('#speaking-result .speaking-saved-audio audio', 'src');
        const audioResponse = await recorded.request.get(new URL(audioUrl, recorded.url()).href);
        assert(audioResponse.status() === 200, 'Private retained recording could not be replayed.');
        assert(
            audioResponse.headers()['content-type'].startsWith('audio/'),
            'Private retained recording returned an invalid MIME type.'
        );

        const expectedTopics = [
            'Daily Life',
            'Education & Career',
            'Science & Technology',
            'Culture & Society',
            'Health & Medicine',
            'Sports & Lifestyle'
        ];
        const topicValues = await recorded.locator('#speaking-topic-filter option').evaluateAll(
            (options) => options.slice(1).map((option) => option.value)
        );
        assert(
            JSON.stringify([...topicValues].sort()) === JSON.stringify([...expectedTopics].sort()),
            `Speaking topic filter is incomplete: ${JSON.stringify(topicValues)}`
        );

        await Promise.all([
            recorded.waitForNavigation({waitUntil: 'networkidle'}),
            recorded.selectOption('#speaking-topic-filter', 'Science & Technology')
        ]);
        assert(
            (await recorded.textContent('.practice-workspace-count')).includes('1/10'),
            'Science & Technology A1 did not expose exactly 10 speaking activities.'
        );
        assert(
            await recorded.locator('.practice-panel-badges .practice-panel-badge').count() === 4,
            'Speaking activity did not render its topic badge.'
        );
        assert(
            await recorded.locator('.writing-focus-words .reading-word-list span').count() > 0,
            'Speaking activity did not render its focus words.'
        );
        assert(
            await recorded.locator('[data-speaking-mode="read_aloud"]').count() === 1,
            'The first seeded speaking activity is not read aloud.'
        );

        let nextHref = await recorded.locator('.reading-navigation-card a.reading-nav-button').last().getAttribute('href');
        await recorded.goto(new URL(nextHref, recorded.url()).href, {waitUntil: 'networkidle'});
        assert(
            await recorded.locator('[data-speaking-mode="short_answer"]').count() === 1,
            'The second seeded speaking activity is not short answer.'
        );

        nextHref = await recorded.locator('.reading-navigation-card a.reading-nav-button').last().getAttribute('href');
        await recorded.goto(new URL(nextHref, recorded.url()).href, {waitUntil: 'networkidle'});
        assert(
            await recorded.locator('[data-speaking-mode="role_play"]').count() === 1,
            'The third seeded speaking activity is not role play.'
        );

        console.log('Speaking browser E2E passed: 6-topic library, 10-item navigation, 3 modes, recording, private replay, permission states, AI fallback, and reload.');
    } finally {
        const cleanup = await browser.newPage();
        await cleanup.goto(`${baseUrl}?r=browser-test%2Fcleanup`).catch(() => {});
        await browser.close();
    }
})().catch((error) => {
    console.error(error.stack || error.message || error);
    process.exit(1);
});

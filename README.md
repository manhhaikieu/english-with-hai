<p align="center">
    <a href="https://github.com/yiisoft" target="_blank">
        <img src="https://avatars0.githubusercontent.com/u/993323" height="100px">
    </a>
    <h1 align="center">Yii 2 Advanced Project Template</h1>
    <br>
</p>

Yii 2 Advanced Project Template is a skeleton [Yii 2](https://www.yiiframework.com/) application best for
developing complex Web applications with multiple tiers.

The template includes three tiers: front end, back end, and console, each of which
is a separate Yii application.

The template is designed to work in a team development environment. It supports
deploying the application in different environments.

Documentation is at [docs/guide/README.md](docs/guide/README.md).

GRAMMAR CHECKING
----------------

Writing practice uses a self-hosted LanguageTool HTTP server and automatically
falls back to the local checker when the server is unavailable.

On macOS with Homebrew:

```bash
brew install languagetool
brew services start languagetool
```

The default endpoint is `http://127.0.0.1:8081/v2/check`. It can be configured
with these environment variables:

```text
LANGUAGETOOL_ENABLED=true
LANGUAGETOOL_ENDPOINT=http://127.0.0.1:8081/v2/check
LANGUAGETOOL_TIMEOUT=2
```

AI WRITING EVALUATION
---------------------

The primary LLM evaluator lives in the sibling `english-with-hai-ai` repository. Yii calls it
server-to-server and keeps LanguageTool plus the reference checker as automatic fallbacks.

Run the database migration after pulling the AI integration:

```bash
php yii migrate/up --interactive=0
```

Enable the integration only after the Python service is configured and healthy:

```text
AI_WRITING_ENABLED=true
AI_WRITING_ENDPOINT=http://127.0.0.1:8091/api/v1/writing/evaluate
AI_WRITING_INTERNAL_API_KEY=use-the-same-secret-as-python
AI_WRITING_TIMEOUT=15
```

`AI_WRITING_INTERNAL_API_KEY` must match `AI_INTERNAL_API_KEY` in the Python service.

LISTENING AUDIO STORAGE
-----------------------

Gemini TTS audio is generated once per transcript, voice, speed, and model, then
served from private persistent storage through the authenticated Yii media action.
The default local directory is `storage/private/listening-audio`; production should
mount this path on a persistent volume or configure an absolute path:

```text
LISTENING_AUDIO_STORAGE_PATH=/var/lib/english-with-hai/listening-audio
```

After upgrading, migrate files previously created under `frontend/runtime`:

```bash
php yii listening-audio/migrate-legacy
php yii listening-audio/migrate-legacy --dry-run=0
```

Cleanup is report-only by default. Review the report before explicitly deleting
temporary, broken, or unreferenced files older than the grace period:

```bash
php yii listening-audio/cleanup
php yii listening-audio/cleanup --dry-run=0 --grace-days=30
```

After reviewing the policy on the deployment host, the real cleanup can run
weekly, for example at 03:00 every Sunday:

```cron
0 3 * * 0 cd /var/www/english-with-hai && php yii listening-audio/cleanup --dry-run=0 --grace-days=30
```

Run the real-browser Listening test against the local test entry point without
calling Gemini:

```bash
php yii_test migrate --interactive=0
cd frontend/tests/browser
npm install
npm run test:listening
```

Set `LISTENING_E2E_BASE_URL` when the test entry point is served on another URL,
and `CHROME_BINARY` when Google Chrome is not installed in the default macOS path.

[![Latest Stable Version](https://img.shields.io/packagist/v/yiisoft/yii2-app-advanced.svg)](https://packagist.org/packages/yiisoft/yii2-app-advanced)
[![Total Downloads](https://img.shields.io/packagist/dt/yiisoft/yii2-app-advanced.svg)](https://packagist.org/packages/yiisoft/yii2-app-advanced)
[![build](https://github.com/yiisoft/yii2-app-advanced/workflows/build/badge.svg)](https://github.com/yiisoft/yii2-app-advanced/actions?query=workflow%3Abuild)

DIRECTORY STRUCTURE
-------------------

```
common
    config/              contains shared configurations
    mail/                contains view files for e-mails
    models/              contains model classes used in both backend and frontend
    tests/               contains tests for common classes    
console
    config/              contains console configurations
    controllers/         contains console controllers (commands)
    migrations/          contains database migrations
    models/              contains console-specific model classes
    runtime/             contains files generated during runtime
backend
    assets/              contains application assets such as JavaScript and CSS
    config/              contains backend configurations
    controllers/         contains Web controller classes
    models/              contains backend-specific model classes
    runtime/             contains files generated during runtime
    tests/               contains tests for backend application    
    views/               contains view files for the Web application
    web/                 contains the entry script and Web resources
frontend
    assets/              contains application assets such as JavaScript and CSS
    config/              contains frontend configurations
    controllers/         contains Web controller classes
    models/              contains frontend-specific model classes
    runtime/             contains files generated during runtime
    tests/               contains tests for frontend application
    views/               contains view files for the Web application
    web/                 contains the entry script and Web resources
    widgets/             contains frontend widgets
vendor/                  contains dependent 3rd-party packages
environments/            contains environment-based overrides
```
# Vocabulary Battle realtime

The vocabulary battle UI and persistence live in Yii, while `realtime/` owns WebSocket presence,
matchmaking, friend challenges, private rooms, 20-second typed-answer rounds, timed letter hints,
presence, and reconnect snapshots. Yii also stores friend requests and detailed per-round results.
Battle questions only use words from approved courses that have reviewed Vietnamese definitions
and frequency levels.

For local Docker development:

```bash
docker compose up --build frontend mysql redis realtime
php yii migrate
```

When the Yii frontend already runs directly at `http://127.0.0.1:8085`, Battle can run without
Docker or Redis by using the in-memory development store:

```bash
cd realtime
npm run start:local
```

The in-memory queue is intentionally local-only and is cleared whenever the Node process stops.

Production must provide the same long random `VOCAB_BATTLE_INTERNAL_SECRET` to Yii and the realtime
service, a private `REDIS_URL`, the browser-facing `VOCAB_BATTLE_REALTIME_URL` (WSS), and a strict
`VOCAB_BATTLE_ALLOWED_ORIGIN`. `VOCAB_BATTLE_COURSE_IDS` is the comma-separated allowlist of courses
whose words may appear in Battle (defaults to the core vocabulary courses `1,6`). Set
`VOCAB_BATTLE_ENABLED=false` to hide the feature during rollout.

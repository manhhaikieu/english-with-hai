<?php

return [
    'id' => 'app-frontend-tests',
    'controllerMap' => [
        'browser-test' => frontend\tests\_support\controllers\BrowserTestController::class,
    ],
    'params' => [
        // Browser tests must remain deterministic and must not consume Gemini quota.
        'aiWriting' => [
            'enabled' => false,
        ],
        'aiApi' => [
            'enabled' => false,
        ],
        'listeningAudio' => [
            'storagePath' => '@frontend/runtime/tests/listening-audio',
            'legacyStoragePath' => '@frontend/runtime/tests/listening-audio-legacy',
        ],
        'speakingAudio' => [
            'storagePath' => '@frontend/runtime/tests/speaking-audio',
        ],
    ],
    'components' => [
        'assetManager' => [
            'basePath' => __DIR__ . '/../web/assets',
        ],
        'urlManager' => [
            'showScriptName' => true,
        ],
        'request' => [
            'cookieValidationKey' => 'test',
        ],
        'mailer' => [
            'messageClass' => \yii\symfonymailer\Message::class
        ]
    ],
];

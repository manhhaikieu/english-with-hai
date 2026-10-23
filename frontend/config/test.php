<?php

return [
    'id' => 'app-frontend-tests',
    'controllerMap' => [
        'browser-test' => frontend\tests\_support\controllers\BrowserTestController::class,
    ],
    'params' => [
        'listeningAudio' => [
            'storagePath' => '@frontend/runtime/tests/listening-audio',
            'legacyStoragePath' => '@frontend/runtime/tests/listening-audio-legacy',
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

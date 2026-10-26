<?php

return [
    'id' => 'app-backend-tests',
    'controllerMap' => [
        'browser-test' => backend\tests\_support\controllers\BrowserTestController::class,
    ],
    'params' => [
        'aiApi' => [
            'enabled' => false,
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
    ],
];

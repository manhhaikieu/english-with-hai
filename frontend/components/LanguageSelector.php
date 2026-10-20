<?php

namespace frontend\components;

use yii\base\BootstrapInterface;

final class LanguageSelector implements BootstrapInterface
{
    public const COOKIE_NAME         = 'language';
    public const DEFAULT_LANGUAGE    = 'vi-VN';
    public const SUPPORTED_LANGUAGES = ['vi-VN', 'en-US'];

    /**
     * @param $app
     * @return void
     */
    public function bootstrap($app): void
    {
        $language = $app->request->cookies->getValue(self::COOKIE_NAME, self::DEFAULT_LANGUAGE);
        if (in_array($language, self::SUPPORTED_LANGUAGES, true)) {
            $app->language = $language;
        }
    }
}

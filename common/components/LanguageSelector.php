<?php

namespace common\components;

use yii\base\BootstrapInterface;

/**
 * Applies the shared VN/EN preference before either web application renders.
 */
final class LanguageSelector implements BootstrapInterface
{
    public const COOKIE_NAME         = 'language';
    public const DEFAULT_LANGUAGE    = 'vi-VN';
    public const SUPPORTED_LANGUAGES = ['vi-VN', 'en-US'];

    public function bootstrap($app): void
    {
        $language = $app->request->cookies->getValue(self::COOKIE_NAME, self::DEFAULT_LANGUAGE);
        if (in_array($language, self::SUPPORTED_LANGUAGES, true)) {
            $app->language = $language;
        }
    }
}

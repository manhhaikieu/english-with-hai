<?php

/** @var yii\web\View $this */

use yii\helpers\Html;

$currentLanguage = Yii::$app->language;
?>
<?= Html::beginForm(['/site/language'], 'post', [
    'class' => 'admin-language-switcher',
    'aria-label' => Yii::t('app', 'Switch language'),
    'data-admin-language-switcher' => true,
]) ?>
    <?= Html::hiddenInput('returnUrl', Yii::$app->request->url) ?>
    <?= Html::submitButton('VN', [
        'name' => 'language',
        'value' => 'vi-VN',
        'class' => 'admin-language-option' . ($currentLanguage === 'vi-VN' ? ' is-active' : ''),
        'translate' => 'no',
        'title' => Yii::t('app', 'Vietnamese'),
        'aria-label' => Yii::t('app', 'Vietnamese'),
        'aria-pressed' => $currentLanguage === 'vi-VN' ? 'true' : 'false',
    ]) ?>
    <?= Html::submitButton('EN', [
        'name' => 'language',
        'value' => 'en-US',
        'class' => 'admin-language-option' . ($currentLanguage === 'en-US' ? ' is-active' : ''),
        'translate' => 'no',
        'title' => Yii::t('app', 'English'),
        'aria-label' => Yii::t('app', 'English'),
        'aria-pressed' => $currentLanguage === 'en-US' ? 'true' : 'false',
    ]) ?>
<?= Html::endForm() ?>

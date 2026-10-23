<?php

/** @var yii\web\View $this */
/** @var bool $mobile */

use yii\helpers\Html;

$mobile = $mobile ?? false;
$currentLanguage = Yii::$app->language;
$containerClass = $mobile
    ? 'md:hidden fixed top-3 right-3 z-50'
    : '';
?>

<div class="<?= $containerClass ?>">
    <?= Html::beginForm(['/site/language'], 'post', [
        'class' => 'inline-flex items-center rounded-full border border-border-soft bg-surface-container-lowest p-1 shadow-sm',
        'aria-label' => Yii::t('app', 'Switch language'),
    ]) ?>
        <?= Html::hiddenInput('returnUrl', Yii::$app->request->url) ?>
        <?= Html::submitButton('VN', [
            'name' => 'language',
            'value' => 'vi-VN',
            'class' => 'notranslate min-w-9 rounded-full px-2 py-1 text-xs font-extrabold transition-colors '
                . ($currentLanguage === 'vi-VN'
                    ? 'bg-primary-container text-on-primary-container'
                    : 'bg-transparent text-text-muted hover:text-primary'),
            'translate' => 'no',
            'title' => Yii::t('app', 'Vietnamese'),
            'aria-label' => Yii::t('app', 'Vietnamese'),
        ]) ?>
        <?= Html::submitButton('EN', [
            'name' => 'language',
            'value' => 'en-US',
            'class' => 'notranslate min-w-9 rounded-full px-2 py-1 text-xs font-extrabold transition-colors '
                . ($currentLanguage === 'en-US'
                    ? 'bg-primary-container text-on-primary-container'
                    : 'bg-transparent text-text-muted hover:text-primary'),
            'translate' => 'no',
            'title' => Yii::t('app', 'English'),
            'aria-label' => Yii::t('app', 'English'),
        ]) ?>
    <?= Html::endForm() ?>
</div>

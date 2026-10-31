<?php

/** @var yii\web\View $this */

/** @var bool $mobile */

use yii\helpers\Html;

$mobile = $mobile ?? false;
?>

<?= Html::button(
    '<span class="theme-toggle-track" aria-hidden="true">'
    . '<span class="material-symbols-outlined theme-toggle-sun notranslate" translate="no">light_mode</span>'
    . '<span class="material-symbols-outlined theme-toggle-moon notranslate" translate="no">dark_mode</span>'
    . '<span class="theme-toggle-thumb"></span>'
    . '</span>'
    . '<span class="sr-only js-theme-toggle-label">' . Html::encode(Yii::t('app', 'Switch to dark mode')) . '</span>',
    [
        'type'             => 'button',
        'class'            => 'site-theme-toggle js-theme-toggle' . ($mobile ? ' site-theme-toggle--mobile' : ''),
        'title'            => Yii::t('app', 'Switch to dark mode'),
        'aria-label'       => Yii::t('app', 'Switch to dark mode'),
        'aria-pressed'     => 'false',
        'data-label-dark'  => Yii::t('app', 'Switch to dark mode'),
        'data-label-light' => Yii::t('app', 'Switch to light mode'),
    ]
) ?>

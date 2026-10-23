<?php

namespace frontend\assets;

use yii\web\AssetBundle;
use yii\web\View;

/**
 * External theme dependencies and Tailwind compatibility configuration.
 */
class MochiThemeAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap',
        'https://fonts.googleapis.com/css2?family=Nunito+Sans:ital,opsz,wght@0,6..12,200..1000;1,6..12,200..1000&family=Quicksand:wght@300..700&display=swap',
    ];
    public $js = [
        'https://cdn.tailwindcss.com?plugins=forms,container-queries',
        YII_DEBUG ? 'js/tailwind-config.js' : 'js/tailwind-config.min.js',
    ];
    public $jsOptions = [
        'position' => View::POS_HEAD,
    ];
}

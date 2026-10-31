<?php

namespace frontend\assets;

use yii\web\AssetBundle;

/**
 * Main frontend application asset bundle.
 */
class AppAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $css = [
        'css/site.css',
        'css/site-custom.css',
    ];
    public $js = [
        'js/theme-toggle.js',
        'js/site-navigation.js',
        'js/reading-practice.js',
        'js/listening-practice.js',
        'js/writing-skill-practice.js',
        'js/speaking-practice.js',
        'js/learner-dashboard.js',
    ];
    public $depends = [
        'yii\web\YiiAsset',
        'yii\bootstrap5\BootstrapAsset',
    ];
}

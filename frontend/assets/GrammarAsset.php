<?php

namespace frontend\assets;

use yii\web\AssetBundle;

class GrammarAsset extends AssetBundle
{
    public $basePath = '@webroot';
    public $baseUrl = '@web';
    public $js = ['js/grammar-learning.js'];
    public $depends = [AppAsset::class];
}

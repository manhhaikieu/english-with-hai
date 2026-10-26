<?php

/** @var \yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use common\widgets\Alert;
use yii\helpers\Html;

AppAsset::register($this);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>">
<head>
    <meta charset="<?= Html::encode(Yii::$app->charset) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?> · EnglishWithHai Admin</title>
    <?php $this->head() ?>
</head>
<body class="admin-login-body">
<?php $this->beginBody() ?>
    <div class="admin-login-language">
        <?= $this->render('_language_switcher') ?>
    </div>
    <?= Alert::widget() ?>
    <main class="admin-login-main">
        <?= $content ?>
    </main>
<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage(); ?>

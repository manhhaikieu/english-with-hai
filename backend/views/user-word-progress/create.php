<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\UserWordProgress $model */

$this->title = 'Create User Word Progress';
$this->params['breadcrumbs'][] = ['label' => 'User Word Progresses', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="user-word-progress-create">

    <h1><?= Html::encode($this->title) ?></h1>

    <?= $this->render('_form', [
        'model' => $model,
    ]) ?>

</div>

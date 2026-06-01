<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\models\UserWordProgressSearch $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="user-word-progress-search">

    <?php $form = ActiveForm::begin([
        'action' => ['index'],
        'method' => 'get',
    ]); ?>

    <?= $form->field($model, 'id') ?>

    <?= $form->field($model, 'user_id') ?>

    <?= $form->field($model, 'word_id') ?>

    <?= $form->field($model, 'level') ?>

    <?= $form->field($model, 'last_reviewed_at') ?>

    <?php // echo $form->field($model, 'next_review_at') ?>

    <?php // echo $form->field($model, 'history') ?>

    <div class="form-group">
        <?= Html::submitButton('Search', ['class' => 'btn btn-primary']) ?>
        <?= Html::resetButton('Reset', ['class' => 'btn btn-outline-secondary']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>

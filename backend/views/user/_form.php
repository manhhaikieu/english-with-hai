<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\User $model */
/** @var yii\widgets\ActiveForm $form */
?>

<div class="user-form">

    <?php $form = ActiveForm::begin(); ?>

    <?= $form->field($model, 'phone')->textInput(['maxlength' => true]) ?>

    <?= $form->field($model, 'status')->dropDownList([
            \common\models\User::STATUS_ACTIVE   => Yii::t('app', 'Active'),
            \common\models\User::STATUS_INACTIVE => Yii::t('app', 'Unverified'),
            \common\models\User::STATUS_DELETED  => Yii::t('app', 'Locked'),
    ]) ?>

    <?= $form->field($model, 'is_admin')->checkbox() ?>

    <?= $form->field($model, 'avatar')->textInput(['maxlength' => true]) ?>

    <div class="form-group">
        <?= Html::submitButton('Save', ['class' => 'btn btn-success']) ?>
    </div>

    <?php ActiveForm::end(); ?>

</div>

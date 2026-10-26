<?php

/** @var yii\web\View $this */
/** @var common\models\LoginForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = Yii::t('app', 'Admin sign in');
?>
<div class="admin-login-card">
    <div class="admin-login-brand">
        <span class="admin-brand-mark" aria-hidden="true">e</span>
        <div>
            <strong>EnglishWithHai</strong>
            <span><?= Html::encode(Yii::t('app', 'Administration')) ?></span>
        </div>
    </div>

    <div class="admin-login-heading">
        <span class="admin-login-lock" aria-hidden="true">✓</span>
        <h1><?= Html::encode(Yii::t('app', 'Welcome back')) ?></h1>
        <p><?= Html::encode(Yii::t('app', 'Sign in with an administrator account to monitor learning activity and system health.')) ?></p>
    </div>

    <?php $form = ActiveForm::begin([
        'id' => 'login-form',
        'options' => ['class' => 'admin-login-form'],
    ]); ?>
        <?= $form->field($model, 'username')->textInput([
            'autocomplete' => 'username',
            'autofocus' => true,
            'placeholder' => Yii::t('app', 'Administrator username'),
        ]) ?>

        <?= $form->field($model, 'password')->passwordInput([
            'autocomplete' => 'current-password',
            'placeholder' => Yii::t('app', 'Password'),
        ]) ?>

        <?= $form->field($model, 'rememberMe')->checkbox() ?>

        <?= Html::submitButton(Yii::t('app', 'Sign in to dashboard'), [
            'class' => 'btn admin-primary-button',
            'name' => 'login-button',
        ]) ?>
    <?php ActiveForm::end(); ?>

    <p class="admin-login-note"><?= Html::encode(Yii::t('app', 'Access is restricted to authorized EnglishWithHai administrators.')) ?></p>
</div>

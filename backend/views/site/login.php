<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \common\models\LoginForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = 'Login';
?>
<div class="site-login d-flex align-items-center justify-content-center" style="min-height: 100vh; background-color: #f8f9fa;">
    <div class="card shadow-lg border-0 rounded-4" style="width: 100%; max-width: 400px;">
        <div class="card-body p-5">
            <div class="text-center mb-4">
                <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                    <i class="bi bi-shield-lock-fill" style="font-size: 1.5rem;"></i>
                </div>
                <h3 class="fw-bold text-dark">Admin Login</h3>
                <p class="text-muted small">Sign in to manage EnglishWithHai</p>
            </div>

            <?php $form = ActiveForm::begin(['id' => 'login-form']); ?>

                <div class="mb-3">
                    <?= $form->field($model, 'username', [
                        'inputOptions' => ['class' => 'form-control form-control-lg bg-light border-0', 'placeholder' => 'Username', 'autofocus' => true]
                    ])->label(false) ?>
                </div>

                <div class="mb-4">
                    <?= $form->field($model, 'password', [
                        'inputOptions' => ['class' => 'form-control form-control-lg bg-light border-0', 'placeholder' => 'Password']
                    ])->passwordInput()->label(false) ?>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <?= $form->field($model, 'rememberMe')->checkbox(['class' => 'form-check-input'])->label('Remember me', ['class' => 'form-check-label text-muted small']) ?>
                </div>

                <div class="d-grid">
                    <?= Html::submitButton('Sign In', ['class' => 'btn btn-primary btn-lg fw-bold rounded-3', 'name' => 'login-button']) ?>
                </div>

            <?php ActiveForm::end(); ?>
        </div>
    </div>
</div>

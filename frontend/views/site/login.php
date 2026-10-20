<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \common\models\LoginForm $model */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Login');
?>

<div class="flex-1 flex flex-col items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md bg-surface rounded-[2rem] p-8 md:p-10 shadow-mochi border border-white/50">
        
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-primary-container text-primary mb-4 shadow-sm">
                <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">waving_hand</span>
            </div>
            <h1 class="font-headline-md text-headline-md text-on-surface mb-2"><?= Html::encode(Yii::t('app', 'Welcome back!')) ?></h1>
            <p class="font-body-md text-body-md text-text-muted"><?= Html::encode(Yii::t('app', 'Please sign in to continue your learning journey.')) ?></p>
        </div>

        <?php $form = ActiveForm::begin([
            'id' => 'login-form',
            'fieldConfig' => [
                'template' => "<div class=\"mb-5\">\n{label}\n{input}\n{error}\n</div>",
                'labelOptions' => ['class' => 'block font-label-bold text-label-bold text-text-main mb-2'],
                'inputOptions' => ['class' => 'w-full px-4 py-3 rounded-xl border border-border-soft bg-surface-container-lowest focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all font-body-md'],
                'errorOptions' => ['class' => 'invalid-feedback block text-error text-sm mt-1 font-medium'],
            ],
        ]); ?>

            <?= $form->field($model, 'username')->textInput(['autofocus' => true, 'placeholder' => Yii::t('app', 'Enter your username')])->label(Yii::t('app', 'Username')) ?>

            <?= $form->field($model, 'password', [
                'template' => "<div class=\"mb-5\">\n{label}\n<div class=\"relative\">{input}\n<button type=\"button\" id=\"togglePassword\" class=\"absolute right-3 top-1/2 -translate-y-1/2 text-text-muted hover:text-primary transition-colors focus:outline-none\"><span class=\"material-symbols-outlined\" id=\"toggleIcon\">visibility</span></button></div>\n{error}\n</div>"
            ])->passwordInput(['placeholder' => Yii::t('app', 'Enter your password'), 'id' => 'passwordInput'])->label(Yii::t('app', 'Password')) ?>

            <div class="flex items-center justify-between mb-6">
                <?= $form->field($model, 'rememberMe', [
                    'template' => "<div class=\"flex items-center gap-2\">\n{input}\n{label}\n</div>",
                ])->checkbox([
                    'class' => 'w-5 h-5 rounded border-border-soft text-primary focus:ring-primary',
                    'labelOptions' => ['class' => 'font-body-md text-text-main cursor-pointer select-none']
                ], false)->label(Yii::t('app', 'Remember me')) ?>

                <a href="<?= Url::to(['site/request-password-reset']) ?>" class="font-label-bold text-sm text-primary hover:text-on-primary-container transition-colors" style="text-decoration: none;"><?= Html::encode(Yii::t('app', 'Forgot password?')) ?></a>
            </div>

            <div class="mt-6">
                <?= Html::submitButton(Yii::t('app', 'Login'), ['class' => 'w-full bg-primary text-on-primary font-label-bold text-label-bold py-4 rounded-xl hover:shadow-lg active:scale-95 transition-all duration-200', 'name' => 'login-button']) ?>
            </div>

        <?php ActiveForm::end(); ?>

        <div class="mt-8 text-center">
            <p class="font-body-md text-text-muted">
                <?= Html::encode(Yii::t('app', 'No account yet?')) ?>
                <a href="<?= Url::to(['site/signup']) ?>" class="font-label-bold text-primary hover:text-on-primary-container transition-colors" style="text-decoration: none;"><?= Html::encode(Yii::t('app', 'Sign up now')) ?></a>
            </p>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const toggleBtn = document.getElementById('togglePassword');
        const input = document.getElementById('passwordInput');
        const icon = document.getElementById('toggleIcon');
        
        if(toggleBtn && input && icon) {
            toggleBtn.addEventListener('click', function() {
                if(input.type === 'password') {
                    input.type = 'text';
                    icon.textContent = 'visibility_off';
                } else {
                    input.type = 'password';
                    icon.textContent = 'visibility';
                }
            });
        }
    });
</script>

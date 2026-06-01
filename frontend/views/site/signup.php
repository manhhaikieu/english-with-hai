<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \frontend\models\SignupForm $model */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Url;

$this->title = 'Đăng Ký Tài Khoản';
?>

<div class="flex-1 flex flex-col items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-md bg-surface rounded-[2rem] p-8 md:p-10 shadow-mochi border border-white/50">
        
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-primary-container text-primary mb-4 shadow-sm">
                <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">person_add</span>
            </div>
            <h1 class="font-headline-md text-headline-md text-on-surface mb-2">Đăng Ký Học</h1>
            <p class="font-body-md text-body-md text-text-muted">Bắt đầu hành trình chinh phục từ vựng của bạn.</p>
        </div>

        <?php $form = ActiveForm::begin([
            'id' => 'form-signup',
            'fieldConfig' => [
                'template' => "<div class=\"mb-5\">\n{label}\n{input}\n{error}\n</div>",
                'labelOptions' => ['class' => 'block font-label-bold text-label-bold text-text-main mb-2'],
                'inputOptions' => ['class' => 'w-full px-4 py-3 rounded-xl border border-border-soft bg-surface-container-lowest focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition-all font-body-md'],
                'errorOptions' => ['class' => 'text-error text-sm mt-1 font-medium'],
            ],
        ]); ?>

            <?= $form->field($model, 'username')->textInput(['autofocus' => true, 'placeholder' => 'Chọn tên đăng nhập'])->label('Tên đăng nhập') ?>

            <?= $form->field($model, 'email')->input('email', ['placeholder' => 'Nhập địa chỉ email của bạn'])->label('Địa chỉ Email') ?>

            <?= $form->field($model, 'password', [
                'template' => "<div class=\"mb-5\">\n{label}\n<div class=\"relative\">{input}\n<button type=\"button\" id=\"togglePassword1\" class=\"absolute right-3 top-1/2 -translate-y-1/2 text-text-muted hover:text-primary transition-colors focus:outline-none\"><span class=\"material-symbols-outlined\" id=\"toggleIcon1\">visibility</span></button></div>\n{error}\n</div>"
            ])->passwordInput(['placeholder' => 'Tạo mật khẩu bảo mật', 'id' => 'passwordInput1'])->label('Mật khẩu') ?>

            <?= $form->field($model, 'password_confirm', [
                'template' => "<div class=\"mb-6\">\n{label}\n<div class=\"relative\">{input}\n<button type=\"button\" id=\"togglePassword2\" class=\"absolute right-3 top-1/2 -translate-y-1/2 text-text-muted hover:text-primary transition-colors focus:outline-none\"><span class=\"material-symbols-outlined\" id=\"toggleIcon2\">visibility</span></button></div>\n{error}\n</div>"
            ])->passwordInput(['placeholder' => 'Nhập lại mật khẩu phía trên', 'id' => 'passwordInput2'])->label('Xác nhận mật khẩu') ?>

            <div class="mt-6">
                <?= Html::submitButton('Đăng Ký Tài Khoản', ['class' => 'w-full bg-primary text-on-primary font-label-bold text-label-bold py-4 rounded-xl hover:shadow-lg active:scale-95 transition-all duration-200', 'name' => 'signup-button']) ?>
            </div>

        <?php ActiveForm::end(); ?>

        <div class="mt-8 text-center">
            <p class="font-body-md text-text-muted">
                Đã có tài khoản? 
                <a href="<?= Url::to(['site/login']) ?>" class="font-label-bold text-primary hover:text-on-primary-container transition-colors" style="text-decoration: none;">Đăng nhập ngay</a>
            </p>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const setupToggle = (btnId, inputId, iconId) => {
            const btn = document.getElementById(btnId);
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            
            if(btn && input && icon) {
                btn.addEventListener('click', function() {
                    if(input.type === 'password') {
                        input.type = 'text';
                        icon.textContent = 'visibility_off';
                    } else {
                        input.type = 'password';
                        icon.textContent = 'visibility';
                    }
                });
            }
        };

        setupToggle('togglePassword1', 'passwordInput1', 'toggleIcon1');
        setupToggle('togglePassword2', 'passwordInput2', 'toggleIcon2');
    });
</script>

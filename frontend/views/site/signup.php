<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \frontend\models\SignupForm $model */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Đăng Ký Tài Khoản';

// Register Google Fonts and CSS for premium look
$this->registerCssFile('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap');
$this->registerCssFile('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

$this->registerCss("
    body {
        font-family: 'Inter', sans-serif;
        background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%) !important;
        color: #f1f5f9;
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    header, footer {
        display: none !important; /* Hide standard headers/footers for immersive signup experience */
    }
    
    .container {
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    
    .signup-container {
        width: 100%;
        max-width: 440px;
        padding: 40px;
        background: rgba(30, 41, 59, 0.4);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-radius: 28px;
        border: 1px solid rgba(255, 255, 255, 0.08);
        box-shadow: 0 20px 45px rgba(0, 0, 0, 0.4);
        margin: 20px;
        animation: signupFadeIn 0.6s cubic-bezier(0.4, 0, 0.2, 1) forwards;
    }
    
    @keyframes signupFadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .signup-logo {
        text-align: center;
        margin-bottom: 25px;
    }
    
    .logo-icon {
        width: 64px;
        height: 64px;
        background: linear-gradient(135deg, #34d399 0%, #059669 100%);
        border-radius: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 28px;
        font-weight: 700;
        box-shadow: 0 8px 20px rgba(52, 211, 153, 0.3);
        margin-bottom: 15px;
    }
    
    .signup-title {
        font-family: 'Outfit', sans-serif;
        font-size: 28px;
        font-weight: 700;
        text-align: center;
        margin-bottom: 8px;
        background: linear-gradient(to right, #ffffff, #cbd5e1);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    
    .signup-subtitle {
        color: #94a3b8;
        font-size: 14px;
        text-align: center;
        margin-bottom: 25px;
        font-weight: 400;
    }
    
    /* Styled Form Inputs */
    .form-label {
        font-size: 13px;
        font-weight: 500;
        color: #94a3b8;
        margin-bottom: 6px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .form-control {
        background: rgba(15, 23, 42, 0.6) !important;
        border: 1px solid rgba(255, 255, 255, 0.08) !important;
        color: #ffffff !important;
        border-radius: 14px !important;
        padding: 12px 18px !important;
        font-size: 15px !important;
        transition: all 0.3s ease !important;
    }
    
    .form-control:focus {
        border-color: #34d399 !important;
        box-shadow: 0 0 12px rgba(52, 211, 153, 0.25) !important;
        outline: none !important;
    }
    
    /* Password input relative container */
    .password-input-wrapper {
        position: relative;
        width: 100%;
    }
    
    .password-input-wrapper .form-control {
        padding-right: 48px !important;
    }
    
    .password-toggle-icon {
        position: absolute;
        right: 18px;
        top: 50%;
        transform: translateY(-50%);
        cursor: pointer;
        color: #64748b;
        font-size: 16px;
        transition: color 0.2s ease;
        z-index: 10;
    }
    
    .password-toggle-icon:hover {
        color: #ffffff;
    }
    
    .invalid-feedback {
        font-size: 13px;
        color: #f87171 !important;
        margin-top: 5px;
    }
    
    .btn-signup {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%) !important;
        border: none !important;
        color: #ffffff !important;
        padding: 14px 20px !important;
        border-radius: 14px !important;
        font-size: 16px !important;
        font-weight: 600 !important;
        width: 100% !important;
        margin-top: 15px !important;
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3) !important;
        transition: all 0.3s ease !important;
        cursor: pointer;
    }
    
    .btn-signup:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 12px 25px rgba(16, 185, 129, 0.4) !important;
    }
    
    .btn-signup:active {
        transform: translateY(0) !important;
    }
    
    .signup-footer-links {
        text-align: center;
        margin-top: 25px;
        font-size: 14px;
        color: #94a3b8;
    }
    
    .signup-footer-links a {
        color: #34d399;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.2s ease;
    }
    
    .signup-footer-links a:hover {
        color: #6ee7b7;
        text-decoration: underline;
    }
");

?>

<div class="signup-container">
    <div class="signup-logo">
        <div class="logo-icon">E</div>
        <h1 class="signup-title">Đăng Ký Học</h1>
        <p class="signup-subtitle">Bắt đầu hành trình chinh phục từ vựng của bạn.</p>
    </div>

    <?php $form = ActiveForm::begin([
        'id' => 'form-signup',
        'fieldConfig' => [
            'template' => "{label}\n{input}\n{error}",
            'labelOptions' => ['class' => 'form-label'],
            'errorOptions' => ['class' => 'invalid-feedback'],
        ],
    ]); ?>

        <?= $form->field($model, 'username')->textInput([
            'autofocus' => true, 
            'placeholder' => 'Chọn tên đăng nhập',
            'class' => 'form-control'
        ])->label('Tên đăng nhập') ?>

        <?= $form->field($model, 'email')->input('email', [
            'placeholder' => 'Nhập địa chỉ email của bạn',
            'class' => 'form-control'
        ])->label('Địa chỉ Email') ?>

        <?= $form->field($model, 'password', [
            'template' => "{label}\n<div class='password-input-wrapper'>{input}<i id='password-toggle-btn' class='fa-solid fa-eye password-toggle-icon' onclick='togglePasswordVisibility(\"signupform-password\", \"password-toggle-btn\")'></i></div>\n{error}"
        ])->passwordInput([
            'placeholder' => 'Tạo mật khẩu bảo mật',
            'class' => 'form-control',
            'id' => 'signupform-password'
        ])->label('Mật khẩu') ?>

        <?= $form->field($model, 'password_confirm', [
            'template' => "{label}\n<div class='password-input-wrapper'>{input}<i id='password-confirm-toggle-btn' class='fa-solid fa-eye password-toggle-icon' onclick='togglePasswordVisibility(\"signupform-password_confirm\", \"password-confirm-toggle-btn\")'></i></div>\n{error}"
        ])->passwordInput([
            'placeholder' => 'Nhập lại mật khẩu phía trên',
            'class' => 'form-control',
            'id' => 'signupform-password_confirm'
        ])->label('Xác nhận mật khẩu') ?>

        <div class="form-group" style="margin-top: 25px;">
            <?= Html::submitButton('Đăng Ký Tài Khoản', ['class' => 'btn-signup', 'name' => 'signup-button']) ?>
        </div>

    <?php ActiveForm::end(); ?>

    <div class="signup-footer-links">
        Đã có tài khoản? <?= Html::a('Đăng nhập ngay', ['site/login']) ?>
    </div>
</div>

<script>
    function togglePasswordVisibility(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (input && icon) {
            if (input.type === "password") {
                input.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
            } else {
                input.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
            }
        }
    }
</script>

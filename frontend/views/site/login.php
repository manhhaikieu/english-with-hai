<?php

/** @var yii\web\View $this */
/** @var yii\bootstrap5\ActiveForm $form */
/** @var \common\models\LoginForm $model */

use yii\bootstrap5\Html;
use yii\bootstrap5\ActiveForm;

$this->title = 'Đăng Nhập';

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
        display: none !important; /* Hide standard headers/footers for immersive login experience */
    }
    
    .container {
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    
    .login-container {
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
        animation: loginFadeIn 0.6s cubic-bezier(0.4, 0, 0.2, 1) forwards;
    }
    
    @keyframes loginFadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .login-logo {
        text-align: center;
        margin-bottom: 30px;
    }
    
    .logo-icon {
        width: 64px;
        height: 64px;
        background: linear-gradient(135deg, #818cf8 0%, #a78bfa 100%);
        border-radius: 18px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #ffffff;
        font-size: 28px;
        font-weight: 700;
        box-shadow: 0 8px 20px rgba(129, 140, 248, 0.3);
        margin-bottom: 15px;
    }
    
    .login-title {
        font-family: 'Outfit', sans-serif;
        font-size: 28px;
        font-weight: 700;
        text-align: center;
        margin-bottom: 8px;
        background: linear-gradient(to right, #ffffff, #cbd5e1);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    
    .login-subtitle {
        color: #94a3b8;
        font-size: 14px;
        text-align: center;
        margin-bottom: 30px;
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
        border-color: #818cf8 !important;
        box-shadow: 0 0 12px rgba(129, 140, 248, 0.25) !important;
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
    
    /* Checkbox styling */
    .form-check-input {
        background-color: rgba(15, 23, 42, 0.6) !important;
        border: 1px solid rgba(255, 255, 255, 0.15) !important;
        border-radius: 6px !important;
        width: 18px !important;
        height: 18px !important;
        margin-top: 3px !important;
        cursor: pointer;
    }
    
    .form-check-input:checked {
        background-color: #818cf8 !important;
        border-color: #818cf8 !important;
    }
    
    .form-check-label {
        font-size: 14px;
        color: #cbd5e1;
        cursor: pointer;
        padding-left: 6px;
    }
    
    .invalid-feedback {
        font-size: 13px;
        color: #f87171 !important;
        margin-top: 5px;
    }
    
    .btn-login {
        background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%) !important;
        border: none !important;
        color: #ffffff !important;
        padding: 14px 20px !important;
        border-radius: 14px !important;
        font-size: 16px !important;
        font-weight: 600 !important;
        width: 100% !important;
        margin-top: 15px !important;
        box-shadow: 0 8px 20px rgba(99, 102, 241, 0.3) !important;
        transition: all 0.3s ease !important;
        cursor: pointer;
    }
    
    .btn-login:hover {
        transform: translateY(-2px) !important;
        box-shadow: 0 12px 25px rgba(99, 102, 241, 0.4) !important;
    }
    
    .btn-login:active {
        transform: translateY(0) !important;
    }
    
    .login-footer-links {
        text-align: center;
        margin-top: 25px;
        font-size: 14px;
        color: #94a3b8;
    }
    
    .login-footer-links a {
        color: #818cf8;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.2s ease;
    }
    
    .login-footer-links a:hover {
        color: #a78bfa;
        text-decoration: underline;
    }
");

?>

<div class="login-container">
    <div class="login-logo">
        <div class="logo-icon">H</div>
        <h1 class="login-title">English with Hai</h1>
        <p class="login-subtitle">Chào mừng bạn quay lại! Hãy đăng nhập để tiếp tục.</p>
    </div>

    <?php $form = ActiveForm::begin([
        'id' => 'login-form',
        'fieldConfig' => [
            'template' => "{label}\n{input}\n{error}",
            'labelOptions' => ['class' => 'form-label'],
            'errorOptions' => ['class' => 'invalid-feedback'],
        ],
    ]); ?>

        <?= $form->field($model, 'username')->textInput([
            'autofocus' => true, 
            'placeholder' => 'Nhập tên tài khoản của bạn',
            'class' => 'form-control'
        ])->label('Tên đăng nhập') ?>

        <?= $form->field($model, 'password', [
            'template' => "{label}\n<div class='password-input-wrapper'>{input}<i id='password-toggle-btn' class='fa-solid fa-eye password-toggle-icon' onclick='togglePasswordVisibility(\"loginform-password\", \"password-toggle-btn\")'></i></div>\n{error}"
        ])->passwordInput([
            'placeholder' => 'Nhập mật khẩu',
            'class' => 'form-control',
            'id' => 'loginform-password'
        ])->label('Mật khẩu') ?>

        <div style="display: flex; justify-content: space-between; align-items: center; margin: 20px 0;">
            <?= $form->field($model, 'rememberMe')->checkbox([
                'class' => 'form-check-input',
                'labelOptions' => ['class' => 'form-check-label']
            ])->label(false) ?>
            
            <a href="<?= yii\helpers\Url::to(['site/request-password-reset']) ?>" style="font-size: 13px; color: #818cf8; text-decoration: none;">Quên mật khẩu?</a>
        </div>

        <div class="form-group">
            <?= Html::submitButton('Đăng Nhập', ['class' => 'btn-login', 'name' => 'login-button']) ?>
        </div>

    <?php ActiveForm::end(); ?>

    <div class="login-footer-links">
        Chưa có tài khoản? <?= Html::a('Đăng ký ngay', ['site/signup']) ?>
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

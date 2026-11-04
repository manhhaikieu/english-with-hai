<?php

/** @var yii\web\View $this */
/** @var common\models\LoginForm $model */
/** @var string $brandLogoUrl */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;

$this->title = Yii::t('app', 'Admin sign in');
?>
<div class="admin-login-card">
    <aside class="admin-login-showcase">
        <div class="admin-login-brand">
            <?php if ($brandLogoUrl !== ''): ?>
                <?= Html::img($brandLogoUrl, [
                    'class' => 'admin-login-brand-image',
                    'alt' => 'EnglishWithHai',
                ]) ?>
            <?php else: ?>
                <div class="admin-login-brand-fallback">
                    <span class="admin-brand-mark" aria-hidden="true">e</span>
                    <strong>EnglishWithHai</strong>
                </div>
            <?php endif; ?>
        </div>

        <div class="admin-login-showcase-copy">
            <span class="admin-login-eyebrow"><?= Html::encode(Yii::t('app', 'Administration')) ?></span>
            <h1><?= Html::encode(Yii::t('app', 'Run your learning platform with clarity.')) ?></h1>
            <p><?= Html::encode(Yii::t('app', 'Monitor learning activity, content coverage and the internal AI service from one place.')) ?></p>
        </div>

        <div class="admin-login-capabilities" aria-label="<?= Html::encode(Yii::t('app', 'Administration areas')) ?>">
            <div>
                <span aria-hidden="true">01</span>
                <strong><?= Html::encode(Yii::t('app', 'Learners')) ?></strong>
                <small><?= Html::encode(Yii::t('app', 'Progress and access')) ?></small>
            </div>
            <div>
                <span aria-hidden="true">02</span>
                <strong><?= Html::encode(Yii::t('app', 'Content')) ?></strong>
                <small><?= Html::encode(Yii::t('app', 'Courses and activities')) ?></small>
            </div>
            <div>
                <span aria-hidden="true">03</span>
                <strong><?= Html::encode(Yii::t('app', 'Operations')) ?></strong>
                <small><?= Html::encode(Yii::t('app', 'AI and system health')) ?></small>
            </div>
        </div>

        <p class="admin-login-security">
            <span aria-hidden="true">✓</span>
            <?= Html::encode(Yii::t('app', 'Access is restricted to authorized EnglishWithHai administrators.')) ?>
        </p>
    </aside>

    <section class="admin-login-panel">
        <div class="admin-login-heading">
            <span class="admin-login-lock" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M7 10V8a5 5 0 0 1 10 0v2M6 10h12v10H6z"/><path d="M12 14v2"/></svg>
            </span>
            <span class="admin-login-panel-label"><?= Html::encode(Yii::t('app', 'Secure admin sign in')) ?></span>
            <h2><?= Html::encode(Yii::t('app', 'Welcome back')) ?></h2>
            <p><?= Html::encode(Yii::t('app', 'Sign in with an administrator account to monitor learning activity and system health.')) ?></p>
        </div>

        <?php $form = ActiveForm::begin([
            'id' => 'login-form',
            'options' => ['class' => 'admin-login-form'],
        ]); ?>
            <?= $form->field($model, 'username')
                ->label(Yii::t('app', 'Username'))
                ->textInput([
                    'autocomplete' => 'username',
                    'autofocus' => true,
                    'placeholder' => Yii::t('app', 'Administrator username'),
                ]) ?>

            <?= $form->field($model, 'password')
                ->label(Yii::t('app', 'Password'))
                ->passwordInput([
                    'autocomplete' => 'current-password',
                    'placeholder' => Yii::t('app', 'Password'),
                ]) ?>

            <?= $form->field($model, 'rememberMe')->checkbox([
                'label' => Yii::t('app', 'Remember me'),
            ]) ?>

            <?= Html::submitButton(
                Html::tag('span', Yii::t('app', 'Sign in to dashboard'))
                . '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6M4 12h11"/></svg>',
                [
                    'class' => 'btn admin-primary-button',
                    'name' => 'login-button',
                ]
            ) ?>
        <?php ActiveForm::end(); ?>

        <p class="admin-login-note">
            <span aria-hidden="true"></span>
            <?= Html::encode(Yii::t('app', 'Protected EnglishWithHai workspace')) ?>
        </p>
    </section>
</div>

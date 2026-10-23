<?php

/** @var yii\web\View $this */
/** @var frontend\models\ProfileForm $model */
/** @var common\models\User $user */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;

$fieldOptions = [
    'options' => ['class' => 'user-profile-field'],
    'errorOptions' => ['class' => 'user-profile-error'],
];
?>

<div id="user-info-modal" class="user-profile-modal" aria-hidden="true">
    <div class="user-profile-dialog" role="dialog" aria-modal="true" aria-labelledby="user-profile-title">
        <button
            type="button"
            class="user-profile-close js-user-modal-close"
            aria-label="<?= Html::encode(Yii::t('app', 'Close')) ?>"
        >
            <span class="material-symbols-outlined notranslate" translate="no">close</span>
        </button>

        <?php $form = ActiveForm::begin([
            'id' => 'user-profile-form',
            'action' => ['/site/update-profile'],
            'method' => 'post',
            'options' => [
                'class' => 'user-profile-form',
                'enctype' => 'multipart/form-data',
            ],
        ]); ?>

        <div class="user-profile-heading">
            <label for="avatar-upload" class="user-profile-avatar-picker">
                <?php if ($user->avatar): ?>
                    <img
                        src="<?= Html::encode($user->avatar) ?>"
                        alt="<?= Html::encode(Yii::t('app', 'Avatar')) ?>"
                        class="user-profile-avatar"
                        id="avatar-preview"
                    >
                <?php else: ?>
                    <span
                        id="avatar-icon"
                        class="user-profile-avatar-icon material-symbols-outlined material-icon-filled notranslate"
                        translate="no"
                    >account_circle</span>
                    <img
                        src=""
                        alt="<?= Html::encode(Yii::t('app', 'Avatar')) ?>"
                        class="user-profile-avatar is-hidden"
                        id="avatar-preview"
                    >
                <?php endif; ?>

                <span class="user-profile-avatar-overlay">
                    <span class="material-symbols-outlined notranslate" translate="no">photo_camera</span>
                </span>
            </label>

            <?= $form->field($model, 'avatar', [
                'options' => ['class' => 'user-profile-avatar-field'],
                'template' => "{input}\n{error}",
                'errorOptions' => ['class' => 'user-profile-error user-profile-avatar-error'],
            ])->fileInput([
                'id' => 'avatar-upload',
                'accept' => 'image/png,image/jpeg,image/webp',
                'class' => 'is-hidden',
            ])->label(false) ?>

            <h3 id="user-profile-title" class="user-profile-title">
                <?= Html::encode(Yii::t('app', 'Update profile')) ?>
            </h3>
        </div>

        <?= $form->field($model, 'username', $fieldOptions)
            ->textInput(['class' => 'user-profile-input', 'autocomplete' => 'username'])
            ->label(Yii::t('app', 'Display name'), ['class' => 'user-profile-label']) ?>

        <?= $form->field($model, 'email', $fieldOptions)
            ->input('email', ['class' => 'user-profile-input', 'autocomplete' => 'email'])
            ->label('Email', ['class' => 'user-profile-label']) ?>

        <?= $form->field($model, 'phone', $fieldOptions)
            ->textInput(['class' => 'user-profile-input', 'autocomplete' => 'tel'])
            ->label(Yii::t('app', 'Phone number'), ['class' => 'user-profile-label']) ?>

        <?= $form->field($model, 'password', $fieldOptions)
            ->passwordInput(['class' => 'user-profile-input', 'autocomplete' => 'new-password'])
            ->label(
                Yii::t('app', 'New password (leave blank to keep the current password)'),
                ['class' => 'user-profile-label']
            ) ?>

        <div class="user-profile-submit-row">
            <?= Html::submitButton(
                Html::tag('span', 'save', [
                    'class' => 'material-symbols-outlined notranslate',
                    'translate' => 'no',
                ]) . Html::encode(Yii::t('app', 'Save changes')),
                ['class' => 'user-profile-submit']
            ) ?>
        </div>

        <?php ActiveForm::end(); ?>

        <div class="user-profile-logout">
            <a href="<?= Url::to(['/site/logout']) ?>" data-method="post" class="site-logout-link">
                <span class="material-symbols-outlined notranslate" translate="no">logout</span>
                <?= Html::encode(Yii::t('app', 'Logout')) ?>
            </a>
        </div>
    </div>
</div>

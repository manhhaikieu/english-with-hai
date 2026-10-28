<?php

use common\models\Course;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Course $model */
/** @var common\models\CourseInviteCode[] $inviteCodes */

$this->title                   = Yii::t('app', 'Edit course');
$this->params['topbarTitle']   = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Learning management');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Courses'), 'url' => ['index']];
$this->params['breadcrumbs'][] = Yii::t('app', '{course} · Edit', ['course' => $model->getLocalizedTitle()]);

$badge           = static function ($title) {
    if (preg_match('/\b\d{3,4}\b/u', (string)$title, $matches)) {
        return $matches[0];
    }
    $words    = preg_split('/\s+/u', trim((string)$title), -1, PREG_SPLIT_NO_EMPTY);
    $initials = '';
    foreach (array_slice($words ?: [], 0, 4) as $word) {
        $initials .= mb_substr($word, 0, 1, 'UTF-8');
    }
    return mb_strtoupper($initials !== '' ? $initials : '—', 'UTF-8');
};
$image           = $model->getImageUrl();
$hasErrors       = $model->hasErrors();
$previewLanguage = strncmp(Yii::$app->language, 'en', 2) === 0 ? 'en' : 'vi';
?>
<div class="admin-course-editor" data-course-editor data-has-errors="<?= $hasErrors ? '1' : '0' ?>"
     data-preview-language="<?= $previewLanguage ?>">
    <div class="admin-course-editor-heading">
        <?= Html::a('‹ ' . Html::encode(Yii::t('app', 'Course list')), ['index'],
                ['class' => 'admin-course-back-link']) ?>
        <p><?= Html::encode(Yii::t('app', 'Update display information and enrollment access for “{course}”.',
                    ['course' => $model->getLocalizedTitle()])) ?></p>
    </div>

    <?php $form = ActiveForm::begin([
            'id'          => 'course-update-form',
            'options'     => ['enctype' => 'multipart/form-data', 'data-course-editor-form' => true],
            'fieldConfig' => [
                    'options'      => ['class' => 'admin-course-field'],
                    'errorOptions' => ['class' => 'admin-course-error'],
                    'hintOptions'  => ['class' => 'admin-course-hint'],
            ],
    ]); ?>
    <div class="admin-course-editor-layout">
        <main class="admin-course-editor-main">
            <?= $form->errorSummary($model, ['class' => 'alert alert-danger admin-course-error-summary']) ?>

            <section class="admin-panel admin-course-editor-section">
                <header><h2><?= Html::encode(Yii::t('app', 'Course information')) ?></h2>
                    <p><?= Html::encode(Yii::t('app',
                                'Enter both languages so learners see content matching their interface.')) ?></p>
                </header>
                <div class="admin-course-editor-fields">
                    <?= $form->field($model, 'title')->textInput(['maxlength'         => true,
                                                                  'data-editor-title' => 'vi',
                    ])->label(Yii::t('app', 'Course name') . ' <b>*</b>', ['encode' => false]) ?>
                    <?= $form->field($model, 'title_en')->textInput(['maxlength'         => true,
                                                                     'data-editor-title' => 'en',
                    ])->hint(Yii::t('app', 'Shown when learners use the English interface.')) ?>
                    <div>
                        <?= $form->field($model, 'description')->textarea(['rows'                    => 5,
                                                                           'maxlength'               => 300,
                                                                           'data-editor-description' => 'vi',
                        ]) ?>
                        <div class="admin-course-editor-count"><span data-editor-count="vi">0</span> /
                            300 <?= Html::encode(Yii::t('app', 'characters')) ?></div>
                    </div>
                    <div>
                        <?= $form->field($model, 'description_en')->textarea(['rows'                    => 5,
                                                                              'maxlength'               => 300,
                                                                              'data-editor-description' => 'en',
                        ]) ?>
                        <div class="admin-course-editor-count"><span data-editor-count="en">0</span> /
                            300 <?= Html::encode(Yii::t('app', 'characters')) ?></div>
                    </div>
                </div>
            </section>

            <section class="admin-panel admin-course-editor-section">
                <header><h2><?= Html::encode(Yii::t('app', 'Illustration')) ?></h2>
                    <p><?= Html::encode(Yii::t('app',
                                'Paste an existing image URL or upload one from your device. Optional.')) ?></p>
                </header>
                <div class="admin-course-editor-image-row">
                    <div>
                        <div class="admin-course-image-tabs" role="tablist">
                            <button type="button" class="is-active" data-editor-image-tab="url" role="tab"
                                    aria-selected="true"><?= Html::encode(Yii::t('app', 'Use URL')) ?></button>
                            <button type="button" data-editor-image-tab="upload" role="tab"
                                    aria-selected="false"><?= Html::encode(Yii::t('app', 'Upload image')) ?></button>
                        </div>
                        <div data-editor-image-panel="url">
                            <?= $form->field($model, 'image')->textInput(['maxlength'             => true,
                                                                          'value'                 => $image,
                                                                          'placeholder'           => 'https://…',
                                                                          'data-editor-image-url' => true,
                            ])->hint(Yii::t('app', 'For example: https://…/cover.jpg')) ?>
                        </div>
                        <div data-editor-image-panel="upload" hidden>
                            <?= $form->field($model,
                                    'image_upload')->fileInput(['accept'                   => 'image/png,image/jpeg,image/webp',
                                                                'data-editor-image-upload' => true,
                            ])->hint(Yii::t('app', 'PNG, JPG or WebP, up to 5 MB.')) ?>
                        </div>
                    </div>
                    <div class="admin-course-editor-thumb" data-editor-thumb>
                        <span data-editor-badge><?= Html::encode($badge($model->title)) ?></span>
                        <?php if ($image !== ''): ?><?= Html::img($image, [
                                'alt'                     => '',
                                'data-editor-thumb-image' => true,
                                'referrerpolicy'          => 'no-referrer',
                        ]) ?><?php endif; ?>
                    </div>
                </div>
            </section>

            <section class="admin-panel admin-course-editor-section">
                <header><h2><?= Html::encode(Yii::t('app', 'Enrollment access')) ?></h2>
                    <p><?= Html::encode(Yii::t('app', 'Choose how learners join this course.')) ?></p></header>
                <div class="admin-course-access-options">
                    <label class="admin-course-access-option">
                        <?= Html::activeRadio($model, 'access_mode',
                                ['value' => Course::ACCESS_FREE, 'uncheck' => null, 'label' => false, 'data-editor-access' => true]) ?>
                        <span><strong><?= Html::encode(Yii::t('app',
                                        'Free')) ?></strong><small><?= Html::encode(Yii::t('app',
                                        'Any learner can enroll. Leave the enrollment code empty.')) ?></small></span>
                    </label>
                    <label class="admin-course-access-option">
                        <?= Html::activeRadio($model, 'access_mode',
                                ['value' => Course::ACCESS_CODE, 'uncheck' => null, 'label' => false, 'data-editor-access' => true]) ?>
                        <span><strong><?= Html::encode(Yii::t('app',
                                        'Enrollment code required')) ?></strong><small><?= Html::encode(Yii::t('app',
                                        'Learners must enter a code before enrolling.')) ?></small></span>
                    </label>
                    <div class="admin-course-code-field"
                         data-editor-code-field<?= $model->access_mode === Course::ACCESS_CODE ? '' : ' hidden' ?>>
                        <div class="admin-course-code-heading">
                            <strong><?= Html::encode(Yii::t('app', 'Create a new enrollment code')) ?></strong>
                            <small><?= Html::encode(Yii::t('app', 'Leave these fields blank when you only want to edit course information.')) ?></small>
                        </div>
                        <div class="admin-course-code-grid">
                            <?= $form->field($model, 'invite_code_label')->textInput([
                                    'maxlength' => true,
                                    'placeholder' => Yii::t('app', 'Example: IELTS class November'),
                            ]) ?>
                            <?= $form->field($model, 'enrollment_code')->passwordInput([
                                    'maxlength'    => true,
                                    'autocomplete' => 'new-password',
                                    'placeholder'  => Yii::t('app', 'At least 6 characters'),
                            ])->hint(Yii::t('app', 'Copy the code before saving. For security it cannot be displayed again.')) ?>
                            <?= $form->field($model, 'invite_code_expires_on')->input('date') ?>
                            <?= $form->field($model, 'invite_code_max_uses')->input('number', [
                                    'min' => 1,
                                    'placeholder' => Yii::t('app', 'Unlimited'),
                            ]) ?>
                        </div>

                        <div class="admin-course-code-list">
                            <div class="admin-course-code-heading">
                                <strong><?= Html::encode(Yii::t('app', 'Managed enrollment codes')) ?></strong>
                                <small><?= Html::encode(Yii::t('app', '{count} codes', ['count' => count($inviteCodes)])) ?></small>
                            </div>
                            <?php if (!$inviteCodes): ?>
                                <p class="admin-course-code-empty"><?= Html::encode(Yii::t('app', 'No enrollment codes have been created.')) ?></p>
                            <?php else: ?>
                                <?php foreach ($inviteCodes as $inviteCode): ?>
                                    <?php
                                    $expired   = $inviteCode->expires_at !== null && $inviteCode->expires_at < time();
                                    $exhausted = $inviteCode->max_uses !== null && $inviteCode->usage_count >= $inviteCode->max_uses;
                                    $active    = $inviteCode->is_active && !$expired && !$exhausted;
                                    ?>
                                    <article class="admin-course-code-item<?= $active ? '' : ' is-inactive' ?>">
                                        <div>
                                            <strong><?= Html::encode($inviteCode->label) ?></strong>
                                            <code><?= Html::encode($inviteCode->code_hint ?: Yii::t('app', 'Legacy code')) ?></code>
                                            <small>
                                                <?= Html::encode(Yii::t('app', '{used}/{limit} uses', [
                                                        'used' => $inviteCode->usage_count,
                                                        'limit' => $inviteCode->max_uses ?: '∞',
                                                ])) ?>
                                                · <?= Html::encode($inviteCode->expires_at
                                                        ? Yii::$app->formatter->asDate($inviteCode->expires_at, 'php:d/m/Y')
                                                        : Yii::t('app', 'No expiry')) ?>
                                            </small>
                                        </div>
                                        <span class="admin-course-code-status"><?= Html::encode($active
                                                ? Yii::t('app', 'Active')
                                                : ($expired ? Yii::t('app', 'Expired')
                                                    : ($exhausted ? Yii::t('app', 'Usage limit reached') : Yii::t('app', 'Revoked')))) ?></span>
                                        <?php if ($inviteCode->is_active): ?>
                                            <?= Html::a(Yii::t('app', 'Revoke'), [
                                                    'revoke-code', 'id' => $inviteCode->id, 'course_id' => $model->id,
                                            ], [
                                                    'class' => 'admin-course-code-revoke',
                                                    'data-method' => 'post',
                                                    'data-confirm' => Yii::t('app', 'Revoke this enrollment code? Learners will no longer be able to use it.'),
                                            ]) ?>
                                        <?php endif; ?>
                                    </article>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
        </main>

        <aside class="admin-course-editor-sidebar">
            <section class="admin-panel admin-course-preview">
                <header><strong><?= Html::encode(Yii::t('app', 'Learner preview')) ?></strong>
                    <div class="admin-course-preview-languages">
                        <button type="button" class="<?= $previewLanguage === 'vi' ? 'is-active' : '' ?>"
                                data-editor-language="vi"
                                aria-pressed="<?= $previewLanguage === 'vi' ? 'true' : 'false' ?>">VN
                        </button>
                        <button type="button" class="<?= $previewLanguage === 'en' ? 'is-active' : '' ?>"
                                data-editor-language="en"
                                aria-pressed="<?= $previewLanguage === 'en' ? 'true' : 'false' ?>">EN
                        </button>
                    </div>
                </header>
                <article>
                    <div class="admin-course-preview-media" data-editor-preview-media>
                        <span data-editor-preview-badge><?= Html::encode($badge($model->title)) ?></span>
                        <?php if ($image !== ''): ?><?= Html::img($image, [
                                'alt'                       => '',
                                'data-editor-preview-image' => true,
                                'referrerpolicy'            => 'no-referrer',
                        ]) ?><?php endif; ?>
                    </div>
                    <div class="admin-course-preview-copy">
                        <span class="admin-course-preview-access"
                              data-editor-preview-access><?= Html::encode($model->access_mode === Course::ACCESS_CODE ? Yii::t('app',
                                    'Code required') : Yii::t('app', 'Free')) ?></span>
                        <h3 data-editor-preview-title><?= Html::encode($model->getLocalizedTitle()) ?></h3>
                        <p data-editor-preview-description><?= Html::encode($model->getLocalizedDescription()) ?></p>
                    </div>
                </article>
                <dl>
                    <div>
                        <dt>ID</dt>
                        <dd><?= (int)$model->id ?></dd>
                    </div>
                    <div>
                        <dt><?= Html::encode(Yii::t('app', 'Created At')) ?></dt>
                        <dd><?= Html::encode($model->created_at ? Yii::$app->formatter->asDatetime($model->created_at,
                                    'php:d/m/Y · H:i') : '—') ?></dd>
                    </div>
                </dl>
            </section>
            <section class="admin-panel admin-course-editor-actions">
                <p><i aria-hidden="true"></i><span data-editor-status><?= Html::encode($hasErrors ? Yii::t('app',
                                'Review the highlighted fields') : Yii::t('app', 'No unsaved changes')) ?></span></p>
                <?= Html::submitButton('✓ ' . Yii::t('app', 'Save changes'), [
                        'class'            => 'admin-primary-button',
                        'form'             => 'course-update-form',
                        'data-editor-save' => true,
                        'disabled'         => !$hasErrors,
                ]) ?>
                <?= Html::a(Yii::t('app', 'Back to course list'), ['index'], ['class' => 'admin-secondary-button']) ?>
            </section>
        </aside>
    </div>
    <?php ActiveForm::end(); ?>
</div>

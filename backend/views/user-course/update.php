<?php

use backend\models\UserCourseForm;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\UserCourse $model */
/** @var backend\models\UserCourseForm $formModel */
/** @var common\models\User[] $learners */
/** @var common\models\Course[] $courses */
/** @var array $enrolledCourseIdsByUser */

$this->title = Yii::t('app', 'Edit enrollment #{id}', ['id' => $model->id]);
$this->params['topbarTitle'] = '';
$this->params['breadcrumbsInTopbar'] = true;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Enrollments'), 'url' => ['index']];
$this->params['breadcrumbs'][] = Yii::t('app', '#{id} · Edit', ['id' => $model->id]);

$selectedLearner = null;
foreach ($learners as $learner) {
    if ((int)$learner->id === (int)$formModel->user_id) {
        $selectedLearner = $learner;
        break;
    }
}
$selectedCourse = null;
foreach ($courses as $course) {
    if ((int)$course->id === (int)$formModel->course_id) {
        $selectedCourse = $course;
        break;
    }
}
$initial = static function (string $value): string {
    return mb_strtoupper(mb_substr(trim($value), 0, 1, 'UTF-8'), 'UTF-8');
};
$courseBadge = static function (string $title): string {
    if (preg_match('/\b\d{3,4}\b/u', $title, $matches)) {
        return $matches[0];
    }
    $words = preg_split('/\s+/u', trim($title), -1, PREG_SPLIT_NO_EMPTY);
    $badge = '';
    foreach (array_slice($words ?: [], 0, 4) as $word) {
        $badge .= mb_substr($word, 0, 1, 'UTF-8');
    }
    return mb_strtoupper($badge ?: '—', 'UTF-8');
};
$hasErrors = $formModel->hasErrors();
$usesCode = $formModel->enrollment_method === UserCourseForm::METHOD_CODE;
?>
<div class="admin-enrollment-editor" data-enrollment-editor
     data-enrolled-courses="<?= Html::encode(Json::htmlEncode($enrolledCourseIdsByUser)) ?>"
     data-has-errors="<?= $hasErrors ? '1' : '0' ?>"
     data-clean-label="<?= Html::encode(Yii::t('app', 'No unsaved changes')) ?>"
     data-dirty-label="<?= Html::encode(Yii::t('app', 'Unsaved changes')) ?>"
     data-free-label="<?= Html::encode(Yii::t('app', 'Free enrollment')) ?>"
     data-code-label="<?= Html::encode(Yii::t('app', 'Enrollment code')) ?>">
    <header class="admin-enrollment-editor-heading">
        <?= Html::a('‹ ' . Html::encode(Yii::t('app', 'Enrollment list')), ['index'], ['class' => 'admin-course-back-link']) ?>
        <small><?= Html::encode(Yii::t('app', 'Learning management')) ?></small>
        <h1><?= Html::encode($this->title) ?></h1>
        <p><?= Html::encode(Yii::t('app', 'Change the learner, course, or enrollment method for this enrollment.')) ?></p>
    </header>

    <?php $form = ActiveForm::begin([
        'id' => 'user-course-update-form',
        'options' => ['data-enrollment-editor-form' => true],
        'fieldConfig' => [
            'options' => ['class' => 'admin-course-field'],
            'errorOptions' => ['class' => 'admin-course-error'],
        ],
    ]); ?>
    <div class="admin-enrollment-editor-layout">
        <main class="admin-enrollment-editor-main">
            <?= $form->errorSummary($formModel, ['class' => 'alert alert-danger admin-course-error-summary']) ?>

            <section class="admin-panel admin-enrollment-editor-section">
                <header><h2><?= Html::encode(Yii::t('app', 'Learner')) ?> <b>*</b></h2><p><?= Html::encode(Yii::t('app', 'Choose the learner account recorded for this enrollment.')) ?></p></header>
                <div class="admin-enrollment-learner-options">
                    <?php foreach ($learners as $learner): ?>
                        <?php $learnerInitial = $initial($learner->username); ?>
                        <label class="admin-enrollment-choice" data-learner-choice data-learner-name="<?= Html::encode($learner->username) ?>" data-learner-email="<?= Html::encode($learner->email) ?>" data-learner-initial="<?= Html::encode($learnerInitial) ?>">
                            <?= Html::activeRadio($formModel, 'user_id', ['value' => (int)$learner->id, 'uncheck' => null, 'label' => false, 'id' => 'enrollment-user-' . (int)$learner->id, 'data-editor-learner' => true]) ?>
                            <i aria-hidden="true"><?= Html::encode($learnerInitial) ?></i>
                            <span><strong><?= Html::encode($learner->username) ?></strong><small><?= Html::encode($learner->email) ?></small></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= Html::error($formModel, 'user_id', ['class' => 'admin-course-error']) ?>
            </section>

            <section class="admin-panel admin-enrollment-editor-section">
                <header><h2><?= Html::encode(Yii::t('app', 'Course')) ?> <b>*</b></h2><p><?= Html::encode(Yii::t('app', 'A learner can enroll in each course only once. Existing courses are marked.')) ?></p></header>
                <label class="admin-enrollment-course-search"><span aria-hidden="true">⌕</span><input type="search" placeholder="<?= Html::encode(Yii::t('app', 'Search courses by name or ID')) ?>" autocomplete="off" data-enrollment-course-search></label>
                <div class="admin-enrollment-course-options" data-enrollment-course-list>
                    <?php foreach ($courses as $course): ?>
                        <?php $title = $course->getLocalizedTitle(); $badge = $courseBadge($course->title); $image = $course->getImageUrl(); ?>
                        <label class="admin-enrollment-course-choice" data-course-choice data-course-id="<?= (int)$course->id ?>" data-course-title="<?= Html::encode($title) ?>" data-course-badge="<?= Html::encode($badge) ?>" data-search-value="<?= Html::encode(mb_strtolower($title . ' ' . $course->id, 'UTF-8')) ?>">
                            <?= Html::activeRadio($formModel, 'course_id', ['value' => (int)$course->id, 'uncheck' => null, 'label' => false, 'id' => 'enrollment-course-' . (int)$course->id, 'data-editor-course' => true]) ?>
                            <span class="admin-enrollment-course-visual"><i aria-hidden="true"><?= Html::encode($badge) ?></i><?php if ($image !== ''): ?><?= Html::img($image, ['alt' => '', 'data-enrollment-image' => true, 'referrerpolicy' => 'no-referrer']) ?><?php endif; ?></span>
                            <span class="admin-enrollment-course-copy"><strong><?= Html::encode($title) ?></strong><small><?= Html::encode(Yii::t('app', 'Course ID {id}', ['id' => $course->id])) ?></small></span>
                            <em data-enrolled-badge hidden><?= Html::encode(Yii::t('app', 'Already enrolled')) ?></em>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="admin-enrollment-empty" data-course-empty hidden><?= Html::encode(Yii::t('app', 'No matching courses found.')) ?></p>
                <?= Html::error($formModel, 'course_id', ['class' => 'admin-course-error']) ?>
            </section>

            <section class="admin-panel admin-enrollment-editor-section">
                <header><h2><?= Html::encode(Yii::t('app', 'Enrollment information')) ?></h2><p><?= Html::encode(Yii::t('app', 'Choose the enrollment method and when the learner joined the course.')) ?></p></header>
                <div class="admin-course-access-options">
                    <label class="admin-course-access-option"><?= Html::activeRadio($formModel, 'enrollment_method', ['value' => UserCourseForm::METHOD_FREE, 'uncheck' => null, 'label' => false, 'id' => 'enrollment-method-free', 'data-enrollment-method' => true]) ?><span><strong><?= Html::encode(Yii::t('app', 'Free enrollment')) ?></strong><small><?= Html::encode(Yii::t('app', 'The learner joins directly without a code.')) ?></small></span></label>
                    <label class="admin-course-access-option"><?= Html::activeRadio($formModel, 'enrollment_method', ['value' => UserCourseForm::METHOD_CODE, 'uncheck' => null, 'label' => false, 'id' => 'enrollment-method-code', 'data-enrollment-method' => true]) ?><span><strong><?= Html::encode(Yii::t('app', 'Enter enrollment code')) ?></strong><small><?= Html::encode(Yii::t('app', 'The learner used a valid course code to join.')) ?></small></span></label>
                    <div class="admin-enrollment-code-field" data-enrollment-code-field<?= $usesCode ? '' : ' hidden' ?>>
                        <?= $form->field($formModel, 'enrollment_code')->passwordInput(['maxlength' => true, 'autocomplete' => 'new-password', 'placeholder' => Yii::t('app', 'Enter a new code only when changing the course')])->hint(Yii::t('app', 'The saved code is hashed and cannot be displayed again. Leave blank to keep the current code.')) ?>
                    </div>
                </div>
                <div class="admin-enrollment-date-field"><?= $form->field($formModel, 'enrolled_at')->input('datetime-local')->hint(Yii::t('app', 'Vietnam time (UTC+7). The original enrollment time is used by default.')) ?></div>
            </section>
        </main>

        <aside class="admin-enrollment-editor-sidebar">
            <section class="admin-panel admin-enrollment-summary">
                <h2><?= Html::encode(Yii::t('app', 'Enrollment summary')) ?></h2>
                <div class="admin-enrollment-summary-person"><i data-summary-learner-initial><?= Html::encode($selectedLearner ? $initial($selectedLearner->username) : '—') ?></i><span><strong data-summary-learner-name><?= Html::encode($selectedLearner ? $selectedLearner->username : '—') ?></strong><small data-summary-learner-email><?= Html::encode($selectedLearner ? $selectedLearner->email : '—') ?></small></span></div>
                <div class="admin-enrollment-summary-course"><i data-summary-course-badge><?= Html::encode($selectedCourse ? $courseBadge($selectedCourse->title) : '—') ?></i><strong data-summary-course-title><?= Html::encode($selectedCourse ? $selectedCourse->getLocalizedTitle() : '—') ?></strong></div>
                <dl>
                    <div><dt><?= Html::encode(Yii::t('app', 'Enrollment method')) ?></dt><dd><span class="admin-enrollment-method <?= $usesCode ? 'is-code' : 'is-free' ?>" data-summary-method><?= Html::encode($usesCode ? Yii::t('app', 'Enrollment code') : Yii::t('app', 'Free enrollment')) ?></span></dd></div>
                    <div><dt>ID</dt><dd><?= (int)$model->id ?></dd></div>
                    <div><dt><?= Html::encode(Yii::t('app', 'Enrolled at')) ?></dt><dd data-summary-created><?= Html::encode(Yii::$app->formatter->asDatetime($model->created_at, 'php:d/m/Y · H:i')) ?></dd></div>
                    <div><dt><?= Html::encode(Yii::t('app', 'Last updated')) ?></dt><dd><?= Html::encode(Yii::$app->formatter->asDatetime($model->updated_at, 'php:d/m/Y · H:i')) ?></dd></div>
                </dl>
            </section>
            <section class="admin-panel admin-course-editor-actions admin-enrollment-editor-actions">
                <p><i aria-hidden="true"></i><span data-enrollment-editor-status><?= Html::encode($hasErrors ? Yii::t('app', 'Review the highlighted fields') : Yii::t('app', 'No unsaved changes')) ?></span></p>
                <?= Html::submitButton('✓ ' . Yii::t('app', 'Save changes'), ['class' => 'admin-primary-button', 'disabled' => !$hasErrors, 'data-enrollment-editor-submit' => true]) ?>
                <?= Html::a(Yii::t('app', 'Back to list'), ['index'], ['class' => 'admin-secondary-button']) ?>
            </section>
        </aside>
    </div>
    <?php ActiveForm::end(); ?>
</div>

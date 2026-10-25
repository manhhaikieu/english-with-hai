<?php

/** @var yii\web\View $this */
/** @var common\models\SkillActivity $activity */
/** @var array $activityView */
/** @var common\models\Course $course */
/** @var string $level */
/** @var array $navigation */
/** @var array|null $latestAttempt */
/** @var array $topicOptions */
/** @var string $selectedTopic */
/** @var frontend\models\form\SpeakingAttemptForm $attemptModel */
/** @var frontend\models\form\SpeakingGenerationForm $generationModel */

use common\models\SkillActivity;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$modeLabels = [
    SkillActivity::TYPE_SPEAKING_READ_ALOUD => Yii::t('app', 'Read aloud'),
    SkillActivity::TYPE_SPEAKING_SHORT_ANSWER => Yii::t('app', 'Short answer'),
    SkillActivity::TYPE_SPEAKING_ROLE_PLAY => Yii::t('app', 'Role-play'),
];
$targetSeconds = max(10, (int)($activityView['targetSeconds'] ?: 30));
$maximumSeconds = min(
    SkillActivity::SPEAKING_RECORDING_MAX_SECONDS,
    max(30, $targetSeconds * 2)
);
$prompt = $activity->activity_type === SkillActivity::TYPE_SPEAKING_READ_ALOUD
    && $activityView['sourceText'] !== ''
        ? $activityView['sourceText']
        : $activityView['prompt'];
?>

<div class="speaking-practice-layout">
    <div class="speaking-practice-main">
        <section class="speaking-prompt-panel">
            <div class="practice-panel-badges">
                <span class="practice-panel-badge is-skill"><?= Html::encode(Yii::t('app', 'Speaking')) ?></span>
                <span class="practice-panel-badge" data-speaking-mode="<?= Html::encode($activity->activity_type) ?>"><?= Html::encode($modeLabels[$activity->activity_type] ?? $activityView['activityTypeLabel']) ?></span>
                <span class="practice-panel-badge">
                    <span class="material-symbols-outlined notranslate" translate="no">schedule</span>
                    <?= Html::encode(Yii::t('app', 'Target: {seconds} seconds', ['seconds' => $targetSeconds])) ?>
                </span>
                <?php if ($activityView['topicLabel'] !== ''): ?>
                    <span class="practice-panel-badge">
                        <?= Html::encode(Yii::t('app', 'Topic')) ?>: <?= Html::encode($activityView['topicLabel']) ?>
                    </span>
                <?php endif; ?>
            </div>
            <h1 class="practice-panel-title"><?= Html::encode($activityView['title']) ?></h1>
            <p><?= Html::encode($prompt) ?></p>
            <?php if ($activityView['focusWords']): ?>
                <div class="writing-focus-words">
                    <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Useful words')) ?></span>
                    <div class="reading-word-list">
                        <?php foreach ($activityView['focusWords'] as $word): ?>
                            <span><?= Html::encode($word) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
            <div class="speaking-target-row">
                <span><strong><?= $targetSeconds ?></strong> <?= Html::encode(Yii::t('app', 'second target')) ?></span>
                <span><?= Html::encode(Yii::t('app', 'Maximum recording: {seconds} seconds', ['seconds' => $maximumSeconds])) ?></span>
            </div>
        </section>

        <?php $form = ActiveForm::begin([
            'id' => 'speaking-attempt-form',
            'action' => ['/practice/ajax-evaluate-speaking'],
            'method' => 'post',
            'enableClientValidation' => false,
            'options' => [
                'class' => 'speaking-attempt-form',
                'enctype' => 'multipart/form-data',
                'data-transcribe-url' => Url::to(['/practice/ajax-speaking-transcribe']),
                'data-evaluate-url' => Url::to(['/practice/ajax-evaluate-speaking']),
                'data-max-duration' => $maximumSeconds,
                'data-unsupported-message' => Yii::t('app', 'Microphone recording is not supported in this browser. You can type your transcript manually.'),
                'data-consent-message' => Yii::t('app', 'Please consent before using the microphone.'),
                'data-permission-message' => Yii::t('app', 'Microphone access was denied. You can allow it in browser settings or type the transcript manually.'),
                'data-transcription-error-message' => Yii::t('app', 'Automatic transcription is unavailable. You can type or correct the transcript manually.'),
                'data-submit-error-message' => Yii::t('app', 'Unable to save the speaking attempt. Please try again.'),
                'data-transcript-required-message' => Yii::t('app', 'Type or generate a transcript before submitting.'),
                'data-confirm-required-message' => Yii::t('app', 'Please confirm the transcript before submitting.'),
            ],
        ]); ?>
            <?= Html::activeHiddenInput($attemptModel, 'course_id', ['id' => 'speaking-course-id']) ?>
            <?= Html::activeHiddenInput($attemptModel, 'activity_id', ['id' => 'speaking-activity-id']) ?>
            <?= Html::activeHiddenInput($attemptModel, 'recording_duration_seconds', ['id' => 'speaking-recording-duration']) ?>
            <?= Html::activeHiddenInput($attemptModel, 'duration_seconds', ['id' => 'speaking-total-duration']) ?>
            <?= Html::activeHiddenInput($attemptModel, 'recording_source', ['id' => 'speaking-recording-source']) ?>

            <section class="speaking-recorder-card">
                <div class="speaking-recorder-heading">
                    <div>
                        <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Microphone')) ?></span>
                        <h3><?= Html::encode(Yii::t('app', 'Record and review your response')) ?></h3>
                    </div>
                    <span id="speaking-timer" class="speaking-timer">00:00</span>
                </div>

                <label class="speaking-consent-row" for="speaking-consent">
                    <?= Html::checkbox('speaking_consent', false, ['id' => 'speaking-consent', 'value' => 1]) ?>
                    <span><?= Html::encode(Yii::t('app', 'I agree to send this recording temporarily for transcription. It is not retained unless I choose to save it below.')) ?></span>
                </label>

                <div class="speaking-recorder-controls">
                    <button type="button" id="speaking-record-button" class="speaking-record-button">
                        <span class="material-symbols-outlined notranslate" translate="no">mic</span>
                        <span><?= Html::encode(Yii::t('app', 'Start recording')) ?></span>
                    </button>
                    <button type="button" id="speaking-stop-button" class="speaking-stop-button" disabled>
                        <span class="material-symbols-outlined notranslate" translate="no">stop_circle</span>
                        <span><?= Html::encode(Yii::t('app', 'Stop recording')) ?></span>
                    </button>
                    <button type="button" id="speaking-retake-button" class="speaking-secondary-button" hidden>
                        <span class="material-symbols-outlined notranslate" translate="no">replay</span>
                        <?= Html::encode(Yii::t('app', 'Record again')) ?>
                    </button>
                    <button type="button" id="speaking-delete-button" class="speaking-secondary-button is-danger" hidden>
                        <span class="material-symbols-outlined notranslate" translate="no">delete</span>
                        <?= Html::encode(Yii::t('app', 'Delete recording')) ?>
                    </button>
                </div>

                <p id="speaking-recorder-status" class="speaking-recorder-status" aria-live="polite">
                    <?= Html::encode(Yii::t('app', 'Your browser will ask for microphone access only after you press Start recording.')) ?>
                </p>
                <audio id="speaking-audio-preview" class="speaking-audio-preview" controls hidden></audio>
            </section>

            <section class="speaking-transcript-card">
                <div class="speaking-transcript-heading">
                    <div>
                        <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Confirmed transcript')) ?></span>
                        <h3><?= Html::encode(Yii::t('app', 'Review what was recognized')) ?></h3>
                    </div>
                    <span class="speaking-manual-badge"><?= Html::encode(Yii::t('app', 'Manual editing allowed')) ?></span>
                </div>
                <?= $form->field($attemptModel, 'transcript')->textarea([
                    'id' => 'speaking-transcript',
                    'rows' => 7,
                    'maxlength' => SkillActivity::SPEAKING_TRANSCRIPT_MAX_LENGTH,
                    'placeholder' => Yii::t('app', 'Your transcript will appear here, or you can type it manually...'),
                    'aria-label' => Yii::t('app', 'Speaking transcript'),
                ])->label(false) ?>
                <label class="speaking-check-row" for="speaking-transcript-confirmed">
                    <?= Html::activeCheckbox($attemptModel, 'transcript_confirmed', [
                        'id' => 'speaking-transcript-confirmed',
                        'label' => false,
                        'value' => 1,
                        'uncheck' => 0,
                    ]) ?>
                    <span><?= Html::encode(Yii::t('app', 'I have reviewed this transcript and confirm that it represents what I said.')) ?></span>
                </label>
                <label class="speaking-check-row" for="speaking-retain-audio">
                    <?= Html::activeCheckbox($attemptModel, 'retain_audio', [
                        'id' => 'speaking-retain-audio',
                        'label' => false,
                        'value' => 1,
                        'uncheck' => 0,
                        'disabled' => true,
                    ]) ?>
                    <span><?= Html::encode(Yii::t('app', 'Save my recording privately with this attempt (optional).')) ?></span>
                </label>
            </section>

            <div id="speaking-form-error" class="reading-form-error" role="alert" hidden></div>
            <div class="reading-submit-row speaking-submit-row">
                <span class="reading-submit-hint">
                    <span class="material-symbols-outlined notranslate" translate="no">info</span>
                    <?= Html::encode(Yii::t('app', 'Feedback uses the transcript and timing as a fluency proxy; it is not phoneme-level pronunciation scoring.')) ?>
                </span>
                <button type="submit" class="reading-submit-button">
                    <span class="material-symbols-outlined notranslate" translate="no">analytics</span>
                    <?= Html::encode(Yii::t('app', 'Evaluate speaking')) ?>
                </button>
            </div>
        <?php ActiveForm::end(); ?>

        <div id="speaking-result" aria-live="polite">
            <?php if ($latestAttempt !== null): ?>
                <?= $this->render('_speaking_result', [
                    'result' => $latestAttempt,
                    'courseId' => (int)$course->id,
                    'activityId' => (int)$activity->id,
                ]) ?>
            <?php endif; ?>
        </div>
    </div>

    <aside class="reading-practice-sidebar speaking-sidebar">
        <?php if ($topicOptions): ?>
            <section class="reading-topic-card">
                <?= Html::beginForm(['/practice/skill'], 'get', ['class' => 'reading-topic-form']) ?>
                    <?= Html::hiddenInput('course_id', (int)$course->id) ?>
                    <?= Html::hiddenInput('skill', SkillActivity::SKILL_SPEAKING) ?>
                    <?= Html::hiddenInput('level', $level) ?>
                    <label for="speaking-topic-filter" class="reading-section-label"><?= Html::encode(Yii::t('app', 'Filter by topic')) ?></label>
                    <?= Html::dropDownList('topic', $selectedTopic, ['' => Yii::t('app', 'All topics')] + $topicOptions, [
                        'id' => 'speaking-topic-filter', 'class' => 'js-auto-submit',
                    ]) ?>
                <?= Html::endForm() ?>
            </section>
        <?php endif; ?>

        <section class="reading-navigation-card">
            <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Activity navigation')) ?></span>
            <strong><?= Html::encode(Yii::t('app', 'Activity {position} of {total}', [
                'position' => $navigation['position'], 'total' => $navigation['total'],
            ])) ?></strong>
            <div class="reading-navigation-actions">
                <?php foreach ([
                    ['route' => $navigation['previousRoute'], 'label' => Yii::t('app', 'Previous'), 'icon' => 'arrow_back'],
                    ['route' => $navigation['nextRoute'], 'label' => Yii::t('app', 'Next'), 'icon' => 'arrow_forward'],
                ] as $item): ?>
                    <?php if ($item['route'] !== null): ?>
                        <a href="<?= Url::to($item['route']) ?>" class="reading-nav-button">
                            <span class="material-symbols-outlined notranslate" translate="no"><?= $item['icon'] ?></span>
                            <?= Html::encode($item['label']) ?>
                        </a>
                    <?php else: ?>
                        <span class="reading-nav-button is-disabled">
                            <span class="material-symbols-outlined notranslate" translate="no"><?= $item['icon'] ?></span>
                            <?= Html::encode($item['label']) ?>
                        </span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="reading-generate-card speaking-generate-card">
            <span class="material-symbols-outlined notranslate" translate="no">auto_awesome</span>
            <div>
                <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'New AI activity')) ?></span>
                <h3><?= Html::encode(Yii::t('app', 'Practice another speaking task')) ?></h3>
            </div>
            <?php $generationForm = ActiveForm::begin([
                'action' => ['/practice/generate-speaking'],
                'method' => 'post',
                'options' => ['class' => 'reading-generate-form speaking-generate-form'],
            ]); ?>
                <?= Html::activeHiddenInput($generationModel, 'course_id') ?>
                <?= Html::activeHiddenInput($generationModel, 'level') ?>
                <?= $generationForm->field($generationModel, 'activity_type')->dropDownList($modeLabels)->label(false) ?>
                <?= $generationForm->field($generationModel, 'topic')->textInput([
                    'placeholder' => Yii::t('app', 'Example: travel, work, daily life'),
                    'aria-label' => Yii::t('app', 'Speaking topic'),
                ])->label(false) ?>
                <button type="submit">
                    <span class="material-symbols-outlined notranslate" translate="no">add_circle</span>
                    <?= Html::encode(Yii::t('app', 'Generate activity')) ?>
                </button>
            <?php ActiveForm::end(); ?>
        </section>
    </aside>
</div>

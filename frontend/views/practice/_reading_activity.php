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
/** @var frontend\models\form\ReadingAttemptForm $attemptModel */
/** @var frontend\models\form\ReadingGenerationForm $generationModel */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
?>

<div class="reading-practice-layout">
    <div class="reading-practice-main">
        <article class="practice-reading-passage">
            <div class="practice-panel-badges">
                <span class="practice-panel-badge is-skill"><?= Html::encode(Yii::t('app', 'Reading')) ?></span>
                <?php if ($activityView['topicLabel'] !== ''): ?>
                    <span class="practice-panel-badge"><?= Html::encode(Yii::t('app', 'Topic')) ?>: <?= Html::encode($activityView['topicLabel']) ?></span>
                <?php endif; ?>
            </div>
            <h1 class="practice-panel-title"><?= Html::encode($activityView['title']) ?></h1>
            <div class="reading-passage-content">
                <?= nl2br(Html::encode($activityView['passage'])) ?>
            </div>
        </article>

        <?php if ($activityView['focusWords']): ?>
            <section class="reading-focus-words">
                <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Focus words')) ?></span>
                <div class="reading-word-list">
                    <?php foreach ($activityView['focusWords'] as $word): ?>
                        <span class="practice-word-chip"><?= Html::encode($word) ?></span>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php ActiveForm::begin([
            'id'     => 'reading-attempt-form',
            'action' => ['/practice/ajax-evaluate-reading'],
            'method' => 'post',
            'enableClientValidation' => false,
            'options' => [
                'class'             => 'reading-question-form',
                'data-evaluate-url' => Url::to(['/practice/ajax-evaluate-reading']),
                'data-required-message' => Yii::t('app', 'Please answer every question before submitting.'),
                'data-error-message' => Yii::t('app', 'Unable to evaluate the reading activity. Please try again.'),
            ],
        ]); ?>
            <?= Html::activeHiddenInput($attemptModel, 'course_id') ?>
            <?= Html::activeHiddenInput($attemptModel, 'activity_id') ?>
            <?= Html::activeHiddenInput($attemptModel, 'duration_seconds', ['id' => 'reading-duration-seconds']) ?>

            <div class="reading-question-heading">
                <div>
                    <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Comprehension check')) ?></span>
                    <h3><?= Html::encode(Yii::t('app', 'Choose the best answer')) ?></h3>
                </div>
                <span><?= (int)$activityView['questionCount'] ?> <?= Html::encode(Yii::t('app', 'questions')) ?></span>
            </div>

            <div class="reading-question-list">
                <?php foreach ($activityView['questions'] as $questionIndex => $question): ?>
                    <fieldset class="reading-question" data-question-id="<?= Html::encode($question['id']) ?>">
                        <legend>
                            <span><?= (int)$questionIndex + 1 ?></span>
                            <?= Html::encode($question['prompt']) ?>
                        </legend>
                        <div class="reading-options">
                            <?php foreach ($question['options'] as $optionIndex => $option): ?>
                                <?php $inputId = 'reading-' . (int)$questionIndex . '-' . (int)$optionIndex; ?>
                                <label class="reading-option" for="<?= Html::encode($inputId) ?>">
                                    <?= Html::radio(
                                        'answers[' . $question['id'] . ']',
                                        false,
                                        [
                                            'id'    => $inputId,
                                            'value' => $option,
                                        ]
                                    ) ?>
                                    <span><?= Html::encode($option) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
            </div>

            <div id="reading-form-error" class="reading-form-error" role="alert" hidden></div>
            <div class="reading-submit-row">
                <span class="reading-submit-hint">
                    <span class="material-symbols-outlined notranslate" translate="no">verified_user</span>
                    <?= Html::encode(Yii::t('app', 'Answers are checked securely on the server.')) ?>
                </span>
                <button type="submit" class="reading-submit-button">
                    <span class="material-symbols-outlined notranslate" translate="no">task_alt</span>
                    <span><?= Html::encode(Yii::t('app', 'Check answers')) ?></span>
                </button>
            </div>
        <?php ActiveForm::end(); ?>

        <div id="reading-result" class="reading-result-container" aria-live="polite">
            <?php if ($latestAttempt !== null): ?>
                <?= $this->render('_reading_result', ['result' => $latestAttempt]) ?>
            <?php endif; ?>
        </div>
    </div>

    <aside class="reading-practice-sidebar">
        <?php if ($topicOptions): ?>
            <section class="reading-topic-card">
                <?= Html::beginForm(['/practice/skill'], 'get', ['class' => 'reading-topic-form']) ?>
                    <?= Html::hiddenInput('course_id', (int)$course->id) ?>
                    <?= Html::hiddenInput('skill', 'reading') ?>
                    <?= Html::hiddenInput('level', $level) ?>
                    <label for="reading-topic-filter" class="reading-section-label">
                        <?= Html::encode(Yii::t('app', 'Filter by topic')) ?>
                    </label>
                    <?= Html::dropDownList(
                        'topic',
                        $selectedTopic,
                        ['' => Yii::t('app', 'All topics')] + $topicOptions,
                        [
                            'id'    => 'reading-topic-filter',
                            'class' => 'js-auto-submit',
                        ]
                    ) ?>
                <?= Html::endForm() ?>
            </section>
        <?php endif; ?>

        <section class="reading-navigation-card">
            <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Activity navigation')) ?></span>
            <strong>
                <?= Html::encode(Yii::t('app', 'Activity {position} of {total}', [
                    'position' => $navigation['position'],
                    'total'    => $navigation['total'],
                ])) ?>
            </strong>
            <div class="reading-navigation-actions">
                <?php if ($navigation['previousRoute'] !== null): ?>
                    <a href="<?= Url::to($navigation['previousRoute']) ?>" class="reading-nav-button">
                        <span class="material-symbols-outlined notranslate" translate="no">arrow_back</span>
                        <?= Html::encode(Yii::t('app', 'Previous')) ?>
                    </a>
                <?php else: ?>
                    <span class="reading-nav-button is-disabled">
                        <span class="material-symbols-outlined notranslate" translate="no">arrow_back</span>
                        <?= Html::encode(Yii::t('app', 'Previous')) ?>
                    </span>
                <?php endif; ?>

                <?php if ($navigation['nextRoute'] !== null): ?>
                    <a href="<?= Url::to($navigation['nextRoute']) ?>" class="reading-nav-button">
                        <?= Html::encode(Yii::t('app', 'Next')) ?>
                        <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
                    </a>
                <?php else: ?>
                    <span class="reading-nav-button is-disabled">
                        <?= Html::encode(Yii::t('app', 'Next')) ?>
                        <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
                    </span>
                <?php endif; ?>
            </div>
        </section>

        <section class="reading-generate-card">
            <span class="material-symbols-outlined notranslate" translate="no">auto_awesome</span>
            <div>
                <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'New AI activity')) ?></span>
                <h3><?= Html::encode(Yii::t('app', 'Practice another topic')) ?></h3>
                <p><?= Html::encode(Yii::t('app', 'The generated activity will be cached for future practice.')) ?></p>
            </div>

            <?php $generationForm = ActiveForm::begin([
                'action' => ['/practice/generate-reading'],
                'method' => 'post',
                'options' => ['class' => 'reading-generate-form'],
            ]); ?>
                <?= Html::activeHiddenInput($generationModel, 'course_id') ?>
                <?= Html::activeHiddenInput($generationModel, 'level') ?>
                <?= $generationForm->field($generationModel, 'topic', [
                    'options' => ['class' => 'reading-topic-field'],
                ])->textInput([
                    'placeholder' => Yii::t('app', 'Example: travel, work, daily life'),
                    'aria-label'  => Yii::t('app', 'Reading topic'),
                ])->label(false) ?>
                <button type="submit">
                    <span class="material-symbols-outlined notranslate" translate="no">add_circle</span>
                    <?= Html::encode(Yii::t('app', 'Generate activity')) ?>
                </button>
            <?php ActiveForm::end(); ?>
        </section>
    </aside>
</div>

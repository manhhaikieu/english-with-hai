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
/** @var frontend\models\form\WritingAttemptForm $attemptModel */
/** @var frontend\models\form\WritingGenerationForm $generationModel */

use common\models\SkillActivity;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
use yii\helpers\Url;

$isParagraph     = $activity->activity_type === SkillActivity::TYPE_WRITING_PARAGRAPH;
$paragraphLimits = SkillActivity::getWritingParagraphLimits($level);
$maximumWords    = $activityView['wordLimitMax'] ?: ($isParagraph
        ? $paragraphLimits[1]
        : SkillActivity::WRITING_SENTENCE_WORD_LIMIT_MAX);
?>

<div class="writing-skill-layout">
    <div class="writing-skill-main">
        <section class="writing-prompt-panel">
            <div class="practice-panel-badges">
                <span class="practice-panel-badge is-skill"><?= Html::encode(Yii::t('app', 'Writing')) ?></span>
                <span class="practice-panel-badge">
                    <?= Html::encode($isParagraph
                        ? Yii::t('app', 'Paragraph writing')
                        : Yii::t('app', 'Sentence translation')) ?>
                </span>
                <?php if ($activityView['topicLabel'] !== ''): ?>
                    <span class="practice-panel-badge">
                        <?= Html::encode(Yii::t('app', 'Topic')) ?>: <?= Html::encode($activityView['topicLabel']) ?>
                    </span>
                <?php endif; ?>
            </div>
            <h1 class="practice-panel-title"><?= Html::encode($activityView['title']) ?></h1>

            <p class="writing-prompt-copy">
                <?= Html::encode($isParagraph ? $activityView['prompt'] : $activityView['sourceText']) ?>
            </p>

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

            <?php if ($isParagraph && $activityView['wordLimitMin'] !== null): ?>
                <p class="writing-word-target">
                    <?= Html::encode(Yii::t('app', 'Target: {min}–{max} words', [
                        'min' => $activityView['wordLimitMin'],
                        'max' => $activityView['wordLimitMax'],
                    ])) ?>
                </p>
            <?php endif; ?>
        </section>

        <?php $form = ActiveForm::begin([
            'id' => 'writing-skill-form',
            'action' => ['/practice/ajax-evaluate-writing'],
            'method' => 'post',
            'options' => [
                'class' => 'writing-skill-form',
                'data-evaluate-url' => Url::to(['/practice/ajax-evaluate-writing']),
                'data-hint-url' => Url::to(['/practice/ajax-writing-hint']),
                'data-empty-message' => Yii::t('app', 'Write your English response before submitting.'),
                'data-error-message' => Yii::t('app', 'Unable to evaluate the writing activity. Please try again.'),
                'data-hint-error-message' => Yii::t('app', 'Unable to load a writing hint right now.'),
                'data-hint-label-template' => Yii::t('app', 'Hint {level}', ['level' => '%level%']),
            ],
        ]); ?>
            <?= Html::activeHiddenInput($attemptModel, 'course_id', ['id' => 'writing-skill-course-id']) ?>
            <?= Html::activeHiddenInput($attemptModel, 'activity_id', ['id' => 'writing-skill-activity-id']) ?>
            <?= Html::activeHiddenInput($attemptModel, 'duration_seconds', ['id' => 'writing-skill-duration']) ?>

            <div class="writing-answer-heading">
                <div>
                    <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Your response')) ?></span>
                    <h3><?= Html::encode(Yii::t('app', 'Write naturally in English')) ?></h3>
                </div>
                <span id="writing-word-count" data-maximum="<?= (int)$maximumWords ?>">0 / <?= (int)$maximumWords ?></span>
            </div>

            <?= $form->field($attemptModel, 'answer', [
                'options' => [
                    'class' => 'writing-answer-field '
                        . ($isParagraph ? 'is-paragraph' : 'is-sentence'),
                ],
            ])->textarea([
                'id' => 'writing-skill-answer',
                'placeholder' => $isParagraph
                    ? Yii::t('app', 'Write your paragraph here...')
                    : Yii::t('app', 'Write your English sentence here...'),
                'maxlength' => SkillActivity::WRITING_RESPONSE_MAX_LENGTH,
                'aria-label' => Yii::t('app', 'Your English response'),
            ])->label(false) ?>

            <div class="writing-hint-controls" aria-label="<?= Html::encode(Yii::t('app', 'Progressive hints')) ?>">
                <span class="writing-hint-label"><?= Html::encode(Yii::t('app', 'Need a hint?')) ?></span>
                <?php for (
                    $hintLevel = SkillActivity::WRITING_HINT_MIN_LEVEL;
                    $hintLevel <= SkillActivity::WRITING_HINT_MAX_LEVEL;
                    $hintLevel++
                ): ?>
                    <button type="button" class="writing-hint-button" data-hint-level="<?= $hintLevel ?>">
                        <?= Html::encode(Yii::t('app', 'Hint {level}', ['level' => $hintLevel])) ?>
                    </button>
                <?php endfor; ?>
            </div>
            <div id="writing-hint-panel" class="writing-hint-panel" hidden aria-live="polite"></div>
            <div id="writing-skill-error" class="reading-form-error" hidden role="alert"></div>

            <div class="reading-submit-row writing-submit-row">
                <span class="reading-submit-hint">
                    <span class="material-symbols-outlined notranslate" translate="no">keyboard_return</span>
                    <?= Html::encode(Yii::t('app', 'Press Ctrl + Enter to submit')) ?>
                </span>
                <button type="submit" class="reading-submit-button">
                    <span class="material-symbols-outlined notranslate" translate="no">send</span>
                    <?= Html::encode(Yii::t('app', 'Evaluate writing')) ?>
                </button>
            </div>
        <?php ActiveForm::end(); ?>

        <div id="writing-skill-result">
            <?php if ($latestAttempt !== null): ?>
                <?= $this->render('_writing_result', ['result' => $latestAttempt]) ?>
            <?php endif; ?>
        </div>
    </div>

    <aside class="reading-practice-sidebar writing-skill-sidebar">
        <?php if ($topicOptions): ?>
            <section class="reading-topic-card">
                <?= Html::beginForm(['/practice/skill'], 'get', ['class' => 'reading-topic-form']) ?>
                    <?= Html::hiddenInput('course_id', (int)$course->id) ?>
                    <?= Html::hiddenInput('skill', SkillActivity::SKILL_WRITING) ?>
                    <?= Html::hiddenInput('level', $level) ?>
                    <label for="writing-topic-filter" class="reading-section-label">
                        <?= Html::encode(Yii::t('app', 'Filter by topic')) ?>
                    </label>
                    <?= Html::dropDownList('topic', $selectedTopic, ['' => Yii::t('app', 'All topics')] + $topicOptions, [
                        'id' => 'writing-topic-filter',
                        'class' => 'js-auto-submit',
                    ]) ?>
                <?= Html::endForm() ?>
            </section>
        <?php endif; ?>

        <section class="reading-navigation-card">
            <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Activity navigation')) ?></span>
            <strong><?= Html::encode(Yii::t('app', 'Activity {position} of {total}', [
                'position' => $navigation['position'],
                'total' => $navigation['total'],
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

        <section class="reading-generate-card writing-generate-card">
            <span class="material-symbols-outlined notranslate" translate="no">auto_awesome</span>
            <div>
                <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'New AI activity')) ?></span>
                <h3><?= Html::encode(Yii::t('app', 'Practice another topic')) ?></h3>
                <p><?= Html::encode(Yii::t('app', 'Choose sentence or paragraph mode. The generated activity is cached for reuse.')) ?></p>
            </div>
            <?php $generationForm = ActiveForm::begin([
                'action' => ['/practice/generate-writing'],
                'method' => 'post',
                'options' => ['class' => 'reading-generate-form writing-generate-form'],
            ]); ?>
                <?= Html::activeHiddenInput($generationModel, 'course_id') ?>
                <?= Html::activeHiddenInput($generationModel, 'level') ?>
                <?= $generationForm->field($generationModel, 'activity_type', [
                    'options' => ['class' => 'reading-topic-field'],
                ])->dropDownList([
                    SkillActivity::TYPE_WRITING_SENTENCE => Yii::t('app', 'Sentence translation'),
                    SkillActivity::TYPE_WRITING_PARAGRAPH => Yii::t('app', 'Paragraph writing'),
                ])->label(false) ?>
                <?= $generationForm->field($generationModel, 'topic', [
                    'options' => ['class' => 'reading-topic-field'],
                ])->textInput([
                    'placeholder' => Yii::t('app', 'Example: daily routine, travel, work'),
                    'aria-label' => Yii::t('app', 'Writing topic'),
                ])->label(false) ?>
                <button type="submit">
                    <span class="material-symbols-outlined notranslate" translate="no">add_circle</span>
                    <?= Html::encode(Yii::t('app', 'Generate activity')) ?>
                </button>
            <?php ActiveForm::end(); ?>
        </section>
    </aside>
</div>

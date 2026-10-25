<?php

/** @var yii\web\View $this */
/** @var common\models\Course $course */
/** @var common\models\SkillActivity|null $activity */
/** @var array|null $activityView */
/** @var string $level */
/** @var string[] $levels */
/** @var array $levelOptions */
/** @var string $skill */
/** @var array $skillMeta */
/** @var string|null $generationError */
/** @var array|null $navigation */
/** @var array|null $latestAttempt */
/** @var array $topicOptions */
/** @var string $selectedTopic */
/** @var frontend\models\form\ReadingAttemptForm|null $readingAttemptModel */
/** @var frontend\models\form\ReadingGenerationForm|null $readingGenerationModel */
/** @var frontend\models\form\ListeningAttemptForm|null $listeningAttemptModel */
/** @var frontend\models\form\ListeningGenerationForm|null $listeningGenerationModel */
/** @var frontend\models\form\WritingAttemptForm|null $writingAttemptModel */
/** @var frontend\models\form\WritingGenerationForm|null $writingGenerationModel */
/** @var frontend\models\form\SpeakingAttemptForm|null $speakingAttemptModel */
/** @var frontend\models\form\SpeakingGenerationForm|null $speakingGenerationModel */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', '{skill} practice: {course}', [
    'skill'  => $skillMeta['label'],
    'course' => $course->getLocalizedTitle(),
]);
?>

<main class="practice-page">
    <div class="practice-shell practice-skill-shell">
        <div class="practice-toolbar">
            <a href="<?= Url::to(['/practice/index', 'course_id' => $course->id]) ?>" class="practice-back-link">
                <span class="material-symbols-outlined notranslate" translate="no">arrow_back</span>
                <?= Html::encode(Yii::t('app', 'All skills')) ?>
            </a>

            <?= Html::beginForm(['/practice/skill'], 'get', ['class' => 'practice-level-form']) ?>
                <?= Html::hiddenInput('skill', $skill) ?>
                <?= Html::hiddenInput('course_id', $course->id) ?>
                <label for="practice-level" class="practice-field-label">
                    <?= Html::encode(Yii::t('app', 'CEFR level')) ?>
                </label>
                <?= Html::dropDownList(
                    'level',
                    $level,
                    $levelOptions,
                    [
                        'id'    => 'practice-level',
                        'class' => 'practice-level-select js-auto-submit',
                    ]
                ) ?>
            <?= Html::endForm() ?>
        </div>

        <section class="practice-skill-heading">
            <span class="practice-skill-icon <?= Html::encode($skillMeta['className']) ?>">
                <span class="material-symbols-outlined notranslate" translate="no"><?= Html::encode($skillMeta['icon']) ?></span>
            </span>
            <div>
                <h1 class="practice-skill-title">
                    <?= Html::encode($skillMeta['label']) ?>
                </h1>
                <p class="practice-skill-description"><?= Html::encode($skillMeta['description']) ?></p>
            </div>
        </section>

        <?php if ($activity === null): ?>
            <section class="practice-empty">
                <span class="practice-empty-icon material-symbols-outlined notranslate" translate="no">inventory_2</span>
                <h2 class="practice-empty-title">
                    <?= Html::encode(Yii::t('app', 'No activities are available at this level yet.')) ?>
                </h2>
                <p class="practice-empty-description">
                    <?= Html::encode($generationError ?: Yii::t('app', 'Choose another CEFR level or return to the four-skill dashboard.')) ?>
                </p>
            </section>
        <?php else: ?>
            <section class="practice-activity-card">
                <header class="practice-activity-header">
                    <div>
                        <span class="practice-activity-type">
                            <?= Html::encode($activityView['activityTypeLabel']) ?>
                        </span>
                        <h2 class="practice-activity-title">
                            <?= Html::encode($activityView['title']) ?>
                        </h2>
                        <p class="practice-activity-description"><?= Html::encode($activityView['instruction']) ?></p>
                    </div>
                    <span class="practice-saved-badge">
                        <span class="material-symbols-outlined notranslate" translate="no">bookmark_added</span>
                        <?php if ($navigation !== null): ?>
                            <?= Html::encode(Yii::t('app', 'Activity {position} of {total}', [
                                'position' => $navigation['position'],
                                'total'    => $navigation['total'],
                            ])) ?>
                        <?php else: ?>
                            <?= Html::encode(Yii::t('app', 'Position saved')) ?>
                        <?php endif; ?>
                    </span>
                </header>

                <div class="practice-activity-body">
                    <?php if ($skill === 'reading'): ?>
                        <?= $this->render('_reading_activity', [
                            'activity'      => $activity,
                            'activityView'  => $activityView,
                            'course'        => $course,
                            'level'         => $level,
                            'navigation'    => $navigation,
                            'latestAttempt' => $latestAttempt,
                            'topicOptions'  => $topicOptions,
                            'selectedTopic' => $selectedTopic,
                            'attemptModel'   => $readingAttemptModel,
                            'generationModel' => $readingGenerationModel,
                        ]) ?>
                    <?php elseif ($skill === 'listening'): ?>
                        <?= $this->render('_listening_activity', [
                            'activity'        => $activity,
                            'activityView'    => $activityView,
                            'course'          => $course,
                            'level'           => $level,
                            'navigation'      => $navigation,
                            'latestAttempt'   => $latestAttempt,
                            'topicOptions'    => $topicOptions,
                            'selectedTopic'   => $selectedTopic,
                            'attemptModel'    => $listeningAttemptModel,
                            'generationModel' => $listeningGenerationModel,
                        ]) ?>
                    <?php elseif ($skill === 'writing'): ?>
                        <?= $this->render('_writing_activity', [
                            'activity'        => $activity,
                            'activityView'    => $activityView,
                            'course'          => $course,
                            'level'           => $level,
                            'navigation'      => $navigation,
                            'latestAttempt'   => $latestAttempt,
                            'topicOptions'    => $topicOptions,
                            'selectedTopic'   => $selectedTopic,
                            'attemptModel'    => $writingAttemptModel,
                            'generationModel' => $writingGenerationModel,
                        ]) ?>
                    <?php elseif ($skill === 'speaking'): ?>
                        <?= $this->render('_speaking_activity', [
                            'activity' => $activity,
                            'activityView' => $activityView,
                            'course' => $course,
                            'level' => $level,
                            'navigation' => $navigation,
                            'latestAttempt' => $latestAttempt,
                            'topicOptions' => $topicOptions,
                            'selectedTopic' => $selectedTopic,
                            'attemptModel' => $speakingAttemptModel,
                            'generationModel' => $speakingGenerationModel,
                        ]) ?>
                    <?php else: ?>
                        <?php if ($activityView['sourceText'] !== ''): ?>
                            <div class="practice-source-text">
                                <?= Html::encode($activityView['sourceText']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($activityView['prompt'] !== ''): ?>
                            <div class="practice-source-text">
                                <?= Html::encode($activityView['prompt']) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($activityView['focusWords']): ?>
                            <div class="practice-focus-block">
                                <p class="practice-field-label">
                                    <?= Html::encode(Yii::t('app', 'Focus words')) ?>
                                </p>
                                <div class="practice-chip-list">
                                    <?php foreach ($activityView['focusWords'] as $word): ?>
                                        <span class="practice-word-chip"><?= Html::encode($word) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($activityView['questions']): ?>
                            <div class="practice-question-preview-list">
                                <?php foreach ($activityView['questions'] as $questionIndex => $question): ?>
                                    <div class="practice-question-preview">
                                        <strong><?= (int)$questionIndex + 1 ?>. <?= Html::encode($question['prompt']) ?></strong>
                                        <div class="practice-chip-list">
                                            <?php foreach ($question['options'] as $option): ?>
                                                <span class="practice-option-preview"><?= Html::encode($option) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="practice-foundation-note">
                            <span class="material-symbols-outlined notranslate" translate="no">construction</span>
                            <p>
                                <?= Html::encode(Yii::t('app', 'This sample verifies shared navigation and persisted progress. The complete exercise interaction will be added on its scheduled implementation day.')) ?>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>

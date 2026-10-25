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

<main class="practice-page practice-skill-page practice-skill-page--<?= Html::encode($skill) ?>">
    <div class="practice-shell practice-skill-shell practice-workspace-shell">
        <div class="practice-workspace-toolbar">
            <nav class="practice-workspace-breadcrumb" aria-label="<?= Html::encode(Yii::t('app', 'Practice skills')) ?>">
                <a href="<?= Url::to(['/practice/index', 'course_id' => $course->id]) ?>">
                    <?= Html::encode(Yii::t('app', 'Practice skills')) ?>
                </a>
                <span class="material-symbols-outlined notranslate" translate="no">chevron_right</span>
                <?= Html::beginForm(['/practice/skill'], 'get', ['class' => 'practice-workspace-level-form']) ?>
                    <?= Html::hiddenInput('skill', $skill) ?>
                    <?= Html::hiddenInput('course_id', $course->id) ?>
                    <span><?= Html::encode($skillMeta['label']) ?> ·</span>
                    <label for="practice-level" class="visually-hidden"><?= Html::encode(Yii::t('app', 'CEFR level')) ?></label>
                    <?= Html::dropDownList('level', $level, $levelOptions, [
                        'id' => 'practice-level',
                        'class' => 'js-auto-submit',
                        'aria-label' => Yii::t('app', 'CEFR level'),
                    ]) ?>
                <?= Html::endForm() ?>
                <?php if ($navigation !== null): ?>
                    <span class="practice-workspace-count">
                        <?= Html::encode(Yii::t('app', 'Activity {position} of {total}', [
                            'position' => $navigation['position'],
                            'total' => $navigation['total'],
                        ])) ?>
                    </span>
                <?php endif; ?>
            </nav>

            <?php if ($navigation !== null): ?>
                <div class="practice-workspace-nav" aria-label="<?= Html::encode(Yii::t('app', 'Activity navigation')) ?>">
                    <?php foreach ([
                        ['route' => $navigation['previousRoute'], 'label' => Yii::t('app', 'Previous'), 'icon' => 'chevron_left', 'reverse' => false],
                        ['route' => $navigation['nextRoute'], 'label' => Yii::t('app', 'Next'), 'icon' => 'chevron_right', 'reverse' => true],
                    ] as $item): ?>
                        <?php $tag = $item['route'] === null ? 'span' : 'a'; ?>
                        <<?= $tag ?>
                            class="practice-workspace-nav-button<?= $item['route'] === null ? ' is-disabled' : '' ?>"
                            <?php if ($item['route'] !== null): ?>href="<?= Url::to($item['route']) ?>"<?php endif; ?>
                        >
                            <?php if (!$item['reverse']): ?><span class="material-symbols-outlined notranslate" translate="no"><?= $item['icon'] ?></span><?php endif; ?>
                            <?= Html::encode($item['label']) ?>
                            <?php if ($item['reverse']): ?><span class="material-symbols-outlined notranslate" translate="no"><?= $item['icon'] ?></span><?php endif; ?>
                        </<?= $tag ?>>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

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
            <section class="practice-activity-card practice-workspace-activity">
                <div class="practice-activity-body practice-workspace-body">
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

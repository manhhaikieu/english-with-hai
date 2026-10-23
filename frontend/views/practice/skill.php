<?php

/** @var yii\web\View $this */
/** @var common\models\Course $course */
/** @var common\models\SkillActivity|null $activity */
/** @var array|null $activityView */
/** @var string $level */
/** @var string[] $levels */
/** @var string $skill */
/** @var array $skillMeta */
/** @var string|null $generationError */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', '{skill} practice: {course}', [
    'skill'  => $skillMeta['label'],
    'course' => $course->getLocalizedTitle(),
]);
?>

<main class="practice-page">
    <div class="practice-shell mx-auto px-4 md:px-6 py-7 md:py-10">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <a href="<?= Url::to(['/practice/index', 'course_id' => $course->id]) ?>" class="practice-back-link">
                <span class="material-symbols-outlined notranslate" translate="no">arrow_back</span>
                <?= Html::encode(Yii::t('app', 'All skills')) ?>
            </a>

            <?= Html::beginForm(['/practice/skill'], 'get', ['class' => 'practice-level-form']) ?>
                <?= Html::hiddenInput('skill', $skill) ?>
                <?= Html::hiddenInput('course_id', $course->id) ?>
                <label for="practice-level" class="text-xs font-bold uppercase tracking-wider text-text-muted">
                    <?= Html::encode(Yii::t('app', 'CEFR level')) ?>
                </label>
                <?= Html::dropDownList(
                    'level',
                    $level,
                    array_combine($levels, $levels),
                    [
                        'id'       => 'practice-level',
                        'class'    => 'practice-level-select',
                        'onchange' => 'this.form.submit()',
                    ]
                ) ?>
            <?= Html::endForm() ?>
        </div>

        <section class="practice-skill-heading mt-7">
            <span class="practice-skill-icon <?= Html::encode($skillMeta['className']) ?>">
                <span class="material-symbols-outlined notranslate" translate="no"><?= Html::encode($skillMeta['icon']) ?></span>
            </span>
            <div>
                <p class="text-sm font-bold uppercase tracking-wider text-primary">
                    <?= Html::encode($course->getLocalizedTitle()) ?> · <?= Html::encode($level) ?>
                </p>
                <h1 class="mt-1 text-3xl md:text-4xl font-bold text-on-surface">
                    <?= Html::encode($skillMeta['label']) ?>
                </h1>
                <p class="mt-2 text-text-muted"><?= Html::encode($skillMeta['description']) ?></p>
            </div>
        </section>

        <?php if ($activity === null): ?>
            <section class="practice-empty mt-8 text-center">
                <span class="material-symbols-outlined notranslate text-5xl text-primary" translate="no">inventory_2</span>
                <h2 class="mt-4 text-2xl font-bold text-on-surface">
                    <?= Html::encode(Yii::t('app', 'No activities are available at this level yet.')) ?>
                </h2>
                <p class="mt-2 text-text-muted">
                    <?= Html::encode($generationError ?: Yii::t('app', 'Choose another CEFR level or return to the four-skill dashboard.')) ?>
                </p>
            </section>
        <?php else: ?>
            <section class="practice-activity-card mt-8">
                <header class="practice-activity-header">
                    <div>
                        <span class="practice-activity-type">
                            <?= Html::encode(str_replace('_', ' ', $activity->activity_type)) ?>
                        </span>
                        <h2 class="mt-3 text-2xl md:text-3xl font-bold text-on-surface">
                            <?= Html::encode($activityView['title']) ?>
                        </h2>
                        <p class="mt-2 text-text-muted"><?= Html::encode($activityView['instruction']) ?></p>
                    </div>
                    <span class="practice-saved-badge">
                        <span class="material-symbols-outlined notranslate" translate="no">bookmark_added</span>
                        <?= Html::encode(Yii::t('app', 'Position saved')) ?>
                    </span>
                </header>

                <div class="practice-activity-body">
                    <?php if ($activityView['passage'] !== ''): ?>
                        <div class="practice-reading-passage">
                            <?= nl2br(Html::encode($activityView['passage'])) ?>
                        </div>
                    <?php endif; ?>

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

                    <?php if ($skill === 'listening'): ?>
                        <div class="practice-placeholder-panel">
                            <span class="material-symbols-outlined notranslate" translate="no">graphic_eq</span>
                            <div>
                                <strong><?= Html::encode(Yii::t('app', 'Listening player is ready for Day 3 integration.')) ?></strong>
                                <p><?= Html::encode(Yii::t('app', 'The transcript stays hidden until the learner submits an answer.')) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($activityView['focusWords']): ?>
                        <div class="mt-6">
                            <p class="text-xs font-bold uppercase tracking-widest text-text-muted">
                                <?= Html::encode(Yii::t('app', 'Focus words')) ?>
                            </p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <?php foreach ($activityView['focusWords'] as $word): ?>
                                    <span class="practice-word-chip"><?= Html::encode($word) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($activityView['questions']): ?>
                        <div class="mt-7 space-y-4">
                            <?php foreach ($activityView['questions'] as $questionIndex => $question): ?>
                                <div class="practice-question-preview">
                                    <strong><?= (int)$questionIndex + 1 ?>. <?= Html::encode($question['prompt']) ?></strong>
                                    <div class="mt-3 flex flex-wrap gap-2">
                                        <?php foreach ($question['options'] as $option): ?>
                                            <span class="practice-option-preview"><?= Html::encode($option) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="practice-foundation-note mt-7">
                        <span class="material-symbols-outlined notranslate" translate="no">construction</span>
                        <p>
                            <?= Html::encode(Yii::t('app', 'This sample verifies shared navigation and persisted progress. The complete exercise interaction will be added on its scheduled implementation day.')) ?>
                        </p>
                    </div>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>

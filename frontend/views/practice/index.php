<?php

/** @var yii\web\View $this */
/** @var common\models\Course[] $courses */
/** @var array $courseOptions */
/** @var common\models\Course|null $selectedCourse */
/** @var array $skillCards */
/** @var string[] $levels */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Practice all four English skills');
$levelOptions = array_combine($levels, $levels);
?>

<main class="practice-page">
    <div class="practice-shell mx-auto px-4 md:px-6 py-8 md:py-12">
        <section class="practice-hero flex flex-col gap-6 lg:flex-row lg:items-end lg:justify-between">
            <div class="max-w-3xl">
                <span class="practice-eyebrow">
                    <span class="material-symbols-outlined notranslate" translate="no">auto_awesome</span>
                    <?= Html::encode(Yii::t('app', 'Four-skill practice')) ?>
                </span>
                <h1 class="mt-4 font-display-xl text-3xl md:text-5xl font-bold text-on-surface tracking-tight">
                    <?= Html::encode(Yii::t('app', 'Build balanced English skills every day')) ?>
                </h1>
                <p class="mt-3 text-base md:text-lg text-text-muted max-w-2xl">
                    <?= Html::encode(Yii::t('app', 'Choose one skill, continue from your saved position, and keep every result in one learning journey.')) ?>
                </p>
            </div>

            <?php if ($courses): ?>
                <?= Html::beginForm(['/practice/index'], 'get', ['class' => 'practice-course-form']) ?>
                    <label for="practice-course" class="block text-xs font-bold uppercase tracking-widest text-text-muted mb-2">
                        <?= Html::encode(Yii::t('app', 'Current course')) ?>
                    </label>
                    <?= Html::dropDownList(
                        'course_id',
                        $selectedCourse ? $selectedCourse->id : null,
                        $courseOptions,
                        [
                            'id'       => 'practice-course',
                            'class'    => 'practice-course-select',
                            'onchange' => 'this.form.submit()',
                        ]
                    ) ?>
                <?= Html::endForm() ?>
            <?php endif; ?>
        </section>

        <?php if (!$selectedCourse): ?>
            <section class="practice-empty mt-10 text-center">
                <span class="material-symbols-outlined notranslate text-5xl text-primary" translate="no">school</span>
                <h2 class="mt-4 text-2xl font-bold text-on-surface">
                    <?= Html::encode(Yii::t('app', 'Choose a course before starting skill practice.')) ?>
                </h2>
                <p class="mt-2 text-text-muted">
                    <?= Html::encode(Yii::t('app', 'Your four-skill progress will be saved separately for each enrolled course.')) ?>
                </p>
                <a href="<?= Url::to(['/course/index']) ?>" class="practice-primary-button mt-6">
                    <?= Html::encode(Yii::t('app', 'Explore courses')) ?>
                    <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
                </a>
            </section>
        <?php else: ?>
            <section class="mt-9">
                <div class="flex flex-col gap-1 md:flex-row md:items-center md:justify-between">
                    <div>
                        <p class="text-sm font-bold text-primary uppercase tracking-wider">
                            <?= Html::encode($selectedCourse->getLocalizedTitle()) ?>
                        </p>
                        <h2 class="mt-1 text-2xl md:text-3xl font-bold text-on-surface">
                            <?= Html::encode(Yii::t('app', 'What would you like to practice?')) ?>
                        </h2>
                    </div>
                    <p class="mt-2 md:mt-0 text-sm text-text-muted">
                        <?= Html::encode(Yii::t('app', 'Your current activity is restored automatically.')) ?>
                    </p>
                </div>

                <div class="practice-skill-grid mt-6">
                    <?php foreach ($skillCards as $card): ?>
                        <?php
                        $cardClasses = 'practice-skill-card ' . $card['className'];
                        $levelSelectId = 'practice-level-' . $card['skill'];
                        ?>
                        <article class="<?= Html::encode($cardClasses) ?>">
                            <div class="practice-skill-card-header">
                                <span class="practice-skill-icon">
                                    <span class="material-symbols-outlined notranslate" translate="no"><?= Html::encode($card['icon']) ?></span>
                                </span>
                                <span class="practice-level-badge">
                                    <?= Html::encode(Yii::t('app', 'Current level: {level}', ['level' => $card['level']])) ?>
                                </span>
                            </div>
                            <h3 class="mt-6 text-2xl font-bold text-on-surface">
                                <?= Html::encode($card['label']) ?>
                            </h3>
                            <p class="mt-2 min-h-[72px] text-text-muted">
                                <?= Html::encode($card['description']) ?>
                            </p>

                            <div class="practice-card-stats mt-6">
                                <div>
                                    <strong><?= (int)$card['activityCount'] ?></strong>
                                    <span><?= Html::encode(Yii::t('app', 'Activities')) ?></span>
                                </div>
                                <div>
                                    <strong><?= (int)$card['attemptCount'] ?></strong>
                                    <span><?= Html::encode(Yii::t('app', 'Attempts')) ?></span>
                                </div>
                                <div>
                                    <strong><?= $card['lastScore'] === null ? '—' : (int)$card['lastScore'] ?></strong>
                                    <span><?= Html::encode(Yii::t('app', 'Latest score')) ?></span>
                                </div>
                            </div>

                            <?= Html::beginForm(['/practice/select-level'], 'post', [
                                'class' => 'practice-level-picker mt-6',
                            ]) ?>
                                <?= Html::hiddenInput('course_id', $card['courseId']) ?>
                                <?= Html::hiddenInput('skill', $card['skill']) ?>
                                <label for="<?= Html::encode($levelSelectId) ?>">
                                    <?= Html::encode(Yii::t('app', 'Choose your level')) ?>
                                </label>
                                <?= Html::dropDownList('level', $card['level'], $levelOptions, [
                                    'id'    => $levelSelectId,
                                    'class' => 'practice-card-level-select',
                                ]) ?>
                                <button type="submit" class="practice-card-action">
                                    <?= Html::encode(Yii::t('app', 'Start selected level')) ?>
                                    <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
                                </button>
                            <?= Html::endForm() ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
</main>

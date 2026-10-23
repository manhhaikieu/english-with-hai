<?php

/** @var yii\web\View $this */
/** @var common\models\Course[] $courses */
/** @var array $courseOptions */
/** @var common\models\Course|null $selectedCourse */
/** @var array $skillCards */
/** @var string[] $levels */
/** @var array $levelOptions */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Practice all four English skills');
?>

<main class="practice-page">
    <div class="practice-shell">
        <section class="practice-hero">
            <div class="practice-hero-copy">
                <span class="practice-eyebrow">
                    <span class="material-symbols-outlined notranslate" translate="no">auto_awesome</span>
                    <?= Html::encode(Yii::t('app', 'Four-skill practice')) ?>
                </span>
                <h1 class="practice-page-title">
                    <?= Html::encode(Yii::t('app', 'Build balanced English skills every day')) ?>
                </h1>
                <p class="practice-page-description">
                    <?= Html::encode(Yii::t('app', 'Choose one skill, continue from your saved position, and keep every result in one learning journey.')) ?>
                </p>
            </div>

            <?php if ($courses): ?>
                <?= Html::beginForm(['/practice/index'], 'get', ['class' => 'practice-course-form']) ?>
                    <label for="practice-course" class="practice-field-label">
                        <?= Html::encode(Yii::t('app', 'Current course')) ?>
                    </label>
                    <?= Html::dropDownList(
                        'course_id',
                        $selectedCourse ? $selectedCourse->id : null,
                        $courseOptions,
                        [
                            'id'    => 'practice-course',
                            'class' => 'practice-course-select js-auto-submit',
                        ]
                    ) ?>
                <?= Html::endForm() ?>
            <?php endif; ?>
        </section>

        <?php if (!$selectedCourse): ?>
            <section class="practice-empty">
                <span class="practice-empty-icon material-symbols-outlined notranslate" translate="no">school</span>
                <h2 class="practice-empty-title">
                    <?= Html::encode(Yii::t('app', 'Choose a course before starting skill practice.')) ?>
                </h2>
                <p class="practice-empty-description">
                    <?= Html::encode(Yii::t('app', 'Your four-skill progress will be saved separately for each enrolled course.')) ?>
                </p>
                <a href="<?= Url::to(['/course/index']) ?>" class="practice-primary-button">
                    <?= Html::encode(Yii::t('app', 'Explore courses')) ?>
                    <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
                </a>
            </section>
        <?php else: ?>
            <section class="practice-skill-section">
                <div class="practice-section-heading">
                    <div>
                        <p class="practice-section-eyebrow">
                            <?= Html::encode($selectedCourse->getLocalizedTitle()) ?>
                        </p>
                        <h2 class="practice-section-title">
                            <?= Html::encode(Yii::t('app', 'What would you like to practice?')) ?>
                        </h2>
                    </div>
                    <p class="practice-section-note">
                        <?= Html::encode(Yii::t('app', 'Your current activity is restored automatically.')) ?>
                    </p>
                </div>

                <div class="practice-skill-grid">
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
                            <h3 class="practice-card-title">
                                <?= Html::encode($card['label']) ?>
                            </h3>
                            <p class="practice-card-description">
                                <?= Html::encode($card['description']) ?>
                            </p>

                            <div class="practice-card-stats">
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
                                'class' => 'practice-level-picker',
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

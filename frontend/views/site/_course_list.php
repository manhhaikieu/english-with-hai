<?php

/** @var yii\web\View $this */
/** @var array $courseStats */

use yii\helpers\Html;
use yii\helpers\Url;
?>

<section class="home-course-section">
    <div class="home-section-heading home-course-heading">
        <div>
            <p class="home-eyebrow"><?= Html::encode(Yii::t('app', 'Vocabulary')) ?></p>
            <h2><?= Html::encode(Yii::t('app', 'Review by course')) ?></h2>
        </div>
        <?php if ($courseStats): ?>
            <div class="home-level-legend" aria-label="<?= Html::encode(Yii::t('app', 'Vocabulary levels')) ?>">
                <?php foreach ([
                    1 => Yii::t('app', 'Level 1 · new'),
                    2 => Yii::t('app', 'Level 2 · faint memory'),
                    3 => Yii::t('app', 'Level 3 · basic recall'),
                    4 => Yii::t('app', 'Level 4 · strong recall'),
                    5 => Yii::t('app', 'Level 5 · mastered'),
                ] as $level => $label): ?>
                    <span><i class="is-level-<?= $level ?>"></i><?= Html::encode($label) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$courseStats): ?>
        <div class="home-empty-card">
            <span class="material-symbols-outlined notranslate" translate="no">school</span>
            <div>
                <h3><?= Html::encode(Yii::t('app', 'You have not enrolled in any courses yet')) ?></h3>
                <p><?= Html::encode(Yii::t('app', 'Choose a course to begin your vocabulary journey!')) ?></p>
            </div>
            <a href="<?= Url::to(['/course/index']) ?>" class="home-secondary-button">
                <?= Html::encode(Yii::t('app', 'Explore courses')) ?>
            </a>
        </div>
    <?php else: ?>
        <div class="home-course-list">
            <?php foreach ($courseStats as $stat): ?>
                <?php
                $course = $stat['course'];
                $levels = $stat['levels'];
                $dueCount = (int)$stat['dueCount'];
                $learnedCount = array_sum($levels);
                $totalWordCount = (int)$stat['totalWordCount'];
                $levelTotal = max(1, $learnedCount);
                $learnedLabel = Yii::t('app', '{learned} / {total} words learned', [
                    'learned' => Yii::$app->formatter->asInteger($learnedCount),
                    'total' => Yii::$app->formatter->asInteger($totalWordCount),
                ]);
                $actionLabel = $dueCount > 0
                    ? Yii::t('app', 'Review now')
                    : Yii::t('app', 'Learn more new words');
                ?>
                <article class="home-course-row">
                    <div class="home-course-name">
                        <h3><?= Html::encode($course->localizedTitle) ?></h3>
                        <span><?= Html::encode($learnedLabel) ?></span>
                    </div>

                    <div class="home-course-progress">
                        <div class="home-course-progress-bar" aria-label="<?= Html::encode(Yii::t('app', 'Vocabulary progress')) ?>">
                            <?php for ($level = 1; $level <= 5; $level++): ?>
                                <?php $count = (int)($levels[$level] ?? 0); ?>
                                <?php if ($count > 0): ?>
                                    <i class="is-level-<?= $level ?>" style="width: <?= ($count / $levelTotal) * 100 ?>%"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                        <div class="home-course-level-counts">
                            <?php for ($level = 1; $level <= 5; $level++): ?>
                                <span><i class="is-level-<?= $level ?>"></i><?= (int)($levels[$level] ?? 0) ?></span>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <span class="home-due-badge"><?= Html::encode(Yii::t('app', '{count} due', ['count' => $dueCount])) ?></span>
                    <a href="<?= Url::to(['/lesson/index', 'course_id' => (int)$course->id]) ?>" class="home-secondary-button">
                        <?= Html::encode($actionLabel) ?>
                    </a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

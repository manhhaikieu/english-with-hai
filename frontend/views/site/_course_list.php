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
                    1 => Yii::t('app', '1 · newly learned'),
                    2 => '2',
                    3 => '3',
                    4 => '4',
                    5 => Yii::t('app', '5 · mastered'),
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
                $maxLevelCount = max(1, max($levels));
                $levelDetails = [
                    1 => [
                        'name' => Yii::t('app', 'Newly learned'),
                        'description' => Yii::t('app', 'New or recently forgotten words that need another review soon.'),
                    ],
                    2 => [
                        'name' => Yii::t('app', 'Faint memory'),
                        'description' => Yii::t('app', 'Words you can recognize, but the memory is not stable yet.'),
                    ],
                    3 => [
                        'name' => Yii::t('app', 'Basic recall'),
                        'description' => Yii::t('app', 'Words you can recall and should reinforce periodically.'),
                    ],
                    4 => [
                        'name' => Yii::t('app', 'Strong recall'),
                        'description' => Yii::t('app', 'Words remembered well with a longer interval before the next review.'),
                    ],
                    5 => [
                        'name' => Yii::t('app', 'Mastered vocabulary'),
                        'description' => Yii::t('app', 'Words firmly retained in long-term memory and reviewed less often.'),
                    ],
                ];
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
                        <div class="home-course-column-chart" aria-label="<?= Html::encode(Yii::t('app', 'Vocabulary progress')) ?>">
                            <?php for ($level = 1; $level <= 5; $level++): ?>
                                <?php $count = (int)($levels[$level] ?? 0); ?>
                                <?php $height = $count > 0 ? max(10, (int)round(($count / $maxLevelCount) * 100)) : 0; ?>
                                <span
                                    class="home-course-column"
                                    tabindex="0"
                                    aria-label="<?= Html::encode(Yii::t('app', 'Level {level}: {count} words', [
                                        'level' => $level,
                                        'count' => $count,
                                    ])) ?>"
                                >
                                    <i class="home-course-column-track" style="--column-height: <?= $height ?>%">
                                        <strong><?= Html::encode(Yii::t('app', '{count} words', ['count' => $count])) ?></strong>
                                        <b class="is-level-<?= $level ?>" style="height: <?= $height ?>%"></b>
                                    </i>
                                    <small><?= $level ?></small>
                                    <span class="home-course-column-tooltip" role="tooltip">
                                        <b><?= Html::encode(Yii::t('app', 'Level {level} · {name}', [
                                            'level' => $level,
                                            'name' => $levelDetails[$level]['name'],
                                        ])) ?></b>
                                        <em><?= Html::encode(Yii::t('app', '{count} words', ['count' => $count])) ?></em>
                                        <span><?= Html::encode($levelDetails[$level]['description']) ?></span>
                                    </span>
                                </span>
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="home-course-review-action">
                        <div class="home-course-review-summary">
                            <span><?= Html::encode(Yii::t('app', 'Ready to review')) ?></span>
                            <strong><?= Html::encode(Yii::t('app', '{count} words', ['count' => $dueCount])) ?></strong>
                        </div>
                        <a href="<?= Url::to(['/lesson/index', 'course_id' => (int)$course->id]) ?>" class="home-primary-button">
                            <span class="material-symbols-outlined notranslate" translate="no"><?= $dueCount > 0 ? 'bolt' : 'menu_book' ?></span>
                            <?= Html::encode($actionLabel) ?>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

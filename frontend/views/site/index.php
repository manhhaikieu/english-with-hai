<?php

/** @var yii\web\View $this */
/** @var array $courseStats */
/** @var int $totalLearnedWords */
/** @var int $streakDays */
/** @var common\models\Course|null $selectedCourse */
/** @var string $selectedLevel */
/** @var array $levelOptions */
/** @var array $personalization */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Home') . ' - EnglishWithHai';

$totalDue = 0;
$reviewCourse = null;
foreach ($courseStats as $stat) {
    $totalDue += (int)$stat['dueCount'];
    if ($reviewCourse === null && (int)$stat['dueCount'] > 0) {
        $reviewCourse = $stat['course'];
    }
}
if ($reviewCourse === null && $courseStats) {
    $firstStat = reset($courseStats);
    $reviewCourse = $firstStat['course'];
}

$sessionWordCount = $totalDue;
$studyUrl = $totalDue > 0
    ? Url::to(['/lesson/index', 'all_due' => 1])
    : ($reviewCourse === null
        ? Url::to(['/course/index'])
        : Url::to(['/lesson/index', 'course_id' => (int)$reviewCourse->id]));
$historyUrl = $selectedCourse === null
    ? Url::to(['/practice/history'])
    : Url::to([
        '/practice/history',
        'course_id' => (int)$selectedCourse->id,
        'level' => $selectedLevel,
    ]);
?>

<main
    class="home-dashboard"
    data-golden-time-count="<?= $totalDue ?>"
    data-golden-time-url="<?= Html::encode($studyUrl) ?>"
>
    <div class="home-dashboard-shell">
        <header class="home-dashboard-heading">
            <div>
                <p class="home-eyebrow"><?= Html::encode(Yii::t('app', 'Learning overview')) ?></p>
                <h1><?= Html::encode(Yii::t('app', 'Welcome back')) ?></h1>
            </div>

            <?php if ($selectedCourse !== null): ?>
                <div class="home-dashboard-controls">
                    <?= Html::beginForm(['/site/index'], 'get', ['class' => 'learner-level-form']) ?>
                        <?= Html::hiddenInput('course_id', (int)$selectedCourse->id) ?>
                        <label for="learner-dashboard-level"><?= Html::encode(Yii::t('app', 'Current level')) ?></label>
                        <?= Html::dropDownList(
                            'level',
                            $selectedLevel,
                            $levelOptions,
                            [
                                'id' => 'learner-dashboard-level',
                                'class' => 'learner-level-select js-auto-submit',
                            ]
                        ) ?>
                    <?= Html::endForm() ?>
                    <a class="learner-history-link" href="<?= $historyUrl ?>">
                        <span class="material-symbols-outlined notranslate" translate="no">history</span>
                        <?= Html::encode(Yii::t('app', 'View attempt history')) ?>
                    </a>
                </div>
            <?php endif; ?>
        </header>

        <section class="home-hero-grid" id="golden-time">
            <article class="home-golden-card">
                <div class="home-golden-copy">
                    <span class="home-pill">
                        <span class="material-symbols-outlined notranslate" translate="no">bolt</span>
                        <?= Html::encode(Yii::t('app', 'Golden Time')) ?>
                    </span>
                    <h2><?= Html::encode(Yii::t('app', '{count} words are ready to review', ['count' => $totalDue])) ?></h2>
                    <p><?= Html::encode(Yii::t('app', 'Review at the right time to remember longer. The session contains every word currently due.')) ?></p>
                    <a href="<?= $studyUrl ?>" class="home-primary-button">
                        <span class="material-symbols-outlined notranslate" translate="no">bolt</span>
                        <?= Html::encode($totalDue > 0
                            ? Yii::t('app', 'Start a {count}-word session', ['count' => $sessionWordCount])
                            : Yii::t('app', 'Learn new words')) ?>
                    </a>
                </div>

                <div class="home-due-list" aria-label="<?= Html::encode(Yii::t('app', 'Words due by course')) ?>">
                    <?php if (!$courseStats): ?>
                        <div class="home-due-empty">
                            <span class="material-symbols-outlined notranslate" translate="no">school</span>
                            <p><?= Html::encode(Yii::t('app', 'Enroll in a course to start your first review session.')) ?></p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($courseStats as $stat): ?>
                            <a href="<?= Url::to(['/lesson/index', 'course_id' => (int)$stat['course']->id]) ?>">
                                <span><?= Html::encode($stat['course']->localizedTitle) ?></span>
                                <strong><?= Html::encode(Yii::t('app', '{count} words', ['count' => (int)$stat['dueCount']])) ?></strong>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </article>

            <aside class="home-achievement-card">
                <div class="home-achievement-row">
                    <span class="home-achievement-icon is-streak material-symbols-outlined notranslate" translate="no">local_fire_department</span>
                    <div>
                        <p><strong><?= (int)$streakDays ?></strong> <?= Html::encode(Yii::t('app', 'consecutive days')) ?></p>
                        <span><?= Html::encode(Yii::t('app', 'Come back tomorrow to keep your streak.')) ?></span>
                    </div>
                </div>
                <div class="home-achievement-row">
                    <span class="home-achievement-icon is-learned material-symbols-outlined notranslate" translate="no">menu_book</span>
                    <div>
                        <p><strong><?= (int)$totalLearnedWords ?></strong> <?= Html::encode(Yii::t('app', 'words learned')) ?></p>
                        <span><?= Html::encode(Yii::t('app', 'Across {count} enrolled courses.', ['count' => count($courseStats)])) ?></span>
                    </div>
                </div>
            </aside>
        </section>

        <?php if ($selectedCourse !== null && !empty($personalization['recommendation'])): ?>
            <?= $this->render('/practice/_learner_recommendation', [
                'recommendation' => $personalization['recommendation'],
                'selectedCourse' => $selectedCourse,
            ]) ?>
        <?php endif; ?>

        <?php if ($selectedCourse !== null): ?>
            <?= $this->render('/practice/_learner_dashboard', [
                'personalization' => $personalization,
                'selectedCourse' => $selectedCourse,
                'selectedLevel' => $selectedLevel,
                'levelOptions' => $levelOptions,
            ]) ?>
        <?php endif; ?>

        <?= $this->render('_course_list', ['courseStats' => $courseStats]) ?>
    </div>
</main>

<nav class="home-mobile-nav" aria-label="<?= Html::encode(Yii::t('app', 'Main navigation')) ?>">
    <a class="is-active" href="<?= Url::to(['/site/index']) ?>">
        <span class="material-symbols-outlined notranslate" translate="no">home</span>
        <span><?= Html::encode(Yii::t('app', 'Home')) ?></span>
    </a>
    <a href="<?= Url::to(['/course/index']) ?>">
        <span class="material-symbols-outlined notranslate" translate="no">school</span>
        <span><?= Html::encode(Yii::t('app', 'Courses')) ?></span>
    </a>
    <a href="<?= Url::to(['/practice/index']) ?>">
        <span class="material-symbols-outlined notranslate" translate="no">fitness_center</span>
        <span><?= Html::encode(Yii::t('app', 'Practice')) ?></span>
    </a>
    <a href="<?= $historyUrl ?>">
        <span class="material-symbols-outlined notranslate" translate="no">history</span>
        <span><?= Html::encode(Yii::t('app', 'History')) ?></span>
    </a>
</nav>

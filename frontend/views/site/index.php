<?php

/** @var yii\web\View $this */
/** @var array $courseStats */
/** @var int $totalLearnedWords */
/** @var int $streakDays */
/** @var common\models\Course|null $selectedCourse */
/** @var string $selectedLevel */
/** @var array $levelOptions */
/** @var array $personalization */

use yii\helpers\Url;
use yii\helpers\Html;

$this->title = Yii::t('app', 'EnglishWithHai Dashboard');

// Find a course to link to for Golden Time
$firstCourse = !empty($courseStats) ? reset($courseStats)['course'] : null;
$studyUrl = $firstCourse ? Url::to(['/lesson/index', 'course_id' => $firstCourse->id]) : Url::to(['/course/index']);

?>

<!-- Main Content -->
<main class="w-full max-w-container-max mx-auto px-margin-mobile md:px-gutter pt-8 md:pt-12 pb-24 md:pb-12 flex flex-col gap-8 lg:gap-12">
    
    <!-- Top Section (Achievements) -->
    <div class="w-full">
        <?= $this->render('_achievements', [
            'totalLearnedWords' => $totalLearnedWords ?? 0,
            'streakDays' => $streakDays ?? 0,
        ]) ?>
    </div>

    <?php if ($selectedCourse !== null): ?>
        <div class="w-full dashboard-learning-insights">
            <?= $this->render('/practice/_learner_dashboard', [
                    'personalization' => $personalization,
                    'selectedCourse'  => $selectedCourse,
                    'selectedLevel'   => $selectedLevel,
                    'levelOptions'    => $levelOptions,
            ]) ?>
        </div>
    <?php endif; ?>

    <!-- Bottom Section (Courses) -->
    <div class="w-full">
        <?= $this->render('_course_list', [
            'courseStats' => $courseStats,
        ]) ?>
    </div>

</main>

<!-- Golden Time FAB Trigger (Fixed bottom right) -->
<a href="<?= $studyUrl ?>" aria-label="<?= Html::encode(Yii::t('app', 'Start Golden Time Review')) ?>" class="fixed bottom-24 md:bottom-8 right-4 md:right-8 w-16 h-16 bg-primary-container text-on-primary-container rounded-full shadow-lg flex items-center justify-center z-40 animate-pulse-soft hover:scale-105 active:scale-95 transition-transform" style="text-decoration: none;">
    <span class="material-symbols-outlined text-3xl" style="font-variation-settings: 'FILL' 1;">bolt</span>
</a>

<!-- BottomNavBar (Mobile) -->
<nav class="md:hidden bg-surface shadow-[0_-10px_30px_rgba(0,0,0,0.05)] w-full rounded-t-xl fixed bottom-0 z-50 flex justify-around items-center px-4 py-2">
    <a href="<?= Url::to(['/site/index']) ?>" class="flex flex-col items-center justify-center bg-primary-container text-on-primary-container rounded-xl p-2 w-16 active:scale-90 transition-all duration-150" style="text-decoration: none;">
        <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">home</span>
        <span class="font-label-sm text-label-sm mt-1"><?= Html::encode(Yii::t('app', 'Home')) ?></span>
    </a>
    <a href="<?= Url::to(['/course/index']) ?>" class="flex flex-col items-center justify-center text-on-surface-variant p-2 w-16 hover:bg-surface-variant rounded-xl active:scale-90 transition-all duration-150" style="text-decoration: none;">
        <span class="material-symbols-outlined">school</span>
        <span class="font-label-sm text-label-sm mt-1"><?= Html::encode(Yii::t('app', 'Learn')) ?></span>
    </a>
    <a href="#" class="flex flex-col items-center justify-center text-on-surface-variant p-2 w-16 hover:bg-surface-variant rounded-xl active:scale-90 transition-all duration-150" style="text-decoration: none;">
        <span class="material-symbols-outlined">leaderboard</span>
        <span class="font-label-sm text-label-sm mt-1"><?= Html::encode(Yii::t('app', 'Rank')) ?></span>
    </a>
    <a href="#" class="flex flex-col items-center justify-center text-on-surface-variant p-2 w-16 hover:bg-surface-variant rounded-xl active:scale-90 transition-all duration-150" style="text-decoration: none;">
        <span class="material-symbols-outlined">person</span>
        <span class="font-label-sm text-label-sm mt-1"><?= Html::encode(Yii::t('app', 'Profile')) ?></span>
    </a>
</nav>

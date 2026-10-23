<?php

/** @var yii\web\View $this */
/** @var common\models\Course[] $courses */
/** @var string|null $activeCategory */
/** @var int[] $enrolledCourseIds */

use yii\helpers\Html;
use yii\helpers\Url;
use common\models\Course;

$translatedCategory = $activeCategory ? Yii::t('app', $activeCategory) : null;
$this->title = $translatedCategory
    ? $translatedCategory . ' - EnglishWithHai'
    : Yii::t('app', 'Course Roadmap') . ' - EnglishWithHai';

// Register Google Icons
$this->registerCssFile('https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap');
?>

<div class="max-w-container-max mx-auto px-gutter py-12">
    <!-- Main header selection -->
    <div class="text-center mb-16 max-w-2xl mx-auto">
        <h1 class="font-headline-lg text-headline-lg text-on-surface mb-4 tracking-tight"><?= Html::encode($translatedCategory ?: Yii::t('app', 'Course Roadmap')) ?></h1>
        <p class="font-body-lg text-body-lg text-text-muted">
            <?= Html::encode(Yii::t('app', 'Choose your vocabulary goal to activate smart')) ?> <strong class="text-primary font-bold"><?= Html::encode(Yii::t('app', 'Golden Time (SRS)')) ?></strong>, <?= Html::encode(Yii::t('app', 'optimized for long-term retention.')) ?>
        </p>
    </div>

    <?php
    // Group courses by their category
    $groupedCourses = [];
    foreach ($courses as $course) {
        $cat = $course->getCategory();
        $groupedCourses[$cat][] = $course;
    }

    // Category layout configs
    $categoryConfig = [
        Course::CATEGORY_BASIC_ENGLISH => [
            'icon' => 'menu_book', 
            'desc' => Yii::t('app', 'Core vocabulary lessons that build a strong language foundation.')
        ],
        Course::CATEGORY_BASIC_CHINESE => [
            'icon' => 'language', 
            'desc' => Yii::t('app', 'Basic Chinese vocabulary for beginners.')
        ],
        Course::CATEGORY_COMMUNICATION => [
            'icon' => 'work', 
            'desc' => Yii::t('app', 'Build confidence in daily conversation and workplace communication.')
        ],
        Course::CATEGORY_SPECIALIZED_ENGLISH => [
            'icon' => 'computer', 
            'desc' => Yii::t('app', 'Academic language and specialized terminology for popular professions.')
        ],
        Course::CATEGORY_EXAM_PREPARATION => [
            'icon' => 'school', 
            'desc' => Yii::t('app', 'Improve academic skills and achieve higher scores in international exams.')
        ],
    ];
    ?>

    <?php foreach ($categoryConfig as $catName => $conf): ?>
        <?php if (isset($groupedCourses[$catName])): ?>
            
            <div class="mb-16">
                <!-- Category Section Header -->
                <div class="flex items-center gap-5 mb-8 pb-4 border-b-2 border-border-soft/30">
                    <div class="w-16 h-16 rounded-[20px] bg-primary-container text-primary flex items-center justify-center shadow-sm border border-primary/10">
                        <span class="material-symbols-outlined text-3xl" style="font-variation-settings: 'FILL' 1;"><?= $conf['icon'] ?></span>
                    </div>
                    <div>
                        <h2 class="font-headline-md text-[28px] font-extrabold text-on-surface mb-1 tracking-tight"><?= Html::encode(Yii::t('app', $catName)) ?></h2>
                        <p class="font-body-lg text-text-muted"><?= Html::encode($conf['desc']) ?></p>
                    </div>
                </div>

                <!-- Courses Cards Grid for this category -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <?php foreach ($groupedCourses[$catName] as $course): ?>
                        <?php 
                            $totalWords = (int) $course->getWords()->count();
                            $writingExerciseCount = (int) $course->getWords()
                                ->andWhere(['not', ['example' => null]])
                                ->andWhere(['<>', 'example', ''])
                                ->andWhere(['not', ['example_translation' => null]])
                                ->andWhere(['<>', 'example_translation', ''])
                                ->count();
                                    $userId = Yii::$app->user->id;
                            
                            $memorizedCount = 0;
                            $learningCount = 0;
                            
                            if ($userId) {
                                // Get progress counts if logged in
                                $progressQuery = (new \yii\db\Query())
                                    ->from('{{%user_word_progress}}')
                                    ->innerJoin('{{%course_word}}', '{{%user_word_progress}}.word_id = {{%course_word}}.word_id')
                                    ->where([
                                        '{{%course_word}}.course_id' => $course->id,
                                        '{{%user_word_progress}}.user_id' => $userId,
                                        '{{%user_word_progress}}.course_id' => $course->id,
                                    ]);
                                    
                                $memorizedCount = (int) (clone $progressQuery)->andWhere(['{{%user_word_progress}}.level' => 5])->count();
                                $learningCount = (int) (clone $progressQuery)->andWhere(['between', '{{%user_word_progress}}.level', 1, 4])->count();
                            }
                            
                            $notLearnedCount = max(0, $totalWords - $memorizedCount - $learningCount);
                            
                            // Calculate percentages for the visual bar
                            $memorizedPercent = $totalWords > 0 ? ($memorizedCount / $totalWords) * 100 : 0;
                            $learningPercent = $totalWords > 0 ? ($learningCount / $totalWords) * 100 : 0;
                            $notLearnedPercent = $totalWords > 0 ? ($notLearnedCount / $totalWords) * 100 : 0;
                        ?>
                        <div class="bg-surface rounded-3xl overflow-hidden shadow-mochi border border-white/50 flex flex-col hover:-translate-y-2 hover:shadow-lg transition-all duration-300 group">
                            
                            <div class="relative h-48 overflow-hidden">
                                <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" src="<?= Html::encode($course->image) ?>" alt="<?= Html::encode($course->localizedTitle) ?>" onerror="this.src='https://placehold.co/600x400/fbbf24/ffffff?text=Course';">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                                
                                <div class="absolute bottom-4 left-4 bg-surface/95 backdrop-blur text-text-main px-3 py-1.5 rounded-full font-label-bold text-xs flex items-center gap-1.5 shadow-sm">
                                    <span class="material-symbols-outlined text-primary text-sm" style="font-variation-settings: 'FILL' 1;">book</span>
                                    <span><?= $totalWords ?> <?= Html::encode($catName === Course::CATEGORY_COMMUNICATION ? Yii::t('app', 'sentences') : Yii::t('app', 'vocabulary words')) ?></span>
                                </div>
                            </div>
                            
                            <div class="p-6 flex flex-col flex-grow">
                                <h3 class="font-headline-sm text-[22px] leading-[28px] font-bold text-on-surface mb-2 group-hover:text-primary transition-colors"><?= Html::encode($course->localizedTitle) ?></h3>
                                <p class="font-body-md text-text-muted mb-6 flex-grow line-clamp-2"><?= Html::encode($course->localizedDescription) ?></p>
                                
                                <?php 
                                    $isEnrolled = in_array((int) $course->id, $enrolledCourseIds ?? [], true);
                                ?>
                                
                                <?php if ($isEnrolled): ?>
                                    <p class="text-[11px] font-extrabold uppercase tracking-[.14em] text-text-muted mb-2"><?= Html::encode(Yii::t('app', 'Practice skills')) ?></p>
                                    <div class="grid grid-cols-2 gap-3 mb-6">
                                        <a href="<?= Url::to(['/lesson/index', 'course_id' => $course->id]) ?>" class="writing-link bg-primary text-on-primary font-label-bold text-label-bold py-3.5 px-2 rounded-xl hover:brightness-105 shadow-sm hover:shadow-md active:scale-95 transition-all duration-200 flex items-center justify-center gap-2">
                                            <span class="material-symbols-outlined text-lg">style</span>
                                            <?= Html::encode(Yii::t('app', 'Vocabulary')) ?>
                                        </a>
                                        <?php if ($writingExerciseCount > 0): ?>
                                            <a href="<?= Url::to(['/writing/index', 'course_id' => $course->id]) ?>" class="writing-link bg-primary-container text-on-primary-container font-label-bold text-label-bold py-3.5 px-2 rounded-xl hover:brightness-95 shadow-sm hover:shadow-md active:scale-95 transition-all duration-200 flex items-center justify-center gap-2">
                                                <span class="material-symbols-outlined text-lg">edit_note</span>
                                                <?= Html::encode(Yii::t('app', 'Writing')) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="bg-surface-container text-text-muted font-label-bold text-label-bold py-3.5 px-2 rounded-xl flex items-center justify-center gap-2 cursor-not-allowed" title="<?= Html::encode(Yii::t('app', 'No writing exercises yet')) ?>">
                                                <span class="material-symbols-outlined text-lg">edit_off</span>
                                                <?= Html::encode(Yii::t('app', 'Writing')) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                <!-- SRS Progress Panel -->
                                <div class="bg-surface-container-lowest rounded-2xl p-4 border border-border-soft/50 mb-6">
                                    <div class="flex justify-between gap-2 mb-4">
                                        <div class="flex flex-col items-center justify-center bg-emerald-50 rounded-md py-1.5 px-2 flex-1 border border-emerald-200">
                                            <div class="flex items-center gap-0.5 text-emerald-700 font-bold text-[9px] uppercase tracking-wide mb-0.5 whitespace-nowrap">
                                                <span class="material-symbols-outlined text-[12px]" style="font-variation-settings: 'FILL' 1;">task_alt</span> <?= Html::encode(Yii::t('app', 'Memorized')) ?>
                                            </div>
                                            <span class="font-bold text-base text-emerald-700"><?= $memorizedCount ?></span>
                                        </div>
                                        <div class="flex flex-col items-center justify-center bg-amber-50 rounded-md py-1.5 px-2 flex-1 border border-amber-200">
                                            <div class="flex items-center gap-0.5 text-amber-700 font-bold text-[9px] uppercase tracking-wide mb-0.5 whitespace-nowrap">
                                                <span class="material-symbols-outlined text-[12px]" style="font-variation-settings: 'FILL' 1;">hourglass_bottom</span> <?= Html::encode(Yii::t('app', 'Learning')) ?>
                                            </div>
                                            <span class="font-bold text-base text-amber-700"><?= $learningCount ?></span>
                                        </div>
                                        <div class="flex flex-col items-center justify-center bg-slate-50 rounded-md py-1.5 px-2 flex-1 border border-slate-200">
                                            <div class="flex items-center gap-0.5 text-slate-700 font-bold text-[9px] uppercase tracking-wide mb-0.5 whitespace-nowrap">
                                                <span class="material-symbols-outlined text-[12px]" style="font-variation-settings: 'FILL' 1;">radio_button_unchecked</span> <?= Html::encode(Yii::t('app', 'Not started')) ?>
                                            </div>
                                            <span class="font-bold text-base text-slate-700"><?= $notLearnedCount ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="flex h-2.5 rounded-full overflow-hidden bg-surface-variant w-full">
                                        <div class="h-full bg-level-5 transition-all duration-500" style="width: <?= $memorizedPercent ?>%"></div>
                                        <div class="h-full bg-level-3 transition-all duration-500" style="width: <?= $learningPercent ?>%"></div>
                                        <div class="h-full bg-border-soft transition-all duration-500" style="width: <?= $notLearnedPercent ?>%"></div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if (!$isEnrolled): ?>
                                    <?php if (Yii::$app->user->isGuest): ?>
                                        <a href="<?= Url::to(['/site/login']) ?>" class="w-full bg-primary-container text-on-primary-container font-label-bold text-label-bold py-3.5 rounded-xl hover:bg-primary hover:text-on-primary hover:shadow-md active:scale-95 transition-all duration-200 flex items-center justify-center gap-2" style="text-decoration: none;">
                                            <?= Html::encode(Yii::t('app', 'SIGN IN TO ENROLL')) ?>
                                            <span class="material-symbols-outlined text-lg">login</span>
                                        </a>
                                    <?php else: ?>
                                        <?= Html::beginForm(['/course/enroll', 'id' => $course->id], 'post', ['class' => 'space-y-3']) ?>
                                            <?php if ($course->requiresEnrollmentCode()): ?>
                                                <?= Html::passwordInput('enrollment_code', '', [
                                                    'class' => 'w-full rounded-xl border border-border-soft px-4 py-3 focus:border-primary focus:ring-primary',
                                                    'placeholder' => Yii::t('app', 'Enter enrollment code'),
                                                    'required' => true,
                                                    'autocomplete' => 'off',
                                                    'aria-label' => Yii::t('app', 'Course enrollment code'),
                                                ]) ?>
                                            <?php endif; ?>
                                            <button type="submit" class="w-full bg-primary-container text-on-primary-container font-label-bold text-label-bold py-3.5 rounded-xl hover:bg-primary hover:text-on-primary hover:shadow-md active:scale-95 transition-all duration-200 flex items-center justify-center gap-2">
                                                <?= Html::encode(Yii::t('app', 'ENROLL IN COURSE')) ?>
                                                <span class="material-symbols-outlined text-lg">arrow_forward</span>
                                            </button>
                                        <?= Html::endForm() ?>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

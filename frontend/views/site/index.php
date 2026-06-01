<?php

/** @var yii\web\View $this */
/** @var common\models\Course[] $learningCourses */
/** @var array $levelCounts */
/** @var common\models\UserWordProgress[] $recentWords */

use yii\helpers\Url;
use yii\helpers\Html;

$this->title = 'MochiLearn Dashboard';

// Calculate total words and percentages for the bars
$totalWordsProgress = array_sum($levelCounts);
$levelPercentages = [];
for ($i = 1; $i <= 5; $i++) {
    $levelPercentages[$i] = $totalWordsProgress > 0 ? round(($levelCounts[$i] / $totalWordsProgress) * 100) : 0;
}

// Find a course to link to for Golden Time
$firstCourse = !empty($learningCourses) ? $learningCourses[0] : null;
$studyUrl = $firstCourse ? Url::to(['/lesson/index', 'course_id' => $firstCourse->id]) : Url::to(['/course/index']);

?>

<!-- Main Content -->
<main class="max-w-container-max mx-auto px-margin-mobile md:px-gutter pt-8 md:pt-12 flex flex-col gap-section-gap">
    <!-- Golden Time Hero Notification -->
    <section class="relative bg-primary-container rounded-[2.5rem] p-8 md:p-12 shadow-mochi overflow-hidden flex flex-col md:flex-row items-center gap-8 border border-white/50">
        <!-- Decorative Background Blob -->
        <div class="absolute -top-24 -right-24 w-64 h-64 bg-white opacity-20 rounded-full blur-3xl"></div>
        <div class="flex-1 space-y-6 z-10">
            <div class="inline-flex items-center gap-2 bg-white/40 px-4 py-2 rounded-full font-label-bold text-label-bold text-on-primary-container">
                <span class="material-symbols-outlined text-xl">timer</span>
                Golden Time
            </div>
            <h1 class="font-headline-lg-mobile text-headline-lg-mobile md:font-headline-lg md:text-headline-lg text-on-primary-container">
                Thời điểm vàng đã đến!<br/>Hãy ôn tập ngay.
            </h1>
            <p class="font-body-lg text-body-lg text-on-secondary-container max-w-md">
                Thuật toán lặp lại ngắt quãng (Spaced Repetition) chỉ ra rằng việc ôn tập ngay bây giờ sẽ giúp bạn ghi nhớ tối đa.
            </p>
            <a href="<?= $studyUrl ?>" class="bg-primary text-on-primary font-label-bold text-label-bold px-8 py-4 rounded-full shadow-lg hover:shadow-xl active:scale-95 transition-all duration-200 flex items-center gap-2 inline-flex" style="text-decoration: none;">
                <span class="material-symbols-outlined">play_arrow</span>
                Start Review Session
            </a>
        </div>
        <div class="w-48 h-48 md:w-64 md:h-64 rounded-full overflow-hidden shadow-mochi border-4 border-white z-10 flex-shrink-0 bg-surface flex items-center justify-center">
            <img alt="Cute Mascot" class="w-full h-full object-cover" src="https://lh3.googleusercontent.com/aida-public/AB6AXuCSnz-IwKZ6hY6ze6_BmjiAqPty4tIOAKgmtpoB0SoJ57jaVz0ampGASXsyR4Wid8SsYZLMUepKTqUYxBcnaAFly763Cihyum02TGRZn-ku5SfbIia0LAnUIe3eZIZomUN7iD71LH4WnRhQQNe18weutS7Hsy8j7PK73CK1c2OnGRuZyVakuuf6KmYiBLS6J9Wvxn1PilK0YA61XyVF_-tm2MNoR6a8uWii3wSnvabqlOrXir8bUsFmpq7AOW1IPp8joSvpQ6j0yAM3"/>
        </div>
    </section>

    <!-- Bento Grid Layout -->
    <section class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Memory Status Chart (Spans 2 columns on desktop) -->
        <div class="lg:col-span-2 bg-surface rounded-xl p-6 md:p-8 shadow-mochi flex flex-col gap-6">
            <div class="flex justify-between items-end">
                <div>
                    <h2 class="font-headline-md text-headline-md text-primary">Memory Status</h2>
                    <p class="font-body-md text-body-md text-text-muted mt-1">Trạng thái ghi nhớ 5 cấp độ của bạn.</p>
                </div>
                <span class="material-symbols-outlined text-primary text-3xl opacity-50">bar_chart</span>
            </div>
            
            <div class="flex flex-col gap-4 mt-4">
                <?php
                $levels = [
                    5 => 'level-5',
                    4 => 'level-4',
                    3 => 'level-3',
                    2 => 'level-2',
                    1 => 'level-1'
                ];
                foreach ($levels as $lvl => $colorClass): 
                ?>
                <div class="flex items-center gap-4 group">
                    <div class="w-24 font-label-bold text-label-bold text-text-main flex items-center gap-2">
                        <div class="w-3 h-3 rounded-full bg-<?= $colorClass ?>"></div>
                        Level <?= $lvl ?>
                    </div>
                    <div class="flex-1 h-4 bg-surface-variant rounded-full overflow-hidden">
                        <div class="h-full bg-<?= $colorClass ?> rounded-full transition-all duration-1000 w-[<?= $levelPercentages[$lvl] ?>%] group-hover:opacity-80"></div>
                    </div>
                    <div class="w-12 text-right font-label-bold text-label-bold text-text-muted">
                        <?= $levelCounts[$lvl] ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Recent Words List -->
        <div class="bg-surface rounded-xl p-6 md:p-8 shadow-mochi flex flex-col h-full max-h-[400px]">
            <div class="flex justify-between items-center mb-6">
                <h2 class="font-headline-md text-headline-md text-primary">Recent Words</h2>
                <a href="<?= Url::to(['/course/index']) ?>" class="text-primary hover:text-on-primary-container font-label-bold text-label-bold transition-colors" style="text-decoration: none;">View All</a>
            </div>
            
            <div class="flex-1 overflow-y-auto pr-2 space-y-3 custom-scrollbar">
                <?php if (empty($recentWords)): ?>
                    <p class="text-text-muted text-center italic mt-4">Bạn chưa học từ vựng nào.</p>
                <?php else: ?>
                    <?php foreach ($recentWords as $uw): ?>
                    <div class="bg-surface-container-lowest border border-border-soft rounded-xl p-4 flex justify-between items-center hover:border-primary-container transition-colors cursor-pointer group shadow-sm hover:shadow-mochi-hover">
                        <div>
                            <div class="font-label-bold text-label-bold text-text-main group-hover:text-primary transition-colors">
                                <?= Html::encode($uw->word->word) ?>
                            </div>
                            <div class="font-label-sm text-label-sm text-text-muted mt-1">
                                <?= Html::encode($uw->word->definition) ?>
                            </div>
                        </div>
                        <div class="w-8 h-8 rounded-full bg-level-<?= $uw->level ?> flex items-center justify-center text-white font-label-sm shadow-sm">
                            L<?= $uw->level ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Bottom padding for FAB -->
    <div class="h-24 md:h-12"></div>
</main>

<!-- Golden Time FAB Trigger (Fixed bottom right) -->
<a href="<?= $studyUrl ?>" aria-label="Start Golden Time Review" class="fixed bottom-24 md:bottom-8 right-4 md:right-8 w-16 h-16 bg-primary-container text-on-primary-container rounded-full shadow-lg flex items-center justify-center z-40 animate-pulse-soft hover:scale-105 active:scale-95 transition-transform" style="text-decoration: none;">
    <span class="material-symbols-outlined text-3xl" style="font-variation-settings: 'FILL' 1;">bolt</span>
</a>

<!-- BottomNavBar (Mobile) -->
<nav class="md:hidden bg-surface shadow-[0_-10px_30px_rgba(0,0,0,0.05)] w-full rounded-t-xl fixed bottom-0 z-50 flex justify-around items-center px-4 py-2">
    <a href="<?= Url::to(['/site/index']) ?>" class="flex flex-col items-center justify-center bg-primary-container text-on-primary-container rounded-xl p-2 w-16 active:scale-90 transition-all duration-150" style="text-decoration: none;">
        <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">home</span>
        <span class="font-label-sm text-label-sm mt-1">Home</span>
    </a>
    <a href="<?= Url::to(['/course/index']) ?>" class="flex flex-col items-center justify-center text-on-surface-variant p-2 w-16 hover:bg-surface-variant rounded-xl active:scale-90 transition-all duration-150" style="text-decoration: none;">
        <span class="material-symbols-outlined">school</span>
        <span class="font-label-sm text-label-sm mt-1">Learn</span>
    </a>
    <a href="#" class="flex flex-col items-center justify-center text-on-surface-variant p-2 w-16 hover:bg-surface-variant rounded-xl active:scale-90 transition-all duration-150" style="text-decoration: none;">
        <span class="material-symbols-outlined">leaderboard</span>
        <span class="font-label-sm text-label-sm mt-1">Rank</span>
    </a>
    <a href="#" class="flex flex-col items-center justify-center text-on-surface-variant p-2 w-16 hover:bg-surface-variant rounded-xl active:scale-90 transition-all duration-150" style="text-decoration: none;">
        <span class="material-symbols-outlined">person</span>
        <span class="font-label-sm text-label-sm mt-1">Profile</span>
    </a>
</nav>

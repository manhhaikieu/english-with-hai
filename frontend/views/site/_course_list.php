<?php
use yii\helpers\Html;
use yii\helpers\Url;

/** @var yii\web\View $this */
/** @var array $courseStats */
?>

<!-- Stats Section -->
<section class="mb-12">
    <?php if (empty($courseStats)): ?>
        <div class="bg-surface rounded-3xl p-10 shadow-mochi text-center border border-border-soft flex flex-col items-center justify-center min-h-[300px]">
            <span class="material-symbols-outlined text-6xl text-border-soft mb-4">school</span>
            <h2 class="font-headline-md text-on-surface mb-2 font-bold text-2xl"><?= Html::encode(Yii::t('app', 'You have not enrolled in any courses yet')) ?></h2>
            <p class="font-body-lg text-text-muted mb-8"><?= Html::encode(Yii::t('app', 'Choose a course to begin your vocabulary journey!')) ?></p>
            <a href="<?= Url::to(['/course/index']) ?>" class="bg-primary text-on-primary font-bold text-lg py-4 px-10 rounded-full shadow-sm hover:shadow-md active:scale-95 transition-all inline-block" style="text-decoration: none;"><?= Html::encode(Yii::t('app', 'Explore now')) ?></a>
        </div>
    <?php else: ?>
        <div class="flex flex-wrap justify-center gap-6">
            <?php foreach ($courseStats as $courseId => $stat): ?>
                <?php 
                    $course = $stat['course'];
                    $levels = $stat['levels'];
                    $dueCount = $stat['dueCount'];
                    
                    $unit = $course->category === \common\models\Course::CATEGORY_COMMUNICATION
                        ? Yii::t('app', 'sentences')
                        : Yii::t('app', 'words');
                    
                    // Find max level count to scale the chart bars. 
                    $maxCount = max($levels);
                    $maxCount = $maxCount < 10 ? 10 : $maxCount; // ensure some height even if small
                ?>
                <div class="bg-white rounded-[32px] p-6 lg:p-8 shadow-mochi border border-border-soft/50 flex flex-col items-center flex-1 min-w-[320px] max-w-[420px]">
                    <h2 class="font-headline-md text-xl font-bold text-on-surface mb-10 text-center"><?= Html::encode($course->localizedTitle) ?></h2>
                    
                    <!-- Chart Container -->
                    <div class="grid grid-cols-5 gap-2 sm:gap-4 w-full max-w-[320px] mx-auto h-56 mb-4 border-b-4 border-[#c8c8c8] pb-0 relative rounded-sm items-end">
                        <?php 
                            $colors = [
                                1 => 'bg-[#ED5565]', // Red
                                2 => 'bg-[#FFCE54]', // Yellow
                                3 => 'bg-[#4FC1E9]', // Light blue
                                4 => 'bg-[#4A89DC]', // Blue
                                5 => 'bg-[#213568]', // Dark blue
                            ];
                            for ($i = 1; $i <= 5; $i++): 
                                $count = $levels[$i];
                                $heightPercent = ($count / $maxCount) * 100;
                                // if 0, show a tiny bump
                                if ($count == 0) $heightPercent = 3;
                        ?>
                            <div class="flex flex-col items-center justify-end w-full h-full group">
                                <span class="font-bold text-xs sm:text-sm mb-2 <?= $count > 0 ? 'text-on-surface' : 'text-transparent' ?>"><?= $count ?> <?= $unit ?></span>
                                <div class="w-full max-w-[48px] <?= $colors[$i] ?> rounded-t-xl transition-all duration-700 ease-out" style="height: <?= $heightPercent ?>%;"></div>
                            </div>
                        <?php endfor; ?>
                    </div>
                    
                    <!-- X-axis Labels -->
                    <div class="grid grid-cols-5 gap-2 sm:gap-4 w-full max-w-[320px] mx-auto mb-10">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <div class="flex justify-center">
                                <span class="font-bold text-xl sm:text-2xl text-on-surface"><?= $i ?></span>
                            </div>
                        <?php endfor; ?>
                    </div>
                    
                    <!-- Due Count & Action -->
                    <div class="text-center w-full mt-auto">
                        <p class="font-headline-sm text-[22px] font-bold text-on-surface mb-8">
                            <?= Html::encode(Yii::t('app', 'Ready to review:')) ?> <span class="text-[#F68B1F]"><?= $dueCount ?></span> <?= Html::encode($unit) ?>
                        </p>
                        
                        <a href="<?= Url::to(['/lesson/index', 'course_id' => $course->id]) ?>" class="inline-block bg-[#39B54A] text-white font-bold text-[20px] py-4 px-12 rounded-full hover:bg-[#32a342] shadow-[0_4px_0_#278635] hover:translate-y-0.5 hover:shadow-[0_2px_0_#278635] active:translate-y-1 active:shadow-none transition-all duration-150" style="text-decoration: none;">
                            <?= Html::encode(Yii::t('app', 'Review now')) ?>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

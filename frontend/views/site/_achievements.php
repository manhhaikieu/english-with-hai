<?php
/** @var yii\web\View $this */
/** @var int $totalLearnedWords */
/** @var int $streakDays */
?>

<!-- Top Achievements Row -->
<aside class="w-full flex flex-col md:flex-row gap-6 md:gap-8 justify-center">
    <!-- Total Learned Card -->
    <!-- Card -->
    <div class="flex-1 w-full max-w-[320px] rounded-3xl p-6 relative overflow-hidden flex flex-col items-center justify-center text-center shadow-sm h-[140px]" style="background: linear-gradient(180deg, #FFFCE1 0%, #FFE976 100%); border: 3px solid #FFD040;">
        <div class="relative z-10 space-y-1">
            <p class="text-[#39B54A] font-extrabold text-xl"><?= \yii\helpers\Html::encode(Yii::t('app', 'You have learned')) ?></p>
            <p class="text-[#E79A3D] font-extrabold text-lg"><span class="text-2xl"><?= isset($totalLearnedWords) ? $totalLearnedWords : 0 ?></span> <span class="text-base text-gray-500 font-bold"><?= \yii\helpers\Html::encode(Yii::t('app', 'words')) ?></span></p>
        </div>
        
        <!-- Decorative Elements -->
        <span class="material-symbols-outlined absolute top-2 right-2 text-[#FFD040] text-3xl rotate-12" style="font-variation-settings: 'FILL' 1;">star</span>
        <span class="material-symbols-outlined absolute bottom-4 left-4 text-[#FFD040] text-4xl -rotate-12" style="font-variation-settings: 'FILL' 1;">star</span>
        <span class="material-symbols-outlined absolute -bottom-2 -right-2 text-[#F28B82] text-6xl rotate-[-15deg]" style="font-variation-settings: 'FILL' 1;">menu_book</span>
    </div>

    <!-- Streak Card -->
    <!-- Card -->
    <div class="flex-1 w-full max-w-[320px] rounded-3xl p-6 relative overflow-hidden flex flex-col items-center justify-center text-center shadow-sm h-[140px]" style="background: linear-gradient(180deg, #FFB74D 0%, #FFF8E1 50%, #FFFFFF 100%); border: 3px solid #FFB74D;">
        <div class="relative z-10 space-y-2">
            <p class="text-white font-extrabold text-xl" style="text-shadow: 0px 1px 2px rgba(0,0,0,0.2);"><?= \yii\helpers\Html::encode(Yii::t('app', 'Your current learning streak')) ?></p>
            <div class="flex items-center justify-center gap-2 mt-4">
                <span class="text-4xl">☃️</span>
                <span class="text-[#c8c8c8] font-extrabold text-5xl"><?= isset($streakDays) ? $streakDays : 0 ?></span>
                <span class="material-symbols-outlined text-[#c8c8c8] text-5xl" style="font-variation-settings: 'FILL' 1;">local_fire_department</span>
            </div>
            <p class="text-gray-500 font-bold text-sm"><?= \yii\helpers\Html::encode(Yii::t('app', 'streak days!')) ?></p>
        </div>
    </div>
</aside>

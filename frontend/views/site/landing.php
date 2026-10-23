<?php
use yii\helpers\Html;
use yii\helpers\Url;
?>
<main class="flex-grow flex flex-col items-center w-full px-margin-mobile md:px-gutter max-w-container-max mx-auto py-section-gap gap-section-gap">
    <!-- Hero Section -->
    <section class="flex flex-col md:flex-row items-center justify-between w-full gap-8">
        <div class="flex-1 flex flex-col gap-6 items-start">
            <div class="inline-block bg-primary-container text-on-primary-container font-label-bold text-label-bold px-4 py-2 rounded-full">
                Spaced Repetition System
            </div>
            <h1 class="font-display-xl text-display-xl text-on-background">
                <?= Html::encode(Yii::t('app', 'Learn new words faster with')) ?> <span class="text-primary">Golden Time</span>
            </h1>
            <p class="font-body-lg text-body-lg text-text-muted max-w-lg">
                <?= Html::encode(Yii::t('app', 'A smart algorithm calculates the golden time for your reviews. Remember longer, study less, and learn effectively without pressure.')) ?>
            </p>
            <a href="<?= Url::to(['/site/signup']) ?>" class="bg-primary-container text-on-primary-container font-label-bold text-label-bold px-8 py-4 rounded-full text-lg mochi-shadow-hover flex items-center gap-2" style="text-decoration: none;">
                <?= Html::encode(Yii::t('app', 'Get started')) ?>
                <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">arrow_forward</span>
            </a>
        </div>
        <div class="flex-1 w-full max-w-md relative">
            <div class="absolute inset-0 bg-primary-container rounded-full opacity-20 blur-3xl"></div>
            <img alt="Cute yellow Mochi mascot" class="w-full h-auto relative z-10 drop-shadow-xl animate-[bounce_3s_ease-in-out_infinite]" src="https://lh3.googleusercontent.com/aida-public/AB6AXuD1zN2LR254vCEtLXuETmPphIen5oA0XlXz10UaUYBWspejgVdNzj5pGKjyV6Q5KJ9mrYrAbOBxNgRsti3u18gIbVpSIuZVjR8jpogNS5JcVq1msyFCfpbFHA7-86olnpYnUhfLPIB5HJF2vt_AgfZ2kPB6CHxheND_jQzICR2hLPAGBYJqsN9bQ0V4Hax-dhVPs_Ntndy3AgPiqTq9Aeoi-Pd45JQp1fMeLdxLCqYFEBMOLNBwNwfW6xvSm-PT9GolRjZPuFF4j_30"/>
        </div>
    </section>

    <!-- How it Works -->
    <section class="w-full flex flex-col items-center gap-12">
        <div class="text-center max-w-2xl">
            <h2 class="font-headline-lg text-headline-lg text-on-background mb-4"><?= Html::encode(Yii::t('app', 'A science-based learning method')) ?></h2>
            <p class="font-body-md text-body-md text-text-muted"><?= Html::encode(Yii::t('app', 'Master vocabulary in just 3 simple steps')) ?></p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 w-full">
            <div class="bg-surface-container-lowest rounded-DEFAULT p-8 mochi-shadow flex flex-col items-center text-center gap-4 relative overflow-hidden group">
                <div class="absolute -right-4 -top-4 w-24 h-24 bg-level-1/10 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
                <div class="w-16 h-16 bg-level-1/20 text-level-1 rounded-full flex items-center justify-center mb-2 z-10">
                    <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">auto_stories</span>
                </div>
                <h3 class="font-headline-md text-headline-md text-on-background z-10"><?= Html::encode(Yii::t('app', '1. Learn new words')) ?></h3>
                <p class="font-body-md text-body-md text-text-muted z-10"><?= Html::encode(Yii::t('app', 'Learn vocabulary with smart flashcards and a focused, minimalist design.')) ?></p>
            </div>
            <div class="bg-surface-container-lowest rounded-DEFAULT p-8 mochi-shadow flex flex-col items-center text-center gap-4 relative overflow-hidden group">
                <div class="absolute -right-4 -top-4 w-24 h-24 bg-level-3/10 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
                <div class="w-16 h-16 bg-level-3/20 text-on-primary-fixed-variant rounded-full flex items-center justify-center mb-2 z-10">
                    <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">memory</span>
                </div>
                <h3 class="font-headline-md text-headline-md text-on-background z-10"><?= Html::encode(Yii::t('app', '2. Smart scheduling')) ?></h3>
                <p class="font-body-md text-body-md text-text-muted z-10"><?= Html::encode(Yii::t('app', 'The system analyzes your learning history to predict when you are about to forget a word.')) ?></p>
            </div>
            <div class="bg-surface-container-lowest rounded-DEFAULT p-8 mochi-shadow flex flex-col items-center text-center gap-4 relative overflow-hidden group">
                <div class="absolute -right-4 -top-4 w-24 h-24 bg-level-5/10 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
                <div class="w-16 h-16 bg-level-5/20 text-level-5 rounded-full flex items-center justify-center mb-2 z-10">
                    <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">alarm_on</span>
                </div>
                <h3 class="font-headline-md text-headline-md text-on-background z-10"><?= Html::encode(Yii::t('app', '3. Golden Time')) ?></h3>
                <p class="font-body-md text-body-md text-text-muted z-10"><?= Html::encode(Yii::t('app', 'Timely Golden Time reviews help move vocabulary into long-term memory.')) ?></p>
            </div>
        </div>
    </section>

    <!-- Bottom CTA -->
    <section class="w-full bg-surface-container-low rounded-xl p-12 text-center flex flex-col items-center gap-6 mt-8">
        <h2 class="font-headline-lg text-headline-lg text-on-background"><?= Html::encode(Yii::t('app', 'Ready to remember more?')) ?></h2>
        <p class="font-body-md text-body-md text-text-muted max-w-md"><?= Html::encode(Yii::t('app', 'Thousands of learners have improved their vocabulary with EnglishWithHai.')) ?></p>
        <a href="<?= Url::to(['/site/signup']) ?>" class="bg-primary-container text-on-primary-container font-label-bold text-label-bold px-8 py-4 rounded-full text-lg mochi-shadow-hover mt-4" style="text-decoration: none;">
            <?= Html::encode(Yii::t('app', 'Create a free account')) ?>
        </a>
    </section>
</main>

<!-- BottomNavBar (Mobile Only) -->
<nav class="fixed bottom-0 w-full z-50 flex justify-around items-center px-4 py-2 md:hidden bg-surface shadow-[0_-10px_30px_rgba(0,0,0,0.05)] rounded-t-xl">
    <a href="<?= Url::to(['/site/index']) ?>" class="flex flex-col items-center justify-center bg-primary-container text-on-primary-container rounded-xl p-2 active:scale-90 transition-all duration-150 w-16" style="text-decoration: none;">
        <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">home</span>
        <span class="font-label-sm text-label-sm mt-1"><?= Html::encode(Yii::t('app', 'Home')) ?></span>
    </a>
    <a href="<?= Url::to(['/site/login']) ?>" class="flex flex-col items-center justify-center text-on-surface-variant p-2 hover:bg-surface-variant rounded-xl active:scale-90 transition-all duration-150 w-16" style="text-decoration: none;">
        <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 0;">person</span>
        <span class="font-label-sm text-label-sm mt-1"><?= Html::encode(Yii::t('app', 'Login')) ?></span>
    </a>
</nav>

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
    <section id="learning-path" class="w-full flex flex-col items-center gap-12 scroll-mt-24">
        <div class="text-center max-w-2xl">
            <h2 class="font-headline-lg text-headline-lg text-on-background mb-4"><?= Html::encode(Yii::t('app', 'A science-based learning method')) ?></h2>
            <p class="font-body-md text-body-md text-text-muted"><?= Html::encode(Yii::t('app', 'Master vocabulary in just 4 simple steps')) ?></p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 w-full">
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
                <div class="absolute -right-4 -top-4 w-24 h-24 bg-[#eaf2ff] rounded-full group-hover:scale-150 transition-transform duration-500"></div>
                <div class="w-16 h-16 bg-[#eaf2ff] text-[#1769e0] rounded-full flex items-center justify-center mb-2 z-10">
                    <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">neurology</span>
                </div>
                <h3 class="font-headline-md text-headline-md text-on-background z-10"><?= Html::encode(Yii::t('app', '3. AI guidance')) ?></h3>
                <p class="font-body-md text-body-md text-text-muted z-10"><?= Html::encode(Yii::t('app', 'AI analyzes your answers, explains mistakes and suggests the most useful next step.')) ?></p>
            </div>
            <div class="bg-surface-container-lowest rounded-DEFAULT p-8 mochi-shadow flex flex-col items-center text-center gap-4 relative overflow-hidden group">
                <div class="absolute -right-4 -top-4 w-24 h-24 bg-level-5/10 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
                <div class="w-16 h-16 bg-level-5/20 text-level-5 rounded-full flex items-center justify-center mb-2 z-10">
                    <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">alarm_on</span>
                </div>
                <h3 class="font-headline-md text-headline-md text-on-background z-10"><?= Html::encode(Yii::t('app', '4. Golden Time')) ?></h3>
                <p class="font-body-md text-body-md text-text-muted z-10"><?= Html::encode(Yii::t('app', 'Timely Golden Time reviews help move vocabulary into long-term memory.')) ?></p>
            </div>
        </div>
    </section>

    <!-- Four Skills -->
    <section class="w-full">
        <div class="max-w-2xl mb-10">
            <p class="text-xs font-bold tracking-[.18em] uppercase text-[#8b6500] mb-4"><?= Html::encode(Yii::t('app', 'Four skills')) ?></p>
            <h2 class="font-headline-lg text-headline-lg text-on-background mb-4"><?= Html::encode(Yii::t('app', 'Practice Listening, Speaking, Reading and Writing in one place')) ?></h2>
            <p class="font-body-md text-body-md text-text-muted"><?= Html::encode(Yii::t('app', 'Each skill has its own practice style and feedback, always leading to a clear next step.')) ?></p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-5">
            <article class="lg:col-span-2 lg:row-span-2 rounded-DEFAULT border border-outline-variant bg-surface-container-lowest p-6 md:p-8 mochi-shadow flex flex-col">
                <div class="flex items-center justify-between gap-3">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#fff0d6] text-[#a45e00]"><span class="material-symbols-outlined" aria-hidden="true">edit</span></span>
                    <span class="rounded-full bg-[#fff0b5] px-3 py-1.5 text-xs font-bold text-[#765800]"><?= Html::encode(Yii::t('app', 'AI scores and suggests')) ?></span>
                </div>
                <h3 class="mt-5 text-2xl font-bold"><?= Html::encode(Yii::t('app', 'Writing')) ?></h3>
                <p class="mt-3 leading-7 text-text-muted"><?= Html::encode(Yii::t('app', 'Write a response, receive a structured score and a clear explanation for every mistake.')) ?></p>
                <div class="mt-8 lg:mt-auto rounded-xl bg-[#f4f1e8] p-5">
                    <span class="text-xs text-text-muted"><?= Html::encode(Yii::t('app', 'Example')) ?></span>
                    <p class="mt-3 text-lg">She <del class="text-[#c84d2f]">don’t</del> <strong class="rounded bg-emerald-100 px-1.5 py-0.5 text-emerald-800">doesn’t</strong> like coffee.</p>
                    <p class="mt-4 text-sm leading-6 text-text-muted"><?= Html::encode(Yii::t('app', '“She” is third-person singular, so use “doesn’t”.')) ?></p>
                    <div class="mt-4 border-t border-outline-variant pt-3 text-sm font-bold text-emerald-700">↗ <?= Html::encode(Yii::t('app', 'Next step: write 3 negative sentences')) ?></div>
                </div>
                <a href="<?= Url::to(['/site/signup']) ?>" class="mt-4 inline-flex justify-center rounded-xl border border-outline-variant px-5 py-3 font-bold text-on-background" style="text-decoration:none;"><?= Html::encode(Yii::t('app', 'Practice Writing')) ?></a>
            </article>

            <article class="lg:col-span-3 rounded-DEFAULT border border-outline-variant bg-surface-container-lowest p-6 md:p-8 mochi-shadow">
                <div class="grid grid-cols-1 md:grid-cols-[1fr_1.15fr] gap-6 items-center">
                    <div>
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-[#daf3ef] text-teal-700"><span class="material-symbols-outlined" aria-hidden="true">mic</span></span>
                        <h3 class="mt-5 text-2xl font-bold"><?= Html::encode(Yii::t('app', 'Speaking')) ?></h3>
                        <p class="mt-3 leading-7 text-text-muted"><?= Html::encode(Yii::t('app', 'Speak naturally, replay your recording and receive feedback on pronunciation and fluency.')) ?></p>
                        <a href="<?= Url::to(['/site/signup']) ?>" class="mt-5 inline-flex rounded-xl border border-outline-variant px-5 py-3 font-bold text-on-background" style="text-decoration:none;"><?= Html::encode(Yii::t('app', 'Practice Speaking')) ?></a>
                    </div>
                    <div class="rounded-xl bg-[#dff5f1] p-5 text-teal-800" aria-label="<?= Html::encode(Yii::t('app', 'Speaking feedback illustration')) ?>">
                        <div class="flex h-14 items-center justify-center gap-1" aria-hidden="true">
                            <?php foreach ([18, 34, 48, 27, 42, 54, 31, 46, 22, 39, 29, 50, 33, 19] as $height): ?>
                                <span class="w-1.5 rounded-full bg-teal-700" style="height:<?= (int) $height ?>px"></span>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-5 flex flex-wrap gap-2">
                            <?php foreach ([Yii::t('app', 'Pronunciation'), Yii::t('app', 'Fluency'), Yii::t('app', 'Delivery')] as $signal): ?>
                                <span class="rounded-full bg-white/80 px-3 py-1.5 text-xs font-bold"><?= Html::encode($signal) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </article>

            <?php foreach ([
                ['menu_book', '#e8efff', '#2856b6', 'Reading', 'Read by topic and CEFR level, with explanations for every question.', 'Practice Reading'],
                ['headphones', '#eee8ff', '#5b38d1', 'Listening', 'Listen to clear natural audio and practice at the level you choose.', 'Practice Listening'],
            ] as $skillCard): ?>
                <article class="rounded-DEFAULT border border-outline-variant bg-surface-container-lowest p-6 md:p-7 mochi-shadow flex flex-col">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl" style="background:<?= Html::encode($skillCard[1]) ?>;color:<?= Html::encode($skillCard[2]) ?>"><span class="material-symbols-outlined" aria-hidden="true"><?= Html::encode($skillCard[0]) ?></span></span>
                    <h3 class="mt-5 text-2xl font-bold"><?= Html::encode(Yii::t('app', $skillCard[3])) ?></h3>
                    <p class="mt-3 leading-7 text-text-muted"><?= Html::encode(Yii::t('app', $skillCard[4])) ?></p>
                    <div class="my-5 space-y-2" aria-hidden="true"><span class="block h-2 w-full rounded bg-[#f0ede4]"></span><span class="block h-2 w-4/5 rounded" style="background:<?= Html::encode($skillCard[1]) ?>"></span><span class="block h-2 w-3/5 rounded bg-[#f0ede4]"></span></div>
                    <a href="<?= Url::to(['/site/signup']) ?>" class="mt-auto self-start rounded-xl border border-outline-variant px-5 py-3 font-bold text-on-background" style="text-decoration:none;"><?= Html::encode(Yii::t('app', $skillCard[5])) ?></a>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- AI Learning -->
    <section class="w-full relative overflow-hidden rounded-xl bg-[#201b08] p-7 md:p-12 text-white">
        <div class="absolute -right-24 -top-24 h-72 w-72 rounded-full bg-primary-container/15 blur-2xl"></div>
        <div class="absolute -bottom-28 -left-24 h-72 w-72 rounded-full bg-[#1769e0]/15 blur-2xl"></div>

        <div class="relative grid grid-cols-1 lg:grid-cols-[1fr_.9fr] gap-10 items-center">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-[#fff0b5] px-4 py-2 text-xs font-bold text-[#6e5600]">
                    <span class="material-symbols-outlined text-base" aria-hidden="true">auto_awesome</span>
                    <?= Html::encode(Yii::t('app', 'AI-powered learning')) ?>
                </span>
                <h2 class="mt-6 max-w-xl text-[34px] leading-[42px] md:text-[42px] md:leading-[50px] font-bold">
                    <?= Html::encode(Yii::t('app', 'AI that turns every answer into a useful next step')) ?>
                </h2>
                <p class="mt-5 max-w-xl text-base leading-7 text-white/70">
                    <?= Html::encode(Yii::t('app', 'Go beyond right or wrong. EnglishWithHai uses AI to create relevant practice, understand your response and show how to improve.')) ?>
                </p>
                <div class="mt-6 flex flex-wrap gap-2">
                    <?php foreach ([Yii::t('app', 'Reading'), Yii::t('app', 'Listening'), Yii::t('app', 'Writing'), Yii::t('app', 'Speaking')] as $skill): ?>
                        <span class="rounded-full border border-white/20 px-4 py-2 text-xs font-bold"><?= Html::encode($skill) ?></span>
                    <?php endforeach; ?>
                </div>
                <a href="<?= Url::to(['/site/signup']) ?>" class="mt-8 inline-flex items-center gap-2 rounded-xl bg-primary-container px-6 py-3.5 font-bold text-on-primary-container mochi-shadow-hover" style="text-decoration:none;">
                    <?= Html::encode(Yii::t('app', 'Experience AI-powered practice')) ?>
                    <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                </a>
            </div>

            <div class="rounded-DEFAULT bg-white p-6 text-on-background shadow-2xl">
                <div class="flex items-center justify-between border-b border-outline-variant pb-4">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#eaf2ff] text-[#1769e0]"><span class="material-symbols-outlined" aria-hidden="true">neurology</span></span>
                        <div><strong class="block text-sm"><?= Html::encode(Yii::t('app', 'AI learning companion')) ?></strong><span class="text-xs text-text-muted"><?= Html::encode(Yii::t('app', 'Personal feedback in seconds')) ?></span></div>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700"><?= Html::encode(Yii::t('app', 'Ready')) ?></span>
                </div>
                <div class="mt-5 space-y-3">
                    <?php foreach ([
                        ['task_alt', Yii::t('app', 'Understand your response'), Yii::t('app', 'Analyse meaning, structure and skill-specific signals.')],
                        ['fact_check', Yii::t('app', 'Explain the result'), Yii::t('app', 'Show what worked and where the answer can improve.')],
                        ['trending_up', Yii::t('app', 'Recommend the next step'), Yii::t('app', 'Turn feedback into a clear action for the next attempt.')],
                    ] as $item): ?>
                        <div class="flex gap-3 rounded-xl bg-[#f4f1e8] p-4">
                            <span class="material-symbols-outlined text-[#1769e0]" aria-hidden="true"><?= Html::encode($item[0]) ?></span>
                            <div><strong class="block text-sm"><?= Html::encode($item[1]) ?></strong><span class="mt-1 block text-xs leading-5 text-text-muted"><?= Html::encode($item[2]) ?></span></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="relative mt-9 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <?php foreach ([
                ['dynamic_form', Yii::t('app', 'Level-aware practice')],
                ['edit_note', Yii::t('app', 'Writing coach')],
                ['graphic_eq', Yii::t('app', 'Speaking intelligence')],
                ['headphones', Yii::t('app', 'Natural listening audio')],
            ] as $capability): ?>
                <div class="flex items-center gap-3 rounded-DEFAULT border border-white/10 bg-white/5 p-4">
                    <span class="material-symbols-outlined text-2xl text-primary-container" aria-hidden="true"><?= Html::encode($capability[0]) ?></span>
                    <strong class="text-sm"><?= Html::encode($capability[1]) ?></strong>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Golden Time explained -->
    <section id="golden-time" class="w-full grid grid-cols-1 lg:grid-cols-2 gap-10 lg:gap-16 items-center scroll-mt-24">
        <div class="rounded-DEFAULT border border-outline-variant bg-surface-container-lowest p-5 md:p-8 mochi-shadow">
            <div class="flex items-center justify-between gap-3 mb-4"><strong><?= Html::encode(Yii::t('app', 'Memory over time')) ?></strong><span class="rounded-full bg-[#f4f1e8] px-3 py-1 text-xs"><?= Html::encode(Yii::t('app', 'Illustration')) ?></span></div>
            <svg viewBox="0 0 560 300" class="w-full h-auto" role="img" aria-labelledby="memory-chart-title memory-chart-desc">
                <title id="memory-chart-title"><?= Html::encode(Yii::t('app', 'Golden Time memory curve')) ?></title>
                <desc id="memory-chart-desc"><?= Html::encode(Yii::t('app', 'Reviewing at Golden Time raises memory strength before it fades.')) ?></desc>
                <g fill="none" stroke="#ded7c4" stroke-width="1"><path d="M45 35V255H535"/><path stroke-dasharray="5 6" d="M45 105H535M45 180H535"/></g>
                <path d="M45 70C95 88 135 125 180 170C235 205 290 225 345 239C410 253 470 260 530 266" fill="none" stroke="#756e56" stroke-width="3" stroke-dasharray="8 7"/>
                <path d="M45 70C95 88 135 125 180 170V72C230 86 270 117 325 150V72C380 82 435 105 525 130" fill="none" stroke="#d99d00" stroke-width="4"/>
                <g fill="#ffcb05" stroke="#332900" stroke-width="2"><circle cx="180" cy="70" r="10"/><circle cx="325" cy="70" r="10"/></g>
                <g fill="#5e5a4c" font-size="14"><text x="44" y="284"><?= Html::encode(Yii::t('app', 'Learn')) ?></text><text x="445" y="284"><?= Html::encode(Yii::t('app', 'Time')) ?></text><text x="145" y="47"><?= Html::encode(Yii::t('app', 'Review 1')) ?></text><text x="290" y="47"><?= Html::encode(Yii::t('app', 'Review 2')) ?></text></g>
            </svg>
            <div class="mt-2 flex flex-wrap gap-5 text-sm text-text-muted"><span><i class="mr-2 inline-block h-1 w-7 bg-[#d99d00]"></i><?= Html::encode(Yii::t('app', 'With Golden Time')) ?></span><span><i class="mr-2 inline-block w-7 border-t-2 border-dashed border-[#756e56]"></i><?= Html::encode(Yii::t('app', 'Without review')) ?></span></div>
        </div>
        <div>
            <span class="inline-flex rounded-full bg-[#fff0b5] px-4 py-2 text-xs font-bold text-[#765800]">⚡ <?= Html::encode(Yii::t('app', 'Golden Time · Spaced repetition')) ?></span>
            <h2 class="mt-5 font-headline-lg text-headline-lg text-on-background"><?= Html::encode(Yii::t('app', 'Review just before forgetting, remember longer while studying less')) ?></h2>
            <div class="mt-8 space-y-6">
                <?php foreach ([
                    ['1', 'Learn new words', 'Meet each word through a compact flashcard with pronunciation, meaning and examples.'],
                    ['2', 'The system calculates the timing', 'Every Remembered or Review again response adjusts that word’s schedule.'],
                    ['3', 'Review at the Golden Time', 'The word returns when you are likely to forget it, helping move it into long-term memory.'],
                ] as $goldenStep): ?>
                    <div class="flex gap-4"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary-container font-bold text-on-primary-container"><?= $goldenStep[0] ?></span><div><h3 class="font-bold text-lg"><?= Html::encode(Yii::t('app', $goldenStep[1])) ?></h3><p class="mt-1 leading-6 text-text-muted"><?= Html::encode(Yii::t('app', $goldenStep[2])) ?></p></div></div>
                <?php endforeach; ?>
            </div>
            <a href="<?= Url::to(['/site/signup']) ?>" class="mt-8 inline-flex items-center gap-2 rounded-xl border border-outline-variant px-6 py-3.5 font-bold text-on-background" style="text-decoration:none;"><?= Html::encode(Yii::t('app', 'Open Golden Time')) ?><span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
        </div>
    </section>

    <!-- A learning session -->
    <section class="w-full">
        <div class="max-w-2xl">
            <p class="text-xs font-bold tracking-[.18em] uppercase text-[#8b6500] mb-4"><?= Html::encode(Yii::t('app', 'One learning session')) ?></p>
            <h2 class="font-headline-lg text-headline-lg text-on-background mb-4"><?= Html::encode(Yii::t('app', 'Short, complete and doable')) ?></h2>
            <p class="font-body-md text-body-md text-text-muted"><?= Html::encode(Yii::t('app', 'You do not have to finish everything. Choose the steps that fit the time you have today.')) ?></p>
        </div>
        <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-5">
            <?php foreach ([
                ['Step 1 · Quick review', 'Golden Time', 'Open Golden Time and review the words that are due.'],
                ['Step 2 · Main practice', 'One Reading or Listening activity', 'Choose an activity at your level, then review the explanation for every question.'],
                ['Step 3 · Feedback', 'Write or Speak a short response', 'Receive AI suggestions and know exactly what to practice next.'],
            ] as $sessionStep): ?>
                <article class="rounded-DEFAULT border border-outline-variant bg-surface-container-lowest p-7 mochi-shadow"><p class="text-xs font-bold uppercase tracking-wider text-[#8b6500]"><?= Html::encode(Yii::t('app', $sessionStep[0])) ?></p><h3 class="mt-4 text-xl font-bold"><?= Html::encode(Yii::t('app', $sessionStep[1])) ?></h3><p class="mt-3 leading-7 text-text-muted"><?= Html::encode(Yii::t('app', $sessionStep[2])) ?></p></article>
            <?php endforeach; ?>
        </div>
        <div class="relative mt-12 overflow-hidden rounded-xl bg-primary-container p-7 md:p-10">
            <div class="absolute -bottom-20 -left-12 h-48 w-48 rounded-full bg-white/25"></div>
            <div class="relative flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
                <div><h2 class="text-2xl md:text-3xl font-bold text-on-primary-container"><?= Html::encode(Yii::t('app', 'Start today, just a few minutes each day')) ?></h2><p class="mt-2 text-on-primary-container/75"><?= Html::encode(Yii::t('app', 'Choose your level, review your first cards and let Golden Time remind you next time.')) ?></p></div>
                <a href="<?= Url::to(['/site/signup']) ?>" class="shrink-0 inline-flex items-center gap-2 rounded-xl bg-[#201b08] px-7 py-4 font-bold text-white" style="text-decoration:none;"><?= Html::encode(Yii::t('app', 'Start learning for free')) ?><span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span></a>
            </div>
        </div>
    </section>
</main>

<footer class="bg-[#201b08] px-margin-mobile pt-12 pb-24 text-white md:px-gutter md:pb-12">
    <div class="mx-auto grid max-w-container-max grid-cols-1 gap-10 border-b border-white/10 pb-10 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div>
            <strong class="text-lg">EnglishWithHai</strong>
            <p class="mt-4 max-w-xs text-sm leading-6 text-white/55"><?= Html::encode(Yii::t('app', 'A focused English learning platform combining Golden Time, four skills and actionable AI feedback.')) ?></p>
        </div>
        <div>
            <strong class="text-xs uppercase tracking-widest text-white/70"><?= Html::encode(Yii::t('app', 'Learning')) ?></strong>
            <div class="mt-4 space-y-3 text-sm text-white/55">
                <a class="block text-inherit" href="<?= Url::to(['/course/index']) ?>"><?= Html::encode(Yii::t('app', 'Courses')) ?></a>
                <a class="block text-inherit" href="<?= Url::to(['/practice/index']) ?>"><?= Html::encode(Yii::t('app', 'Practice skills')) ?></a>
                <a class="block text-inherit" href="#golden-time">Golden Time</a>
            </div>
        </div>
        <div>
            <strong class="text-xs uppercase tracking-widest text-white/70">EnglishWithHai</strong>
            <div class="mt-4 space-y-3 text-sm text-white/55">
                <a class="block text-inherit" href="<?= Url::to(['/site/about']) ?>"><?= Html::encode(Yii::t('app', 'About')) ?></a>
                <a class="block text-inherit" href="#learning-path"><?= Html::encode(Yii::t('app', 'How it works')) ?></a>
                <a class="block text-inherit" href="<?= Url::to(['/site/contact']) ?>"><?= Html::encode(Yii::t('app', 'Contact')) ?></a>
            </div>
        </div>
        <div>
            <strong class="text-xs uppercase tracking-widest text-white/70"><?= Html::encode(Yii::t('app', 'Support')) ?></strong>
            <div class="mt-4 space-y-3 text-sm text-white/55">
                <a class="block text-inherit" href="#"><?= Html::encode(Yii::t('app', 'Terms of service')) ?></a>
                <a class="block text-inherit" href="#"><?= Html::encode(Yii::t('app', 'Privacy policy')) ?></a>
                <a class="block text-inherit" href="<?= Url::to(['/site/about']) ?>#faq"><?= Html::encode(Yii::t('app', 'Frequently asked questions')) ?></a>
            </div>
        </div>
    </div>
    <div class="mx-auto flex max-w-container-max flex-col gap-2 pt-6 text-xs text-white/40 md:flex-row md:justify-between">
        <span>© <?= date('Y') ?> EnglishWithHai. <?= Html::encode(Yii::t('app', 'All rights reserved.')) ?></span>
        <span>Learn · Connect · Grow</span>
    </div>
</footer>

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

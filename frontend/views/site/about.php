<?php

/** @var yii\web\View $this */
/** @var int $wordCount */
/** @var int $activityCount */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'About EnglishWithHai');
$isGuest = Yii::$app->user->isGuest;
$primaryUrl = $isGuest ? ['/site/signup'] : ['/site/index'];
$primaryLabel = $isGuest ? Yii::t('app', 'Start learning for free') : Yii::t('app', 'Continue learning');
$founder = Yii::$app->params['founder'] ?? [];
$safeHttpUrl = static function ($value) {
    $value = trim((string)$value);
    $scheme = strtolower((string)parse_url($value, PHP_URL_SCHEME));
    return filter_var($value, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true)
        ? $value
        : '';
};
$founderName = trim((string)($founder['name'] ?? '')) ?: Yii::t('app', 'Founder of EnglishWithHai');
$founderPhotoPath = Yii::getAlias((string)($founder['photoPath'] ?? ''), false);
$founderPhotoUrl = $founderPhotoPath !== false && is_file($founderPhotoPath)
    ? Url::to(['/site/founder-photo', 'v' => (int)filemtime($founderPhotoPath)])
    : $safeHttpUrl($founder['photoUrl'] ?? '');
$founderEmail = filter_var(trim((string)($founder['email'] ?? '')), FILTER_VALIDATE_EMAIL) ?: '';
$founderLinks = array_values(array_filter([
    ['icon' => 'public', 'label' => 'Facebook', 'url' => $safeHttpUrl($founder['facebookUrl'] ?? '')],
    ['icon' => 'photo_camera', 'label' => 'Instagram', 'url' => $safeHttpUrl($founder['instagramUrl'] ?? '')],
    ['icon' => 'mail', 'label' => Yii::t('app', 'Email'), 'url' => $founderEmail === '' ? '' : 'mailto:' . $founderEmail],
], static function ($link) {
    return $link['url'] !== '';
}));
$formatCount = static function ($count) {
    return $count > 0 ? number_format((int)$count, 0, ',', '.') : '—';
};
$principles = [
    ['schedule', Yii::t('app', 'The right time'), Yii::t('app', 'Golden Time brings each review back near the moment you are likely to forget.')],
    ['route', Yii::t('app', 'The right level'), Yii::t('app', 'CEFR-aligned practice keeps challenge and current ability in balance.')],
    ['forum', Yii::t('app', 'The right feedback'), Yii::t('app', 'AI explains each result and turns it into a useful next step.')],
];
$steps = [
    ['1', Yii::t('app', 'Choose your current level'), Yii::t('app', 'Start from A1 to C2 so the learning path matches your foundation.')],
    ['2', Yii::t('app', 'Practise four skills'), Yii::t('app', 'Read, listen, write and speak through focused activities.')],
    ['3', Yii::t('app', 'Receive AI feedback'), Yii::t('app', 'Get scoring, explanations and specific guidance after each response.')],
    ['4', Yii::t('app', 'Review with Golden Time'), Yii::t('app', 'Return to vocabulary at the right moment to strengthen long-term memory.')],
];
$aiCapabilities = [
    ['dynamic_form', Yii::t('app', 'Level-aware practice'), Yii::t('app', 'Generate activities that match the selected skill, topic and CEFR level.')],
    ['edit_note', Yii::t('app', 'Writing coach'), Yii::t('app', 'Get structured scoring, focused hints and specific suggestions to improve your writing.')],
    ['graphic_eq', Yii::t('app', 'Speaking intelligence'), Yii::t('app', 'Turn speech into a transcript and receive feedback on pronunciation, fluency and delivery.')],
    ['headphones', Yii::t('app', 'Natural listening audio'), Yii::t('app', 'Practise listening with AI-generated speech designed for the activity and learning level.')],
];
$audiences = [
    ['school', Yii::t('app', 'Independent learners'), Yii::t('app', 'Build a sustainable routine with clear next steps and visible progress.')],
    ['restart_alt', Yii::t('app', 'Returning learners'), Yii::t('app', 'Rebuild forgotten foundations without starting over from the beginning.')],
    ['target', Yii::t('app', 'Goal-focused learners'), Yii::t('app', 'Strengthen vocabulary and communication skills for study, work and daily life.')],
];
$faqs = [
    [Yii::t('app', 'Can I start learning for free?'), Yii::t('app', 'Yes. You can create an account, choose a course and begin with the available learning activities without an initial payment.')],
    [Yii::t('app', 'Where should I begin if I do not know my level?'), Yii::t('app', 'Start with a familiar level and adjust after trying a few activities. The CEFR pathway makes it easy to move up or down.')],
    [Yii::t('app', 'What is Golden Time?'), Yii::t('app', 'Golden Time uses spaced repetition to bring vocabulary back near the moment you may forget it, helping strengthen long-term memory.')],
    [Yii::t('app', 'What happens if AI is unavailable or gives an imperfect response?'), Yii::t('app', 'AI supports the learning flow rather than replacing it. Safe fallbacks preserve work where possible, and you can retry or continue with core activities.')],
    [Yii::t('app', 'Can I learn on a phone?'), Yii::t('app', 'Yes. The learner experience is responsive and supports study on both mobile and desktop screens.')],
];
?>

<main class="w-full overflow-hidden pb-0">
    <section class="relative bg-[#fffdf7] px-margin-mobile py-14 md:px-gutter md:py-20">
        <div class="absolute right-0 top-0 h-full w-2/5 bg-[radial-gradient(circle_at_70%_22%,rgba(255,200,0,.22),transparent_45%)]"></div>
        <div class="relative mx-auto grid max-w-container-max grid-cols-1 items-center gap-12 lg:grid-cols-[1.05fr_.95fr]">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-[#fff1b8] px-4 py-2 font-label-bold text-label-bold text-[#6e5600]">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">auto_stories</span>
                    <?= Html::encode(Yii::t('app', 'The EnglishWithHai story')) ?>
                </span>
                <h1 class="mt-6 max-w-2xl font-display-xl text-[40px] leading-[48px] text-on-background md:text-[56px] md:leading-[64px]">
                    <?= Html::encode(Yii::t('app', 'How can learners not only study more, but truly')) ?>
                    <span class="relative inline-block whitespace-nowrap">
                        <span class="relative z-10"><?= Html::encode(Yii::t('app', 'remember and use')) ?></span>
                        <span class="absolute bottom-1 left-0 h-3 w-full -rotate-1 rounded-full bg-primary-container/75" aria-hidden="true"></span>
                    </span>
                    <?= Html::encode(Yii::t('app', 'English?')) ?>
                </h1>
                <p class="mt-6 max-w-xl font-body-md text-body-md text-text-muted">
                    <?= Html::encode(Yii::t('app', 'EnglishWithHai was built from the belief that lasting progress needs more than content. Learners need the right timing, the right level and feedback that leads to action.')) ?>
                </p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="<?= Url::to($primaryUrl) ?>" class="inline-flex items-center gap-2 rounded-xl bg-primary-container px-6 py-3.5 font-label-bold text-on-primary-container mochi-shadow-hover" style="text-decoration:none;">
                        <?= Html::encode($primaryLabel) ?>
                        <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                    </a>
                    <a href="#learning-path" class="inline-flex items-center rounded-xl border border-outline-variant bg-white px-6 py-3.5 font-label-bold text-on-surface" style="text-decoration:none;">
                        <?= Html::encode(Yii::t('app', 'See how it works')) ?>
                    </a>
                </div>
            </div>

            <div class="relative mx-auto w-full max-w-[440px] pb-8">
                <div class="rotate-[-1deg] rounded-[28px] bg-white p-6 shadow-[0_24px_70px_rgba(71,57,16,.16)] md:p-8">
                    <div class="flex items-center justify-between text-xs font-bold text-text-muted">
                        <span class="inline-flex items-center gap-1 rounded-full bg-[#fff4c9] px-3 py-1.5 text-[#705800]"><span class="material-symbols-outlined text-sm">bolt</span>Golden Time</span>
                        <span><?= Html::encode(Yii::t('app', 'Next review is ready')) ?></span>
                    </div>
                    <div class="mt-4 h-2 overflow-hidden rounded-full bg-[#eee9da]"><span class="block h-full w-2/5 rounded-full bg-primary-container"></span></div>
                    <div class="py-8 text-center">
                        <span class="text-xs text-text-muted"><?= Html::encode(Yii::t('app', 'Vocabulary')) ?></span>
                        <strong class="mt-1 block font-display-xl text-5xl text-on-background">ability</strong>
                        <span class="mt-2 block text-sm text-text-muted">/əˈbɪləti/</span>
                    </div>
                    <div class="rounded-xl bg-[#f2eee2] p-4">
                        <strong class="block text-lg text-on-background">khả năng</strong>
                        <span class="mt-1 block text-sm text-text-muted">He has the ability to learn quickly.</span>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <button type="button" class="rounded-xl border border-outline-variant bg-white px-3 py-3 text-sm font-bold text-on-surface"><?= Html::encode(Yii::t('app', 'Review again')) ?></button>
                        <button type="button" class="rounded-xl bg-primary-container px-3 py-3 text-sm font-bold text-on-primary-container"><?= Html::encode(Yii::t('app', 'Remembered')) ?></button>
                    </div>
                </div>
                <div class="absolute -bottom-1 left-4 flex items-center gap-3 rounded-xl bg-white px-4 py-3 shadow-xl md:-left-8">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#eef3ff] text-[#1769e0]"><span class="material-symbols-outlined">menu_book</span></span>
                    <div><strong class="block text-sm text-on-background"><?= Html::encode(Yii::t('app', 'Reading · B1')) ?></strong><span class="text-xs text-text-muted"><?= Html::encode(Yii::t('app', 'In progress')) ?></span></div>
                </div>
            </div>
        </div>
    </section>

    <section class="border-y border-outline-variant bg-white px-margin-mobile py-8 md:px-gutter">
        <div class="mx-auto grid max-w-container-max grid-cols-2 gap-y-8 md:grid-cols-4">
            <?php foreach ([
                [$formatCount($wordCount), Yii::t('app', 'Vocabulary entries in the learning library')],
                [$formatCount($activityCount), Yii::t('app', 'Active activities across all skills')],
                ['4', Yii::t('app', 'Skills: Reading, Listening, Writing and Speaking')],
                ['A1–C2', Yii::t('app', 'A complete CEFR learning path')],
            ] as $index => $metric): ?>
                <div class="border-l-2 border-primary-container px-5 <?= $index > 1 ? 'mt-1 md:mt-0' : '' ?>">
                    <strong class="block font-headline-lg text-3xl text-on-background"><?= Html::encode($metric[0]) ?></strong>
                    <span class="mt-1 block text-xs leading-5 text-text-muted"><?= Html::encode($metric[1]) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="bg-[#f8f5ec] px-margin-mobile py-16 md:px-gutter md:py-20">
        <div class="mx-auto max-w-container-max">
            <div class="mx-auto max-w-2xl text-center">
                <p class="font-label-bold text-label-bold uppercase tracking-[.18em] text-[#9b7600]"><?= Html::encode(Yii::t('app', 'Three learning principles')) ?></p>
                <h2 class="mt-3 font-headline-lg text-headline-lg text-on-background"><?= Html::encode(Yii::t('app', 'Learning well matters more than learning a lot')) ?></h2>
                <p class="mt-3 font-body-md text-body-md text-text-muted"><?= Html::encode(Yii::t('app', 'Every EnglishWithHai feature follows these three principles.')) ?></p>
            </div>
            <div class="mt-10 grid grid-cols-1 gap-5 md:grid-cols-3">
                <?php foreach ($principles as $principle): ?>
                    <article class="rounded-DEFAULT border border-outline-variant bg-white p-7 shadow-[0_10px_30px_rgba(49,39,9,.06)]">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#fff0b5] text-[#8b6500]"><span class="material-symbols-outlined"><?= Html::encode($principle[0]) ?></span></span>
                        <h3 class="mt-5 text-xl font-bold text-on-background"><?= Html::encode($principle[1]) ?></h3>
                        <p class="mt-2 font-body-md text-body-md text-text-muted"><?= Html::encode($principle[2]) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="mt-6 flex gap-4 rounded-DEFAULT bg-[#201b08] p-6 text-white md:px-8">
                <span class="material-symbols-outlined shrink-0 text-primary-container">flag</span>
                <div><p class="text-xs font-bold uppercase tracking-widest text-primary-container"><?= Html::encode(Yii::t('app', 'That idea became our mission')) ?></p><p class="mt-2 text-lg font-semibold"><?= Html::encode(Yii::t('app', 'Make effective English learning feel clear, personal and sustainable.')) ?></p></div>
            </div>
        </div>
    </section>

    <section id="learning-path" class="bg-white px-margin-mobile py-16 md:px-gutter md:py-20 scroll-mt-20">
        <div class="mx-auto max-w-container-max">
            <div class="mx-auto max-w-2xl text-center">
                <p class="font-label-bold text-label-bold uppercase tracking-[.18em] text-[#9b7600]"><?= Html::encode(Yii::t('app', 'How EnglishWithHai works')) ?></p>
                <h2 class="mt-3 font-headline-lg text-headline-lg text-on-background"><?= Html::encode(Yii::t('app', 'Four steps from today to a lasting learning habit')) ?></h2>
                <p class="mt-3 font-body-md text-body-md text-text-muted"><?= Html::encode(Yii::t('app', 'Each step is simple, connected and designed for steady progress.')) ?></p>
            </div>
            <div class="mt-10 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($steps as $step): ?>
                    <article class="rounded-DEFAULT border border-outline-variant bg-white p-6 shadow-[0_8px_24px_rgba(49,39,9,.05)]">
                        <span class="flex h-10 w-10 items-center justify-center rounded-full bg-primary-container font-bold text-on-primary-container"><?= Html::encode($step[0]) ?></span>
                        <h3 class="mt-5 text-lg font-bold text-on-background"><?= Html::encode($step[1]) ?></h3>
                        <p class="mt-2 text-sm leading-6 text-text-muted"><?= Html::encode($step[2]) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="bg-[#f8f5ec] px-margin-mobile py-16 md:px-gutter md:py-20">
        <div class="relative mx-auto max-w-container-max overflow-hidden rounded-[28px] bg-[#201b08] p-7 text-white md:p-12">
            <div class="absolute -right-24 -top-24 h-72 w-72 rounded-full bg-primary-container/10 blur-2xl"></div>
            <div class="relative grid grid-cols-1 gap-10 lg:grid-cols-[1fr_.9fr]">
                <div>
                    <span class="inline-flex items-center gap-2 rounded-full bg-[#fff0b5] px-4 py-2 text-xs font-bold text-[#6e5600]"><span class="material-symbols-outlined text-base">auto_awesome</span><?= Html::encode(Yii::t('app', 'AI throughout every practice session')) ?></span>
                    <h2 class="mt-6 max-w-xl text-[34px] font-bold leading-[42px] md:text-[42px] md:leading-[50px]"><?= Html::encode(Yii::t('app', 'AI that turns every answer into a useful next step')) ?></h2>
                    <p class="mt-5 max-w-xl text-base leading-7 text-white/70"><?= Html::encode(Yii::t('app', 'Go beyond right or wrong. EnglishWithHai uses AI to create relevant practice, understand your response and show how to improve.')) ?></p>
                    <div class="mt-6 flex flex-wrap gap-2"><?php foreach ([Yii::t('app', 'Reading'), Yii::t('app', 'Listening'), Yii::t('app', 'Writing'), Yii::t('app', 'Speaking')] as $skill): ?><span class="rounded-full border border-white/20 px-4 py-2 text-xs font-bold"><?= Html::encode($skill) ?></span><?php endforeach; ?></div>
                </div>
                <div class="rounded-DEFAULT bg-white p-6 text-on-background">
                    <div class="flex items-center justify-between"><div><strong class="block"><?= Html::encode(Yii::t('app', 'AI learning companion')) ?></strong><span class="text-xs text-text-muted"><?= Html::encode(Yii::t('app', 'Personal feedback in seconds')) ?></span></div><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700"><?= Html::encode(Yii::t('app', 'Ready')) ?></span></div>
                    <div class="mt-5 space-y-3">
                        <?php foreach ([['task_alt', Yii::t('app', 'Understand your response'), Yii::t('app', 'Analyse meaning, structure and skill-specific signals.')], ['fact_check', Yii::t('app', 'Explain the result'), Yii::t('app', 'Show what worked and where the answer can improve.')], ['trending_up', Yii::t('app', 'Recommend the next step'), Yii::t('app', 'Turn feedback into a clear action for the next attempt.')]] as $item): ?>
                            <div class="flex gap-3 rounded-xl bg-[#f4f1e8] p-4"><span class="material-symbols-outlined text-[#1769e0]"><?= Html::encode($item[0]) ?></span><div><strong class="block text-sm"><?= Html::encode($item[1]) ?></strong><span class="mt-1 block text-xs leading-5 text-text-muted"><?= Html::encode($item[2]) ?></span></div></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="relative mt-9 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($aiCapabilities as $capability): ?>
                    <article class="rounded-DEFAULT border border-white/10 bg-white/5 p-5"><span class="material-symbols-outlined text-3xl text-primary-container"><?= Html::encode($capability[0]) ?></span><h3 class="mt-4 font-bold"><?= Html::encode($capability[1]) ?></h3><p class="mt-2 text-sm leading-6 text-white/65"><?= Html::encode($capability[2]) ?></p></article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="bg-[#f8f5ec] px-margin-mobile pb-16 md:px-gutter md:pb-20">
        <div class="mx-auto grid max-w-container-max grid-cols-1 items-center gap-12 lg:grid-cols-2">
            <div>
                <p class="font-label-bold text-label-bold uppercase tracking-[.18em] text-[#9b7600]"><?= Html::encode(Yii::t('app', 'Our learning philosophy')) ?></p>
                <h2 class="mt-3 font-headline-lg text-[38px] leading-[46px] text-on-background"><?= Html::encode(Yii::t('app', 'Less cramming. More consistency.')) ?></h2>
                <p class="mt-5 font-body-lg text-body-lg text-text-muted"><?= Html::encode(Yii::t('app', 'Lasting progress comes from practising the right material at the right level and returning to it at the right time.')) ?></p>
                <div class="mt-7 space-y-3"><?php foreach ([Yii::t('app', 'Small, focused learning steps that fit into everyday life.'), Yii::t('app', 'Feedback that shows both progress and the next useful action.'), Yii::t('app', 'Technology that supports learners without replacing their effort.')] as $item): ?><p class="flex gap-3 text-sm leading-6 text-on-surface"><span class="material-symbols-outlined text-emerald-600">check_circle</span><?= Html::encode($item) ?></p><?php endforeach; ?></div>
            </div>
            <div class="space-y-4">
                <?php foreach ($audiences as $audience): ?>
                    <article class="flex gap-4 rounded-DEFAULT border border-outline-variant bg-white p-5 shadow-[0_8px_24px_rgba(49,39,9,.05)]"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#fff0b5] text-[#8b6500]"><span class="material-symbols-outlined"><?= Html::encode($audience[0]) ?></span></span><div><h3 class="font-bold text-on-background"><?= Html::encode($audience[1]) ?></h3><p class="mt-1 text-sm leading-6 text-text-muted"><?= Html::encode($audience[2]) ?></p></div><span class="material-symbols-outlined ml-auto text-text-muted">chevron_right</span></article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="bg-[#f8f5ec] px-margin-mobile pb-16 md:px-gutter md:pb-20">
        <div class="mx-auto max-w-container-max rounded-[24px] border border-outline-variant bg-white p-6 shadow-[0_14px_40px_rgba(49,39,9,.07)] md:p-8">
            <div class="grid grid-cols-1 gap-8 md:grid-cols-[260px_1fr] md:items-stretch">
                <div class="relative flex min-h-[280px] items-center justify-center overflow-hidden rounded-DEFAULT border border-dashed border-[#d4b54e] bg-[#fff8dc]">
                    <?php if ($founderPhotoUrl !== ''): ?>
                        <img src="<?= Html::encode($founderPhotoUrl) ?>" alt="<?= Html::encode($founderName) ?>" class="absolute inset-0 h-full w-full object-cover">
                    <?php else: ?>
                        <div class="relative text-center text-[#8b6500]">
                            <span class="material-symbols-outlined text-6xl" aria-hidden="true">person</span>
                            <strong class="mt-3 block text-sm"><?= Html::encode(Yii::t('app', 'Founder portrait')) ?></strong>
                            <span class="mt-1 block text-xs opacity-70"><?= Html::encode(Yii::t('app', 'Recommended ratio: 1:1')) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="flex flex-col justify-center">
                    <p class="font-label-bold text-label-bold uppercase tracking-[.18em] text-[#9b7600]"><?= Html::encode(Yii::t('app', 'Founder')) ?></p>
                    <h2 class="mt-2 font-headline-lg text-headline-lg text-on-background"><?= Html::encode($founderName) ?></h2>
                    <p class="mt-1 text-sm font-semibold text-text-muted"><?= Html::encode(Yii::t('app', 'The person behind EnglishWithHai')) ?></p>
                    <blockquote class="mt-6 border-l-4 border-primary-container pl-5 text-lg font-semibold leading-8 text-on-background">
                        “<?= Html::encode(Yii::t('app', 'Learning English should not be about cramming. Every day, a little at the right time and with the right guidance can create lasting change.')) ?>”
                    </blockquote>
                    <p class="mt-5 text-sm leading-7 text-text-muted"><?= Html::encode(Yii::t('app', 'EnglishWithHai began with a desire to build a clearer and more sustainable learning journey—combining Golden Time, CEFR practice across four skills and AI feedback that learners can act on.')) ?></p>
                    <div class="mt-5 flex flex-wrap gap-2">
                        <?php foreach ([Yii::t('app', 'Learning design'), Yii::t('app', 'English education'), Yii::t('app', 'Learning technology')] as $expertise): ?>
                            <span class="rounded-full border border-outline-variant bg-[#faf8f1] px-3 py-1.5 text-xs font-semibold text-on-surface"><?= Html::encode($expertise) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($founderLinks): ?>
                        <div class="mt-6 flex flex-wrap gap-3">
                            <?php foreach ($founderLinks as $link): ?>
                                <a href="<?= Html::encode($link['url']) ?>" class="inline-flex items-center gap-2 rounded-xl border border-outline-variant px-3 py-2 text-sm font-semibold text-on-surface" style="text-decoration:none;" target="_blank" rel="noopener noreferrer">
                                    <span class="material-symbols-outlined text-lg" aria-hidden="true"><?= Html::encode($link['icon']) ?></span>
                                    <?= Html::encode($link['label']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section id="faq" class="bg-white px-margin-mobile py-16 md:px-gutter md:py-20 scroll-mt-20">
        <div class="mx-auto grid max-w-container-max grid-cols-1 gap-12 lg:grid-cols-[.7fr_1.3fr]">
            <div><p class="font-label-bold text-label-bold uppercase tracking-[.18em] text-[#9b7600]"><?= Html::encode(Yii::t('app', 'Frequently asked questions')) ?></p><h2 class="mt-3 font-headline-lg text-headline-lg text-on-background"><?= Html::encode(Yii::t('app', 'Things you may want to know before getting started')) ?></h2><p class="mt-4 text-sm leading-6 text-text-muted"><?= Html::encode(Yii::t('app', 'Still have a question?')) ?> <a class="font-bold text-[#705800]" href="<?= Url::to(['/site/contact']) ?>"><?= Html::encode(Yii::t('app', 'Contact us.')) ?></a></p></div>
            <div class="divide-y divide-outline-variant border-y border-outline-variant">
                <?php foreach ($faqs as $index => $faq): ?>
                    <details class="group py-5" <?= $index === 0 ? 'open' : '' ?>><summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-bold text-on-background"><?= Html::encode($faq[0]) ?><span class="material-symbols-outlined transition-transform group-open:rotate-180">expand_more</span></summary><p class="mt-3 max-w-2xl pr-10 text-sm leading-6 text-text-muted"><?= Html::encode($faq[1]) ?></p></details>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="bg-[#f8f5ec] px-margin-mobile py-16 md:px-gutter md:py-20">
        <div class="relative mx-auto max-w-container-max overflow-hidden rounded-[28px] bg-primary-container px-6 py-12 text-center md:px-12">
            <div class="absolute -bottom-20 -left-16 h-60 w-60 rounded-full bg-white/25"></div>
            <div class="relative mx-auto max-w-2xl"><h2 class="font-headline-lg text-headline-lg text-on-primary-container"><?= Html::encode(Yii::t('app', 'Ready to build a learning habit that lasts?')) ?></h2><p class="mt-4 text-base text-on-primary-container/75"><?= Html::encode(Yii::t('app', 'Start from your current level and let each learning session guide the next one.')) ?></p><a href="<?= Url::to($primaryUrl) ?>" class="mt-7 inline-flex items-center gap-2 rounded-xl bg-[#201b08] px-6 py-3.5 font-bold text-white" style="text-decoration:none;"><?= Html::encode($primaryLabel) ?><span class="material-symbols-outlined">arrow_forward</span></a></div>
        </div>
    </section>
</main>

<footer class="bg-[#201b08] px-margin-mobile py-12 text-white md:px-gutter">
    <div class="mx-auto grid max-w-container-max grid-cols-1 gap-10 border-b border-white/10 pb-10 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div><strong class="text-lg">EnglishWithHai</strong><p class="mt-4 max-w-xs text-sm leading-6 text-white/55"><?= Html::encode(Yii::t('app', 'A focused English learning platform combining Golden Time, four skills and actionable AI feedback.')) ?></p></div>
        <div><strong class="text-xs uppercase tracking-widest text-white/70"><?= Html::encode(Yii::t('app', 'Learning')) ?></strong><div class="mt-4 space-y-3 text-sm text-white/55"><a class="block text-inherit" href="<?= Url::to(['/course/index']) ?>"><?= Html::encode(Yii::t('app', 'Courses')) ?></a><a class="block text-inherit" href="<?= Url::to(['/practice/index']) ?>"><?= Html::encode(Yii::t('app', 'Practice skills')) ?></a><a class="block text-inherit" href="<?= Url::to(['/site/index']) ?>#golden-time">Golden Time</a></div></div>
        <div><strong class="text-xs uppercase tracking-widest text-white/70">EnglishWithHai</strong><div class="mt-4 space-y-3 text-sm text-white/55"><a class="block text-inherit" href="<?= Url::to(['/site/about']) ?>"><?= Html::encode(Yii::t('app', 'About')) ?></a><a class="block text-inherit" href="#learning-path"><?= Html::encode(Yii::t('app', 'How it works')) ?></a><a class="block text-inherit" href="<?= Url::to(['/site/contact']) ?>"><?= Html::encode(Yii::t('app', 'Contact')) ?></a></div></div>
        <div><strong class="text-xs uppercase tracking-widest text-white/70"><?= Html::encode(Yii::t('app', 'Support')) ?></strong><div class="mt-4 space-y-3 text-sm text-white/55"><a class="block text-inherit" href="#"><?= Html::encode(Yii::t('app', 'Terms of service')) ?></a><a class="block text-inherit" href="#"><?= Html::encode(Yii::t('app', 'Privacy policy')) ?></a><a class="block text-inherit" href="#faq"><?= Html::encode(Yii::t('app', 'Frequently asked questions')) ?></a></div></div>
    </div>
    <div class="mx-auto flex max-w-container-max flex-col gap-2 pt-6 text-xs text-white/40 md:flex-row md:justify-between"><span>© <?= date('Y') ?> EnglishWithHai. <?= Html::encode(Yii::t('app', 'All rights reserved.')) ?></span><span>Learn · Connect · Grow</span></div>
</footer>

<nav class="fixed bottom-0 z-50 flex w-full items-center justify-around rounded-t-xl bg-surface px-4 py-2 shadow-[0_-10px_30px_rgba(0,0,0,0.05)] md:hidden" aria-label="<?= Html::encode(Yii::t('app', 'Main navigation')) ?>">
    <a href="<?= Url::to(['/site/index']) ?>" class="flex w-16 flex-col items-center justify-center rounded-xl p-2 text-on-surface-variant" style="text-decoration:none;"><span class="material-symbols-outlined">home</span><span class="mt-1 font-label-sm text-label-sm"><?= Html::encode(Yii::t('app', 'Home')) ?></span></a>
    <a href="<?= Url::to(['/site/about']) ?>" class="flex w-16 flex-col items-center justify-center rounded-xl bg-primary-container p-2 text-on-primary-container" style="text-decoration:none;" aria-current="page"><span class="material-symbols-outlined">info</span><span class="mt-1 font-label-sm text-label-sm"><?= Html::encode(Yii::t('app', 'About')) ?></span></a>
    <a href="<?= Url::to($isGuest ? ['/site/login'] : ['/site/index']) ?>" class="flex w-16 flex-col items-center justify-center rounded-xl p-2 text-on-surface-variant" style="text-decoration:none;"><span class="material-symbols-outlined"><?= $isGuest ? 'login' : 'school' ?></span><span class="mt-1 font-label-sm text-label-sm"><?= Html::encode($isGuest ? Yii::t('app', 'Login') : Yii::t('app', 'Learn')) ?></span></a>
</nav>

<?php

/** @var yii\web\View $this */
/** @var frontend\models\ContactForm $model */

use yii\bootstrap5\ActiveForm;
use yii\bootstrap5\Html;
use yii\captcha\Captcha;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Contact EnglishWithHai');
$inputClass = 'w-full rounded-xl border border-outline-variant bg-white px-4 py-3 text-on-background outline-none transition focus:border-[#c99a00] focus:ring-2 focus:ring-[#ffcb05]/20';
?>

<main class="site-editorial-page site-contact-page bg-[#f8f5ec] px-margin-mobile py-14 md:px-gutter md:py-20">
    <section class="mx-auto grid max-w-container-max grid-cols-1 gap-10 lg:grid-cols-[.8fr_1.2fr] lg:gap-16">
        <div class="lg:pt-8">
            <span class="inline-flex items-center gap-2 rounded-full bg-primary-container px-4 py-2 text-xs font-bold text-on-primary-container"><span class="material-symbols-outlined text-base" aria-hidden="true">forum</span><?= Html::encode(Yii::t('app', 'Contact us')) ?></span>
            <h1 class="mt-6 max-w-xl font-display-xl text-display-xl text-on-background"><?= Html::encode(Yii::t('app', 'Let’s talk about your learning journey')) ?></h1>
            <p class="mt-5 max-w-lg text-base leading-7 text-text-muted"><?= Html::encode(Yii::t('app', 'Have a question about courses, learning features or collaboration? Send us a message and we will get back to you as soon as possible.')) ?></p>

            <div class="mt-10 space-y-4">
                <?php foreach ([
                    ['school', Yii::t('app', 'Learning support'), Yii::t('app', 'Questions about courses, four-skill practice and Golden Time.')],
                    ['handshake', Yii::t('app', 'Partnerships'), Yii::t('app', 'Ideas for education, content or technology collaboration.')],
                    ['schedule', Yii::t('app', 'Response time'), Yii::t('app', 'We normally respond within 1–2 business days.')],
                ] as $contactItem): ?>
                    <div class="flex gap-4 rounded-DEFAULT border border-outline-variant bg-white/70 p-4">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#fff0b5] text-[#765800]"><span class="material-symbols-outlined" aria-hidden="true"><?= Html::encode($contactItem[0]) ?></span></span>
                        <div><strong class="block text-on-background"><?= Html::encode($contactItem[1]) ?></strong><span class="mt-1 block text-sm leading-6 text-text-muted"><?= Html::encode($contactItem[2]) ?></span></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="rounded-[28px] border border-outline-variant bg-white p-6 shadow-[0_20px_60px_rgba(71,58,17,.08)] md:p-10">
            <div class="mb-8"><p class="text-xs font-bold uppercase tracking-[.18em] text-[#9b7600]"><?= Html::encode(Yii::t('app', 'Send a message')) ?></p><h2 class="mt-3 text-2xl font-bold text-on-background"><?= Html::encode(Yii::t('app', 'How can we help?')) ?></h2></div>

            <?php $form = ActiveForm::begin([
                'id' => 'contact-form',
                'fieldConfig' => [
                    'options' => ['class' => 'mb-5'],
                    'labelOptions' => ['class' => 'mb-2 block text-sm font-bold text-on-background'],
                    'errorOptions' => ['class' => 'mt-2 text-sm text-red-600'],
                ],
            ]); ?>

            <div class="grid grid-cols-1 gap-x-5 md:grid-cols-2">
                <?= $form->field($model, 'name')->textInput(['autofocus' => true, 'class' => $inputClass, 'placeholder' => Yii::t('app', 'Enter your name')]) ?>
                <?= $form->field($model, 'email')->input('email', ['class' => $inputClass, 'placeholder' => 'you@example.com']) ?>
            </div>
            <?= $form->field($model, 'subject')->textInput(['class' => $inputClass, 'placeholder' => Yii::t('app', 'What would you like to discuss?')]) ?>
            <?= $form->field($model, 'body')->textarea(['rows' => 6, 'class' => $inputClass . ' resize-y', 'placeholder' => Yii::t('app', 'Tell us how we can help...')]) ?>
            <?= $form->field($model, 'verifyCode')->widget(Captcha::class, [
                'template' => '<div class="flex flex-col gap-3 sm:flex-row sm:items-center"><div class="overflow-hidden rounded-xl border border-outline-variant bg-[#f8f5ec] p-1">{image}</div><div class="flex-1">{input}</div></div>',
                'options' => ['class' => $inputClass, 'placeholder' => Yii::t('app', 'Enter the code shown'), 'autocomplete' => 'off'],
            ]) ?>
            <?= Html::submitButton(Html::encode(Yii::t('app', 'Send message')) . '<span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>', ['class' => 'mt-2 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-primary-container px-7 py-4 font-bold text-on-primary-container site-shadow-hover', 'name' => 'contact-button']) ?>
            <?php ActiveForm::end(); ?>
        </div>
    </section>
</main>

<footer class="bg-[#201b08] px-margin-mobile pt-12 pb-24 text-white md:px-gutter md:pb-12">
    <div class="mx-auto grid max-w-container-max grid-cols-1 gap-10 border-b border-white/10 pb-10 md:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div><strong class="text-lg">EnglishWithHai</strong><p class="mt-4 max-w-xs text-sm leading-6 text-white/55"><?= Html::encode(Yii::t('app', 'A focused English learning platform combining Golden Time, four skills and actionable AI feedback.')) ?></p></div>
        <div><strong class="text-xs uppercase tracking-widest text-white/70"><?= Html::encode(Yii::t('app', 'Learning')) ?></strong><div class="mt-4 space-y-3 text-sm text-white/55"><a class="block text-inherit" href="<?= Url::to(['/course/index']) ?>"><?= Html::encode(Yii::t('app', 'Courses')) ?></a><a class="block text-inherit" href="<?= Url::to(['/practice/index']) ?>"><?= Html::encode(Yii::t('app', 'Practice skills')) ?></a><a class="block text-inherit" href="<?= Url::to(['/site/index']) ?>#golden-time">Golden Time</a></div></div>
        <div><strong class="text-xs uppercase tracking-widest text-white/70">EnglishWithHai</strong><div class="mt-4 space-y-3 text-sm text-white/55"><a class="block text-inherit" href="<?= Url::to(['/site/about']) ?>"><?= Html::encode(Yii::t('app', 'About')) ?></a><a class="block text-inherit" href="<?= Url::to(['/site/index']) ?>#learning-path"><?= Html::encode(Yii::t('app', 'How it works')) ?></a><a class="block text-white" href="<?= Url::to(['/site/contact']) ?>" aria-current="page"><?= Html::encode(Yii::t('app', 'Contact')) ?></a></div></div>
        <div><strong class="text-xs uppercase tracking-widest text-white/70"><?= Html::encode(Yii::t('app', 'Support')) ?></strong><div class="mt-4 space-y-3 text-sm text-white/55"><a class="block text-inherit" href="#"><?= Html::encode(Yii::t('app', 'Terms of service')) ?></a><a class="block text-inherit" href="#"><?= Html::encode(Yii::t('app', 'Privacy policy')) ?></a><a class="block text-inherit" href="<?= Url::to(['/site/about']) ?>#faq"><?= Html::encode(Yii::t('app', 'Frequently asked questions')) ?></a></div></div>
    </div>
    <div class="mx-auto grid max-w-container-max grid-cols-1 items-center gap-4 pt-6 text-xs text-white/40 md:grid-cols-[1fr_auto_1fr]"><span>© <?= date('Y') ?> EnglishWithHai. <?= Html::encode(Yii::t('app', 'All rights reserved.')) ?></span><?= $this->render('_footer_contact_links') ?><span class="md:justify-self-end">Learn · Connect · Grow</span></div>
</footer>

<nav class="site-bottom-mobile-nav fixed bottom-0 z-50 flex w-full items-center justify-around rounded-t-xl bg-surface px-4 py-2 shadow-[0_-10px_30px_rgba(0,0,0,0.05)] md:hidden" aria-label="<?= Html::encode(Yii::t('app', 'Main navigation')) ?>">
    <a href="<?= Url::to(['/site/index']) ?>" class="flex w-16 flex-col items-center justify-center rounded-xl p-2 text-on-surface-variant" style="text-decoration:none;"><span class="material-symbols-outlined">home</span><span class="mt-1 font-label-sm text-label-sm"><?= Html::encode(Yii::t('app', 'Home')) ?></span></a>
    <a href="<?= Url::to(['/site/about']) ?>" class="flex w-16 flex-col items-center justify-center rounded-xl p-2 text-on-surface-variant" style="text-decoration:none;"><span class="material-symbols-outlined">info</span><span class="mt-1 font-label-sm text-label-sm"><?= Html::encode(Yii::t('app', 'About')) ?></span></a>
    <a href="<?= Url::to(['/site/contact']) ?>" class="flex w-16 flex-col items-center justify-center rounded-xl bg-primary-container p-2 text-on-primary-container" style="text-decoration:none;" aria-current="page"><span class="material-symbols-outlined">forum</span><span class="mt-1 font-label-sm text-label-sm"><?= Html::encode(Yii::t('app', 'Contact')) ?></span></a>
</nav>

<?php

/** @var yii\web\View $this */
/** @var common\models\GrammarLesson $lesson */
/** @var common\models\GrammarLessonProgress $progress */
/** @var int $step */

/** @var array $content */

use common\models\GrammarLesson;
use frontend\assets\GrammarAsset;
use frontend\helpers\GrammarExampleIllustration;
use yii\helpers\Html;
use yii\helpers\Url;

GrammarAsset::register($this);
$this->title                    = $lesson->getLocalizedTitle();
$this->params['hideSiteHeader'] = true;
$stepKeys                       = GrammarLesson::STEP_KEYS;
$labels                         = [
        Yii::t('app', 'Situation'),
        Yii::t('app', 'Rule'),
        Yii::t('app', 'Examples'),
        Yii::t('app', 'Common errors'),
        Yii::t('app', 'Memory tip'),
        Yii::t('app', 'Quick check'),
];
$section                        = $content[$stepKeys[$step]] ?? [];
$isEnglish                      = Yii::$app->language === 'en-US';
$title                          = $section[$isEnglish ? 'title_en' : 'title_vi'] ?? ($section['title_vi'] ?? '');
$body                           = $section[$isEnglish ? 'body_en' : 'body_vi'] ?? ($section['body_vi'] ?? '');
$explanation                    = $section[$isEnglish ? 'explanation_en' : 'explanation_vi'] ?? ($section['explanation_vi'] ?? '');
$examples                       = is_array($section['examples'] ?? null) ? $section['examples'] : [];
?>
<main class="grammar-page grammar-lesson-page">
    <header class="grammar-learning-header">
        <a class="grammar-icon-button" href="<?= Url::to(['/grammar/topic', 'slug' => $lesson->topic->slug]) ?>"
           aria-label="<?= Html::encode(Yii::t('app', 'Exit lesson')) ?>"><span
                    class="material-symbols-outlined">close</span></a>
        <div>
            <small><?= Html::encode($lesson->topic->getLocalizedName()) ?></small><strong><?= Html::encode($this->title) ?></strong>
        </div>
        <span class="grammar-pill"><?= Html::encode(Yii::t('app', '~{minutes} minutes',
                    ['minutes' => $lesson->estimated_minutes])) ?></span>
    </header>
    <nav class="grammar-step-navigation" aria-label="<?= Html::encode(Yii::t('app', 'Lesson sections')) ?>">
        <?php foreach ($labels as $index => $label): ?>
            <a class="<?= $index === $step ? 'is-active' : ($index < $step || $progress->completed_at !== null ? 'is-past' : '') ?>"
               href="<?= Url::to([
                       '/grammar/lesson',
                       'id'   => $lesson->id,
                       'step' => $index,
               ]) ?>"><i></i><span><?= Html::encode(($index + 1) . '. ' . $label) ?></span></a>
        <?php endforeach; ?>
    </nav>
    <article class="grammar-lesson-content grammar-lesson-step-<?= Html::encode($stepKeys[$step]) ?>">
        <span class="grammar-eyebrow"><?= Html::encode(($step + 1) . ' · ' . $labels[$step]) ?></span>
        <h1><?= Html::encode($title) ?></h1>
        <?php if ($lesson->topic->slug === 'present-simple' && (int)$lesson->position === 3 && $step === 1): ?>
            <div class="grammar-formula-grid">
                <section>
                    <header><h2><?= Html::encode(Yii::t('app', 'Negative sentence')) ?></h2>
                        <span><?= Html::encode(Yii::t('app', 'Formula')) ?></span></header>
                    <div class="grammar-formula"><b>S</b><i>+</i><b>do / does + not</b><i>+</i><b>V (base form)</b>
                    </div>
                    <p lang="en">
                        <mark>She</mark>
                        <mark>does not</mark>
                        <mark>like</mark>
                        coffee.
                    </p>
                </section>
                <section>
                    <header><h2><?= Html::encode(Yii::t('app', 'Yes / No question')) ?></h2>
                        <span><?= Html::encode(Yii::t('app', 'Formula')) ?></span></header>
                    <div class="grammar-formula"><b>Do / Does</b><i>+</i><b>S</b><i>+</i><b>V (base form) ?</b></div>
                    <p lang="en">
                        <mark>Does</mark>
                        <mark>she</mark>
                        <mark>like</mark>
                        coffee?
                    </p>
                </section>
            </div>
            <div class="grammar-rule-table">
                <div><strong><?= Html::encode(Yii::t('app',
                                'Subject')) ?></strong><strong><?= Html::encode(Yii::t('app',
                                'Auxiliary')) ?></strong><strong><?= Html::encode(Yii::t('app',
                                'Short negative')) ?></strong></div>
                <div><span>I, you, we, they</span><span>do</span><span>don’t</span></div>
                <div><span>he, she, it</span><span>does</span><span>doesn’t</span></div>
            </div>
            <aside class="grammar-rule-note"><span class="material-symbols-outlined">info</span>
                <p><strong><?= Html::encode(Yii::t('app',
                                'Only one s marker.')) ?></strong> <?= Html::encode(Yii::t('app',
                            'It is carried by does, so the main verb remains in its base form.')) ?></p></aside>
        <?php else: ?>
            <div class="grammar-rule-card"><span><?= Html::encode($labels[$step]) ?></span>
                <p><?= nl2br(Html::encode($body)) ?></p></div>
            <?php if ($examples): ?>
                <div class="grammar-example-list">
                    <?php foreach ($examples as $exampleIndex => $example): ?>
                        <?php
                        $spokenExample          = trim(str_replace(['✓', '✗'], '', $example));
                        $exampleIllustrationUrl = Yii::getAlias('@web') . '/images/grammar-examples/' . GrammarExampleIllustration::resolve((string)$example);
                        $formattedExample       = str_replace(
                                ['✓', '✗'],
                                [
                                        '<span class="grammar-example-correct">✓</span>',
                                        '<span class="grammar-example-wrong">✗</span>',
                                ],
                                Html::encode($example)
                        );
                        ?>
                        <div lang="en">
                            <span class="grammar-example-illustration grammar-example-illustration-<?= (int)$exampleIndex % 3 ?>"
                                  aria-hidden="true">
                                <img src="<?= Html::encode($exampleIllustrationUrl) ?>" alt="" width="160" height="100"
                                     loading="lazy" decoding="async">
                            </span>
                            <button type="button" class="grammar-example-audio js-grammar-speak"
                                    data-text="<?= Html::encode($spokenExample) ?>"
                                    aria-label="<?= Html::encode(Yii::t('app', 'Listen to: {text}',
                                            ['text' => $spokenExample])) ?>"><span class="material-symbols-outlined">volume_up</span>
                            </button>
                            <strong><?= $formattedExample ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($stepKeys[$step] === 'common_errors' && trim((string)$explanation) !== ''): ?>
                    <aside class="grammar-error-explanation">
                        <span class="material-symbols-outlined">lightbulb</span>
                        <p><strong><?= Html::encode(Yii::t('app',
                                        'Why is it wrong?')) ?></strong><span><?= Html::encode($explanation) ?></span>
                        </p>
                    </aside>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </article>
    <footer class="grammar-learning-footer">
        <?php if ($step > 0): ?><?= Html::a('<span class="material-symbols-outlined">arrow_back</span>' . Yii::t('app',
                        'Back'), ['/grammar/lesson', 'id' => $lesson->id, 'step' => $step - 1],
                ['class' => 'grammar-secondary-button']) ?><?php else: ?><span></span><?php endif; ?>
        <?= Html::beginForm(['/grammar/save-progress'], 'post') ?>
        <?= Html::hiddenInput('lesson_id', $lesson->id) ?>
        <?= Html::hiddenInput('step', min(5, $step + 1)) ?>
        <?= Html::hiddenInput('complete', $step === 5 ? '1' : '0') ?>
        <?= Html::submitButton(Html::encode($step === 5 ? Yii::t('app', 'Practice now') : Yii::t('app',
                        'Continue')) . '<span class="material-symbols-outlined">arrow_forward</span>',
                ['class' => 'grammar-primary-button']) ?>
        <?= Html::endForm() ?>
    </footer>
</main>

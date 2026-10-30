<?php

use common\models\GrammarTopicProgress;
use frontend\assets\GrammarAsset;
use yii\helpers\Html;
use yii\helpers\Url;

GrammarAsset::register($this);
$this->title = $topic->getLocalizedName();
$completed   = 0;
$nextLesson  = null;
foreach ($topic->lessons as $lesson) {
    $done      = isset($lessonProgress[$lesson->id]) && $lessonProgress[$lesson->id]->completed_at !== null;
    $completed += $done ? 1 : 0;
    if (!$done && $nextLesson === null) {
        $nextLesson = $lesson;
    }
}
$total        = count($topic->lessons);
$percent      = $total ? (int)round($completed / $total * 100) : 0;
$isReviewDue  = $topicProgress !== null && $topicProgress->getEffectiveStatus() === GrammarTopicProgress::STATUS_REVIEW;
$topicStatus  = $topicProgress === null ? GrammarTopicProgress::STATUS_NEW : $topicProgress->getEffectiveStatus();
$statusLabels = [
        'new'      => Yii::t('app', 'Not started'),
        'learning' => Yii::t('app', 'In progress'),
        'mastered' => Yii::t('app', 'Mastered'),
        'strong'   => Yii::t('app', 'Strong'),
        'review'   => Yii::t('app', 'Review due'),
];
?>
<main class="grammar-page grammar-topic-page">
    <div class="grammar-shell grammar-breadcrumb"><a
                href="<?= Url::to(['/grammar/index']) ?>"><?= Html::encode(Yii::t('app', 'Grammar')) ?></a><span
                class="material-symbols-outlined">chevron_right</span><strong><?= Html::encode($this->title) ?></strong>
    </div>

    <section class="grammar-shell grammar-topic-hero">
        <div>
            <div class="grammar-chip-row"><span
                        class="grammar-pill"><?= Html::encode($topic->getLocalizedCategory()) ?></span><span
                        class="grammar-status is-<?= Html::encode($topicStatus) ?>"><?= Html::encode($statusLabels[$topicStatus]) ?></span>
            </div>
            <small lang="en"><?= Html::encode($topic->name_en) ?></small>
            <h1><?= Html::encode($this->title) ?></h1>
            <p><?= Html::encode($topic->getLocalizedSummary()) ?></p>
            <p class="grammar-topic-hero-example" lang="en"><?= Html::encode($topic->example) ?></p>
            <div class="grammar-topic-facts"><span
                        class="material-symbols-outlined">menu_book</span><span><?= Html::encode(Yii::t('app',
                            '{count} lessons', ['count' => $total])) ?></span><span class="material-symbols-outlined">schedule</span><span><?= Html::encode(Yii::t('app',
                            '~8 minutes per lesson')) ?></span><span
                        class="material-symbols-outlined">quiz</span><span><?= Html::encode(Yii::t('app',
                            '10-question topic test')) ?></span></div>
        </div>
        <aside class="grammar-progress-summary">
            <span><?= Html::encode(Yii::t('app', 'Progress')) ?></span>
            <div><strong><?= $completed ?></strong><b>/ <?= $total ?> <?= Html::encode(Yii::t('app',
                            'lessons')) ?></b><em><?= $percent ?>%</em></div>
            <progress class="grammar-progress-bar" max="100" value="<?= $percent ?>"><?= $percent ?>%</progress>
            <div class="grammar-mastery-legend"><i></i><span><?= Html::encode(Yii::t('app',
                            'Not started')) ?></span><i></i><span><?= Html::encode(Yii::t('app',
                            'In progress')) ?></span><i></i><span><?= Html::encode(Yii::t('app',
                            'Mastered')) ?></span><i></i><span><?= Html::encode(Yii::t('app', 'Strong')) ?></span></div>
            <?php if ($isReviewDue): ?>
                <?= Html::a(Yii::t('app',
                                'Review grammar now') . '<span class="material-symbols-outlined">arrow_forward</span>',
                        ['/grammar/practice', 'slug' => $topic->slug, 'mode' => 'review'],
                        ['class' => 'grammar-primary-button']) ?>
            <?php elseif ($nextLesson !== null): ?>
                <?= Html::a(Yii::t('app', $completed ? 'Continue lesson {number}' : 'Start lesson 1',
                                ['number' => $completed + 1]) . '<span class="material-symbols-outlined">arrow_forward</span>',
                        ['/grammar/lesson', 'id' => $nextLesson->id], ['class' => 'grammar-primary-button']) ?>
            <?php else: ?>
                <?= Html::a(Yii::t('app',
                                'Practice again') . '<span class="material-symbols-outlined">arrow_forward</span>',
                        ['/grammar/practice', 'slug' => $topic->slug], ['class' => 'grammar-primary-button']) ?>
            <?php endif; ?>
        </aside>
    </section>

    <div class="grammar-shell grammar-topic-layout">
        <section class="grammar-lesson-list">
            <header>
                <div><span class="grammar-eyebrow"><?= Html::encode(Yii::t('app', 'Pathway')) ?></span>
                    <h2><?= Html::encode(Yii::t('app', '{lessons} lessons and a topic test',
                                ['lessons' => $total])) ?></h2></div>
                <small><?= Html::encode(Yii::t('app', 'Learn in order for lasting recall')) ?></small></header>
            <?php foreach ($topic->lessons as $index => $lesson): ?>
                <?php $itemProgress = $lessonProgress[$lesson->id] ?? null;
                $done               = $itemProgress && $itemProgress->completed_at !== null;
                $active             = !$done && $lesson === $nextLesson; ?>
                <article class="grammar-lesson-item<?= $active ? ' is-active' : '' ?>">
                    <a class="grammar-lesson-row" href="<?= Url::to(['/grammar/lesson', 'id' => $lesson->id]) ?>">
                        <span class="grammar-lesson-number<?= $done ? ' is-done' : '' ?>"><?= $done ? '<span class="material-symbols-outlined">check</span>' : Html::encode($index + 1) ?></span>
                        <span><strong><?= Html::encode($lesson->getLocalizedTitle()) ?></strong><em><?= Html::encode(Yii::t('app',
                                        '{minutes} minutes',
                                        ['minutes' => $lesson->estimated_minutes])) ?> · <?= Html::encode($done ? Yii::t('app',
                                        'Completed') : ($active ? Yii::t('app', 'In progress') : Yii::t('app',
                                        'Not started'))) ?></em></span>
                        <span class="grammar-status is-<?= $done ? 'mastered' : ($active ? 'learning' : 'new') ?>"><?= Html::encode($done ? Yii::t('app',
                                    'Completed') : ($active ? Yii::t('app', 'In progress') : Yii::t('app',
                                    'Not started'))) ?></span>
                        <span class="material-symbols-outlined"><?= $active ? 'expand_less' : 'expand_more' ?></span>
                    </a>
                    <?php if ($active): ?>
                        <div class="grammar-lesson-preview">
                        <p><?= Html::encode($lesson->getLocalizedObjective()) ?></p><?= Html::a(Yii::t('app',
                                    'Start lesson {number}',
                                    ['number' => $index + 1]) . '<span class="material-symbols-outlined">arrow_forward</span>',
                            ['/grammar/lesson', 'id' => $lesson->id], ['class' => 'grammar-primary-button']) ?>
                        </div><?php endif; ?>
                </article>
            <?php endforeach; ?>
            <div class="grammar-lesson-row grammar-topic-test-row"><span class="grammar-lesson-number"><span
                            class="material-symbols-outlined">lock</span></span><span><strong><?= Html::encode(Yii::t('app',
                                'Topic test')) ?></strong><em><?= Html::encode(Yii::t('app',
                                '10 questions · score at least 80% to master this topic')) ?></em></span><?= Html::a(Yii::t('app',
                        'Practice'), ['/grammar/practice', 'slug' => $topic->slug],
                        ['class' => 'grammar-secondary-button']) ?></div>
        </section>

        <aside class="grammar-topic-aside">
            <section><h2><?= Html::encode(Yii::t('app', 'You will be able to')) ?></h2>
                <ul class="grammar-check-list">
                    <li><?= Html::encode($topic->getLocalizedSummary()) ?></li>
                    <li><?= Html::encode(Yii::t('app', 'Recognize the structure in real sentences')) ?></li>
                    <li><?= Html::encode(Yii::t('app', 'Avoid common mistakes when speaking and writing')) ?></li>
                </ul>
            </section>
            <section><h2><?= Html::encode(Yii::t('app',
                            'Related knowledge')) ?></h2><?php if ($topic->prerequisite !== null): ?>
                    <small><?= Html::encode(Yii::t('app', 'Learn first')) ?></small><ahref="<?= Url::to([
                            '/grammar/topic',
                            'slug' => $topic->prerequisite->slug,
                    ]) ?>"><?= Html::encode($topic->prerequisite->getLocalizedName()) ?></a><?php endif; ?><?php foreach ($relatedTopics as $related): ?>
                    <ahref="<?= Url::to([
                            '/grammar/topic',
                            'slug' => $related->slug,
                    ]) ?>"><?= Html::encode($related->getLocalizedName()) ?></a><?php endforeach; ?></section>
            <section class="grammar-common-error"><span><?= Html::encode(Yii::t('app',
                            'Common learner mistake')) ?></span>
                <p><?= Html::encode(Yii::t('app',
                            'The lessons show incorrect forms beside the correct structure so you can avoid repeating the mistake.')) ?></p>
            </section>
        </aside>
    </div>
</main>

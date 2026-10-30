<?php

use frontend\assets\GrammarAsset;
use common\models\GrammarAttempt;
use yii\helpers\Html;

GrammarAsset::register($this);
$this->title = Yii::t('app', 'Grammar practice result');
$passed      = $attempt->score >= 80;
$wrongCount  = $attempt->total_questions - $attempt->correct_answers;
?>
<main class="grammar-page grammar-result-page">
    <div class="grammar-shell grammar-breadcrumb"><?= Html::a(Yii::t('app', 'Grammar'), ['/grammar/index']) ?><span
                class="material-symbols-outlined">chevron_right</span><?= Html::a($attempt->topic->getLocalizedName(),
                ['/grammar/topic', 'slug' => $attempt->topic->slug]) ?><span class="material-symbols-outlined">chevron_right</span><strong><?= Html::encode(Yii::t('app',
                    'Result')) ?></strong></div>
    <header class="grammar-shell grammar-result-heading"><span class="grammar-eyebrow"><?= Html::encode(Yii::t('app',
                    'Lesson practice · {topic}', ['topic' => $attempt->topic->getLocalizedName()])) ?></span>
        <h1><?= Html::encode(Yii::t('app', 'Practice result')) ?></h1></header>

    <div class="grammar-shell grammar-result-layout">
        <div>
            <section class="grammar-result-hero<?= $passed ? ' is-passed' : '' ?>">
                <div class="grammar-result-score"><strong><?= Html::encode($attempt->score) ?></strong><span>%</span>
                </div>
                <div>
                    <div class="grammar-result-badges"><span><?= Html::encode($passed ? Yii::t('app',
                                    'Passed') : Yii::t('app',
                                    'Keep practising')) ?></span><span><?= Html::encode(Yii::t('app',
                                    '{correct}/{total} correct', [
                                            'correct' => $attempt->correct_answers,
                                            'total'   => $attempt->total_questions,
                                    ])) ?></span><span><?= Html::encode(Yii::t('app', '{seconds} seconds',
                                    ['seconds' => $attempt->duration_seconds])) ?></span></div>
                    <h2><?= Html::encode($passed ? Yii::t('app', 'You completed this lesson practice') : Yii::t('app',
                                'Review the explanations and try again')) ?></h2>
                    <p><?= Html::encode($passed ? Yii::t('app',
                                'You reached the required score. Review the answer details below to remember the rule longer.') : Yii::t('app',
                                'Review each explanation below, then retry the incorrect questions.')) ?></p></div>
            </section>

            <section class="grammar-result-details">
                <header><h2><?= Html::encode(Yii::t('app', 'Answer details')) ?></h2>
                    <div><span><?= Html::encode(Yii::t('app', 'All {count}',
                                    ['count' => $attempt->total_questions])) ?></span><span><?= Html::encode(Yii::t('app',
                                    'Wrong {count}', ['count' => $wrongCount])) ?></span></div>
                </header>
                <?php foreach ($attempt->answers as $index => $answer): ?>
                    <?php $value = json_decode((string)$answer->answer_json, true);
                    $value       = is_array($value) ? implode(' ', $value) : (string)$value;
                    $accepted    = $answer->question->getAcceptedAnswers(); ?>
                    <details
                            class="grammar-result-answer<?= $answer->is_correct ? ' is-correct' : ' is-wrong' ?>"<?= !$answer->is_correct ? ' open' : '' ?>>
                        <summary><span
                                    class="material-symbols-outlined"><?= $answer->is_correct ? 'check' : 'close' ?></span><span><strong><?= Html::encode($answer->question->prompt) ?></strong><small><?= Html::encode(Yii::t('app',
                                            'Question {number}', ['number' => $index + 1])) ?></small></span><span
                                    class="material-symbols-outlined">expand_more</span></summary>
                        <div class="grammar-answer-explanation"><p><span><?= Html::encode(Yii::t('app',
                                            'Your answer')) ?></span><strong
                                        class="is-user-answer"><?= Html::encode($value) ?></strong>
                            </p><?php if (!$answer->is_correct && $accepted): ?><p><span><?= Html::encode(Yii::t('app',
                                            'Correct answer')) ?></span><strong
                                        class="is-correct-answer"><?= Html::encode((string)$accepted[0]) ?></strong>
                                </p><?php endif; ?>
                            <div>
                                <span class="material-symbols-outlined">info</span><?= Html::encode($answer->feedback) ?>
                            </div>
                        </div>
                    </details>
                <?php endforeach; ?>
            </section>
        </div>

        <aside class="grammar-result-sidebar">
            <section class="is-next-step"><span class="grammar-eyebrow"><?= Html::encode(Yii::t('app',
                            'Next step')) ?></span><?php if ($nextLesson !== null): ?>
                    <h2><?= Html::encode($nextLesson->getLocalizedTitle()) ?></h2>
                    <p><?= Html::encode($nextLesson->getLocalizedObjective()) ?></p><?= Html::a(Yii::t('app',
                                    'Learn next lesson') . '<span class="material-symbols-outlined">arrow_forward</span>',
                            ['/grammar/lesson', 'id' => $nextLesson->id],
                            ['class' => 'grammar-primary-button']) ?><?php elseif ($nextTopic !== null): ?>
                    <h2><?= Html::encode($nextTopic->getLocalizedName()) ?></h2>
                    <p><?= Html::encode($nextTopic->getLocalizedSummary()) ?></p><?= Html::a(Yii::t('app',
                                    'Learn next topic') . '<span class="material-symbols-outlined">arrow_forward</span>',
                            ['/grammar/topic', 'slug' => $nextTopic->slug],
                            ['class' => 'grammar-primary-button']) ?><?php endif; ?><?php if ($wrongCount > 0): ?><?= Html::a(Yii::t('app',
                        'Retry {count} wrong questions', ['count' => $wrongCount]), [
                        '/grammar/practice',
                        'slug'             => $attempt->topic->slug,
                        'mode'             => GrammarAttempt::MODE_REVIEW,
                        'retry_attempt_id' => $attempt->id,
                ], ['class' => 'grammar-secondary-button']) ?><?php endif; ?><?= Html::a(Yii::t('app', 'Back to topic'),
                        ['/grammar/topic', 'slug' => $attempt->topic->slug], ['class' => 'grammar-text-link']) ?>
            </section>
            <section><h2><span class="material-symbols-outlined">bolt</span><?= Html::encode(Yii::t('app',
                            'Review at the right time')) ?></h2>
                <p><?= Html::encode(Yii::t('app', '{count} incorrect answers were added to your review queue.',
                            ['count' => $wrongCount])) ?></p></section>
            <section><h2><?= Html::encode($attempt->topic->getLocalizedName()) ?>
                    <span><?= Html::encode($topicProgress ? $topicProgress->completed_lessons : 0) ?> / <?= count($attempt->topic->lessons) ?> <?= Html::encode(Yii::t('app',
                                'lessons')) ?></span></h2>
                <progress class="grammar-progress-bar" max="<?= max(1, count($attempt->topic->lessons)) ?>"
                          value="<?= $topicProgress ? $topicProgress->completed_lessons : 0 ?>"></progress>
                <p><?= Html::encode(Yii::t('app',
                            'Complete all lessons and score at least 80% to master this topic.')) ?></p></section>
        </aside>
    </div>
</main>

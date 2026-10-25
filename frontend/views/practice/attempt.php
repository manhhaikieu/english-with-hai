<?php

/** @var yii\web\View $this */
/** @var common\models\SkillAttempt $attempt */
/** @var array $answer */
/** @var array $feedback */
/** @var array $metadata */
/** @var array $activityContent */
/** @var string $skillLabel */

use common\models\SkillActivity;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Attempt #{id}', ['id' => (int)$attempt->id]);

$activityTitle = $attempt->activity === null
    ? Yii::t('app', 'Practice attempt')
    : SkillActivity::getPracticeTopicLabel(
        $attempt->activity->topic,
        $attempt->activity->content_json
    );
$prompt = $activityContent['source_text']
    ?? $activityContent['prompt']
    ?? $activityContent['passage']
    ?? $activityContent['transcript']
    ?? null;
$referenceAnswer = trim((string)($activityContent['reference_answer'] ?? ''));
$focusWords = array_values(array_filter(array_map('strval', (array)($activityContent['focus_words'] ?? []))));
$score = $attempt->score === null ? null : max(0, min(100, (int)$attempt->score));
$scoreClass = $score === null ? 'is-pending' : ($score >= 85 ? 'is-strong' : ($score >= 65 ? 'is-medium' : 'is-low'));
$statusLabel = trim((string)($feedback['status'] ?? ''));
$feedbackSummary = trim((string)($feedback['message'] ?? $feedback['summary'] ?? ''));
if ($statusLabel === '') {
    $statusLabel = $score === null
        ? Yii::t('app', 'Pending evaluation')
        : ($score >= 85 ? Yii::t('app', 'Good') : Yii::t('app', 'Keep improving'));
}

$modeLabels = [
    'sentence_translation' => Yii::t('app', 'Sentence translation'),
    'paragraph' => Yii::t('app', 'Paragraph writing'),
    'read_aloud' => Yii::t('app', 'Read aloud'),
    'short_answer' => Yii::t('app', 'Short answer'),
    'role_play' => Yii::t('app', 'Role play'),
];
$modeLabel = $modeLabels[(string)$attempt->activity_type] ?? ucfirst(str_replace('_', ' ', (string)$attempt->activity_type));

$normalizeFeedbackItems = static function ($items) {
    $result = [];
    foreach ((array)$items as $item) {
        if (is_array($item)) {
            $message = trim((string)($item['message'] ?? $item['text'] ?? ''));
            if ($message === '') {
                continue;
            }
            $result[] = [
                'message' => $message,
                'category' => trim((string)($item['category'] ?? '')),
                'span' => trim((string)($item['span'] ?? '')),
                'replacement' => trim((string)($item['replacement'] ?? '')),
            ];
            continue;
        }
        $message = trim((string)$item);
        if ($message !== '') {
            $result[] = ['message' => $message, 'category' => '', 'span' => '', 'replacement' => ''];
        }
    }
    return $result;
};

$strengths = $normalizeFeedbackItems($feedback['strengths'] ?? []);
$improvements = $normalizeFeedbackItems($feedback['improvements'] ?? []);
$rubric = array_values(array_filter((array)($feedback['rubric'] ?? []), static function ($item) {
    return is_array($item) && isset($item['score']);
}));
if (!$rubric && is_array($feedback['subscores'] ?? null)) {
    foreach ($feedback['subscores'] as $label => $rubricScore) {
        if (is_numeric($rubricScore)) {
            $rubric[] = [
                'label' => Yii::t('app', ucfirst(str_replace('_', ' ', (string)$label))),
                'score' => (int)$rubricScore,
            ];
        }
    }
}
if (!$rubric && $score !== null) {
    $rubric[] = ['label' => Yii::t('app', 'Overall writing'), 'score' => $score];
}

$answerText = '';
foreach (['text', 'transcript', 'submittedText', 'answer'] as $answerKey) {
    if (isset($answer[$answerKey]) && is_scalar($answer[$answerKey])) {
        $answerText = trim((string)$answer[$answerKey]);
        if ($answerText !== '') {
            break;
        }
    }
}
$answerDetails = [];
if ($answerText === '') {
    foreach ($answer as $key => $value) {
        if (is_scalar($value) || $value === null) {
            $answerDetails[(string)$key] = (string)$value;
        } elseif (is_array($value)) {
            $answerDetails[(string)$key] = Json::encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
    }
}

$questions = array_values(array_filter((array)($feedback['questions'] ?? []), 'is_array'));
$retryUrl = Url::to([
    '/practice/skill',
    'course_id' => (int)$attempt->course_id,
    'skill' => $attempt->skill,
    'level' => $attempt->level,
    'activity_id' => (int)$attempt->activity_id,
]);
$historyUrl = Url::to([
    '/practice/history',
    'course_id' => (int)$attempt->course_id,
    'skill' => $attempt->skill,
    'level' => $attempt->level,
]);
?>

<main class="attempt-detail-page">
    <div class="attempt-detail-shell">
        <nav class="attempt-detail-breadcrumb" aria-label="<?= Html::encode(Yii::t('app', 'Attempt details')) ?>">
            <a href="<?= $historyUrl ?>"><?= Html::encode(Yii::t('app', 'Back to practice history')) ?></a>
            <span class="material-symbols-outlined notranslate" translate="no">chevron_right</span>
            <strong><?= Html::encode($skillLabel) ?> · <?= Html::encode($attempt->level) ?></strong>
            <span><?= Html::encode(Yii::$app->formatter->asDate($attempt->created_at, 'php:d/m/Y')) ?></span>
        </nav>

        <div class="attempt-detail-layout">
            <div class="attempt-detail-main">
                <section class="attempt-detail-card attempt-prompt-card">
                    <div class="attempt-chip-row">
                        <span class="attempt-chip is-accent"><?= Html::encode($skillLabel) ?></span>
                        <span class="attempt-chip"><?= Html::encode($modeLabel) ?></span>
                        <span class="attempt-chip"><?= Html::encode(Yii::t('app', '{seconds} seconds', [
                            'seconds' => (int)$attempt->duration_seconds,
                        ])) ?></span>
                    </div>
                    <span class="attempt-card-eyebrow"><?= Html::encode(Yii::t('app', 'Activity prompt')) ?></span>
                    <h1><?= Html::encode($activityTitle) ?></h1>
                    <?php if ($prompt !== null && trim((string)$prompt) !== ''): ?>
                        <p class="attempt-prompt-copy"><?= nl2br(Html::encode((string)$prompt)) ?></p>
                    <?php endif; ?>
                    <?php if ($focusWords): ?>
                        <div class="attempt-focus-words">
                            <span><?= Html::encode(Yii::t('app', 'Useful words')) ?>:</span>
                            <?php foreach ($focusWords as $word): ?>
                                <strong><?= Html::encode($word) ?></strong>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="attempt-detail-card attempt-answer-card">
                    <h2><?= Html::encode(Yii::t('app', 'Your answer')) ?></h2>
                    <?php if ($answerText !== ''): ?>
                        <p class="attempt-answer-copy"><?= nl2br(Html::encode($answerText)) ?></p>
                    <?php elseif ($answerDetails): ?>
                        <dl class="attempt-data-list">
                            <?php foreach ($answerDetails as $label => $value): ?>
                                <div>
                                    <dt><?= Html::encode(ucfirst(str_replace('_', ' ', $label))) ?></dt>
                                    <dd><?= Html::encode($value) ?></dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    <?php else: ?>
                        <p class="attempt-empty-copy"><?= Html::encode(Yii::t('app', 'No saved answer is available.')) ?></p>
                    <?php endif; ?>

                    <?php if ($referenceAnswer !== ''): ?>
                        <div class="attempt-reference-answer">
                            <span class="material-symbols-outlined notranslate" translate="no">check_circle</span>
                            <div>
                                <strong><?= Html::encode(Yii::t('app', 'Suggested answer')) ?></strong>
                                <p><?= Html::encode($referenceAnswer) ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </section>

                <?php if ($strengths): ?>
                    <section class="attempt-detail-card attempt-feedback-card is-strength">
                        <h2>
                            <span class="material-symbols-outlined notranslate" translate="no">check_circle</span>
                            <?= Html::encode(Yii::t('app', 'Strengths')) ?>
                        </h2>
                        <ul>
                            <?php foreach ($strengths as $item): ?>
                                <li><?= Html::encode($item['message']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endif; ?>

                <?php if ($improvements): ?>
                    <section class="attempt-detail-card attempt-feedback-card is-improvement">
                        <h2>
                            <span class="material-symbols-outlined notranslate" translate="no">error_outline</span>
                            <?= Html::encode(Yii::t('app', 'Areas to improve')) ?>
                        </h2>
                        <ul>
                            <?php foreach ($improvements as $item): ?>
                                <li><?= Html::encode($item['message']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endif; ?>

                <?php if ($questions): ?>
                    <section class="attempt-detail-card attempt-question-card">
                        <h2><?= Html::encode(Yii::t('app', 'Feedback')) ?></h2>
                        <?php foreach ($questions as $index => $question): ?>
                            <?php $isCorrect = !empty($question['is_correct']); ?>
                            <article class="attempt-question-item <?= $isCorrect ? 'is-correct' : 'is-incorrect' ?>">
                                <span class="material-symbols-outlined notranslate" translate="no">
                                    <?= $isCorrect ? 'check_circle' : 'cancel' ?>
                                </span>
                                <div>
                                    <strong><?= (int)$index + 1 ?>. <?= Html::encode((string)($question['prompt'] ?? '')) ?></strong>
                                    <?php if (isset($question['submitted_answer'])): ?>
                                        <p><?= Html::encode(Yii::t('app', 'Your answer:')) ?> <?= Html::encode((string)$question['submitted_answer']) ?></p>
                                    <?php endif; ?>
                                    <?php if (!$isCorrect && isset($question['correct_answer'])): ?>
                                        <p><?= Html::encode(Yii::t('app', 'Correct answer:')) ?> <?= Html::encode((string)$question['correct_answer']) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($question['explanation'])): ?>
                                        <small><?= Html::encode((string)$question['explanation']) ?></small>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>

                <?php
                $corrections = array_values(array_filter($improvements, static function ($item) {
                    return $item['span'] !== '' || $item['replacement'] !== '';
                }));
                ?>
                <?php if ($corrections): ?>
                    <section class="attempt-detail-card attempt-corrections-card">
                        <h2><?= Html::encode(Yii::t('app', 'Words and phrases to correct')) ?></h2>
                        <?php foreach ($corrections as $item): ?>
                            <div class="attempt-correction-row">
                                <span><?= Html::encode($item['span'] !== '' ? $item['span'] : Yii::t('app', 'Review')) ?></span>
                                <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
                                <strong><?= Html::encode($item['replacement'] !== '' ? $item['replacement'] : $item['message']) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </section>
                <?php endif; ?>
            </div>

            <aside class="attempt-detail-sidebar">
                <section class="attempt-score-card <?= Html::encode($scoreClass) ?>">
                    <span class="attempt-card-eyebrow"><?= Html::encode(Yii::t('app', 'AI feedback')) ?></span>
                    <div class="attempt-score-heading">
                        <p><strong><?= $score === null ? '—' : $score ?></strong><span>/100</span></p>
                        <em><?= Html::encode($statusLabel) ?></em>
                    </div>

                    <?php if ($rubric): ?>
                        <div class="attempt-rubric-list">
                            <?php foreach ($rubric as $item): ?>
                                <?php
                                $rubricScore = max(0, (int)$item['score']);
                                $rubricMaximum = max(1, (int)($item['maximum'] ?? 100));
                                $rubricProgress = max(0, min(100, (int)round(($rubricScore / $rubricMaximum) * 100)));
                                ?>
                                <div class="attempt-rubric-item">
                                    <div>
                                        <span><?= Html::encode((string)($item['label'] ?? Yii::t('app', 'Score'))) ?></span>
                                        <strong>
                                            <?= $rubricScore ?><?php if ($rubricMaximum !== 100): ?><small>/<?= $rubricMaximum ?></small><?php endif; ?>
                                        </strong>
                                    </div>
                                    <span><i style="width: <?= $rubricProgress ?>%"></i></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <a class="attempt-primary-action" href="<?= $retryUrl ?>">
                        <span class="material-symbols-outlined notranslate" translate="no">edit</span>
                        <?= Html::encode(Yii::t('app', 'Practice this activity again')) ?>
                    </a>
                    <a class="attempt-secondary-action" href="<?= $historyUrl ?>">
                        <?= Html::encode(Yii::t('app', 'Back to practice history')) ?>
                        <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
                    </a>
                    <?php if ($feedbackSummary !== ''): ?>
                        <p class="attempt-score-note"><?= Html::encode($feedbackSummary) ?></p>
                    <?php endif; ?>
                </section>

                <section class="attempt-info-card">
                    <span class="attempt-card-eyebrow"><?= Html::encode(Yii::t('app', 'Attempt information')) ?></span>
                    <dl>
                        <div>
                            <dt><?= Html::encode(Yii::t('app', 'Skill')) ?></dt>
                            <dd><?= Html::encode($skillLabel) ?></dd>
                        </div>
                        <div>
                            <dt><?= Html::encode(Yii::t('app', 'Proficiency level')) ?></dt>
                            <dd><?= Html::encode($attempt->level) ?></dd>
                        </div>
                        <div>
                            <dt><?= Html::encode(Yii::t('app', 'Duration')) ?></dt>
                            <dd><?= Html::encode(Yii::t('app', '{seconds} seconds', ['seconds' => (int)$attempt->duration_seconds])) ?></dd>
                        </div>
                        <div>
                            <dt><?= Html::encode(Yii::t('app', 'Status')) ?></dt>
                            <dd><?= Html::encode($attempt->completed_at === null
                                ? Yii::t('app', 'Pending evaluation')
                                : Yii::t('app', 'Complete')) ?></dd>
                        </div>
                    </dl>
                </section>
            </aside>
        </div>
    </div>
</main>

<?php

/** @var yii\web\View $this */
/** @var common\models\SkillAttempt $attempt */
/** @var array $answer */
/** @var array $feedback */
/** @var array $metadata */
/** @var array $activityContent */

/** @var string $skillLabel */

use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Attempt #{id}', ['id' => (int)$attempt->id]);
$prompt      = $activityContent['prompt']
               ?? $activityContent['passage']
                  ?? $activityContent['source_text']
                     ?? $activityContent['transcript']
                        ?? null;
$pretty      = static function (array $value) {
    return Html::encode(Json::encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
};
?>
<main class="practice-page learner-attempt-page">
    <div class="practice-shell">
        <a class="learner-back-link" href="<?= Url::to([
                '/practice/history',
                'course_id' => (int)$attempt->course_id,
        ]) ?>">← <?= Html::encode(Yii::t('app', 'Back to practice history')) ?></a>

        <section class="learner-attempt-header">
            <div>
                <p class="practice-section-eyebrow"><?= Html::encode($skillLabel) ?>
                    · <?= Html::encode($attempt->level) ?></p>
                <h1><?= Html::encode($attempt->activity === null ? Yii::t('app',
                            'Practice attempt') : $attempt->activity->topic) ?></h1>
                <p><?= Html::encode(Yii::$app->formatter->asDatetime($attempt->created_at, 'long')) ?></p>
            </div>
            <div class="learner-attempt-score <?= $attempt->score === null ? 'is-pending' : '' ?>">
                <strong><?= $attempt->score === null ? '—' : (int)$attempt->score ?></strong>
                <span>/100</span>
            </div>
        </section>

        <div class="learner-attempt-facts">
            <div><span><?= Html::encode(Yii::t('app',
                            'Activity type')) ?></span><strong><?= Html::encode($attempt->activity_type) ?></strong>
            </div>
            <div><span><?= Html::encode(Yii::t('app', 'Duration')) ?></span><strong><?= Html::encode(Yii::t('app',
                            '{seconds} seconds', ['seconds' => (int)$attempt->duration_seconds])) ?></strong></div>
            <div><span><?= Html::encode(Yii::t('app',
                            'Status')) ?></span><strong><?= Html::encode($attempt->completed_at === null ? Yii::t('app',
                            'Pending evaluation') : Yii::t('app', 'Completed')) ?></strong></div>
        </div>

        <?php if ($prompt !== null && trim((string)$prompt) !== ''): ?>
            <section class="learner-attempt-section">
                <h2><?= Html::encode(Yii::t('app', 'Activity prompt')) ?></h2>
                <p class="learner-attempt-prompt"><?= nl2br(Html::encode((string)$prompt)) ?></p>
            </section>
        <?php endif; ?>

        <section class="learner-attempt-section">
            <h2><?= Html::encode(Yii::t('app', 'Your answer')) ?></h2>
            <?php if (!$answer): ?>
                <p class="learner-errors-empty"><?= Html::encode(Yii::t('app', 'No saved answer is available.')) ?></p>
            <?php else: ?>
                <pre><?= $pretty($answer) ?></pre>
            <?php endif; ?>
        </section>

        <section class="learner-attempt-section">
            <h2><?= Html::encode(Yii::t('app', 'Feedback')) ?></h2>
            <?php if (!$feedback): ?>
                <p class="learner-errors-empty"><?= Html::encode(Yii::t('app',
                            'Feedback is not available for this attempt.')) ?></p>
            <?php else: ?>
                <pre><?= $pretty($feedback) ?></pre>
            <?php endif; ?>
        </section>

        <?php if ($metadata): ?>
            <details class="learner-attempt-section learner-attempt-metadata">
                <summary><?= Html::encode(Yii::t('app', 'Evaluation metadata')) ?></summary>
                <pre><?= $pretty($metadata) ?></pre>
            </details>
        <?php endif; ?>

        <a class="practice-primary-button learner-attempt-practice" href="<?= Url::to([
                '/practice/skill',
                'course_id' => (int)$attempt->course_id,
                'skill' => $attempt->skill,
                'level' => $attempt->level,
                'activity_id' => (int)$attempt->activity_id,
        ]) ?>"><?= Html::encode(Yii::t('app', 'Practice this activity again')) ?></a>
    </div>
</main>

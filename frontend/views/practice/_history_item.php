<?php

/** @var common\models\SkillAttempt $model */
/** @var common\models\Course $course */

use common\models\SkillActivity;
use yii\helpers\Html;
use yii\helpers\Url;

$skillLabels = [
    'reading' => Yii::t('app', 'Reading'),
    'listening' => Yii::t('app', 'Listening'),
    'writing' => Yii::t('app', 'Writing'),
    'speaking' => Yii::t('app', 'Speaking'),
];
$topic = $model->activity === null
    ? $model->activity_type
    : SkillActivity::getPracticeTopicLabel(
        $model->activity->topic,
        $model->activity->content_json
    );
$score = $model->score === null ? null : max(0, min(100, (int)$model->score));
$isCompleted = $model->completed_at !== null || $score !== null;
?>

<article class="history-row is-skill-<?= Html::encode($model->skill) ?>" data-attempt-id="<?= (int)$model->id ?>">
    <div class="history-activity-cell">
        <strong><?= Html::encode($topic) ?></strong>
        <span><?= Html::encode($course->getLocalizedTitle()) ?></span>
    </div>

    <div class="history-skill-cell">
        <span class="history-skill-badge"><?= Html::encode($skillLabels[$model->skill] ?? ucfirst($model->skill)) ?></span>
    </div>

    <div class="history-level-cell" data-label="<?= Html::encode(Yii::t('app', 'Proficiency level')) ?>">
        <?= Html::encode($model->level) ?>
    </div>

    <time class="history-date-cell" datetime="<?= date('Y-m-d', (int)$model->created_at) ?>" data-label="<?= Html::encode(Yii::t('app', 'Date')) ?>">
        <?= Html::encode(Yii::$app->formatter->asDate($model->created_at, 'php:d/m/Y')) ?>
    </time>

    <div class="history-score-cell" data-label="<?= Html::encode(Yii::t('app', 'Score')) ?>">
        <strong><?= $score === null ? '—' : $score ?></strong>
        <span><i style="width: <?= $score === null ? 0 : $score ?>%"></i></span>
    </div>

    <div class="history-status-cell">
        <span class="<?= $isCompleted ? 'is-completed' : 'is-pending' ?>">
            <span class="material-symbols-outlined notranslate" translate="no"><?= $isCompleted ? 'check' : 'schedule' ?></span>
            <?= Html::encode(Yii::t('app', $isCompleted ? 'Complete' : 'Pending evaluation')) ?>
        </span>
    </div>

    <a
        class="history-retry-link"
        href="<?= Url::to([
            '/practice/skill',
            'course_id' => (int)$model->course_id,
            'skill' => $model->skill,
            'level' => $model->level,
            'activity_id' => (int)$model->activity_id,
        ]) ?>"
        title="<?= Html::encode(Yii::t('app', 'Practice again')) ?>"
        aria-label="<?= Html::encode(Yii::t('app', 'Practice again')) ?>"
    >
        <span class="material-symbols-outlined notranslate" translate="no">restart_alt</span>
    </a>

    <a class="history-detail-link" href="<?= Url::to(['/practice/attempt', 'id' => (int)$model->id]) ?>">
        <?= Html::encode(Yii::t('app', 'View details')) ?>
    </a>
</article>

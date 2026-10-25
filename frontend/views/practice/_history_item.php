<?php

/** @var common\models\SkillAttempt $model */

use yii\helpers\Html;
use yii\helpers\Url;

$skillLabels = [
        'reading'   => Yii::t('app', 'Reading'),
        'listening' => Yii::t('app', 'Listening'),
        'writing'   => Yii::t('app', 'Writing'),
        'speaking'  => Yii::t('app', 'Speaking'),
];
?>
<article class="learner-history-item" data-attempt-id="<?= (int)$model->id ?>">
    <div class="learner-history-score <?= $model->score === null ? 'is-pending' : '' ?>">
        <strong><?= $model->score === null ? '—' : (int)$model->score ?></strong>
        <span><?= Html::encode(Yii::t('app', 'Score')) ?></span>
    </div>
    <div class="learner-history-copy">
        <span><?= Html::encode($skillLabels[$model->skill] ?? ucfirst($model->skill)) ?> · <?= Html::encode($model->level) ?></span>
        <h2><?= Html::encode($model->activity === null ? $model->activity_type : $model->activity->topic) ?></h2>
        <p>
            <?= Html::encode(Yii::$app->formatter->asDatetime($model->created_at, 'medium')) ?>
            · <?= Html::encode(Yii::t('app', '{seconds} seconds', ['seconds' => (int)$model->duration_seconds])) ?>
        </p>
    </div>
    <a href="<?= Url::to(['/practice/attempt', 'id' => (int)$model->id]) ?>">
        <?= Html::encode(Yii::t('app', 'Review attempt')) ?>
        <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
    </a>
</article>

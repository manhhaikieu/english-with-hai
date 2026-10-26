<?php

use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\SkillAttempt $model */
/** @var array $answer */
/** @var array $feedback */
/** @var array $metadata */

$this->title = Yii::t('app', 'Attempt #{id}', ['id' => $model->id]);
$this->params['topbarTitle'] = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Attempt detail');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Learner attempts'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="admin-attempt-detail">
    <section class="admin-learner-kpis">
        <article><span><?= Html::encode(Yii::t('app', 'Learner')) ?></span><strong><?= Html::encode($model->user ? $model->user->username : Yii::t('app', 'Unknown learner')) ?></strong></article>
        <article><span><?= Html::encode(Yii::t('app', 'Skill and level')) ?></span><strong><?= Html::encode(Yii::t('app', ucfirst($model->skill)) . ' · ' . $model->level) ?></strong></article>
        <article><span><?= Html::encode(Yii::t('app', 'Score')) ?></span><strong><?= $model->score === null ? Html::encode(Yii::t('app', 'Pending')) : (int)$model->score . '/100' ?></strong></article>
        <article><span><?= Html::encode(Yii::t('app', 'Duration')) ?></span><strong><?= (int)$model->duration_seconds ?>s</strong></article>
    </section>
    <div class="admin-detail-grid">
        <?php foreach ([Yii::t('app', 'Learner answer') => $answer, Yii::t('app', 'Feedback') => $feedback, Yii::t('app', 'Safe AI metadata') => $metadata] as $label => $data): ?>
            <section class="admin-panel admin-json-panel"><h2><?= Html::encode($label) ?></h2><pre><?= Html::encode(json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre></section>
        <?php endforeach; ?>
    </div>
</div>

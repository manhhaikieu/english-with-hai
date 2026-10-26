<?php

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

use common\models\SkillActivity;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = Yii::t('app', 'All learner attempts');
$this->params['topbarEyebrow'] = Yii::t('app', 'Learner activity');
$this->params['breadcrumbs'][] = $this->title;
$labels = array_combine(SkillActivity::getSkills(), array_map(static function ($skill) {
    return Yii::t('app', ucfirst($skill));
}, SkillActivity::getSkills()));
?>
<div class="admin-readonly-page">
    <header class="admin-section-heading">
        <div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Learner activity')) ?></span><h1><?= Html::encode($this->title) ?></h1></div>
        <?= Html::a(Yii::t('app', 'Back to dashboard'), ['/site/index'], ['class' => 'admin-secondary-button']) ?>
    </header>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'summary' => Yii::t('app', 'Showing {begin}–{end} of {totalCount} attempts'),
        'columns' => [
            'id',
            ['label' => Yii::t('app', 'Learner'), 'value' => static function ($model) { return $model->user ? $model->user->username : Yii::t('app', 'Unknown learner'); }],
            ['attribute' => 'skill', 'value' => static function ($model) use ($labels) { return $labels[$model->skill] ?? $model->skill; }],
            'level',
            ['label' => Yii::t('app', 'Course'), 'value' => static function ($model) { return $model->course ? $model->course->title : Yii::t('app', 'Unknown course'); }],
            ['attribute' => 'score', 'value' => static function ($model) { return $model->score === null ? Yii::t('app', 'Pending') : $model->score . '/100'; }],
            ['attribute' => 'created_at', 'label' => Yii::t('app', 'Submitted at'), 'format' => ['datetime', 'php:d/m/Y H:i']],
        ],
    ]) ?>
</div>

<?php

use common\models\GrammarTopic;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

$this->title = Yii::t('app', 'Grammar');
$this->params['topbarTitle'] = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Learning management');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="admin-content-manager">
    <header class="admin-content-intro"><p><?= Html::encode(Yii::t('app', 'Manage grammar topics, groups, lessons and publishing status.')) ?></p><div class="admin-heading-actions"><?= Html::a(Yii::t('app', 'Question bank'), ['/grammar-question/index'], ['class' => 'admin-secondary-button']) ?><?= Html::a(Yii::t('app', 'Create topic'), ['create'], ['class' => 'admin-primary-button']) ?></div></header>
    <div class="admin-panel">
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => $searchModel,
            'tableOptions' => ['class' => 'table table-hover align-middle'],
            'columns' => [
                'id',
                ['attribute' => 'name_vi', 'label' => Yii::t('app', 'Topic'), 'format' => 'raw', 'value' => static function (GrammarTopic $model) { return Html::encode($model->name_vi . ' / ' . $model->name_en) . ($model->is_extended ? ' <span class="badge text-bg-warning">' . Html::encode(Yii::t('app', 'Extended')) . '</span>' : ''); }],
                ['attribute' => 'category_vi', 'label' => Yii::t('app', 'Group'), 'filter' => GrammarTopic::find()->select('category_vi')->distinct()->orderBy('category_vi')->indexBy('category_vi')->column()],
                ['label' => Yii::t('app', 'Lessons'), 'value' => static function (GrammarTopic $model) { return count($model->lessons); }],
                ['attribute' => 'status', 'filter' => [GrammarTopic::STATUS_DRAFT => Yii::t('app', 'Draft'), GrammarTopic::STATUS_PUBLISHED => Yii::t('app', 'Published'), GrammarTopic::STATUS_ARCHIVED => Yii::t('app', 'Archived')]],
                ['class' => ActionColumn::class, 'template' => '{update} {delete}', 'buttons' => ['delete' => static function ($url, GrammarTopic $model) { return Html::a('×', $url, ['data-method' => 'post', 'data-confirm' => Yii::t('app', 'Archive this grammar topic?'), 'aria-label' => Yii::t('app', 'Archive')]); }]],
            ],
        ]) ?>
    </div>
</div>

<?php
use common\models\GrammarQuestion;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;
$this->title = Yii::t('app', 'Grammar questions');
$this->params['topbarTitle'] = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Grammar');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grammar'), 'url' => ['/grammar-topic/index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="admin-content-manager"><header class="admin-content-intro"><p><?= Html::encode(Yii::t('app', 'Review manual and AI-generated grammar questions before learners can use them.')) ?></p><div class="admin-heading-actions"><?= Html::a(Yii::t('app', 'Create question'), ['create'], ['class' => 'admin-primary-button']) ?></div></header><div class="admin-panel">
<?= GridView::widget(['dataProvider' => $dataProvider, 'filterModel' => $searchModel, 'tableOptions' => ['class' => 'table table-hover align-middle'], 'columns' => [
    'id',
    ['attribute' => 'topic_id', 'label' => Yii::t('app', 'Topic'), 'format' => 'raw', 'value' => static function (GrammarQuestion $model) { return '<span class="badge text-bg-light">' . Html::encode(Yii::t('app', 'Topic: {topic}', ['topic' => $model->topic->name_vi])) . '</span>'; }, 'filter' => $topicOptions],
    ['attribute' => 'prompt', 'contentOptions' => ['class' => 'text-break']],
    ['attribute' => 'type', 'filter' => array_combine(GrammarQuestion::types(), GrammarQuestion::types())],
    'scope',
    'approval_status',
    ['label' => Yii::t('app', 'Accuracy'), 'value' => static function (GrammarQuestion $model) { return $model->attempt_count ? round($model->correct_count / $model->attempt_count * 100) . '%' : '—'; }],
    ['class' => ActionColumn::class, 'template' => '{update} {approve} {disable}', 'buttons' => [
        'approve' => static function ($url, GrammarQuestion $model) { return $model->approval_status === GrammarQuestion::APPROVAL_APPROVED ? '' : Html::a('✓', $url, ['data-method' => 'post', 'title' => Yii::t('app', 'Approve')]); },
        'disable' => static function ($url, GrammarQuestion $model) { return $model->status === GrammarQuestion::STATUS_INACTIVE ? '' : Html::a('×', $url, ['data-method' => 'post', 'data-confirm' => Yii::t('app', 'Disable this question?'), 'title' => Yii::t('app', 'Disable')]); },
    ]],
]]) ?>
</div></div>

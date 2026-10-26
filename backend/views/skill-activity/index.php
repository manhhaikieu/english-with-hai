<?php

/** @var yii\web\View $this */
/** @var yii\data\ActiveDataProvider $dataProvider */

use yii\grid\GridView;
use yii\helpers\Html;

$this->title = Yii::t('app', 'All skill activities');
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="admin-readonly-page">
    <header class="admin-section-heading">
        <div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Content inventory')) ?></span><h1><?= Html::encode($this->title) ?></h1></div>
        <?= Html::a(Yii::t('app', 'Back to dashboard'), ['/site/index'], ['class' => 'admin-secondary-button']) ?>
    </header>
    <?= GridView::widget([
        'dataProvider' => $dataProvider,
        'columns' => [
            'id',
            ['label' => Yii::t('app', 'Title'), 'value' => static function ($model) {
                $content = json_decode((string)$model->content_json, true);
                return is_array($content) && trim((string)($content['title'] ?? '')) !== ''
                    ? $content['title']
                    : Yii::t('app', '{skill} activity #{id}', ['skill' => Yii::t('app', ucfirst($model->skill)), 'id' => $model->id]);
            }],
            ['attribute' => 'skill', 'value' => static function ($model) { return Yii::t('app', ucfirst($model->skill)); }],
            'level',
            'topic',
            ['attribute' => 'status', 'value' => static function ($model) { return Yii::t('app', $model->status); }],
            ['attribute' => 'source', 'value' => static function ($model) { return $model->source === 'ai' ? Yii::t('app', 'AI generated') : $model->source; }],
            ['attribute' => 'created_at', 'label' => Yii::t('app', 'Created at'), 'format' => ['datetime', 'php:d/m/Y H:i']],
        ],
    ]) ?>
</div>

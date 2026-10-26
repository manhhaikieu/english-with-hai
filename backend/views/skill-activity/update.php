<?php

/** @var yii\web\View $this */
/** @var backend\models\SkillActivityForm $model */
/** @var common\models\SkillActivity $activity */

use yii\helpers\Html;

$this->title = Yii::t('app', 'Edit activity #{id}', ['id' => $activity->id]);
$this->params['topbarEyebrow'] = Yii::t('app', 'Content editor');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Content management'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="admin-content-editor-page">
    <header class="admin-section-heading"><div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Content editor')) ?></span><h1><?= Html::encode($this->title) ?></h1><p><?= Html::encode(Yii::t('app', 'If learners already attempted this activity, content edits create a new draft revision automatically.')) ?></p></div><?= Html::a(Yii::t('app', 'Preview'), ['preview', 'id' => $activity->id], ['class' => 'admin-secondary-button']) ?></header>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>

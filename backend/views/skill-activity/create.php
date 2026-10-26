<?php

/** @var yii\web\View $this */
/** @var backend\models\SkillActivityForm $model */

use yii\helpers\Html;

$this->title = Yii::t('app', 'Create activity');
$this->params['topbarEyebrow'] = Yii::t('app', 'Manual authoring');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Content management'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="admin-content-editor-page">
    <header class="admin-section-heading"><div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Manual authoring')) ?></span><h1><?= Html::encode($this->title) ?></h1><p><?= Html::encode(Yii::t('app', 'Use structured fields so learners receive valid content for their selected skill.')) ?></p></div></header>
    <?= $this->render('_form', ['model' => $model]) ?>
</div>

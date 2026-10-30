<?php
use yii\helpers\Html;
$this->title = Yii::t('app', 'Create grammar topic');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grammar'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="admin-content-manager"><header class="admin-content-intro"><p><?= Html::encode(Yii::t('app', 'Create a reusable grammar topic.')) ?></p></header><?= $this->render('_form', ['model' => $model]) ?></div>

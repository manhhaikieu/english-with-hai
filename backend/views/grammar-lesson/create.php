<?php
$this->title = Yii::t('app', 'Create grammar lesson');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grammar'), 'url' => ['/grammar-topic/index']];
$this->params['breadcrumbs'][] = $topic->name_vi;
$this->params['breadcrumbs'][] = $this->title;
?>
<?= $this->render('_form', ['model' => $model]) ?>

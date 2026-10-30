<?php
$this->title = Yii::t('app', 'Update grammar lesson');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grammar'), 'url' => ['/grammar-topic/index']];
$this->params['breadcrumbs'][] = ['label' => $topic->name_vi, 'url' => ['/grammar-topic/update', 'id' => $topic->id]];
$this->params['breadcrumbs'][] = $model->title_vi;
?>
<?= $this->render('_form', ['model' => $model]) ?>

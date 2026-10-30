<?php $this->title = Yii::t('app', 'Create grammar question'); $this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grammar questions'), 'url' => ['index']]; $this->params['breadcrumbs'][] = $this->title; ?>
<?= $this->render('_form', ['model' => $model, 'topicOptions' => $topicOptions]) ?>

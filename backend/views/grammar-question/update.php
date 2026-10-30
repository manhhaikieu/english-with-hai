<?php $this->title = Yii::t('app', 'Update grammar question'); $this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grammar questions'), 'url' => ['index']]; $this->params['breadcrumbs'][] = '#' . $model->id; ?>
<?= $this->render('_form', ['model' => $model, 'topicOptions' => $topicOptions]) ?>

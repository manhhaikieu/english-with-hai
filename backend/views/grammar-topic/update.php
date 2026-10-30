<?php
use yii\helpers\Html;
$this->title = Yii::t('app', 'Update grammar topic');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Grammar'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $model->name_vi;
?>
<div class="admin-content-manager">
    <header class="admin-content-intro"><p><?= Html::encode(Yii::t('app', 'Update the topic, then manage its lessons and questions.')) ?></p><div class="admin-heading-actions"><?= Html::a(Yii::t('app', 'Add lesson'), ['/grammar-lesson/create', 'topic_id' => $model->id], ['class' => 'admin-primary-button']) ?><?= Html::a(Yii::t('app', 'Question bank'), ['/grammar-question/index', 'GrammarQuestionSearch' => ['topic_id' => $model->id]], ['class' => 'admin-secondary-button']) ?></div></header>
    <?= $this->render('_form', ['model' => $model]) ?>
    <section class="admin-panel"><h2><?= Html::encode(Yii::t('app', 'Lessons')) ?></h2><div class="list-group"><?php foreach ($model->lessons as $lesson): ?><?= Html::a(Html::encode($lesson->position . '. ' . $lesson->title_vi), ['/grammar-lesson/update', 'id' => $lesson->id], ['class' => 'list-group-item list-group-item-action']) ?><?php endforeach; ?></div></section>
</div>

<?php
use common\models\GrammarLesson;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
$form = ActiveForm::begin();
?>
<div class="admin-panel admin-activity-editor">
    <?= $form->errorSummary($model) ?>
    <div class="admin-form-grid is-four-fields"><?= $form->field($model, 'position')->input('number', ['min' => 1]) ?><?= $form->field($model, 'estimated_minutes')->input('number', ['min' => 1, 'max' => 60]) ?><?= $form->field($model, 'status')->dropDownList([GrammarLesson::STATUS_DRAFT => Yii::t('app', 'Draft'), GrammarLesson::STATUS_PUBLISHED => Yii::t('app', 'Published'), GrammarLesson::STATUS_ARCHIVED => Yii::t('app', 'Archived')]) ?><?= $form->field($model, 'approval_status')->dropDownList([GrammarLesson::APPROVAL_PENDING => Yii::t('app', 'Pending review'), GrammarLesson::APPROVAL_APPROVED => Yii::t('app', 'Approved')]) ?></div>
    <div class="admin-form-grid"><?= $form->field($model, 'title_vi')->textInput(['maxlength' => true]) ?><?= $form->field($model, 'title_en')->textInput(['maxlength' => true]) ?></div>
    <?= $form->field($model, 'slug')->textInput(['maxlength' => true]) ?>
    <div class="admin-form-grid"><?= $form->field($model, 'objective_vi')->textarea(['rows' => 3]) ?><?= $form->field($model, 'objective_en')->textarea(['rows' => 3]) ?></div>
    <?= $form->field($model, 'content_json')->textarea(['rows' => 24, 'class' => 'form-control font-monospace'])->hint(Yii::t('app', 'The JSON must contain all six lesson sections: situation, rule, examples, common_errors, memory_tip and quick_check.')) ?>
    <div class="admin-form-actions"><?= Html::submitButton(Yii::t('app', 'Save lesson'), ['class' => 'admin-primary-button']) ?><?= Html::a(Yii::t('app', 'Cancel'), ['/grammar-topic/update', 'id' => $model->topic_id], ['class' => 'admin-secondary-button']) ?></div>
</div>
<?php ActiveForm::end(); ?>

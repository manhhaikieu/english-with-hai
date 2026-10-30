<?php

/** @var yii\web\View $this */
/** @var common\models\GrammarTopic $model */

use common\models\GrammarTopic;
use yii\bootstrap5\ActiveForm;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

$form = ActiveForm::begin();
?>
<div class="admin-panel admin-activity-editor">
    <?= $form->errorSummary($model) ?>
    <div class="admin-form-grid is-four-fields">
        <?= $form->field($model, 'sort_order')->input('number', ['min' => 0]) ?>
        <?= $form->field($model, 'status')->dropDownList([GrammarTopic::STATUS_DRAFT => Yii::t('app', 'Draft'), GrammarTopic::STATUS_PUBLISHED => Yii::t('app', 'Published'), GrammarTopic::STATUS_ARCHIVED => Yii::t('app', 'Archived')]) ?>
        <?= $form->field($model, 'is_extended', ['options' => ['class' => 'form-check form-switch mt-4']])->checkbox(['class' => 'form-check-input', 'role' => 'switch'])->label(Yii::t('app', 'Only show in Full 12 tenses mode'), ['class' => 'form-check-label']) ?>
        <?= $form->field($model, 'prerequisite_topic_id')->dropDownList(ArrayHelper::map(GrammarTopic::find()->where(['<>', 'id', (int)$model->id])->orderBy(['category_vi' => SORT_ASC, 'sort_order' => SORT_ASC])->all(), 'id', 'name_vi'), ['prompt' => Yii::t('app', 'None')]) ?>
    </div>
    <div class="admin-form-grid">
        <?= $form->field($model, 'name_vi')->textInput(['maxlength' => true]) ?>
        <?= $form->field($model, 'name_en')->textInput(['maxlength' => true]) ?>
        <?= $form->field($model, 'category_vi')->textInput(['maxlength' => true]) ?>
        <?= $form->field($model, 'category_en')->textInput(['maxlength' => true]) ?>
    </div>
    <?= $form->field($model, 'slug')->textInput(['maxlength' => true, 'placeholder' => 'present-simple']) ?>
    <div class="admin-form-grid">
        <?= $form->field($model, 'summary_vi')->textarea(['rows' => 4]) ?>
        <?= $form->field($model, 'summary_en')->textarea(['rows' => 4]) ?>
    </div>
    <?= $form->field($model, 'example')->textInput(['maxlength' => true]) ?>
    <div class="admin-form-actions"><?= Html::submitButton(Yii::t('app', 'Save'), ['class' => 'admin-primary-button']) ?><?= Html::a(Yii::t('app', 'Cancel'), ['index'], ['class' => 'admin-secondary-button']) ?></div>
</div>
<?php ActiveForm::end(); ?>

<?php
use common\models\GrammarLesson;
use common\models\GrammarQuestion;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;
$form = ActiveForm::begin();
?>
<div class="admin-panel admin-activity-editor">
    <?= $form->errorSummary($model) ?>
    <div class="admin-form-grid is-four-fields"><?= $form->field($model, 'topic_id')->dropDownList($topicOptions) ?><?= $form->field($model, 'type')->dropDownList(array_combine(GrammarQuestion::types(), GrammarQuestion::types())) ?><?= $form->field($model, 'scope')->dropDownList([GrammarQuestion::SCOPE_QUICK_CHECK => 'quick_check', GrammarQuestion::SCOPE_PRACTICE => 'practice', GrammarQuestion::SCOPE_TOPIC_TEST => 'topic_test', GrammarQuestion::SCOPE_REVIEW => 'review']) ?><?= $form->field($model, 'difficulty')->dropDownList([1 => Yii::t('app', 'Easy'), 2 => Yii::t('app', 'Medium'), 3 => Yii::t('app', 'Hard')]) ?></div>
    <?= $form->field($model, 'prompt')->textarea(['rows' => 4]) ?>
    <?= $form->field($model, 'options_json')->textarea(['rows' => 4])->hint(Yii::t('app', 'JSON array. Leave [] for free-text questions.')) ?>
    <?= $form->field($model, 'accepted_answers_json')->textarea(['rows' => 4])->hint(Yii::t('app', 'JSON array containing every accepted answer.')) ?>
    <div class="admin-form-grid"><?= $form->field($model, 'explanation_vi')->textarea(['rows' => 4]) ?><?= $form->field($model, 'explanation_en')->textarea(['rows' => 4]) ?></div>
    <div class="admin-form-grid is-four-fields"><?= $form->field($model, 'source')->dropDownList([GrammarLesson::SOURCE_MANUAL => Yii::t('app', 'Manual'), GrammarLesson::SOURCE_AI => 'AI']) ?><?= $form->field($model, 'approval_status')->dropDownList([GrammarQuestion::APPROVAL_PENDING => Yii::t('app', 'Pending review'), GrammarQuestion::APPROVAL_APPROVED => Yii::t('app', 'Approved')]) ?><?= $form->field($model, 'status')->dropDownList([GrammarQuestion::STATUS_ACTIVE => Yii::t('app', 'Active'), GrammarQuestion::STATUS_INACTIVE => Yii::t('app', 'Inactive')]) ?></div>
    <div class="admin-form-actions"><?= Html::submitButton(Yii::t('app', 'Save question'), ['class' => 'admin-primary-button']) ?><?= Html::a(Yii::t('app', 'Cancel'), ['index'], ['class' => 'admin-secondary-button']) ?></div>
</div>
<?php ActiveForm::end(); ?>

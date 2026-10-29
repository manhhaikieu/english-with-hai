<?php

/** @var yii\web\View $this */
/** @var backend\models\SkillActivityForm $model */

use backend\models\SkillActivityForm;
use common\models\SkillActivity;
use common\models\ContentTopic;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$skillOptions = array_combine(SkillActivity::getSkills(), array_map(static function ($skill) { return Yii::t('app', ucfirst($skill)); }, SkillActivity::getSkills()));
?>
<div class="admin-panel admin-activity-editor" data-activity-editor>
<?php $form = ActiveForm::begin(); ?>
    <?= Html::activeHiddenInput($model, 'status') ?>
    <div class="admin-form-grid is-four-fields">
        <?= $form->field($model, 'skill')->dropDownList($skillOptions, ['data-activity-skill' => true]) ?>
        <?= $form->field($model, 'activity_type')->dropDownList(SkillActivityForm::flatActivityTypes(), ['data-activity-type' => true]) ?>
        <?= $form->field($model, 'level')->dropDownList(array_combine(SkillActivity::getLevels(), SkillActivity::getLevels())) ?>
        <?= $form->field($model, 'topic')->dropDownList(ContentTopic::activeOptions()) ?>
    </div>
    <?= $form->field($model, 'title')->textInput(['maxlength' => true]) ?>
    <?= $form->field($model, 'instruction')->textarea(['rows' => 3]) ?>

    <div data-activity-section="reading listening speaking">
        <?= $form->field($model, 'body_text')->textarea(['rows' => 10])->hint(Yii::t('app', 'Reading passage, listening transcript, or read-aloud source text.')) ?>
    </div>
    <div data-activity-section="writing speaking">
        <?= $form->field($model, 'prompt')->textarea(['rows' => 5]) ?>
        <?= $form->field($model, 'reference_answer')->textarea(['rows' => 7])->hint(Yii::t('app', 'Kept hidden from learners until feedback requires it.')) ?>
    </div>
    <?= $form->field($model, 'focus_words')->textarea(['rows' => 2])->hint(Yii::t('app', 'Separate words with commas or new lines.')) ?>
    <div data-activity-section="reading listening">
        <?= $form->field($model, 'question_rows')->textarea(['rows' => 9])->hint(Yii::t('app', 'One question per line: Question | Option 1 | Option 2 | Option 3 | Option 4 | Correct option number | Explanation')) ?>
    </div>
    <div class="admin-form-grid" data-activity-section="writing">
        <?= $form->field($model, 'word_limit_min')->input('number', ['min' => 1]) ?>
        <?= $form->field($model, 'word_limit_max')->input('number', ['min' => 1]) ?>
    </div>
    <div data-activity-section="speaking">
        <?= $form->field($model, 'target_seconds')->input('number', ['min' => 1, 'max' => 120]) ?>
    </div>
    <div class="admin-form-actions">
        <?= Html::submitButton(Yii::t('app', 'Save activity'), ['class' => 'admin-primary-button']) ?>
        <?= Html::a(Yii::t('app', 'Cancel'), ['index'], ['class' => 'admin-secondary-button']) ?>
    </div>
<?php ActiveForm::end(); ?>
</div>

<?php

/** @var yii\web\View $this */
/** @var backend\models\SkillActivityGenerateForm $model */

use backend\models\SkillActivityForm;
use common\models\SkillActivity;
use common\models\ContentTopic;
use yii\bootstrap5\ActiveForm;
use yii\helpers\Html;

$this->title = Yii::t('app', 'Generate activity with AI');
$this->params['topbarEyebrow'] = Yii::t('app', 'AI authoring');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Content management'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="admin-content-editor-page" data-activity-editor>
    <header class="admin-section-heading"><div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'AI authoring')) ?></span><h1><?= Html::encode($this->title) ?></h1><p><?= Html::encode(Yii::t('app', 'Generated content is always saved as a draft and must be reviewed before publishing.')) ?></p></div></header>
    <div class="admin-panel admin-activity-editor">
    <?php $form = ActiveForm::begin(); ?>
        <div class="admin-form-grid is-four-fields">
            <?= $form->field($model, 'skill')->dropDownList(array_combine(SkillActivity::getSkills(), array_map(static function ($skill) { return Yii::t('app', ucfirst($skill)); }, SkillActivity::getSkills())), ['data-activity-skill' => true]) ?>
            <?= $form->field($model, 'activity_type')->dropDownList(SkillActivityForm::flatActivityTypes(), ['data-activity-type' => true]) ?>
            <?= $form->field($model, 'level')->dropDownList(array_combine(SkillActivity::getLevels(), SkillActivity::getLevels())) ?>
            <?= $form->field($model, 'topic')->dropDownList(ContentTopic::activeOptions()) ?>
        </div>
        <p class="admin-ai-warning"><?= Html::encode(Yii::t('app', 'This action calls Gemini and may consume tokens. Duplicate generated content will reuse the existing activity.')) ?></p>
        <div class="admin-form-actions"><?= Html::submitButton(Yii::t('app', 'Generate draft'), ['class' => 'admin-primary-button', 'data-confirm' => Yii::t('app', 'Generate a new AI activity now?')]) ?><?= Html::a(Yii::t('app', 'Cancel'), ['index'], ['class' => 'admin-secondary-button']) ?></div>
    <?php ActiveForm::end(); ?>
    </div>
</div>

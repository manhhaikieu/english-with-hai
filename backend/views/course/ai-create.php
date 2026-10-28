<?php

use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var backend\models\AiCourseCreateForm $model */

$this->title                   = Yii::t('app', 'Create course with AI');
$this->params['topbarTitle']   = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Learning management');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Courses'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
?>
<div class="admin-ai-course-create">
    <header class="admin-ai-course-heading">
        <?= Html::a('‹ ' . Yii::t('app', 'Course list'), ['index'], ['class' => 'admin-course-back-link']) ?>
        <p><?= Html::encode(Yii::t('app',
                    'Describe the course once; AI will rank a reviewable vocabulary batch from verified sources.')) ?></p>
    </header>

    <section class="admin-panel admin-ai-course-card">
        <header>
            <span>✦ <?= Html::encode(Yii::t('app', 'AI-assisted setup')) ?></span>
            <h1><?= Html::encode(Yii::t('app', 'Create course with AI')) ?></h1>
            <p><?= Html::encode(Yii::t('app',
                        'The course is created as an empty shell. No vocabulary is added until you review and approve it.')) ?></p>
        </header>

        <?php $form = ActiveForm::begin([
                'id'          => 'ai-course-create-form',
                'fieldConfig' => [
                        'options'      => ['class' => 'admin-course-field'],
                        'errorOptions' => ['class' => 'admin-course-error'],
                ],
        ]); ?>
        <?= $form->field($model, 'topic')->textInput([
                'maxlength'   => true,
                'placeholder' => Yii::t('app', 'For example: daily life, travel, medical English'),
                'autofocus'   => true,
        ])->hint(Yii::t('app', 'Be specific so the selected words match the intended learning context.')) ?>

        <?= $form->field($model, 'title')->textInput([
                'maxlength'   => true,
                'placeholder' => Yii::t('app', 'Leave blank to generate a name from the topic'),
        ]) ?>

        <div class="admin-ai-course-options">
            <?= $form->field($model, 'level')->dropDownList($model::getLevelOptions())
                     ->hint(Yii::t('app',
                             'Choose a range for general courses; a single level is only needed for tightly focused courses.')) ?>
            <?= $form->field($model, 'word_count')->dropDownList([
                    50   => Yii::t('app', '50 words'),
                    100  => Yii::t('app', '100 words'),
                    300  => Yii::t('app', '300 words'),
                    500  => Yii::t('app', '500 words'),
                    1000 => Yii::t('app', '1,000 words'),
            ])->hint(Yii::t('app', 'Suggestions are generated in review batches of up to 50 words.')) ?>
        </div>

        <div class="admin-ai-course-notice">
            <strong><?= Html::encode(Yii::t('app', 'Before you continue')) ?></strong>
            <p><?= Html::encode(Yii::t('app',
                        'The topic, level range and candidate words will be sent to the configured AI service for ranking and may consume tokens.')) ?></p>
        </div>

        <footer>
            <?= Html::a(Yii::t('app', 'Cancel'), ['index'], ['class' => 'admin-secondary-button']) ?>
            <?= Html::submitButton('✦ ' . Yii::t('app', 'Create course and suggest words'), [
                    'class'        => 'admin-primary-button',
                    'data-confirm' => Yii::t('app',
                            'Create this course and send the candidate vocabulary to the AI service?'),
            ]) ?>
        </footer>
        <?php ActiveForm::end(); ?>
    </section>
</div>

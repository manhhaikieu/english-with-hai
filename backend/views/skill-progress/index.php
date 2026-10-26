<?php

use backend\models\SkillActivityForm;
use common\models\SkillActivity;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\models\SkillProgressSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Skill progress');
$this->params['topbarTitle'] = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Learning management');
$this->params['breadcrumbs'][] = $this->title;
$skills = array_combine(SkillActivity::getSkills(), array_map(static function ($skill) {
    return Yii::t('app', ucfirst($skill));
}, SkillActivity::getSkills()));
$levels = array_combine(SkillActivity::getLevels(), SkillActivity::getLevels());
$activityTypes = SkillActivityForm::flatActivityTypes();
?>
<div class="admin-operations-page">
    <header class="admin-page-toolbar">
        <p><?= Html::encode(Yii::t('app', 'Review calculated progress and safely rebuild individual records from attempt history.')) ?></p>
        <?= Html::a('↓ ' . Html::encode(Yii::t('app', 'Export CSV')), array_merge(['export'], Yii::$app->request->queryParams), ['class' => 'admin-secondary-button']) ?>
    </header>
    <section class="admin-panel admin-report-filters">
        <?= Html::beginForm(['index'], 'get') ?>
        <div class="admin-report-filter-grid is-progress">
            <label><?= Html::encode(Yii::t('app', 'Learner')) ?><?= Html::textInput('SkillProgressSearch[learner]', $searchModel->learner, ['placeholder' => Yii::t('app', 'Username')]) ?></label>
            <label><?= Html::encode(Yii::t('app', 'Skill')) ?><?= Html::dropDownList('SkillProgressSearch[skill]', $searchModel->skill, $skills, ['prompt' => Yii::t('app', 'All')]) ?></label>
            <label><?= Html::encode(Yii::t('app', 'Level')) ?><?= Html::dropDownList('SkillProgressSearch[level]', $searchModel->level, $levels, ['prompt' => Yii::t('app', 'All')]) ?></label>
            <label><?= Html::encode(Yii::t('app', 'Activity type')) ?><?= Html::dropDownList('SkillProgressSearch[activity_type]', $searchModel->activity_type, $activityTypes, ['prompt' => Yii::t('app', 'All')]) ?></label>
        </div>
        <?php if ($searchModel->user_id): ?><?= Html::hiddenInput('SkillProgressSearch[user_id]', $searchModel->user_id) ?><?php endif; ?>
        <div class="admin-form-actions"><?= Html::submitButton(Yii::t('app', 'Apply filters'), ['class' => 'admin-primary-button']) ?> <?= Html::a(Yii::t('app', 'Reset'), ['index'], ['class' => 'admin-secondary-button']) ?></div>
        <?= Html::endForm() ?>
    </section>
    <div class="admin-panel admin-data-grid-panel">
        <?= GridView::widget(['dataProvider' => $dataProvider, 'filterModel' => null, 'summary' => Yii::t('app', 'Showing {begin}–{end} of {totalCount} progress records'), 'columns' => [
            'id',
            ['label' => Yii::t('app', 'Learner'), 'format' => 'raw', 'value' => static function ($model) { return $model->user ? Html::a(Html::encode($model->user->username), ['/user/view', 'id' => $model->user_id]) : Yii::t('app', 'Unknown learner'); }],
            ['label' => Yii::t('app', 'Course'), 'value' => static function ($model) { return $model->course ? $model->course->getLocalizedTitle() : Yii::t('app', 'Unknown course'); }],
            ['attribute' => 'skill', 'label' => Yii::t('app', 'Skill'), 'value' => static function ($model) use ($skills) { return $skills[$model->skill] ?? $model->skill; }],
            ['attribute' => 'level', 'label' => Yii::t('app', 'Level')],
            ['attribute' => 'activity_type', 'label' => Yii::t('app', 'Activity type'), 'value' => static function ($model) use ($activityTypes) { return $activityTypes[$model->activity_type] ?? $model->activity_type; }],
            ['attribute' => 'attempt_count', 'label' => Yii::t('app', 'Attempts')],
            ['attribute' => 'completed_count', 'label' => Yii::t('app', 'Completed')],
            ['attribute' => 'last_score', 'label' => Yii::t('app', 'Last score'), 'value' => static function ($model) { return $model->last_score === null ? '—' : $model->last_score . '/100'; }],
            ['label' => Yii::t('app', 'Integrity'), 'format' => 'raw', 'value' => static function ($model) {
                if ($model->current_activity_id === null) return Html::tag('span', Yii::t('app', 'No current activity'), ['class' => 'admin-content-status is-pending']);
                if ($model->currentActivity === null) return Html::tag('span', Yii::t('app', 'Missing activity'), ['class' => 'admin-content-status is-locked']);
                if ($model->currentActivity->status !== SkillActivity::STATUS_ACTIVE) return Html::tag('span', Yii::t('app', 'Inactive activity'), ['class' => 'admin-content-status is-pending']);
                return Html::tag('span', Yii::t('app', 'Healthy'), ['class' => 'admin-content-status is-active']);
            }],
            ['label' => Yii::t('app', 'Actions'), 'format' => 'raw', 'value' => static function ($model) {
                return Html::a(Yii::t('app', 'Rebuild'), ['rebuild', 'id' => $model->id], ['class' => 'admin-secondary-button admin-compact-button', 'data-method' => 'post', 'data-confirm' => Yii::t('app', 'Rebuild this progress record from attempt history? Existing counters will be replaced and the action will be audited.')]);
            }],
        ]]) ?>
    </div>
</div>

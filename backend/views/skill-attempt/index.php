<?php

use common\models\SkillActivity;
use yii\grid\ActionColumn;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var backend\models\SkillAttemptSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */

$this->title = Yii::t('app', 'Learner attempts');
$this->params['topbarTitle'] = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Learning management');
$this->params['breadcrumbs'][] = $this->title;
$skills = array_combine(SkillActivity::getSkills(), array_map(static function ($skill) {
    return Yii::t('app', ucfirst($skill));
}, SkillActivity::getSkills()));
$levels = array_combine(SkillActivity::getLevels(), SkillActivity::getLevels());
?>
<div class="admin-operations-page">
    <header class="admin-page-toolbar">
        <p><?= Html::encode(Yii::t('app', 'Filter scored and pending attempts without exposing raw credentials or service secrets.')) ?></p>
        <?= Html::a('↓ ' . Html::encode(Yii::t('app', 'Export CSV')), array_merge(['export'], Yii::$app->request->queryParams), ['class' => 'admin-secondary-button']) ?>
    </header>

    <section class="admin-panel admin-report-filters">
        <?= Html::beginForm(['index'], 'get') ?>
        <div class="admin-report-filter-grid">
            <label><?= Html::encode(Yii::t('app', 'Learner')) ?><?= Html::textInput('SkillAttemptSearch[learner]', $searchModel->learner, ['placeholder' => Yii::t('app', 'Username')]) ?></label>
            <label><?= Html::encode(Yii::t('app', 'Skill')) ?><?= Html::dropDownList('SkillAttemptSearch[skill]', $searchModel->skill, $skills, ['prompt' => Yii::t('app', 'All')]) ?></label>
            <label><?= Html::encode(Yii::t('app', 'Level')) ?><?= Html::dropDownList('SkillAttemptSearch[level]', $searchModel->level, $levels, ['prompt' => Yii::t('app', 'All')]) ?></label>
            <label><?= Html::encode(Yii::t('app', 'From date')) ?><?= Html::input('date', 'SkillAttemptSearch[date_from]', $searchModel->date_from) ?></label>
            <label><?= Html::encode(Yii::t('app', 'To date')) ?><?= Html::input('date', 'SkillAttemptSearch[date_to]', $searchModel->date_to) ?></label>
            <label><?= Html::encode(Yii::t('app', 'Minimum score')) ?><?= Html::input('number', 'SkillAttemptSearch[min_score]', $searchModel->min_score, ['min' => 0, 'max' => 100]) ?></label>
            <label><?= Html::encode(Yii::t('app', 'Maximum score')) ?><?= Html::input('number', 'SkillAttemptSearch[max_score]', $searchModel->max_score, ['min' => 0, 'max' => 100]) ?></label>
        </div>
        <?php if ($searchModel->user_id): ?><?= Html::hiddenInput('SkillAttemptSearch[user_id]', $searchModel->user_id) ?><?php endif; ?>
        <div class="admin-form-actions"><?= Html::submitButton(Yii::t('app', 'Apply filters'), ['class' => 'admin-primary-button']) ?> <?= Html::a(Yii::t('app', 'Reset'), ['index'], ['class' => 'admin-secondary-button']) ?></div>
        <?= Html::endForm() ?>
    </section>

    <div class="admin-panel admin-data-grid-panel">
        <?= GridView::widget(['dataProvider' => $dataProvider, 'filterModel' => null, 'summary' => Yii::t('app', 'Showing {begin}–{end} of {totalCount} attempts'), 'columns' => [
            'id',
            ['label' => Yii::t('app', 'Learner'), 'value' => static function ($model) { return $model->user ? $model->user->username : Yii::t('app', 'Unknown learner'); }],
            ['attribute' => 'skill', 'label' => Yii::t('app', 'Skill'), 'value' => static function ($model) use ($skills) { return $skills[$model->skill] ?? $model->skill; }],
            ['attribute' => 'level', 'label' => Yii::t('app', 'Level')],
            ['label' => Yii::t('app', 'Course'), 'value' => static function ($model) { return $model->course ? $model->course->getLocalizedTitle() : Yii::t('app', 'Unknown course'); }],
            ['attribute' => 'score', 'label' => Yii::t('app', 'Score'), 'value' => static function ($model) { return $model->score === null ? Yii::t('app', 'Pending') : $model->score . '/100'; }],
            ['attribute' => 'created_at', 'label' => Yii::t('app', 'Submitted at'), 'format' => ['datetime', 'php:d/m/Y H:i']],
            ['class' => ActionColumn::class, 'template' => '{view}'],
        ]]) ?>
    </div>
</div>

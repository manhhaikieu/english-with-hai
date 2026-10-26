<?php

use common\models\SkillActivity;
use backend\models\SkillActivityForm;
use common\models\User;
use yii\grid\GridView;
use yii\helpers\Html;

/** @var yii\web\View $this */
/** @var common\models\User $model */
/** @var array $summary */
/** @var yii\data\ActiveDataProvider $attemptProvider */
/** @var yii\data\ActiveDataProvider $progressProvider */

$this->title = $model->username;
$this->params['topbarTitle'] = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Learner journey');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Learners'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;
$skillLabels = array_combine(SkillActivity::getSkills(), array_map(static function ($skill) { return Yii::t('app', ucfirst($skill)); }, SkillActivity::getSkills()));
$activityTypes = SkillActivityForm::flatActivityTypes();
$isLocked = (int)$model->status === User::STATUS_DELETED;
?>
<div class="admin-learner-detail">
    <header class="admin-page-toolbar">
        <div><strong><?= Html::encode($model->email) ?></strong><span>#<?= (int)$model->id ?> · <?= Html::encode($model->is_admin ? Yii::t('app', 'Administrator') : Yii::t('app', 'Learner')) ?></span></div>
        <div class="admin-heading-actions">
            <?= Html::a($isLocked ? Yii::t('app', 'Unblock account') : Yii::t('app', 'Block account'), ['toggle-lock', 'id' => $model->id], ['class' => 'admin-secondary-button', 'data-method' => 'post', 'data-confirm' => $isLocked ? Yii::t('app', 'Unblock this account? The learner will be able to sign in again.') : Yii::t('app', 'Block this account? The learner will be signed out and cannot sign in until unblocked.')]) ?>
            <?= Html::a($model->is_admin ? Yii::t('app', 'Revoke administrator') : Yii::t('app', 'Grant administrator'), ['toggle-admin', 'id' => $model->id], ['class' => 'admin-secondary-button', 'data-method' => 'post', 'data-confirm' => $model->is_admin ? Yii::t('app', 'Revoke administrator access from this account?') : Yii::t('app', 'Grant administrator access to this account?')]) ?>
        </div>
    </header>

    <section class="admin-learner-kpis">
        <article><span><?= Html::encode(Yii::t('app', 'Enrollments')) ?></span><strong><?= count($summary['enrollments']) ?></strong></article>
        <article><span><?= Html::encode(Yii::t('app', 'Progress records')) ?></span><strong><?= (int)$summary['progressCount'] ?></strong></article>
        <article><span><?= Html::encode(Yii::t('app', 'Attempts')) ?></span><strong><?= (int)$summary['attemptCount'] ?></strong></article>
        <article><span><?= Html::encode(Yii::t('app', 'Skill profiles')) ?></span><strong><?= count($summary['profiles']) ?></strong></article>
    </section>

    <div class="admin-detail-grid">
        <section class="admin-panel admin-detail-section">
            <h2><?= Html::encode(Yii::t('app', 'Enrolled courses')) ?></h2>
            <?php if (!$summary['enrollments']): ?><p class="admin-empty-state"><?= Html::encode(Yii::t('app', 'No enrollments found.')) ?></p><?php endif; ?>
            <?php foreach ($summary['enrollments'] as $enrollment): ?><div class="admin-detail-list-row"><strong><?= Html::encode($enrollment->course ? $enrollment->course->getLocalizedTitle() : Yii::t('app', 'Unknown course')) ?></strong><span><?= Yii::$app->formatter->asDatetime($enrollment->created_at, 'php:d/m/Y H:i') ?></span></div><?php endforeach; ?>
        </section>
        <section class="admin-panel admin-detail-section">
            <h2><?= Html::encode(Yii::t('app', 'Skill profiles')) ?></h2>
            <?php if (!$summary['profiles']): ?><p class="admin-empty-state"><?= Html::encode(Yii::t('app', 'No skill profile data yet.')) ?></p><?php endif; ?>
            <?php foreach ($summary['profiles'] as $profile): ?><div class="admin-detail-list-row"><strong><?= Html::encode(($skillLabels[$profile->skill] ?? $profile->skill) . ' · ' . $profile->level) ?></strong><span><?= $profile->average_score === null ? '—' : Html::encode(number_format((float)$profile->average_score, 1) . '/100') ?> · <?= Html::encode(Yii::t('app', ucfirst($profile->proficiency_state))) ?></span></div><?php endforeach; ?>
        </section>
    </div>

    <section class="admin-panel admin-detail-section">
        <div class="admin-section-title-row"><h2><?= Html::encode(Yii::t('app', 'Learning progress')) ?></h2><?= Html::a(Yii::t('app', 'View all'), ['/skill-progress/index', 'SkillProgressSearch[user_id]' => $model->id], ['class' => 'admin-text-button']) ?></div>
        <?= GridView::widget(['dataProvider' => $progressProvider, 'summary' => false, 'columns' => [
            ['attribute' => 'skill', 'label' => Yii::t('app', 'Skill'), 'value' => static function ($progress) use ($skillLabels) { return $skillLabels[$progress->skill] ?? $progress->skill; }],
            ['attribute' => 'level', 'label' => Yii::t('app', 'Level')],
            ['attribute' => 'activity_type', 'label' => Yii::t('app', 'Activity type'), 'value' => static function ($progress) use ($activityTypes) { return $activityTypes[$progress->activity_type] ?? $progress->activity_type; }],
            ['attribute' => 'attempt_count', 'label' => Yii::t('app', 'Attempts')],
            ['attribute' => 'completed_count', 'label' => Yii::t('app', 'Completed')],
            ['attribute' => 'last_score', 'label' => Yii::t('app', 'Last score'), 'value' => static function ($progress) { return $progress->last_score === null ? '—' : $progress->last_score . '/100'; }],
        ]]) ?>
    </section>

    <section class="admin-panel admin-detail-section">
        <div class="admin-section-title-row"><h2><?= Html::encode(Yii::t('app', 'Recent attempts')) ?></h2><?= Html::a(Yii::t('app', 'View all'), ['/skill-attempt/index', 'SkillAttemptSearch[user_id]' => $model->id], ['class' => 'admin-text-button']) ?></div>
        <?= GridView::widget(['dataProvider' => $attemptProvider, 'summary' => false, 'columns' => [
            'id', ['attribute' => 'skill', 'label' => Yii::t('app', 'Skill'), 'value' => static function ($attempt) use ($skillLabels) { return $skillLabels[$attempt->skill] ?? $attempt->skill; }],
            ['attribute' => 'level', 'label' => Yii::t('app', 'Level')],
            ['attribute' => 'score', 'label' => Yii::t('app', 'Score'), 'value' => static function ($attempt) { return $attempt->score === null ? Yii::t('app', 'Pending') : $attempt->score . '/100'; }],
            ['attribute' => 'created_at', 'label' => Yii::t('app', 'Submitted at'), 'format' => ['datetime', 'php:d/m/Y H:i']],
            ['class' => yii\grid\ActionColumn::class, 'controller' => 'skill-attempt', 'template' => '{view}'],
        ]]) ?>
    </section>
</div>

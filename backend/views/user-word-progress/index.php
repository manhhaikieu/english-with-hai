<?php

use common\models\UserWordProgress;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var backend\models\UserWordProgressSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $counts */
/** @var array $courseOptions */

$this->title = Yii::t('app', 'Vocabulary progress');
$this->params['topbarTitle'] = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Vocabulary');
$this->params['breadcrumbs'][] = $this->title;
$eyeIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"></path><circle cx="12" cy="12" r="2.75"></circle></svg>';
$levelLabels = [1 => Yii::t('app', 'Relearning'), 2 => Yii::t('app', 'Learning'), 3 => Yii::t('app', 'Remembering'), 4 => Yii::t('app', 'Strong'), 5 => Yii::t('app', 'Mastered')];
?>
<div class="admin-word-progress-page">
    <header class="admin-content-intro admin-word-progress-intro">
        <p><?= Html::encode(Yii::t('app', 'Monitor spaced-repetition levels, review schedules, streaks, and lapses for every learner.')) ?></p>
    </header>

    <section class="admin-word-progress-stats" aria-label="<?= Html::encode(Yii::t('app', 'Vocabulary progress overview')) ?>">
        <?php foreach ([
            ['label' => Yii::t('app', 'Progress records'), 'value' => $counts['total'], 'icon' => 'WP', 'class' => ''],
            ['label' => Yii::t('app', 'Active learners'), 'value' => $counts['learners'], 'icon' => 'LR', 'class' => 'is-info'],
            ['label' => Yii::t('app', 'Due for review'), 'value' => $counts['due'], 'icon' => 'DU', 'class' => 'is-warning'],
            ['label' => Yii::t('app', 'Mastered words'), 'value' => $counts['mastered'], 'icon' => '✓', 'class' => 'is-success'],
        ] as $stat): ?>
            <article class="admin-panel admin-word-progress-stat <?= $stat['class'] ?>"><span><?= Html::encode($stat['icon']) ?></span><div><strong><?= Yii::$app->formatter->asInteger($stat['value']) ?></strong><small><?= Html::encode($stat['label']) ?></small></div></article>
        <?php endforeach; ?>
    </section>

    <?php Pjax::begin([
        'id' => 'word-progress-results', 'enablePushState' => true, 'enableReplaceState' => false,
        'scrollTo' => false, 'timeout' => 10000,
        'linkSelector' => '#word-progress-results .pagination a, #word-progress-results thead a',
        'formSelector' => '#word-progress-results [data-word-progress-filters]',
        'options' => ['class' => 'admin-content-ajax-region admin-word-progress-results', 'aria-live' => 'polite'],
    ]) ?>
    <section class="admin-panel admin-word-progress-filters">
        <?= Html::beginForm(['index'], 'get', ['data-word-progress-filters' => true, 'data-pjax' => true]) ?>
            <label class="admin-word-progress-search"><span><?= Html::encode(Yii::t('app', 'Search')) ?></span><span class="admin-content-search-control"><span>⌕</span><?= Html::textInput(Html::getInputName($searchModel, 'query'), $searchModel->query, ['placeholder' => Yii::t('app', 'Learner, email, word, course, or ID'), 'autocomplete' => 'off']) ?></span></label>
            <label><span><?= Html::encode(Yii::t('app', 'Course')) ?></span><?= Html::dropDownList(Html::getInputName($searchModel, 'course_id'), $searchModel->course_id, ['' => Yii::t('app', 'All courses')] + $courseOptions) ?></label>
            <label><span><?= Html::encode(Yii::t('app', 'SRS level')) ?></span><?= Html::dropDownList(Html::getInputName($searchModel, 'level'), $searchModel->level, ['' => Yii::t('app', 'All levels')] + $levelLabels) ?></label>
            <label><span><?= Html::encode(Yii::t('app', 'Review status')) ?></span><?= Html::dropDownList(Html::getInputName($searchModel, 'review_status'), $searchModel->review_status, ['' => Yii::t('app', 'All statuses'), 'due' => Yii::t('app', 'Due for review'), 'upcoming' => Yii::t('app', 'Scheduled later'), 'new' => Yii::t('app', 'Not reviewed yet'), 'mastered' => Yii::t('app', 'Mastered')]) ?></label>
            <div class="admin-word-progress-filter-actions"><?= Html::submitButton(Yii::t('app', 'Apply filters'), ['class' => 'admin-primary-button']) ?><?= Html::a(Yii::t('app', 'Reset'), ['index'], ['class' => 'admin-secondary-button']) ?></div>
        <?= Html::endForm() ?>
    </section>

    <section class="admin-panel admin-word-progress-table-card">
        <header><span><?= Html::encode(Yii::t('app', 'Showing {begin}–{end} of {totalCount} progress records', ['begin' => $dataProvider->getCount() ? $dataProvider->pagination->offset + 1 : 0, 'end' => $dataProvider->pagination->offset + $dataProvider->getCount(), 'totalCount' => $dataProvider->getTotalCount()])) ?></span></header>
        <?= GridView::widget([
            'dataProvider' => $dataProvider, 'filterModel' => null, 'summary' => false,
            'emptyText' => Yii::t('app', 'No vocabulary progress records found.'),
            'options' => ['class' => 'grid-view admin-word-progress-grid'],
            'tableOptions' => ['class' => 'table admin-word-progress-table'],
            'pager' => ['options' => ['class' => 'pagination admin-content-pagination'], 'pageCssClass' => 'page-item', 'activePageCssClass' => 'page-item active', 'disabledPageCssClass' => 'page-item disabled', 'linkOptions' => ['class' => 'page-link'], 'disabledListItemSubTagOptions' => ['class' => 'page-link'], 'prevPageLabel' => '‹', 'nextPageLabel' => '›', 'firstPageLabel' => false, 'lastPageLabel' => false, 'maxButtonCount' => 7],
            'columns' => [
                ['attribute' => 'id', 'label' => 'ID', 'contentOptions' => ['class' => 'admin-content-id']],
                ['attribute' => 'learner', 'label' => Yii::t('app', 'Learner'), 'format' => 'raw', 'value' => static function (UserWordProgress $model) {
                    $name = $model->user ? $model->user->username : '#' . $model->user_id; $email = $model->user ? $model->user->email : '—'; $initial = mb_strtoupper(mb_substr($name, 0, 1, 'UTF-8'), 'UTF-8');
                    return Html::tag('span', Html::tag('i', Html::encode($initial)) . Html::tag('span', Html::tag('strong', Html::encode($name)) . Html::tag('small', Html::encode($email))), ['class' => 'admin-word-progress-learner']);
                }],
                ['attribute' => 'word', 'label' => Yii::t('app', 'Vocabulary word'), 'format' => 'raw', 'value' => static function (UserWordProgress $model) {
                    return Html::tag('span', Html::tag('strong', Html::encode($model->word ? $model->word->word : '#' . $model->word_id)) . Html::tag('small', Html::encode($model->course ? $model->course->getLocalizedTitle() : '#' . $model->course_id)), ['class' => 'admin-word-progress-word']);
                }],
                ['attribute' => 'level', 'label' => Yii::t('app', 'SRS level'), 'format' => 'raw', 'value' => static function (UserWordProgress $model) use ($levelLabels) {
                    $dots = ''; for ($level = 1; $level <= 5; $level++) $dots .= Html::tag('i', '', ['class' => $level <= (int)$model->level ? 'is-filled' : '']);
                    return Html::tag('span', Html::tag('span', $dots) . Html::tag('strong', Html::encode($levelLabels[(int)$model->level] ?? $model->level)), ['class' => 'admin-word-progress-level level-' . (int)$model->level]);
                }],
                ['label' => Yii::t('app', 'Learning signal'), 'format' => 'raw', 'value' => static function (UserWordProgress $model) {
                    return Html::tag('span', Html::tag('span', Yii::t('app', '{count} correct streak', ['count' => (int)$model->correct_streak])) . Html::tag('small', Yii::t('app', '{count} lapses · ease {ease}', ['count' => (int)$model->lapse_count, 'ease' => number_format((float)$model->ease_factor, 2)])), ['class' => 'admin-word-progress-signal']);
                }],
                ['attribute' => 'next_review_at', 'label' => Yii::t('app', 'Review schedule'), 'format' => 'raw', 'value' => static function (UserWordProgress $model) {
                    if (!$model->last_reviewed_at) return Html::tag('span', Yii::t('app', 'Not reviewed yet'), ['class' => 'admin-review-status is-new']);
                    $due = $model->next_review_at && $model->next_review_at <= time(); $label = $due ? Yii::t('app', 'Due now') : Yii::$app->formatter->asDatetime($model->next_review_at, 'php:d/m/Y · H:i');
                    return Html::tag('span', Html::tag('strong', Html::encode($label)) . Html::tag('small', Yii::t('app', 'Last: {date}', ['date' => Yii::$app->formatter->asDatetime($model->last_reviewed_at, 'php:d/m/Y · H:i')])), ['class' => 'admin-review-status ' . ($due ? 'is-due' : 'is-upcoming')]);
                }],
                ['label' => '', 'format' => 'raw', 'value' => static function (UserWordProgress $model) use ($eyeIcon) { return Html::a($eyeIcon, ['view', 'id' => $model->id], ['class' => 'admin-word-progress-view', 'title' => Yii::t('app', 'View progress details'), 'aria-label' => Yii::t('app', 'View progress details')]); }],
            ],
        ]) ?>
    </section>
    <?php Pjax::end() ?>
</div>

<?php

use common\models\UserCourse;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var backend\models\UserCourseSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $counts */
/** @var array $courseOptions */

$this->title                   = Yii::t('app', 'Enrollments');
$this->params['topbarTitle']   = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Learning management');
$this->params['breadcrumbs'][] = $this->title;
$eyeIcon                       = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"></path><circle cx="12" cy="12" r="2.75"></circle></svg>';
$editIcon                      = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 20 4.2-1 10.6-10.6a2 2 0 0 0-2.8-2.8L5.4 16.2 4 20Z"></path><path d="m14.5 7.1 2.8 2.8"></path></svg>';
$deleteIcon                    = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M7 7l1 13h8l1-13M10 11v5M14 11v5"></path></svg>';
?>
<div class="admin-enrollments-page">
    <header class="admin-content-intro admin-enrollments-intro">
        <p><?= Html::encode(Yii::t('app',
                    'Review which learners joined each course and how their enrollment was authorized.')) ?></p>
        <?= Html::a('<span aria-hidden="true">＋</span> ' . Html::encode(Yii::t('app', 'Create enrollment')), ['create'],
                ['class' => 'admin-primary-button']) ?>
    </header>

    <section class="admin-enrollment-stats" aria-label="<?= Html::encode(Yii::t('app', 'Enrollment overview')) ?>">
        <?php foreach ([
                               [
                                       'label' => Yii::t('app', 'Total enrollments'),
                                       'value' => $counts['total'],
                                       'icon'  => 'EN',
                               ],
                               ['label' => Yii::t('app', 'New today'), 'value' => $counts['today'], 'icon' => '＋'],
                               [
                                       'label' => Yii::t('app', 'Enrolled learners'),
                                       'value' => $counts['learners'],
                                       'icon'  => 'LR',
                               ],
                               [
                                       'label' => Yii::t('app', 'Courses with learners'),
                                       'value' => $counts['courses'],
                                       'icon'  => 'CO',
                               ],
                       ] as $stat): ?>
            <article class="admin-panel admin-enrollment-stat"><span
                        aria-hidden="true"><?= Html::encode($stat['icon']) ?></span>
                <div>
                    <strong><?= Yii::$app->formatter->asInteger($stat['value']) ?></strong><small><?= Html::encode($stat['label']) ?></small>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <?php Pjax::begin([
            'id'                 => 'enrollment-directory-results',
            'enablePushState'    => true,
            'enableReplaceState' => false,
            'scrollTo'           => false,
            'timeout'            => 10000,
            'linkSelector'       => '#enrollment-directory-results .pagination a, #enrollment-directory-results thead a',
            'formSelector'       => '#enrollment-directory-results [data-enrollment-filters]',
            'options'            => ['class' => 'admin-content-ajax-region', 'aria-live' => 'polite'],
    ]) ?>
    <section class="admin-panel admin-enrollment-filters">
        <?= Html::beginForm(['index'], 'get', ['data-enrollment-filters' => true, 'data-pjax' => true]) ?>
        <label class="admin-enrollment-search"><span><?= Html::encode(Yii::t('app', 'Search')) ?></span><span
                    class="admin-content-search-control"><span
                        aria-hidden="true">⌕</span><?= Html::textInput(Html::getInputName($searchModel, 'query'),
                        $searchModel->query, [
                                'placeholder'  => Yii::t('app', 'Enrollment ID, learner, email or course'),
                                'autocomplete' => 'off',
                        ]) ?></span></label>
        <label><span><?= Html::encode(Yii::t('app',
                        'Course')) ?></span><?= Html::dropDownList(Html::getInputName($searchModel, 'course_id'),
                    $searchModel->course_id, ['' => Yii::t('app', 'All courses')] + $courseOptions) ?></label>
        <label><span><?= Html::encode(Yii::t('app',
                        'Enrollment method')) ?></span><?= Html::dropDownList(Html::getInputName($searchModel,
                    'access_source'), $searchModel->access_source, [
                    ''     => Yii::t('app', 'All methods'),
                    'free' => Yii::t('app', 'Free enrollment'),
                    'code' => Yii::t('app', 'Enrollment code'),
            ]) ?></label>
        <div class="admin-enrollment-filter-actions"><?= Html::submitButton(Yii::t('app', 'Apply filters'),
                    ['class' => 'admin-primary-button']) ?><?= Html::a(Yii::t('app', 'Reset'), ['index'],
                    ['class' => 'admin-secondary-button']) ?></div>
        <?= Html::endForm() ?>
    </section>

    <section class="admin-panel admin-enrollment-table-card">
        <header><span><?= Html::encode(Yii::t('app', 'Showing {begin}–{end} of {totalCount} enrollments', [
                        'begin'      => $dataProvider->getCount() ? $dataProvider->pagination->offset + 1 : 0,
                        'end'        => $dataProvider->pagination->offset + $dataProvider->getCount(),
                        'totalCount' => $dataProvider->getTotalCount(),
                ])) ?></span></header>
        <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel'  => null,
                'summary'      => false,
                'emptyText'    => Yii::t('app', 'No enrollments found.'),
                'options'      => ['class' => 'grid-view admin-enrollment-grid'],
                'tableOptions' => ['class' => 'table admin-enrollment-table'],
                'columns'      => [
                        ['attribute' => 'id', 'label' => 'ID', 'contentOptions' => ['class' => 'admin-content-id']],
                        [
                                'attribute' => 'user_id',
                                'label'     => Yii::t('app', 'Learner'),
                                'format'    => 'raw',
                                'value'     => static function (UserCourse $model) {
                                    $username = $model->user ? $model->user->username : '#' . $model->user_id;
                                    $email    = $model->user ? $model->user->email : Yii::t('app', 'Learner not found');
                                    $initial  = mb_strtoupper(mb_substr($username, 0, 1, 'UTF-8'), 'UTF-8');
                                    return Html::tag('span', Html::tag('i', Html::encode($initial),
                                                    ['aria-hidden' => 'true']) . Html::tag('span',
                                                    Html::tag('strong', Html::encode($username)) . Html::tag('small',
                                                            Html::encode($email))),
                                            ['class' => 'admin-enrollment-learner']);
                                },
                        ],
                        [
                                'attribute' => 'course_id',
                                'label'     => Yii::t('app', 'Course'),
                                'format'    => 'raw',
                                'value'     => static function (UserCourse $model) {
                                    if (!$model->course) {
                                        return Html::tag('span', '#' . (int)$model->course_id,
                                                ['class' => 'admin-enrollment-missing']);
                                    }
                                    $image  = $model->course->getImageUrl();
                                    $badge  = preg_match('/\b\d{3,4}\b/u', $model->course->title,
                                            $matches) ? $matches[0] : mb_strtoupper(mb_substr($model->course->title, 0,
                                            2, 'UTF-8'), 'UTF-8');
                                    $visual = Html::tag('i', Html::encode($badge), ['aria-hidden' => 'true']);
                                    if ($image !== '') {
                                        $visual .= Html::img($image, [
                                                'alt'                   => '',
                                                'data-enrollment-image' => true,
                                                'referrerpolicy'        => 'no-referrer',
                                        ]);
                                    }
                                    return Html::tag('span', Html::tag('span', $visual) . Html::tag('strong',
                                                    Html::encode($model->course->getLocalizedTitle())),
                                            ['class' => 'admin-enrollment-course']);
                                },
                        ],
                        [
                                'attribute' => 'invite_code_id',
                                'label'     => Yii::t('app', 'Enrollment method'),
                                'format'    => 'raw',
                                'value'     => static function (UserCourse $model) {
                                    $usesCode = !empty($model->invite_code_id);
                                    return Html::tag('span',
                                            Html::encode($usesCode ? Yii::t('app', 'Enrollment code') : Yii::t('app',
                                                    'Free enrollment')),
                                            ['class' => 'admin-enrollment-method ' . ($usesCode ? 'is-code' : 'is-free')]);
                                },
                        ],
                        [
                                'attribute'      => 'created_at',
                                'label'          => Yii::t('app', 'Enrolled at'),
                                'format'         => 'raw',
                                'value'          => static function (UserCourse $model) {
                                    return Html::encode(Yii::$app->formatter->asDatetime($model->created_at,
                                                    'php:d/m/Y')) . '<br><small>' . Html::encode(Yii::$app->formatter->asDatetime($model->created_at,
                                                    'php:H:i')) . '</small>';
                                },
                                'contentOptions' => ['class' => 'admin-enrollment-date'],
                        ],
                        [
                                'label'  => '',
                                'format' => 'raw',
                                'value'  => static function (UserCourse $model) use ($eyeIcon, $editIcon, $deleteIcon) {
                                    return Html::tag('span', Html::a($eyeIcon, ['view', 'id' => $model->id], [
                                                    'title'      => Yii::t('app', 'View enrollment'),
                                                    'aria-label' => Yii::t('app', 'View enrollment'),
                                            ]) . Html::a($editIcon, ['update', 'id' => $model->id], [
                                                    'title'      => Yii::t('app', 'Edit enrollment'),
                                                    'aria-label' => Yii::t('app', 'Edit enrollment'),
                                            ]) . Html::a($deleteIcon, ['delete', 'id' => $model->id], [
                                                    'title'        => Yii::t('app', 'Delete enrollment'),
                                                    'aria-label'   => Yii::t('app', 'Delete enrollment'),
                                                    'data-method'  => 'post',
                                                    'data-confirm' => Yii::t('app',
                                                            'Delete this enrollment? The learner will lose access to the course.'),
                                            ]), ['class' => 'admin-enrollment-actions']);
                                },
                        ],
                ],
        ]) ?>
    </section>
    <?php Pjax::end() ?>
</div>

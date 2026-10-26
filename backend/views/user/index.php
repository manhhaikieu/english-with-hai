<?php

use common\models\User;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var backend\models\UserSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $counts */

$this->title = Yii::t('app', 'Learners');
$this->params['topbarTitle'] = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Learning management');
$this->params['breadcrumbs'][] = $this->title;
$statuses = [
        User::STATUS_ACTIVE   => Yii::t('app', 'Active'),
        User::STATUS_INACTIVE => Yii::t('app', 'Inactive'),
        User::STATUS_DELETED  => Yii::t('app', 'Blocked'),
];
$filterUrl = static function ($attribute, $value) {
    $params = Yii::$app->request->queryParams;
    unset($params['page']);
    $search = $params['UserSearch'] ?? [];
    if ($value === '') {
        unset($search[$attribute]);
    } else {
        $search[$attribute] = $value;
    }
    if ($search) {
        $params['UserSearch'] = $search;
    } else {
        unset($params['UserSearch']);
    }
    return Url::to(array_merge(['index'], $params));
};
$avatarUrl = static function (User $user) {
    $avatar = trim((string)$user->avatar);
    if ($avatar === '') {
        return '';
    }
    return strpos($avatar, '/uploads/avatars/') === 0 ? Url::to(['/site/avatar', 'id' => $user->id]) : $avatar;
};
$filterPill = static function ($label, $count, $url, $active) {
    $content = Html::tag('span', Html::encode($label), ['class' => 'admin-learner-filter-label'])
        . Html::tag('span', number_format($count), ['class' => 'admin-learner-filter-count', 'aria-hidden' => 'true']);
    return Html::a($content, $url, [
        'class' => 'admin-learner-filter-pill' . ($active ? ' is-active' : ''),
        'aria-label' => Yii::t('app', '{label}: {count}', ['label' => $label, 'count' => number_format($count)]),
    ]);
};
?>
<div class="admin-learners-page" data-learner-manager>
    <header class="admin-content-intro admin-learners-intro">
        <p><?= Html::encode(Yii::t('app', 'Search learners and review account access without exposing authentication secrets.')) ?></p>
        <?= Html::a('<span aria-hidden="true">↓</span> ' . Html::encode(Yii::t('app', 'Export CSV')), array_merge(['export'], Yii::$app->request->queryParams), ['class' => 'admin-secondary-button']) ?>
    </header>

    <?php Pjax::begin([
        'id' => 'learner-directory-results',
        'enablePushState' => true,
        'enableReplaceState' => false,
        'scrollTo' => false,
        'timeout' => 10000,
        'linkSelector' => '#learner-directory-results .admin-learner-filter-pill, #learner-directory-results .pagination a',
        'formSelector' => '#learner-directory-results [data-learner-filters]',
        'options' => ['class' => 'admin-content-ajax-region', 'aria-live' => 'polite'],
    ]) ?>
    <section class="admin-panel admin-learner-filters">
        <?= Html::beginForm(['index'], 'get', ['data-learner-filters' => true, 'data-pjax' => true]) ?>
        <div class="admin-learner-filter-layout">
            <label class="admin-learner-search">
                <span><?= Html::encode(Yii::t('app', 'Search')) ?></span>
                <span class="admin-content-search-control"><span aria-hidden="true">⌕</span><?= Html::textInput(Html::getInputName($searchModel, 'query'), $searchModel->query, ['placeholder' => Yii::t('app', 'ID, username or email'), 'autocomplete' => 'off', 'data-learner-search' => true]) ?></span>
            </label>
            <fieldset>
                <legend><?= Html::encode(Yii::t('app', 'Status')) ?></legend>
                <div class="admin-learner-pill-group">
                    <?= $filterPill(Yii::t('app', 'All'), $counts['total'], $filterUrl('access_state', ''), $searchModel->access_state === '' || $searchModel->access_state === null) ?>
                    <?= $filterPill(Yii::t('app', 'Active'), $counts['active'], $filterUrl('access_state', 'active'), $searchModel->access_state === 'active') ?>
                    <?= $filterPill(Yii::t('app', 'Disabled'), $counts['disabled'], $filterUrl('access_state', 'disabled'), $searchModel->access_state === 'disabled') ?>
                </div>
            </fieldset>
            <fieldset>
                <legend><?= Html::encode(Yii::t('app', 'Role')) ?></legend>
                <div class="admin-learner-pill-group">
                    <?= $filterPill(Yii::t('app', 'All'), $counts['total'], $filterUrl('role', ''), $searchModel->role === '' || $searchModel->role === null) ?>
                    <?= $filterPill(Yii::t('app', 'Administrator'), $counts['admin'], $filterUrl('role', 'admin'), $searchModel->role === 'admin') ?>
                    <?= $filterPill(Yii::t('app', 'Learner'), $counts['learner'], $filterUrl('role', 'learner'), $searchModel->role === 'learner') ?>
                </div>
            </fieldset>
        </div>
        <?= Html::hiddenInput(Html::getInputName($searchModel, 'access_state'), $searchModel->access_state) ?>
        <?= Html::hiddenInput(Html::getInputName($searchModel, 'role'), $searchModel->role) ?>
        <?= Html::endForm() ?>
    </section>

    <section class="admin-panel admin-learner-table-card">
        <div class="admin-learner-table-meta">
            <span><?= Html::encode(Yii::t('app', 'Showing {begin}–{end} of {totalCount} learners', [
                'begin' => $dataProvider->getCount() ? $dataProvider->pagination->offset + 1 : 0,
                'end' => $dataProvider->pagination->offset + $dataProvider->getCount(),
                'totalCount' => $dataProvider->getTotalCount(),
            ])) ?></span>
            <span><i aria-hidden="true">🔒</i> <?= Html::encode(Yii::t('app', 'Passwords and authentication codes are never displayed.')) ?></span>
        </div>
        <?= GridView::widget([
            'dataProvider' => $dataProvider,
            'filterModel' => null,
            'summary' => false,
            'tableOptions' => ['class' => 'table admin-learner-table'],
            'options' => ['class' => 'grid-view admin-learner-grid'],
            'columns' => [
                ['attribute' => 'id', 'label' => 'ID', 'contentOptions' => ['class' => 'admin-content-id']],
                ['attribute' => 'username', 'label' => Yii::t('app', 'Username'), 'format' => 'raw', 'value' => static function (User $model) use ($avatarUrl) {
                    $url = $avatarUrl($model);
                    $initial = mb_strtoupper(mb_substr($model->username, 0, 1, 'UTF-8'), 'UTF-8');
                    $visual = $url === ''
                        ? Html::tag('span', Html::encode($initial), ['class' => 'admin-learner-avatar-fallback'])
                        : Html::img($url, ['class' => 'admin-learner-avatar-image', 'alt' => '', 'data-learner-avatar' => true, 'referrerpolicy' => 'no-referrer']);
                    return Html::tag('span', $visual . Html::tag('strong', Html::encode($model->username)), ['class' => 'admin-learner-identity']);
                }],
                ['attribute' => 'email', 'label' => Yii::t('app', 'Email'), 'format' => 'email'],
                ['attribute' => 'status', 'label' => Yii::t('app', 'Status'), 'format' => 'raw', 'value' => static function (User $model) use ($statuses) {
                    $class = $model->status === User::STATUS_ACTIVE ? 'is-active' : ($model->status === User::STATUS_DELETED ? 'is-locked' : 'is-pending');
                    $label = $statuses[$model->status] ?? Yii::t('app', 'Unknown');
                    $content = '<i aria-hidden="true"></i>' . Html::encode($label);
                    if ((int)$model->status === User::STATUS_DELETED || (int)$model->id === (int)Yii::$app->user->id) {
                        return Html::tag('span', $content, ['class' => 'admin-content-status admin-learner-status ' . $class]);
                    }
                    $isActive = (int)$model->status === User::STATUS_ACTIVE;
                    return Html::button($content, [
                        'type' => 'button',
                        'class' => 'admin-content-status admin-learner-status admin-learner-status-toggle ' . $class,
                        'data-user-status-toggle' => true,
                        'data-url' => Url::to(['toggle-status', 'id' => $model->id]),
                        'data-confirm' => $isActive
                            ? Yii::t('app', 'Deactivate this account? The learner will not be able to sign in while inactive.')
                            : Yii::t('app', 'Activate this account? The learner will be able to sign in.'),
                        'data-error-message' => Yii::t('app', 'Unable to update learner status.'),
                        'title' => $isActive ? Yii::t('app', 'Deactivate account') : Yii::t('app', 'Activate account'),
                        'aria-label' => $isActive ? Yii::t('app', 'Deactivate account') : Yii::t('app', 'Activate account'),
                    ]);
                }],
                ['attribute' => 'is_admin', 'label' => Yii::t('app', 'Role'), 'format' => 'raw', 'value' => static function (User $model) {
                    return Html::tag('span', Html::encode($model->is_admin ? Yii::t('app', 'Administrator') : Yii::t('app', 'Learner')), ['class' => 'admin-learner-role' . ($model->is_admin ? ' is-admin' : '')]);
                }],
                ['attribute' => 'created_at', 'label' => Yii::t('app', 'Created At'), 'format' => 'raw', 'value' => static function (User $model) {
                    return Html::encode(Yii::$app->formatter->asDatetime($model->created_at, 'php:d/m/Y')) . '<br><small>' . Html::encode(Yii::$app->formatter->asDatetime($model->created_at, 'php:H:i')) . '</small>';
                }, 'contentOptions' => ['class' => 'admin-learner-created']],
                ['label' => '', 'format' => 'raw', 'value' => static function (User $model) {
                    $viewIcon = '<svg aria-hidden="true" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.75"/></svg>';
                    $actions = Html::a($viewIcon, ['view', 'id' => $model->id], ['class' => 'admin-learner-view', 'title' => Yii::t('app', 'View learner'), 'aria-label' => Yii::t('app', 'View learner')]);
                    if ((int)$model->id !== (int)Yii::$app->user->id) {
                        $isBlocked = (int)$model->status === User::STATUS_DELETED;
                        $actions .= Html::button('<span aria-hidden="true">' . ($isBlocked ? '↻' : '⊘') . '</span>', [
                            'type' => 'button',
                            'class' => 'admin-learner-block-toggle' . ($isBlocked ? ' is-unblock' : ''),
                            'data-user-lock-toggle' => true,
                            'data-url' => Url::to(['toggle-lock', 'id' => $model->id]),
                            'data-confirm' => $isBlocked
                                ? Yii::t('app', 'Unblock this account? The learner will be able to sign in again.')
                                : Yii::t('app', 'Block this account? The learner will be signed out and cannot sign in until unblocked.'),
                            'data-error-message' => Yii::t('app', 'Unable to update learner status.'),
                            'title' => $isBlocked ? Yii::t('app', 'Unblock account') : Yii::t('app', 'Block account'),
                            'aria-label' => $isBlocked ? Yii::t('app', 'Unblock account') : Yii::t('app', 'Block account'),
                        ]);
                    }
                    return Html::tag('span', $actions, ['class' => 'admin-learner-actions']);
                }, 'contentOptions' => ['class' => 'admin-learner-action']],
            ],
            'pager' => ['options' => ['class' => 'pagination admin-content-pagination'], 'linkContainerOptions' => ['class' => 'page-item'], 'linkOptions' => ['class' => 'page-link'], 'prevPageLabel' => '‹', 'nextPageLabel' => '›'],
        ]) ?>
    </section>
    <?php Pjax::end() ?>
</div>

<?php

/** @var yii\web\View $this */
/** @var backend\models\SkillActivitySearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $skillCounts */

use backend\models\SkillActivityForm;
use common\models\SkillActivity;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\LinkPager;
use yii\widgets\Pjax;

$this->title = Yii::t('app', 'Content management');
$this->params['topbarTitle'] = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Four-skill library');
$this->params['breadcrumbs'][] = $this->title;

$skillLabels = [
    SkillActivity::SKILL_READING => Yii::t('app', 'Reading'),
    SkillActivity::SKILL_LISTENING => Yii::t('app', 'Listening'),
    SkillActivity::SKILL_WRITING => Yii::t('app', 'Writing'),
    SkillActivity::SKILL_SPEAKING => Yii::t('app', 'Speaking'),
];
$statusLabels = [
    SkillActivity::STATUS_DRAFT => Yii::t('app', 'draft'),
    SkillActivity::STATUS_ACTIVE => Yii::t('app', 'active'),
    SkillActivity::STATUS_INACTIVE => Yii::t('app', 'inactive'),
    SkillActivity::STATUS_ARCHIVED => Yii::t('app', 'archived'),
];
$typeOptions = SkillActivityForm::flatActivityTypes();
$topicOptions = SkillActivity::getPracticeTopics();
$totalActivities = array_sum($skillCounts);
$currentSkill = (string)$searchModel->skill;
$queryParams = Yii::$app->request->get();
unset($queryParams['page']);
$skillQuery = isset($queryParams['SkillActivitySearch']) && is_array($queryParams['SkillActivitySearch'])
    ? $queryParams['SkillActivitySearch']
    : [];

$skillUrl = static function ($skill) use ($queryParams, $skillQuery) {
    $params = $queryParams;
    $search = $skillQuery;
    if ($skill === '') {
        unset($search['skill']);
    } else {
        $search['skill'] = $skill;
    }
    if ($search) {
        $params['SkillActivitySearch'] = $search;
    } else {
        unset($params['SkillActivitySearch']);
    }
    return Url::to(array_merge(['index'], $params));
};
?>
<div class="admin-content-manager" data-activity-manager>
    <header class="admin-content-intro">
        <p><?= Html::encode(Yii::t('app', 'Create, review, publish and archive learning activities safely.')) ?></p>
        <div class="admin-heading-actions">
            <?= Html::a('<span aria-hidden="true">✧</span> ' . Html::encode(Yii::t('app', 'Generate with AI')), ['generate'], ['class' => 'admin-secondary-button']) ?>
            <?= Html::a('<span aria-hidden="true">＋</span> ' . Html::encode(Yii::t('app', 'Create activity')), ['create'], ['class' => 'admin-primary-button']) ?>
        </div>
    </header>

    <?php Pjax::begin([
        'id' => 'activity-library-results',
        'enablePushState' => true,
        'enableReplaceState' => false,
        'scrollTo' => false,
        'timeout' => 10000,
        'linkSelector' => '#activity-library-results .admin-content-skill-tab, #activity-library-results .admin-content-pagination a, #activity-library-results .admin-content-clear-filters',
        'formSelector' => '#activity-library-results [data-content-filters]',
        'options' => ['class' => 'admin-content-ajax-region', 'aria-live' => 'polite'],
    ]) ?>
    <nav class="admin-content-skill-tabs" aria-label="<?= Html::encode(Yii::t('app', 'Filter by skill')) ?>">
        <a href="<?= Html::encode($skillUrl('')) ?>" class="admin-content-skill-tab<?= $currentSkill === '' ? ' is-active' : '' ?>">
            <strong><?= Html::encode(Yii::t('app', 'All')) ?></strong><span><?= Html::encode(number_format($totalActivities, 0, ',', '.')) ?></span>
        </a>
        <?php foreach ($skillLabels as $skill => $label): ?>
            <a href="<?= Html::encode($skillUrl($skill)) ?>" class="admin-content-skill-tab is-<?= Html::encode($skill) ?><?= $currentSkill === $skill ? ' is-active' : '' ?>">
                <i aria-hidden="true"></i><strong><?= Html::encode($label) ?></strong><span><?= Html::encode(number_format($skillCounts[$skill] ?? 0, 0, ',', '.')) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <?= Html::beginForm(['index'], 'get', ['class' => 'admin-content-filters', 'data-content-filters' => true, 'data-pjax' => true]) ?>
        <div class="admin-content-filter-grid">
            <label class="admin-content-search-field">
                <span><?= Html::encode(Yii::t('app', 'Search')) ?></span>
                <span class="admin-content-search-control">
                    <span aria-hidden="true">⌕</span>
                    <?= Html::textInput(Html::getInputName($searchModel, 'title'), $searchModel->title, ['placeholder' => Yii::t('app', 'Enter an ID or title'), 'autocomplete' => 'off']) ?>
                </span>
            </label>
            <label><span><?= Html::encode(Yii::t('app', 'Level')) ?></span><?= Html::dropDownList(Html::getInputName($searchModel, 'level'), $searchModel->level, array_combine(SkillActivity::getLevels(), SkillActivity::getLevels()), ['prompt' => Yii::t('app', 'All'), 'data-content-filter' => true]) ?></label>
            <label><span><?= Html::encode(Yii::t('app', 'Activity type')) ?></span><?= Html::dropDownList(Html::getInputName($searchModel, 'activity_type'), $searchModel->activity_type, $typeOptions, ['prompt' => Yii::t('app', 'All'), 'data-content-filter' => true]) ?></label>
            <label><span><?= Html::encode(Yii::t('app', 'Topic')) ?></span><?= Html::dropDownList(Html::getInputName($searchModel, 'topic'), $searchModel->topic, $topicOptions, ['prompt' => Yii::t('app', 'All'), 'data-content-filter' => true]) ?></label>
            <label><span><?= Html::encode(Yii::t('app', 'Status')) ?></span><?= Html::dropDownList(Html::getInputName($searchModel, 'status'), $searchModel->status, $statusLabels, ['prompt' => Yii::t('app', 'All'), 'data-content-filter' => true]) ?></label>
        </div>
        <?= Html::hiddenInput(Html::getInputName($searchModel, 'skill'), $currentSkill) ?>
        <details class="admin-content-more-filters">
            <summary><?= Html::encode(Yii::t('app', 'More filters')) ?></summary>
            <div>
                <label><span><?= Html::encode(Yii::t('app', 'Source')) ?></span><?= Html::dropDownList(Html::getInputName($searchModel, 'source'), $searchModel->source, [SkillActivity::SOURCE_MANUAL => Yii::t('app', 'Manual'), SkillActivity::SOURCE_AI => Yii::t('app', 'AI generated'), SkillActivity::SOURCE_IMPORTED => Yii::t('app', 'Imported'), SkillActivity::SOURCE_SEED => Yii::t('app', 'System library')], ['prompt' => Yii::t('app', 'All'), 'data-content-filter' => true]) ?></label>
                <?= Html::submitButton(Yii::t('app', 'Apply filters'), ['class' => 'admin-secondary-button']) ?>
                <?= Html::a(Yii::t('app', 'Clear filters'), ['index'], ['class' => 'admin-text-button admin-content-clear-filters']) ?>
            </div>
        </details>
    <?= Html::endForm() ?>

    <?= Html::beginForm(['bulk'], 'post', ['class' => 'admin-content-bulk-form', 'data-content-bulk' => true]) ?>
        <div class="admin-content-bulk-bar">
            <strong data-content-selection-label data-template="<?= Html::encode(Yii::t('app', '{count} activities selected')) ?>"><?= Html::encode(Yii::t('app', 'No activities selected')) ?></strong>
            <div class="admin-content-bulk-actions">
                <?= Html::submitButton(Yii::t('app', 'Publish'), ['name' => 'bulk_action', 'value' => 'publish', 'class' => 'is-primary', 'data-bulk-action' => true, 'data-confirm' => Yii::t('app', 'Apply this action to the selected activities?')]) ?>
                <?= Html::submitButton(Yii::t('app', 'Move to draft'), ['name' => 'bulk_action', 'value' => 'draft', 'data-bulk-action' => true, 'data-confirm' => Yii::t('app', 'Apply this action to the selected activities?')]) ?>
                <?= Html::submitButton('<span aria-hidden="true">▱</span> ' . Html::encode(Yii::t('app', 'Archive')), ['name' => 'bulk_action', 'value' => 'archive', 'data-bulk-action' => true, 'data-confirm' => Yii::t('app', 'Apply this action to the selected activities?')]) ?>
            </div>
            <button type="button" class="admin-content-clear-selection" data-clear-selection><?= Html::encode(Yii::t('app', 'Clear selection')) ?></button>
        </div>

        <div class="admin-panel admin-content-table-card">
            <div class="admin-content-table-scroll">
                <table class="admin-content-table">
                    <thead><tr>
                        <th class="admin-content-check-cell"><input type="checkbox" data-select-all aria-label="<?= Html::encode(Yii::t('app', 'Select all activities on this page')) ?>"></th>
                        <th><?= Html::encode(Yii::t('app', 'ID')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Title')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Skill')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Activity')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Level')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Status')) ?></th>
                        <th><span class="visually-hidden"><?= Html::encode(Yii::t('app', 'Actions')) ?></span></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($dataProvider->getModels() as $model): ?>
                        <?php
                        $content = json_decode((string)$model->content_json, true);
                        $content = is_array($content) ? $content : [];
                        $title = trim((string)($content['title'] ?? ''));
                        if ($title === '') {
                            $title = Yii::t('app', '{skill} activity #{id}', ['skill' => $skillLabels[$model->skill] ?? ucfirst($model->skill), 'id' => $model->id]);
                        }
                        $source = $model->source === SkillActivity::SOURCE_AI ? Yii::t('app', 'AI generated') : $model->source;
                        ?>
                        <tr data-content-row>
                            <td class="admin-content-check-cell"><?= Html::checkbox('selection[]', false, ['value' => $model->id, 'data-activity-select' => true, 'aria-label' => Yii::t('app', 'Select activity #{id}', ['id' => $model->id])]) ?></td>
                            <td class="admin-content-id"><?= Html::encode($model->id) ?></td>
                            <td class="admin-content-title-cell"><strong><?= Html::encode($title) ?></strong><span><?= Html::encode(Yii::t('app', '{topic} · Source: {source}', ['topic' => SkillActivity::getPracticeTopicLabel($model->topic, $model->content_json), 'source' => $source])) ?></span></td>
                            <td><span class="admin-content-skill-chip is-<?= Html::encode($model->skill) ?>"><i aria-hidden="true"></i><?= Html::encode($skillLabels[$model->skill] ?? ucfirst($model->skill)) ?></span></td>
                            <td><?= Html::encode(Yii::t('app', ucwords(str_replace('_', ' ', $model->activity_type)))) ?></td>
                            <td><span class="admin-content-level-chip"><?= Html::encode($model->level) ?></span></td>
                            <td>
                                <?php if (in_array($model->status, [SkillActivity::STATUS_ACTIVE, SkillActivity::STATUS_INACTIVE], true)): ?>
                                    <?php
                                    $isActive = $model->status === SkillActivity::STATUS_ACTIVE;
                                    $confirmMessage = $isActive
                                        ? Yii::t('app', 'Disable this activity? It will no longer appear in learner practice.')
                                        : Yii::t('app', 'Activate this activity? It will become available in learner practice.');
                                    ?>
                                    <?= Html::button(Html::encode($statusLabels[$model->status]), [
                                        'type' => 'button',
                                        'class' => 'admin-content-status admin-content-status-toggle is-' . $model->status,
                                        'data-status-toggle' => true,
                                        'data-url' => Url::to(['toggle-status', 'id' => $model->id]),
                                        'data-confirm' => $confirmMessage,
                                        'data-error-message' => Yii::t('app', 'Unable to update activity status.'),
                                        'aria-label' => $confirmMessage,
                                    ]) ?>
                                <?php else: ?>
                                    <span class="admin-content-status is-<?= Html::encode($model->status) ?>"><?= Html::encode($statusLabels[$model->status] ?? $model->status) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="admin-row-actions">
                                <?= Html::a('<span aria-hidden="true">✎</span> ' . Html::encode(Yii::t('app', 'Edit')), ['update', 'id' => $model->id], ['class' => 'admin-content-edit-button']) ?>
                                <details class="admin-content-row-menu"><summary aria-label="<?= Html::encode(Yii::t('app', 'More actions for activity #{id}', ['id' => $model->id])) ?>">•••</summary><div>
                                    <?= Html::a(Yii::t('app', 'Preview'), ['preview', 'id' => $model->id]) ?>
                                    <?= Html::a(Yii::t('app', 'Duplicate'), ['duplicate', 'id' => $model->id], ['data-method' => 'post', 'data-confirm' => Yii::t('app', 'Create a draft copy of this activity?')]) ?>
                                    <?php if ($model->status !== SkillActivity::STATUS_ACTIVE): ?><?= Html::a(Yii::t('app', 'Publish'), ['publish', 'id' => $model->id], ['data-method' => 'post', 'data-confirm' => Yii::t('app', 'Publish this activity?')]) ?><?php endif; ?>
                                    <?php if ($model->status !== SkillActivity::STATUS_ARCHIVED): ?><?= Html::a(Yii::t('app', 'Archive'), ['archive', 'id' => $model->id], ['data-method' => 'post', 'data-confirm' => Yii::t('app', 'Archive this activity?')]) ?><?php endif; ?>
                                </div></details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($dataProvider->getCount() === 0): ?><tr><td colspan="8" class="admin-content-empty"><?= Html::encode(Yii::t('app', 'No activities match these filters.')) ?></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <footer class="admin-content-table-footer">
                <span><?= Html::encode(Yii::t('app', 'Page {page} of {pages}', ['page' => $dataProvider->pagination->page + 1, 'pages' => max(1, $dataProvider->pagination->pageCount)])) ?></span>
                <?= LinkPager::widget(['pagination' => $dataProvider->pagination, 'options' => ['class' => 'pagination admin-content-pagination'], 'linkContainerOptions' => ['class' => 'page-item'], 'linkOptions' => ['class' => 'page-link'], 'prevPageLabel' => '‹ ' . Yii::t('app', 'Previous'), 'nextPageLabel' => Yii::t('app', 'Next') . ' ›', 'disabledListItemSubTagOptions' => ['tag' => 'span', 'class' => 'page-link'], 'maxButtonCount' => 5]) ?>
            </footer>
        </div>
    <?= Html::endForm() ?>
    <?php Pjax::end() ?>
</div>

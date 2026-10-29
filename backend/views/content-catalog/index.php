<?php

/** @var yii\web\View $this */
/** @var string $tab */
/** @var common\models\ContentTopic[] $topics */
/** @var common\models\ContentTopic $topicModel */
/** @var array $usageCounts */
/** @var array $levels */

/** @var array $activityTypes */

use common\models\ContentTopic;
use common\models\SkillActivity;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

$this->title                   = Yii::t('app', 'Content catalog');
$this->params['topbarTitle']   = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Learning management');
$this->params['breadcrumbs'][] = $this->title;

$tabs        = [
        'topics' => Yii::t('app', 'Topics'),
        'levels' => Yii::t('app', 'Levels'),
        'types'  => Yii::t('app', 'Activity types'),
];
$skillLabels = [
        SkillActivity::SKILL_READING   => Yii::t('app', 'Reading'),
        SkillActivity::SKILL_LISTENING => Yii::t('app', 'Listening'),
        SkillActivity::SKILL_WRITING   => Yii::t('app', 'Writing'),
        SkillActivity::SKILL_SPEAKING  => Yii::t('app', 'Speaking'),
];
?>
<div class="admin-catalog-page">
    <header class="admin-catalog-intro">
        <div>
            <h2><?= Html::encode(Yii::t('app', 'Manage the classification system for learning content.')) ?></h2>
            <p><?= Html::encode(Yii::t('app',
                        'Topics can be managed here. Levels and activity types remain code-controlled to protect practice logic.')) ?></p>
        </div>
    </header>

    <nav class="admin-catalog-tabs" aria-label="<?= Html::encode(Yii::t('app', 'Content catalog sections')) ?>">
        <?php foreach ($tabs as $key => $label): ?>
            <?= Html::a(Html::encode($label), ['index', 'tab' => $key], [
                    'class'        => 'admin-catalog-tab' . ($tab === $key ? ' is-active' : ''),
                    'aria-current' => $tab === $key ? 'page' : null,
            ]) ?>
        <?php endforeach; ?>
    </nav>

    <?php if ($tab === 'topics'): ?>
        <div class="admin-catalog-topic-layout">
            <section class="admin-panel admin-catalog-topic-list">
                <header>
                    <div>
                        <span><?= Html::encode(Yii::t('app', 'Topic taxonomy')) ?></span>
                        <h2><?= Html::encode(Yii::t('app', 'Learning content topics')) ?></h2>
                        <p><?= Html::encode(Yii::t('app',
                                    'Lock a topic to hide it from new content while preserving activities already using it.')) ?></p>
                    </div>
                    <strong><?= Html::encode(Yii::t('app', '{count} topics', ['count' => count($topics)])) ?></strong>
                </header>

                <div class="admin-catalog-topic-table-wrap">
                    <table class="admin-catalog-topic-table">
                        <thead>
                        <tr>
                            <th><?= Html::encode(Yii::t('app', 'Order')) ?></th>
                            <th><?= Html::encode(Yii::t('app', 'Topic')) ?></th>
                            <th><?= Html::encode(Yii::t('app', 'Code / slug')) ?></th>
                            <th><?= Html::encode(Yii::t('app', 'Usage')) ?></th>
                            <th><?= Html::encode(Yii::t('app', 'Status')) ?></th>
                            <th><span class="visually-hidden"><?= Html::encode(Yii::t('app', 'Actions')) ?></span></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($topics as $index => $topic): ?>
                            <?php $usage = (int)($usageCounts[$topic->id]['total'] ?? 0); ?>
                            <tr class="<?= $topic->status === ContentTopic::STATUS_INACTIVE ? 'is-inactive' : '' ?>">
                                <td>
                                    <div class="admin-catalog-order-controls">
                                        <?= Html::beginForm(['move-topic', 'id' => $topic->id, 'direction' => 'up'],
                                                'post') ?>
                                        <?= Html::submitButton('↑', [
                                                'disabled'   => $index === 0,
                                                'title'      => Yii::t('app', 'Move up'),
                                                'aria-label' => Yii::t('app', 'Move up'),
                                        ]) ?>
                                        <?= Html::endForm() ?>
                                        <?= Html::beginForm(['move-topic', 'id' => $topic->id, 'direction' => 'down'],
                                                'post') ?>
                                        <?= Html::submitButton('↓', [
                                                'disabled'   => $index === count($topics) - 1,
                                                'title'      => Yii::t('app', 'Move down'),
                                                'aria-label' => Yii::t('app', 'Move down'),
                                        ]) ?>
                                        <?= Html::endForm() ?>
                                    </div>
                                </td>
                                <td class="admin-catalog-topic-name">
                                    <strong><?= Html::encode($topic->name_vi) ?></strong>
                                    <span><?= Html::encode($topic->name_en) ?></span>
                                </td>
                                <td><code><?= Html::encode($topic->code) ?></code></td>
                                <td><?= Html::encode(Yii::t('app', '{count} activities', ['count' => $usage])) ?></td>
                                <td>
                                    <span class="admin-catalog-status is-<?= Html::encode($topic->status) ?>"><?= Html::encode(Yii::t('app',
                                                $topic->status)) ?></span></td>
                                <td class="admin-catalog-row-actions">
                                    <?= Html::a(Yii::t('app', 'Edit'),
                                            ['index', 'tab' => 'topics', 'edit' => $topic->id],
                                            ['class' => 'admin-secondary-button']) ?>
                                    <?= Html::beginForm(['toggle-topic', 'id' => $topic->id], 'post') ?>
                                    <?= Html::submitButton($topic->status === ContentTopic::STATUS_ACTIVE ? Yii::t('app',
                                            'Lock') : Yii::t('app', 'Activate'), [
                                            'class'        => 'admin-text-button',
                                            'data-confirm' => $usage > 0 && $topic->status === ContentTopic::STATUS_ACTIVE
                                                    ? Yii::t('app',
                                                            'Hide this topic from new content? Existing activities will be preserved.')
                                                    : null,
                                    ]) ?>
                                    <?= Html::endForm() ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <aside class="admin-panel admin-catalog-topic-editor">
                <header>
                    <span><?= Html::encode(Yii::t('app',
                                $topicModel->isNewRecord ? 'New topic' : 'Edit topic')) ?></span>
                    <h2><?= Html::encode($topicModel->isNewRecord ? Yii::t('app',
                                'Add a topic') : $topicModel->name_vi) ?></h2>
                    <p><?= Html::encode(Yii::t('app',
                                'Aliases and prompt guidance help AI classify and generate more relevant content.')) ?></p>
                </header>
                <?php $form = ActiveForm::begin([
                        'action'  => ['save-topic', 'id' => $topicModel->isNewRecord ? null : $topicModel->id],
                        'options' => ['class' => 'admin-catalog-form'],
                ]); ?>
                <?= $form->errorSummary($topicModel, ['class' => 'alert alert-danger']) ?>
                <div class="admin-catalog-name-grid">
                    <?= $form->field($topicModel, 'name_vi')->textInput(['maxlength' => true]) ?>
                    <?= $form->field($topicModel, 'name_en')->textInput(['maxlength' => true]) ?>
                </div>
                <?= $form->field($topicModel, 'code')->textInput(['maxlength'   => true,
                                                                  'placeholder' => 'science-technology',
                ])->hint(Yii::t('app', 'Stable identifier used by integrations and URLs.')) ?>
                <?= $form->field($topicModel, 'description')->textarea(['rows' => 3]) ?>
                <?= $form->field($topicModel, 'keywords')->textarea(['rows'        => 3,
                                                                     'placeholder' => Yii::t('app',
                                                                             'Comma-separated keywords and aliases'),
                ]) ?>
                <?= $form->field($topicModel, 'ai_prompt')->textarea(['rows' => 4]) ?>
                <div class="admin-catalog-name-grid">
                    <?= $form->field($topicModel, 'sort_order')->input('number', ['min' => 0]) ?>
                    <?= $form->field($topicModel, 'status')->dropDownList([
                            ContentTopic::STATUS_ACTIVE   => Yii::t('app', 'active'),
                            ContentTopic::STATUS_INACTIVE => Yii::t('app', 'inactive'),
                    ]) ?>
                </div>
                <footer>
                    <?php if (!$topicModel->isNewRecord): ?>
                        <?= Html::a(Yii::t('app', 'Cancel'), ['index', 'tab' => 'topics'],
                                ['class' => 'admin-secondary-button']) ?>
                    <?php endif; ?>
                    <?= Html::submitButton(Yii::t('app', $topicModel->isNewRecord ? 'Add topic' : 'Save changes'),
                            ['class' => 'admin-primary-button']) ?>
                </footer>
                <?php ActiveForm::end(); ?>
            </aside>
        </div>
    <?php elseif ($tab === 'levels'): ?>
        <section class="admin-panel admin-catalog-readonly">
            <header>
                <div><span><?= Html::encode(Yii::t('app', 'System configuration')) ?></span>
                    <h2><?= Html::encode(Yii::t('app', 'CEFR levels')) ?></h2></div>
                <strong><?= Html::encode(Yii::t('app', 'Read only')) ?></strong>
            </header>
            <p class="admin-catalog-notice"><?= Html::encode(Yii::t('app',
                        'Levels affect validation, AI generation and scoring. Add or remove a level only through a reviewed code change.')) ?></p>
            <div class="admin-catalog-level-grid">
                <?php foreach ($levels as $level => $definition): ?>
                    <article><b><?= Html::encode($level) ?></b>
                        <div><h3><?= Html::encode($definition['description']) ?></h3>
                            <p><?= Html::encode(Yii::t('app', 'Suggested writing length: {range}',
                                        ['range' => $definition['writing']])) ?></p></div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php else: ?>
        <section class="admin-panel admin-catalog-readonly">
            <header>
                <div><span><?= Html::encode(Yii::t('app', 'System configuration')) ?></span>
                    <h2><?= Html::encode(Yii::t('app', 'Activity types by skill')) ?></h2></div>
                <strong><?= Html::encode(Yii::t('app', 'Read only')) ?></strong>
            </header>
            <p class="admin-catalog-notice"><?= Html::encode(Yii::t('app',
                        'Each activity type has its own content schema, validation and learner interface, so it must be implemented in code.')) ?></p>
            <div class="admin-catalog-type-grid">
                <?php foreach ($activityTypes as $skill => $types): ?>
                    <article>
                        <header><span class="admin-content-skill-chip is-<?= Html::encode($skill) ?>"><i
                                        aria-hidden="true"></i><?= Html::encode($skillLabels[$skill]) ?></span><b><?= count($types) ?></b>
                        </header>
                        <ul><?php foreach ($types as $type): ?>
                                <li><strong><?= Html::encode(Yii::t('app', ucwords(str_replace('_', ' ',
                                            $type)))) ?></strong><code><?= Html::encode($type) ?></code>
                                </li><?php endforeach; ?></ul>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>

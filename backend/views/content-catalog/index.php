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
use yii\helpers\Json;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

$this->title = Yii::t('app', 'Content catalog');
$this->params['topbarTitle'] = '';
$this->params['topbarEyebrow'] = '';
$this->params['breadcrumbsInTopbar'] = true;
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
$editIcon = '<svg aria-hidden="true" viewBox="0 0 24 24"><path d="m4 16.5-.7 4.2 4.2-.7L19 8.5 15.5 5 4 16.5Z"/><path d="m13.8 6.7 3.5 3.5"/></svg>';
$lockIcon = '<svg aria-hidden="true" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>';
$unlockIcon = '<svg aria-hidden="true" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="10" rx="2"/><path d="M16 10V7a4 4 0 0 0-7.7-1.5"/></svg>';
$promptInputId = Html::getInputId($topicModel, 'ai_prompt');
$englishNameInputId = Html::getInputId($topicModel, 'name_en');
$codeInputId = Html::getInputId($topicModel, 'code');
$this->registerJs('(function($){'
    . 'var $prompt=$(' . Json::encode('#' . $promptInputId) . '),$output=$("[data-catalog-prompt-count]");'
    . 'if($prompt.length&&$output.length){var updateCount=function(){$output.text(($prompt.val()||"").length);};$prompt.off("input.contentCatalog").on("input.contentCatalog",updateCount);updateCount();}'
    . 'var $name=$(' . Json::encode('#' . $englishNameInputId) . '),$code=$(' . Json::encode('#' . $codeInputId) . ');'
    . 'if($name.length&&$code.length){var manuallyEdited=$.trim($code.val()||"")!=="";var slug=function(value){return value.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g,"").replace(/[^a-z0-9]+/g,"-").replace(/^-+|-+$/g,"");};$code.off("input.contentCatalog").on("input.contentCatalog",function(){manuallyEdited=$.trim($code.val()||"")!=="";});$name.off("input.contentCatalog").on("input.contentCatalog",function(){if(!manuallyEdited)$code.val(slug($name.val()||""));});}'
    . '})(jQuery);');
$this->registerJs('$(document).off("pjax:send.contentCatalog pjax:complete.contentCatalog", "#content-catalog-tabs").on("pjax:send.contentCatalog", "#content-catalog-tabs", function(){$(this).addClass("is-loading");}).on("pjax:complete.contentCatalog", "#content-catalog-tabs", function(){$(this).removeClass("is-loading");});');
?>
<div class="admin-catalog-page">
    <header class="admin-catalog-intro">
        <span><?= Html::encode(Yii::t('app', 'Learning management')) ?></span>
        <h1><?= Html::encode($this->title) ?></h1>
        <p><?= Html::encode(Yii::t('app', 'Manage the shared classification system for learning content. Topics are editable here; levels and activity types are controlled in code to protect practice logic.')) ?></p>
    </header>

    <?php Pjax::begin([
            'id' => 'content-catalog-tabs',
            'enablePushState' => true,
            'enableReplaceState' => false,
            'scrollTo' => false,
            'timeout' => 10000,
            'linkSelector' => '#content-catalog-tabs .admin-catalog-tab',
            'formSelector' => false,
            'options' => ['class' => 'admin-catalog-ajax-region', 'aria-live' => 'polite'],
    ]); ?>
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
                                    <code><?= Html::encode($topic->code) ?></code>
                                </td>
                                <td class="admin-catalog-usage"><strong><?= Html::encode(number_format($usage, 0, ',', '.')) ?></strong><span><?= Html::encode(Yii::t('app', 'activities')) ?></span></td>
                                <td>
                                    <span class="admin-catalog-status is-<?= Html::encode($topic->status) ?>"><?= Html::encode($topic->status === ContentTopic::STATUS_ACTIVE
                                            ? Yii::t('app', 'Active')
                                            : Yii::t('app', 'Locked')) ?></span></td>
                                <td class="admin-catalog-row-actions">
                                    <?= Html::a($editIcon,
                                            ['index', 'tab' => 'topics', 'edit' => $topic->id],
                                            ['class' => 'admin-catalog-icon-button', 'title' => Yii::t('app', 'Edit'), 'aria-label' => Yii::t('app', 'Edit')]) ?>
                                    <?= Html::beginForm(['toggle-topic', 'id' => $topic->id], 'post') ?>
                                    <?= Html::submitButton($topic->status === ContentTopic::STATUS_ACTIVE ? $lockIcon : $unlockIcon, [
                                            'class' => 'admin-catalog-icon-button',
                                            'title' => $topic->status === ContentTopic::STATUS_ACTIVE ? Yii::t('app', 'Lock') : Yii::t('app', 'Activate'),
                                            'aria-label' => $topic->status === ContentTopic::STATUS_ACTIVE ? Yii::t('app', 'Lock') : Yii::t('app', 'Activate'),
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
                    <?= $form->field($topicModel, 'name_vi')->textInput(['maxlength' => true])->label(Yii::t('app', 'Vietnamese name') . ' *') ?>
                    <?= $form->field($topicModel, 'name_en')->textInput(['maxlength' => true]) ?>
                </div>
                <?= $form->field($topicModel, 'code')->textInput(['maxlength'   => true,
                                                                  'placeholder' => 'science-technology',
                ])->label(Yii::t('app', 'Code / slug') . ' *')->hint(Yii::t('app', 'Stable identifier used by integrations and URLs. The identifier is English.')) ?>
                <?= $form->field($topicModel, 'description')->textarea(['rows' => 3, 'maxlength' => 500]) ?>
                <?= $form->field($topicModel, 'keywords')->textarea(['rows'        => 3,
                                                                     'maxlength' => 500,
                                                                     'placeholder' => Yii::t('app',
                                                                             'Comma-separated keywords and aliases'),
                ]) ?>
                <?= $form->field($topicModel, 'ai_prompt')->textarea(['rows' => 4, 'maxlength' => 500]) ?>
                <div class="admin-catalog-character-count"><span data-catalog-prompt-count><?= mb_strlen((string)$topicModel->ai_prompt, 'UTF-8') ?></span> / 500 <?= Html::encode(Yii::t('app', 'characters')) ?></div>
                <div class="admin-catalog-name-grid">
                    <?= $form->field($topicModel, 'sort_order')->input('number', ['min' => 0])->hint(Yii::t('app', 'The smaller number appears first.')) ?>
                    <div class="form-group admin-catalog-status-field">
                        <label><?= Html::encode(Yii::t('app', 'Status')) ?></label>
                        <div class="admin-catalog-status-options">
                            <label><input type="radio" name="<?= Html::encode(Html::getInputName($topicModel, 'status')) ?>" value="<?= ContentTopic::STATUS_ACTIVE ?>"<?= $topicModel->status !== ContentTopic::STATUS_INACTIVE ? ' checked' : '' ?>><span><?= Html::encode(Yii::t('app', 'Active')) ?></span></label>
                            <label><input type="radio" name="<?= Html::encode(Html::getInputName($topicModel, 'status')) ?>" value="<?= ContentTopic::STATUS_INACTIVE ?>"<?= $topicModel->status === ContentTopic::STATUS_INACTIVE ? ' checked' : '' ?>><span><?= Html::encode(Yii::t('app', 'Locked')) ?></span></label>
                        </div>
                    </div>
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
    <?php Pjax::end(); ?>
</div>

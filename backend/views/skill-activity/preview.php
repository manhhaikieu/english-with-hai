<?php

/** @var yii\web\View $this */
/** @var common\models\SkillActivity $model */

use common\models\SkillActivity;
use yii\helpers\Html;

$content = json_decode((string)$model->content_json, true);
$content = is_array($content) ? $content : [];
$this->title = (string)($content['title'] ?? Yii::t('app', 'Activity preview'));
$this->params['topbarEyebrow'] = Yii::t('app', 'Learner preview');
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Content management'), 'url' => ['index']];
$this->params['breadcrumbs'][] = Yii::t('app', 'Preview');
?>
<div class="admin-activity-preview">
    <header class="admin-section-heading">
        <div><span class="admin-eyebrow"><?= Html::encode(Yii::t('app', 'Learner preview')) ?></span><h1><?= Html::encode($this->title) ?></h1><p><?= Html::encode(Yii::t('app', '{skill} · {type} · {level} · {topic}', ['skill' => Yii::t('app', ucfirst($model->skill)), 'type' => Yii::t('app', ucwords(str_replace('_', ' ', $model->activity_type))), 'level' => $model->level, 'topic' => $model->getTopicLabel()])) ?></p></div>
        <div class="admin-heading-actions"><?= Html::a(Yii::t('app', 'Edit'), ['update', 'id' => $model->id], ['class' => 'admin-secondary-button']) ?><?php if ($model->status !== SkillActivity::STATUS_ACTIVE): ?><?= Html::a(Yii::t('app', 'Publish'), ['publish', 'id' => $model->id], ['class' => 'admin-primary-button', 'data-method' => 'post', 'data-confirm' => Yii::t('app', 'Publish this activity?')]) ?><?php endif; ?></div>
    </header>
    <div class="admin-preview-layout">
        <article class="admin-panel admin-learner-preview-card">
            <div class="admin-preview-badges"><span><?= Html::encode(Yii::t('app', ucfirst($model->skill))) ?></span><span><?= Html::encode($model->level) ?></span><span class="admin-content-status is-<?= Html::encode($model->status) ?>"><?= Html::encode(Yii::t('app', $model->status)) ?></span></div>
            <h2><?= Html::encode($content['title'] ?? '') ?></h2>
            <?php if (!empty($content['instruction'])): ?><p class="admin-preview-instruction"><?= Html::encode($content['instruction']) ?></p><?php endif; ?>
            <?php $primary = $content['passage'] ?? ($content['transcript'] ?? ($content['source_text'] ?? ($content['prompt'] ?? ''))); ?>
            <?php if ($primary !== ''): ?><div class="admin-preview-primary"><?= nl2br(Html::encode($primary)) ?></div><?php endif; ?>
            <?php if (!empty($content['focus_words'])): ?><div class="admin-preview-words"><?php foreach ($content['focus_words'] as $word): ?><span><?= Html::encode($word) ?></span><?php endforeach; ?></div><?php endif; ?>
            <?php if (!empty($content['questions'])): ?><section class="admin-preview-questions"><h3><?= Html::encode(Yii::t('app', 'Comprehension questions')) ?></h3><?php foreach ($content['questions'] as $index => $question): ?><article><strong><?= Html::encode(($index + 1) . '. ' . ($question['prompt'] ?? '')) ?></strong><?php foreach (($question['options'] ?? []) as $option): ?><span>○ <?= Html::encode($option) ?></span><?php endforeach; ?></article><?php endforeach; ?></section><?php endif; ?>
        </article>
        <aside class="admin-panel admin-preview-meta"><h2><?= Html::encode(Yii::t('app', 'Publishing details')) ?></h2><dl><dt>ID</dt><dd><?= Html::encode($model->id) ?></dd><dt><?= Html::encode(Yii::t('app', 'Source')) ?></dt><dd><?= Html::encode($model->source) ?></dd><dt><?= Html::encode(Yii::t('app', 'Attempts')) ?></dt><dd><?= Html::encode($model->getAttempts()->count()) ?></dd><dt><?= Html::encode(Yii::t('app', 'Content hash')) ?></dt><dd><code><?= Html::encode(substr($model->content_hash, 0, 16)) ?>…</code></dd></dl><?= Html::a(Yii::t('app', 'Duplicate as draft'), ['duplicate', 'id' => $model->id], ['class' => 'admin-secondary-button', 'data-method' => 'post', 'data-confirm' => Yii::t('app', 'Create a draft copy of this activity?')]) ?></aside>
    </div>
</div>

<?php

use common\models\GrammarTopicProgress;
use frontend\assets\GrammarAsset;
use kartik\select2\Select2;
use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\Pjax;

GrammarAsset::register($this);
$this->title = Yii::t('app', 'Grammar pathway');
$statusLabels = ['all' => Yii::t('app', 'All'), 'learning' => Yii::t('app', 'In progress'), 'review' => Yii::t('app', 'Review due'), 'new' => Yii::t('app', 'Not started'), 'mastered' => Yii::t('app', 'Mastered')];
$topicStatusLabels = ['new' => Yii::t('app', 'Not started'), 'learning' => Yii::t('app', 'In progress'), 'mastered' => Yii::t('app', 'Mastered'), 'strong' => Yii::t('app', 'Strong'), 'review' => Yii::t('app', 'Review due')];
$filterUrl = static function (string $nextStatus) use ($q, $group) {
    $params = ['/grammar/index'];
    if ($q !== '') $params['q'] = $q;
    if ($group !== '') $params['group'] = $group;
    if ($nextStatus !== 'all') $params['status'] = $nextStatus;
    return Url::to($params);
};
?>
<main class="grammar-page grammar-catalog-page">
    <?php Pjax::begin([
        'id' => 'grammar-catalog-pjax',
        'enablePushState' => true,
        'enableReplaceState' => false,
        'timeout' => 10000,
        'scrollTo' => false,
        'linkSelector' => '#grammar-catalog-pjax .grammar-filter',
        'formSelector' => '#grammar-catalog-pjax .grammar-search-form, #grammar-catalog-pjax .grammar-group-filter-form',
    ]) ?>
    <section class="grammar-shell grammar-catalog-hero">
        <div>
            <span class="grammar-eyebrow"><?= Html::encode(Yii::t('app', 'Practice grammar')) ?></span>
            <h1><?= Html::encode($this->title) ?></h1>
            <p><?= Html::encode(Yii::t('app', 'Learn one focused grammar point in 5–10 minutes, practise immediately, and review it again at the right time.')) ?></p>
        </div>
        <div class="grammar-catalog-stats" aria-label="<?= Html::encode(Yii::t('app', 'Grammar progress')) ?>">
            <div><strong data-grammar-stat="mastered" data-core-value="<?= $scopeCounts['core']['mastered'] ?> / <?= $scopeCounts['core']['all'] ?>" data-full-value="<?= $scopeCounts['full']['mastered'] ?> / <?= $scopeCounts['full']['all'] ?>"><?= $stats['mastered'] ?> / <?= $stats['total'] ?></strong><span><?= Html::encode(Yii::t('app', 'Topics mastered')) ?></span></div>
            <div><strong data-grammar-stat="learning" data-core-value="<?= $scopeCounts['core']['learning'] ?>" data-full-value="<?= $scopeCounts['full']['learning'] ?>"><?= $stats['learning'] ?></strong><span><?= Html::encode(Yii::t('app', 'In progress')) ?></span></div>
            <div><strong data-grammar-stat="review" data-core-value="<?= $scopeCounts['core']['review'] ?>" data-full-value="<?= $scopeCounts['full']['review'] ?>"><?= $stats['review'] ?></strong><span><?= Html::encode(Yii::t('app', 'Review due')) ?></span></div>
        </div>
    </section>

    <?php if (($resumeProgress !== null && $resumeProgress->topic !== null) || ($reviewProgress !== null && $reviewProgress->topic !== null)): ?>
        <section class="grammar-shell grammar-catalog-actions">
            <?php if ($resumeProgress !== null && $resumeProgress->topic !== null): ?>
                <article class="grammar-resume-card">
                    <span class="material-symbols-outlined">arrow_forward</span>
                    <div><small><?= Html::encode(Yii::t('app', 'Continue learning')) ?></small><strong><?= Html::encode($resumeProgress->topic->getLocalizedName()) ?></strong></div>
                    <?= Html::a(Yii::t('app', 'Continue'), ['/grammar/topic', 'slug' => $resumeProgress->topic->slug], ['class' => 'grammar-primary-button']) ?>
                </article>
            <?php endif; ?>
            <?php if ($reviewProgress !== null && $reviewProgress->topic !== null): ?>
                <article class="grammar-review-card">
                    <span class="material-symbols-outlined">history</span>
                    <div><small><?= Html::encode(Yii::t('app', 'Review due')) ?></small><strong><?= Html::encode($reviewProgress->topic->getLocalizedName()) ?></strong></div>
                    <?= Html::a(Yii::t('app', 'Review'), ['/grammar/practice', 'slug' => $reviewProgress->topic->slug, 'mode' => 'review'], ['class' => 'grammar-secondary-button']) ?>
                </article>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <section class="grammar-shell grammar-catalog-tools">
        <div class="grammar-catalog-control-row">
            <?= Html::beginForm(['/grammar/index'], 'get', ['class' => 'grammar-search-form', 'role' => 'search', 'data-pjax' => '1']) ?>
                <span class="material-symbols-outlined" aria-hidden="true">search</span>
                <?= Html::textInput('q', $q, ['placeholder' => Yii::t('app', 'Search topics: present perfect, passive voice…'), 'aria-label' => Yii::t('app', 'Search grammar topics'), 'autocomplete' => 'off', 'spellcheck' => 'false']) ?>
                <?php if ($group !== ''): ?><?= Html::hiddenInput('group', $group) ?><?php endif; ?>
                <?php if ($status !== ''): ?><?= Html::hiddenInput('status', $status) ?><?php endif; ?>
                <button type="submit" class="grammar-search-submit"><?= Html::encode(Yii::t('app', 'Search')) ?></button>
            <?= Html::endForm() ?>

            <?= Html::beginForm(['/grammar/index'], 'get', ['class' => 'grammar-group-filter-form', 'data-pjax' => '1']) ?>
                <?php if ($q !== ''): ?><?= Html::hiddenInput('q', $q) ?><?php endif; ?>
                <?php if ($status !== ''): ?><?= Html::hiddenInput('status', $status) ?><?php endif; ?>
                <?= Select2::widget([
                    'name' => 'group',
                    'id' => 'grammar-group-filter',
                    'value' => $group,
                    'data' => ['' => Yii::t('app', 'All groups')] + $groupOptions,
                    'theme' => Select2::THEME_DEFAULT,
                    'options' => [
                        'aria-label' => Yii::t('app', 'Filter by group'),
                        'onchange' => 'this.form.requestSubmit ? this.form.requestSubmit() : jQuery(this.form).trigger("submit")',
                    ],
                    'pluginOptions' => [
                        'allowClear' => false,
                        'minimumResultsForSearch' => -1,
                        'width' => '100%',
                    ],
                ]) ?>
            <?= Html::endForm() ?>
        </div>
        <nav class="grammar-status-filters" aria-label="<?= Html::encode(Yii::t('app', 'Filter by learning status')) ?>">
            <?php foreach ($statusLabels as $key => $label): ?>
                <a href="<?= $filterUrl($key) ?>" class="grammar-filter<?= (($status === '' ? 'all' : $status) === $key) ? ' is-active' : '' ?>"><?= Html::encode($label) ?> <span data-core-value="<?= $scopeCounts['core'][$key] ?? 0 ?>" data-full-value="<?= $scopeCounts['full'][$key] ?? 0 ?>"><?= $counts[$key] ?? 0 ?></span></a>
            <?php endforeach; ?>
        </nav>
    </section>

    <div class="grammar-shell grammar-topic-groups">
        <?php if (!$groups): ?>
            <section class="grammar-empty-state">
                <span class="material-symbols-outlined">search_off</span>
                <?php if ($q !== '' && $counts['all'] === 0): ?>
                    <h2><?= Html::encode(Yii::t('app', 'No results for “{query}”', ['query' => $q])) ?></h2>
                    <p><?= Html::encode(Yii::t('app', 'Try an English name (for example: present perfect) or remove some filters.')) ?></p>
                <?php else: ?>
                    <h2><?= Html::encode(Yii::t('app', 'There are no topics in this group')) ?></h2>
                    <p><?= Html::encode(Yii::t('app', 'Remove some filters to view the remaining topics.')) ?></p>
                <?php endif; ?>
                <?= Html::a(Yii::t('app', 'View all grammar topics'), ['/grammar/index'], ['class' => 'grammar-secondary-button']) ?>
            </section>
        <?php endif; ?>

        <?php foreach ($groups as $categoryKey => $groupTopics): ?>
            <?php $category = reset($groupTopics)->getLocalizedCategory(); ?>
            <section class="grammar-topic-group">
                <?php $visibleGroupCount = count(array_filter($groupTopics, static function ($topic) use ($scope) { return $scope === 'full' || !$topic->is_extended; })); ?>
                <header class="grammar-group-heading"><div><h2><?= Html::encode($category) ?></h2><p class="js-grammar-group-count" data-template="<?= Html::encode(Yii::t('app', '{count} topics · recommended learning order')) ?>"><?= Html::encode(Yii::t('app', '{count} topics · recommended learning order', ['count' => $visibleGroupCount])) ?></p></div></header>
                <?php if ($categoryKey === 'Các thì' && $q === ''): ?>
                    <div class="grammar-scope-control" data-current-scope="<?= Html::encode($scope) ?>" data-scope-url="<?= Url::to(['/grammar/set-scope']) ?>" data-core-description="<?= Html::encode(Yii::t('app', 'Only common tenses are shown. Choose “Full” to learn all 12 tenses.')) ?>" data-full-description="<?= Html::encode(Yii::t('app', 'All 12 tenses: 4 present, 4 past and 4 future. Past Simple is split into two topics.')) ?>">
                        <div class="grammar-scope-buttons" role="tablist" aria-label="<?= Html::encode(Yii::t('app', 'Tense topic scope')) ?>">
                            <?php foreach (['core' => Yii::t('app', 'Common 6'), 'full' => Yii::t('app', 'Full 12 tenses')] as $scopeValue => $scopeLabel): ?>
                                <a href="#grammar-tenses-<?= $scopeValue ?>" role="tab" data-grammar-scope="<?= $scopeValue ?>" aria-selected="<?= $scope === $scopeValue ? 'true' : 'false' ?>" class="js-grammar-scope-tab<?= $scope === $scopeValue ? ' is-active' : '' ?>"><?= Html::encode($scopeLabel) ?></a>
                            <?php endforeach; ?>
                        </div>
                        <p class="js-grammar-scope-description"><?= Html::encode($scope === 'full' ? Yii::t('app', 'All 12 tenses: 4 present, 4 past and 4 future. Past Simple is split into two topics.') : Yii::t('app', 'Only common tenses are shown. Choose “Full” to learn all 12 tenses.')) ?></p>
                    </div>
                <?php endif; ?>
                <div class="grammar-topic-grid">
                    <?php foreach ($groupTopics as $topic): ?>
                        <?php $itemProgress = $progress[$topic->id] ?? null; $topicStatus = $itemProgress === null ? GrammarTopicProgress::STATUS_NEW : $itemProgress->getEffectiveStatus(); $lessonCount = count($topic->lessons); ?>
                        <a class="grammar-topic-card is-<?= Html::encode($topicStatus) ?>" href="<?= Url::to(['/grammar/topic', 'slug' => $topic->slug]) ?>" data-grammar-extended="<?= $topic->is_extended ? '1' : '0' ?>"<?= $scope === 'core' && $topic->is_extended ? ' hidden' : '' ?> aria-label="<?= Html::encode(Yii::t('app', 'Open {topic}', ['topic' => $topic->getLocalizedName()])) ?>">
                            <div class="grammar-topic-card-meta"><span class="grammar-status is-<?= Html::encode($topicStatus) ?>"><?= Html::encode($topicStatusLabels[$topicStatus]) ?></span><span><?= Html::encode($lessonCount > 0 ? Yii::t('app', '~8 minutes per lesson') : Yii::t('app', 'Coming soon')) ?></span></div>
                            <small lang="en"><?= Html::encode($topic->name_en) ?></small>
                            <h3><?= Html::encode($topic->getLocalizedName()) ?></h3>
                            <p class="grammar-topic-example" lang="en"><?= Html::encode($topic->example) ?></p>
                            <progress class="grammar-topic-progress" max="100" value="<?= $itemProgress ? min(100, max(0, (int)$itemProgress->best_score)) : 0 ?>"><?= $itemProgress ? (int)$itemProgress->best_score : 0 ?>%</progress>
                            <div class="grammar-topic-card-footer"><span><?= Html::encode(Yii::t('app', '{done}/{total} lessons', ['done' => $itemProgress ? (int)$itemProgress->completed_lessons : 0, 'total' => $lessonCount])) ?></span><span class="material-symbols-outlined">arrow_forward</span></div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
    <?php Pjax::end() ?>
</main>

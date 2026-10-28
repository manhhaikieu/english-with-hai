<?php

use yii\data\ActiveDataProvider;
use yii\helpers\Html;
use yii\helpers\StringHelper;
use yii\widgets\LinkPager;
use yii\widgets\Pjax;
use backend\services\VocabularySuggestionService;

/** @var yii\web\View $this */
/** @var common\models\Course $model */
/** @var ActiveDataProvider $wordProvider */
/** @var ActiveDataProvider $availableProvider */
/** @var string $query */
/** @var string $availableQuery */
/** @var array $suggestionSet */
/** @var string $sourceTab */

$this->title                   = $model->getLocalizedTitle();
$this->params['topbarTitle']   = '';
$this->params['topbarEyebrow'] = '';
$this->params['breadcrumbsInTopbar'] = true;
$this->params['breadcrumbs'][] = ['label' => Yii::t('app', 'Courses'), 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$totalWords = (int)$model->getWords()->count();
$vocabularyQuality = new VocabularySuggestionService();
$badge = preg_match('/\b\d{3,4}\b/u', $model->getLocalizedTitle(), $badgeMatch)
    ? $badgeMatch[0]
    : mb_strtoupper(mb_substr($model->getLocalizedTitle(), 0, 3, 'UTF-8'), 'UTF-8');
$courseImage = $model->getImageUrl();
?>
<div class="admin-course-detail">
    <?= Html::a('‹ ' . Yii::t('app', 'Course list'), ['index'], ['class' => 'admin-course-detail-back']) ?>
    <header class="admin-course-detail-hero">
        <div class="admin-course-detail-cover" role="img" aria-label="<?= Html::encode(Yii::t('app', 'Illustration for {course}', [
            'course' => $model->getLocalizedTitle(),
        ])) ?>">
            <span><?= Html::encode($badge) ?></span>
            <?php if ($courseImage !== ''): ?>
                <?= Html::img($courseImage, [
                    'class' => 'admin-course-detail-cover-image',
                    'alt' => '',
                    'referrerpolicy' => 'no-referrer',
                    'data-course-image' => true,
                ]) ?>
            <?php endif; ?>
        </div>
        <div class="admin-course-detail-copy">
            <p><?= Html::encode(Yii::t('app', 'Course content #{id}', ['id' => $model->id])) ?></p>
            <h1><?= Html::encode($model->getLocalizedTitle()) ?></h1>
            <span><?= Html::encode($model->getLocalizedDescription()) ?></span>
            <div class="admin-course-detail-meta">
                <strong><?= Yii::$app->formatter->asInteger($totalWords) ?></strong>
                <small><?= Html::encode($model->target_word_count
                    ? Yii::t('app', 'of {target} target vocabulary words', [
                        'target' => Yii::$app->formatter->asInteger($model->target_word_count),
                    ])
                    : Yii::t('app', 'vocabulary words in this course')) ?></small>
                <i></i>
                <small><?= Html::encode(Yii::t('app', 'Created {date}', [
                        'date' => $model->created_at ? Yii::$app->formatter->asDate($model->created_at, 'php:d/m/Y') : '—',
                ])) ?></small>
            </div>
        </div>
        <nav>
            <?= Html::a('✎ ' . Yii::t('app', 'Edit course'), ['update', 'id' => $model->id], ['class' => 'admin-primary-button']) ?>
        </nav>
    </header>

    <div class="admin-course-content-grid">
    <?php Pjax::begin([
        'id' => 'course-word-results',
        'enablePushState' => true,
        'enableReplaceState' => false,
        'scrollTo' => false,
        'timeout' => 15000,
        'linkSelector' => '#course-word-results .admin-course-word-pagination a',
        'formSelector' => '#course-word-results [data-course-word-search]',
        'options' => ['class' => 'admin-content-ajax-region', 'aria-live' => 'polite'],
    ]) ?>
    <section class="admin-panel admin-course-word-panel" id="course-words">
        <header>
            <div>
                <p><?= Html::encode(Yii::t('app', 'Course vocabulary')) ?></p>
                <h2><?= Html::encode(Yii::t('app', 'Words in this course')) ?></h2>
                <span><?= Html::encode(Yii::t('app', 'Showing {count} of {total} course words', [
                        'count' => $wordProvider->getCount(),
                        'total' => $totalWords,
                ])) ?></span>
            </div>
            <?= Html::beginForm(['view', 'id' => $model->id], 'get', [
                    'class' => 'admin-course-word-search',
                    'data-course-word-search' => true,
                    'data-pjax' => true,
            ]) ?>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                <?= Html::textInput('q', $query, [
                        'placeholder' => Yii::t('app', 'Search word, phonetic or definition'),
                        'aria-label' => Yii::t('app', 'Search course vocabulary'),
                ]) ?>
                <?php if ($query !== ''): ?>
                    <?= Html::a('×', ['view', 'id' => $model->id, '#' => 'course-words'], [
                            'class' => 'admin-course-word-search-clear',
                            'aria-label' => Yii::t('app', 'Clear search'),
                    ]) ?>
                <?php endif; ?>
            <?= Html::endForm() ?>
        </header>

        <?php $words = $wordProvider->getModels(); ?>
        <?php if (!$words): ?>
            <div class="admin-course-word-empty">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="6"></circle><path d="m14.5 14.5 5 5M4 20 20 4"></path></svg>
                <strong><?= Html::encode(Yii::t('app', 'No vocabulary words match this search.')) ?></strong>
            </div>
        <?php else: ?>
            <div class="admin-course-word-table-wrap">
                <table class="admin-course-word-table">
                    <thead><tr>
                        <th>#</th>
                        <th><?= Html::encode(Yii::t('app', 'Word')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Phonetic')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Definition')) ?></th>
                        <th><?= Html::encode(Yii::t('app', 'Audio')) ?></th>
                        <th><span class="visually-hidden"><?= Html::encode(Yii::t('app', 'Actions')) ?></span></th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($words as $index => $word): ?>
                        <?php
                        $displayPhonetic = $vocabularyQuality->normalizePhonetic($word->phonetic);
                        $hasVerifiedDefinition = $vocabularyQuality->looksLikeVietnameseDefinition($word->definition);
                        $audioUrl = trim((string)$word->audio);
                        $hasPlayableAudio = $audioUrl !== '' && (
                            preg_match('#^https?://#i', $audioUrl)
                            || strpos($audioUrl, '//') === 0
                            || strpos($audioUrl, '/') === 0
                        );
                        if (!$hasPlayableAudio) {
                            $audioUrl = '';
                        }
                        $speechText = preg_match('/[\x{3400}-\x{9FFF}]/u', $word->word)
                            ? trim((string)preg_replace('/\s*\([^()]*\)\s*$/u', '', $word->word))
                            : trim((string)$word->word);
                        $speechLanguage = preg_match('/[\x{3400}-\x{9FFF}]/u', $word->word) ? 'zh-CN' : 'en-US';
                        ?>
                        <tr>
                            <td><?= $wordProvider->pagination->offset + $index + 1 ?></td>
                            <td><strong><?= Html::encode($word->word) ?></strong></td>
                            <td class="<?= $displayPhonetic === '' ? 'is-data-warning' : '' ?>">
                                <?= Html::encode($displayPhonetic ?: '—') ?>
                            </td>
                            <td class="<?= !$hasVerifiedDefinition ? 'is-data-warning' : '' ?>"
                                title="<?= Html::encode($word->definition) ?>">
                                <?= $hasVerifiedDefinition
                                    ? Html::encode(StringHelper::truncate($word->definition, 115))
                                    : Html::tag('span', Html::encode(Yii::t('app', 'Needs Vietnamese definition')), [
                                        'class' => 'admin-course-data-warning',
                                    ]) ?>
                            </td>
                            <td class="admin-course-word-audio-cell">
                                <?= Html::button(
                                    '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 9v6h4l5 4V5L9 9H5Z"></path><path d="M17 9.5a4 4 0 0 1 0 5M19.5 7a7.5 7.5 0 0 1 0 10"></path></svg>',
                                    [
                                        'type' => 'button',
                                        'class' => 'admin-course-word-audio',
                                        'data-course-word-audio' => $audioUrl,
                                        'data-course-word-text' => $speechText,
                                        'data-course-word-language' => $speechLanguage,
                                        'aria-pressed' => 'false',
                                        'aria-label' => Yii::t('app', 'Play pronunciation for {word}', ['word' => $word->word]),
                                        'title' => Yii::t('app', 'Play pronunciation'),
                                    ]
                                ) ?>
                            </td>
                            <td>
                                <div class="admin-course-word-actions">
                                    <?= Html::a('<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 20 4.2-1 10.6-10.6a2 2 0 0 0-2.8-2.8L5.4 16.2 4 20Z"></path><path d="m14.5 7.1 2.8 2.8"></path></svg>', ['/word/update', 'id' => $word->id], [
                                            'title' => Yii::t('app', 'Edit word'),
                                            'aria-label' => Yii::t('app', 'Edit word'),
                                    ]) ?>
                                    <?= Html::beginForm(['detach-word', 'id' => $model->id, 'word_id' => $word->id], 'post') ?>
                                        <?= Html::hiddenInput('q', $query) ?>
                                        <?= Html::submitButton('<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.5 14.5 14.5 9.5M7.8 17.2l-1.3 1.3a3.5 3.5 0 0 1-5-5l3-3a3.5 3.5 0 0 1 4.9 0M16.2 6.8l1.3-1.3a3.5 3.5 0 0 1 5 5l-3 3a3.5 3.5 0 0 1-4.9 0M3 3l18 18"></path></svg>', [
                                                'title' => Yii::t('app', 'Remove from course'),
                                                'aria-label' => Yii::t('app', 'Remove from course'),
                                                'data-confirm' => Yii::t('app', 'Remove “{word}” from this course? The word itself will not be deleted.', ['word' => $word->word]),
                                        ]) ?>
                                    <?= Html::endForm() ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <footer class="admin-course-word-pagination">
                <span><?= Html::encode(Yii::t('app', 'Page {page} of {pages}', [
                        'page' => $wordProvider->pagination->page + 1,
                        'pages' => max(1, $wordProvider->pagination->pageCount),
                ])) ?></span>
                <?= LinkPager::widget([
                        'pagination' => $wordProvider->pagination,
                        'options' => ['class' => 'pagination admin-content-pagination'],
                        'linkContainerOptions' => ['class' => 'page-item'],
                        'linkOptions' => ['class' => 'page-link'],
                        'disabledListItemSubTagOptions' => ['tag' => 'span', 'class' => 'page-link'],
                        'prevPageLabel' => '‹',
                        'nextPageLabel' => '›',
                        'maxButtonCount' => 7,
                ]) ?>
            </footer>
        <?php endif; ?>
    </section>
    <?php Pjax::end() ?>

    <section class="admin-panel admin-course-word-panel admin-course-available-panel" id="available-words">
        <header>
            <div>
                <p><?= Html::encode(Yii::t('app', 'Vocabulary library')) ?></p>
                <h2><?= Html::encode(Yii::t('app', 'Add suitable words')) ?></h2>
                <span><?= Html::encode(Yii::t('app', 'Generate a topic-based shortlist or search the existing library.')) ?></span>
            </div>
            <nav class="admin-course-source-tabs" aria-label="<?= Html::encode(Yii::t('app', 'Vocabulary source')) ?>">
                <?= Html::a(Yii::t('app', 'Smart suggestions'), ['view', 'id' => $model->id, 'source_tab' => 'suggestions', '#' => 'available-words'], [
                    'class' => $sourceTab === 'suggestions' ? 'is-active' : '',
                ]) ?>
                <?= Html::a(Yii::t('app', 'Existing library'), ['view', 'id' => $model->id, 'source_tab' => 'library', '#' => 'available-words'], [
                    'class' => $sourceTab === 'library' ? 'is-active' : '',
                ]) ?>
            </nav>
        </header>

        <?php if ($sourceTab === 'suggestions'): ?>
            <div class="admin-course-suggestion-builder">
                <?= Html::beginForm(['suggest-words', 'id' => $model->id], 'post') ?>
                    <label>
                        <span><?= Html::encode(Yii::t('app', 'Vocabulary topic')) ?></span>
                        <?= Html::textInput('topic', $suggestionSet['meta']['topic'] ?? $model->getLocalizedTitle(), [
                            'placeholder' => Yii::t('app', 'For example: daily life, travel, accounting'),
                            'maxlength' => 160,
                            'required' => true,
                        ]) ?>
                    </label>
                    <div>
                        <label>
                            <span><?= Html::encode(Yii::t('app', 'Level range')) ?></span>
                            <?= Html::dropDownList('level', $suggestionSet['meta']['level'] ?? ($model->target_level ?: 'A2-C2'),
                                \backend\models\AiCourseCreateForm::getLevelOptions()) ?>
                        </label>
                        <label>
                            <span><?= Html::encode(Yii::t('app', 'Number of suggestions')) ?></span>
                            <?= Html::dropDownList('count', $suggestionSet['meta']['requestedCount'] ?? 25, [
                                10 => '10', 25 => '25', 50 => '50',
                            ]) ?>
                        </label>
                    </div>
                    <?= Html::submitButton('✦ ' . Yii::t('app', 'Generate suggestions'), [
                        'class' => 'admin-primary-button admin-course-generate-button',
                        'data-confirm' => Yii::t('app', 'Send the course topic and candidate words to the AI service to generate this shortlist? This may consume tokens.'),
                    ]) ?>
                <?= Html::endForm() ?>
                <p><?= Html::encode(Yii::t('app', 'Words are selected from the local frequency list and Datamuse. The course topic and candidate words are sent to the configured AI service for ranking.')) ?></p>
            </div>

            <?php $suggestions = $suggestionSet['items'] ?? []; ?>
            <?php if ($suggestions): ?>
                <div class="admin-course-suggestion-summary">
                    <div>
                        <strong><?= Html::encode(Yii::t('app', '{count} suggestions ready for review', ['count' => count($suggestions)])) ?></strong>
                        <span><?= Html::encode(($suggestionSet['meta']['topic'] ?? '') . ' · ' . ($suggestionSet['meta']['level'] ?? '')) ?></span>
                    </div>
                    <span class="admin-course-source-status <?= !empty($suggestionSet['meta']['aiUsed']) ? 'is-ai' : '' ?>">
                        <?= Html::encode(!empty($suggestionSet['meta']['aiUsed'])
                            ? Yii::t('app', 'AI ranked')
                            : Yii::t('app', 'Source ranked')) ?>
                    </span>
                </div>
                <?= Html::beginForm(['add-suggested-words', 'id' => $model->id], 'post', ['class' => 'admin-course-suggestion-review']) ?>
                    <div class="admin-course-suggestion-select-all">
                        <label>
                            <input type="checkbox" data-select-all-suggestions>
                            <span><?= Html::encode(Yii::t('app', 'Select all on this list')) ?></span>
                        </label>
                    </div>
                    <div class="admin-course-available-list admin-course-suggestion-list">
                        <?php foreach ($suggestions as $suggestion): ?>
                            <article>
                                <label class="admin-course-suggestion-check">
                                    <?= Html::checkbox('suggestions[]', false, [
                                        'value' => $suggestion['key'],
                                        'disabled' => empty($suggestion['reviewable']),
                                        'aria-label' => Yii::t('app', 'Select {word}', ['word' => $suggestion['word']]),
                                    ]) ?>
                                </label>
                                <div>
                                    <div class="admin-course-suggestion-title">
                                        <strong><?= Html::encode($suggestion['word']) ?></strong>
                                        <span><?= Html::encode($suggestion['level'] ?? '') ?></span>
                                        <?php if (!empty($suggestion['existingId'])): ?>
                                            <em><?= Html::encode(Yii::t('app', 'In library')) ?></em>
                                        <?php else: ?>
                                            <em><?= Html::encode(Yii::t('app', 'New word')) ?></em>
                                        <?php endif; ?>
                                        <?php if (empty($suggestion['reviewable'])): ?>
                                            <em class="is-warning"><?= Html::encode(Yii::t('app', 'Needs verified data')) ?></em>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($suggestion['phonetic'])): ?><span><?= Html::encode($suggestion['phonetic']) ?></span><?php endif; ?>
                                    <small><?= Html::encode(StringHelper::truncate(
                                        $suggestion['definitionVi'] ?: ($suggestion['definition'] ?: $suggestion['reason']),
                                        115
                                    )) ?></small>
                                    <small class="admin-course-suggestion-reason"><?= Html::encode($suggestion['reason']) ?></small>
                                    <?php if (empty($suggestion['reviewable'])): ?>
                                        <small><?= Html::encode(Yii::t('app', 'This word cannot be added until it has an IPA transcription and a reviewed Vietnamese definition.')) ?></small>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <footer class="admin-course-suggestion-actions">
                        <?= Html::submitButton('+ ' . Yii::t('app', 'Add selected words'), [
                            'class' => 'admin-primary-button',
                            'data-confirm' => Yii::t('app', 'Add the selected words to this course?'),
                        ]) ?>
                    </footer>
                <?= Html::endForm() ?>
            <?php else: ?>
                <div class="admin-course-suggestion-empty">
                    <strong><?= Html::encode(Yii::t('app', 'No shortlist has been generated yet.')) ?></strong>
                    <span><?= Html::encode(Yii::t('app', 'Enter the course topic, level and desired number of words above.')) ?></span>
                </div>
            <?php endif; ?>
        <?php else: ?>
        <div class="admin-course-library-search">
            <?= Html::beginForm(['view', 'id' => $model->id, '#' => 'available-words'], 'get', ['class' => 'admin-course-word-search']) ?>
                <?= Html::hiddenInput('source_tab', 'library') ?>
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="6.5"></circle><path d="m16 16 4 4"></path></svg>
                <?= Html::textInput('available_q', $availableQuery, [
                        'placeholder' => Yii::t('app', 'Find a word to add'),
                        'aria-label' => Yii::t('app', 'Find a word to add'),
                ]) ?>
            <?= Html::endForm() ?>
        </div>
        <div class="admin-course-available-list">
            <?php foreach ($availableProvider->getModels() as $word): ?>
                <article>
                    <div>
                        <strong><?= Html::encode($word->word) ?></strong>
                        <?php if ($word->phonetic): ?><span><?= Html::encode($word->phonetic) ?></span><?php endif; ?>
                        <small><?= Html::encode(StringHelper::truncate($word->definition, 100)) ?></small>
                    </div>
                    <?= Html::beginForm(['attach-word', 'id' => $model->id, 'word_id' => $word->id], 'post') ?>
                        <?= Html::hiddenInput('available_q', $availableQuery) ?>
                        <?= Html::submitButton('+ ' . Yii::t('app', 'Add'), ['class' => 'admin-secondary-button']) ?>
                    <?= Html::endForm() ?>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if (!$availableProvider->getModels()): ?>
            <p class="admin-course-code-empty"><?= Html::encode(Yii::t('app', 'No available words match this search.')) ?></p>
        <?php endif; ?>
        <?php if ($availableProvider->pagination->pageCount > 1): ?>
            <footer class="admin-course-word-pagination">
                <span><?= Html::encode(Yii::t('app', '{count} available words', ['count' => $availableProvider->getTotalCount()])) ?></span>
                <?= LinkPager::widget([
                        'pagination' => $availableProvider->pagination,
                        'options' => ['class' => 'pagination admin-content-pagination'],
                        'linkContainerOptions' => ['class' => 'page-item'],
                        'linkOptions' => ['class' => 'page-link'],
                        'disabledListItemSubTagOptions' => ['tag' => 'span', 'class' => 'page-link'],
                        'prevPageLabel' => '‹',
                        'nextPageLabel' => '›',
                        'maxButtonCount' => 5,
                ]) ?>
            </footer>
        <?php endif; ?>
        <?php endif; ?>
    </section>
    </div>
</div>

<?php
$this->registerJs(<<<'JS'
const selectAll = document.querySelector('[data-select-all-suggestions]');
if (selectAll) {
    const boxes = Array.from(document.querySelectorAll('.admin-course-suggestion-list input[type="checkbox"]'));
    selectAll.addEventListener('change', () => boxes.forEach((box) => { box.checked = selectAll.checked; }));
    boxes.forEach((box) => box.addEventListener('change', () => {
        selectAll.checked = boxes.length > 0 && boxes.every((item) => item.checked);
        selectAll.indeterminate = boxes.some((item) => item.checked) && !selectAll.checked;
    }));
}
JS);
?>

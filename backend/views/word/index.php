<?php

use common\models\Word;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var backend\models\WordSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var array $counts */

$this->title                   = Yii::t('app', 'Vocabulary library');
$this->params['topbarTitle']   = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Legacy vocabulary');
$this->params['breadcrumbs'][] = $this->title;

$speakerIcon = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 10v4h4l5 4V6l-5 4H5Z"></path><path d="M17 9a4 4 0 0 1 0 6M19 6a8 8 0 0 1 0 12"></path></svg>';
$eyeIcon     = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6Z"></path><circle cx="12" cy="12" r="2.75"></circle></svg>';
$editIcon    = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m4 20 4.2-1 10.6-10.6a2 2 0 0 0-2.8-2.8L5.4 16.2 4 20Z"></path><path d="m14.5 7.1 2.8 2.8"></path></svg>';
$deleteIcon  = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M7 7l1 13h8l1-13M10 11v5M14 11v5"></path></svg>';
?>
<div class="admin-word-library-page">
    <header class="admin-content-intro admin-word-library-intro">
        <p><?= Html::encode(Yii::t('app',
                    'Manage vocabulary, phonetics, definitions, audio, and course usage in one place.')) ?></p>
        <?= Html::a('<span aria-hidden="true">＋</span> ' . Html::encode(Yii::t('app', 'Add vocabulary word')),
                ['create'], ['class' => 'admin-primary-button']) ?>
    </header>

    <section class="admin-word-stats" aria-label="<?= Html::encode(Yii::t('app', 'Vocabulary overview')) ?>">
        <?php foreach ([
                               [
                                       'label' => Yii::t('app', 'Total vocabulary'),
                                       'value' => $counts['total'],
                                       'icon'  => 'WO',
                                       'class' => '',
                               ],
                               [
                                       'label' => Yii::t('app', 'Missing phonetics'),
                                       'value' => $counts['missing_phonetic'],
                                       'icon'  => 'PH',
                                       'class' => 'is-warning',
                               ],
                               [
                                       'label' => Yii::t('app', 'Missing definitions'),
                                       'value' => $counts['missing_definition'],
                                       'icon'  => 'DF',
                                       'class' => 'is-danger',
                               ],
                               [
                                       'label' => Yii::t('app', 'Missing audio'),
                                       'value' => $counts['missing_audio'],
                                       'icon'  => 'AU',
                                       'class' => 'is-info',
                               ],
                       ] as $stat): ?>
            <article class="admin-panel admin-word-stat <?= $stat['class'] ?>">
                <span aria-hidden="true"><?= Html::encode($stat['icon']) ?></span>
                <div>
                    <strong><?= Yii::$app->formatter->asInteger($stat['value']) ?></strong><small><?= Html::encode($stat['label']) ?></small>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <?php Pjax::begin([
            'id'                 => 'word-directory-results',
            'enablePushState'    => true,
            'enableReplaceState' => false,
            'scrollTo'           => false,
            'timeout'            => 10000,
            'linkSelector'       => '#word-directory-results .pagination a, #word-directory-results thead a',
            'formSelector'       => '#word-directory-results [data-word-filters]',
            'options'            => ['class' => 'admin-content-ajax-region', 'aria-live' => 'polite'],
    ]) ?>
    <section class="admin-panel admin-word-filters">
        <?= Html::beginForm(['index'], 'get', ['data-word-filters' => true, 'data-pjax' => true]) ?>
        <label class="admin-word-search">
            <span><?= Html::encode(Yii::t('app', 'Search')) ?></span>
            <span class="admin-content-search-control"><span
                        aria-hidden="true">⌕</span><?= Html::textInput(Html::getInputName($searchModel, 'query'),
                        $searchModel->query, [
                                'placeholder'  => Yii::t('app', 'Word, phonetic, definition, or ID'),
                                'autocomplete' => 'off',
                        ]) ?></span>
        </label>
        <label><span><?= Html::encode(Yii::t('app',
                        'Data status')) ?></span><?= Html::dropDownList(Html::getInputName($searchModel, 'quality'),
                    $searchModel->quality, [
                            ''                   => Yii::t('app', 'All vocabulary'),
                            'complete'           => Yii::t('app', 'Complete data'),
                            'missing_phonetic'   => Yii::t('app', 'Missing phonetics'),
                            'missing_definition' => Yii::t('app', 'Missing definitions'),
                            'missing_audio'      => Yii::t('app', 'Missing audio'),
                    ]) ?></label>
        <div class="admin-word-filter-actions">
            <?= Html::submitButton(Yii::t('app', 'Apply filters'), ['class' => 'admin-primary-button']) ?>
            <?= Html::a(Yii::t('app', 'Reset'), ['index'], ['class' => 'admin-secondary-button']) ?>
        </div>
        <?= Html::endForm() ?>
    </section>

    <section class="admin-panel admin-word-table-card">
        <header><span><?= Html::encode(Yii::t('app', 'Showing {begin}–{end} of {totalCount} vocabulary words', [
                        'begin'      => $dataProvider->getCount() ? $dataProvider->pagination->offset + 1 : 0,
                        'end'        => $dataProvider->pagination->offset + $dataProvider->getCount(),
                        'totalCount' => $dataProvider->getTotalCount(),
                ])) ?></span></header>
        <?= GridView::widget([
                'dataProvider' => $dataProvider,
                'filterModel'  => null,
                'summary'      => false,
                'emptyText'    => Yii::t('app', 'No vocabulary words found.'),
                'options'      => ['class' => 'grid-view admin-word-grid'],
                'tableOptions' => ['class' => 'table admin-word-table'],
                'pager'        => [
                        'options'                       => ['class' => 'pagination admin-content-pagination'],
                        'pageCssClass'                  => 'page-item',
                        'activePageCssClass'            => 'page-item active',
                        'disabledPageCssClass'          => 'page-item disabled',
                        'linkOptions'                   => ['class' => 'page-link'],
                        'disabledListItemSubTagOptions' => ['class' => 'page-link'],
                        'prevPageLabel'                 => '‹',
                        'nextPageLabel'                 => '›',
                        'firstPageLabel'                => false,
                        'lastPageLabel'                 => false,
                        'maxButtonCount'                => 7,
                ],
                'columns'      => [
                        ['attribute' => 'id', 'label' => 'ID', 'contentOptions' => ['class' => 'admin-content-id']],
                        [
                                'attribute' => 'word',
                                'label'     => Yii::t('app', 'Vocabulary word'),
                                'format'    => 'raw',
                                'value'     => static function (Word $model) {
                                    return Html::tag('span', Html::tag('strong', Html::encode($model->word))
                                                             . Html::tag('small', Yii::t('app', '{count} courses',
                                                    ['count' => count($model->courses)])),
                                            ['class' => 'admin-word-name']);
                                },
                        ],
                        [
                                'attribute' => 'phonetic',
                                'label'     => Yii::t('app', 'Phonetic'),
                                'format'    => 'raw',
                                'value'     => static function (Word $model) {
                                    $value = trim((string)$model->phonetic);
                                    return $value !== '' ? Html::tag('span', Html::encode($value),
                                            ['class' => 'admin-word-phonetic']) : Html::tag('span',
                                            Yii::t('app', 'Missing'), ['class' => 'admin-word-missing']);
                                },
                        ],
                        [
                                'attribute' => 'definition',
                                'label'     => Yii::t('app', 'Definition'),
                                'format'    => 'raw',
                                'value'     => static function (Word $model) {
                                    $value = trim((string)$model->definition);
                                    return $value !== '' ? Html::tag('span', Html::encode($value),
                                            ['class' => 'admin-word-definition']) : Html::tag('span',
                                            Yii::t('app', 'Missing'), ['class' => 'admin-word-missing']);
                                },
                        ],
                        [
                                'attribute' => 'audio',
                                'label'     => Yii::t('app', 'Audio'),
                                'format'    => 'raw',
                                'value'     => static function (Word $model) use ($speakerIcon) {
                                    $audioUrl   = $model->getRecordedAudioUrl();
                                    $usesSpeech = $model->usesSynthesizedAudio() || $audioUrl === '';
                                    return Html::button($speakerIcon, [
                                            'type'                      => 'button',
                                            'class'                     => 'admin-word-audio' . ($usesSpeech ? ' uses-speech' : ''),
                                            'title'                     => $usesSpeech ? Yii::t('app',
                                                    'Play with browser voice') : Yii::t('app', 'Play audio'),
                                            'aria-label'                => Yii::t('app', 'Pronounce {word}',
                                                    ['word' => $model->word]),
                                            'aria-pressed'              => 'false',
                                            'data-course-word-audio'    => $audioUrl,
                                            'data-course-word-text'     => $model->word,
                                            'data-course-word-language' => $model->getSpeechLanguage(),
                                    ]);
                                },
                        ],
                        [
                                'attribute'      => 'updated_at',
                                'label'          => Yii::t('app', 'Last updated'),
                                'format'         => 'raw',
                                'value'          => static function (Word $model) {
                                    return Html::encode(Yii::$app->formatter->asDate($model->updated_at,
                                                    'php:d/m/Y')) . '<br><small>' . Html::encode(Yii::$app->formatter->asTime($model->updated_at,
                                                    'php:H:i')) . '</small>';
                                },
                                'contentOptions' => ['class' => 'admin-word-date'],
                        ],
                        [
                                'label'  => '',
                                'format' => 'raw',
                                'value'  => static function (Word $model) use ($eyeIcon, $editIcon, $deleteIcon) {
                                    return Html::tag('span',
                                            Html::a($eyeIcon, ['view', 'id' => $model->id], [
                                                    'title'      => Yii::t('app', 'View vocabulary word'),
                                                    'aria-label' => Yii::t('app', 'View vocabulary word'),
                                            ])
                                            . Html::a($editIcon, ['update', 'id' => $model->id], [
                                                    'title'      => Yii::t('app', 'Edit vocabulary word'),
                                                    'aria-label' => Yii::t('app', 'Edit vocabulary word'),
                                            ])
                                            . Html::a($deleteIcon, ['delete', 'id' => $model->id], [
                                                    'title'        => Yii::t('app', 'Delete vocabulary word'),
                                                    'aria-label'   => Yii::t('app', 'Delete vocabulary word'),
                                                    'data-method'  => 'post',
                                                    'data-confirm' => Yii::t('app',
                                                            'Delete this vocabulary word? It will be removed from every course using it.'),
                                            ]),
                                            ['class' => 'admin-word-actions']);
                                },
                        ],
                ],
        ]) ?>
    </section>
    <?php Pjax::end() ?>
</div>

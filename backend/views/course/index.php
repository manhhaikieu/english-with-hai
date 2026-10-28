<?php

use common\models\Course;
use yii\grid\GridView;
use yii\helpers\Html;
use yii\widgets\ActiveForm;
use yii\widgets\Pjax;

/** @var yii\web\View $this */
/** @var backend\models\CourseSearch $searchModel */
/** @var yii\data\ActiveDataProvider $dataProvider */
/** @var common\models\Course $createModel */

$this->title                   = Yii::t('app', 'Courses');
$this->params['topbarTitle']   = $this->title;
$this->params['topbarEyebrow'] = Yii::t('app', 'Learning management');
$this->params['breadcrumbs'][] = $this->title;
$openCreateModal               = $createModel->hasErrors();

$courseBadge = static function (Course $course) {
    $title = trim($course->getLocalizedTitle());
    if (preg_match('/\b\d{3,4}\b/u', $title, $matches)) {
        return $matches[0];
    }
    $words    = preg_split('/\s+/u', $title, -1, PREG_SPLIT_NO_EMPTY);
    $initials = '';
    foreach (array_slice($words ?: [], 0, 4) as $word) {
        $initials .= mb_substr($word, 0, 1, 'UTF-8');
    }
    return mb_strtoupper($initials !== '' ? $initials : '—', 'UTF-8');
};

$viewIcon   = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.75"/></svg>';
$editIcon   = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m4 16.5-.7 4.2 4.2-.7L19 8.5 15.5 5 4 16.5Z"/><path d="m13.8 6.7 3.5 3.5"/></svg>';
$deleteIcon = '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M9 7V4h6v3m3 0-1 14H7L6 7m4 4v6m4-6v6"/></svg>';
?>
<div class="admin-course-page" data-course-manager>
    <header class="admin-course-intro">
        <div>
            <p><?= Html::encode(Yii::t('app', 'Create, edit and remove courses learners can enroll in.')) ?></p>
        </div>
        <div class="admin-course-intro-actions">
        <?= Html::a('<span aria-hidden="true">✦</span> ' . Html::encode(Yii::t('app', 'Create course with AI')), ['ai-create'], [
                'class' => 'admin-secondary-button admin-course-ai-create-button',
        ]) ?>
        <?= Html::button('<span aria-hidden="true">＋</span> ' . Html::encode(Yii::t('app', 'Create course')), [
                'type'                   => 'button',
                'class'                  => 'admin-primary-button admin-course-create-button',
                'data-course-modal-open' => true,
        ]) ?>
        </div>
    </header>

    <?php Pjax::begin([
            'id'                 => 'course-directory-results',
            'enablePushState'    => true,
            'enableReplaceState' => false,
            'scrollTo'           => false,
            'timeout'            => 10000,
            'linkSelector'       => '#course-directory-results .pagination a, #course-directory-results .admin-course-table thead a',
            'formSelector'       => '#course-directory-results [data-course-search-form]',
            'options'            => ['class' => 'admin-content-ajax-region', 'aria-live' => 'polite'],
    ]) ?>
    <section class="admin-panel admin-course-table-card">
        <div class="admin-course-table-toolbar">
            <?= Html::beginForm(['index'], 'get', ['data-course-search-form' => true, 'data-pjax' => true]) ?>
            <label class="admin-course-search">
                <span class="visually-hidden"><?= Html::encode(Yii::t('app', 'Search courses')) ?></span>
                <span aria-hidden="true" class="admin-course-search-icon">⌕</span>
                <?= Html::textInput(Html::getInputName($searchModel, 'query'), $searchModel->query, [
                        'placeholder'        => Yii::t('app', 'Search by ID, name or description'),
                        'autocomplete'       => 'off',
                        'data-course-search' => true,
                ]) ?>
            </label>
            <?= Html::endForm() ?>
            <span><?= Html::encode(Yii::t('app', 'Showing {begin}–{end} of {totalCount} courses', [
                        'begin'      => $dataProvider->getCount() ? $dataProvider->pagination->offset + 1 : 0,
                        'end'        => $dataProvider->pagination->offset + $dataProvider->getCount(),
                        'totalCount' => $dataProvider->getTotalCount(),
                ])) ?></span>
        </div>

        <?= GridView::widget([
                'dataProvider'     => $dataProvider,
                'filterModel'      => null,
                'summary'          => false,
                'options'          => ['class' => 'grid-view admin-course-grid'],
                'tableOptions'     => ['class' => 'table admin-course-table'],
                'columns'          => [
                        ['attribute' => 'id', 'label' => 'ID', 'contentOptions' => ['class' => 'admin-course-id']],
                        [
                                'attribute' => 'title',
                                'label'     => Yii::t('app', 'Course'),
                                'format'    => 'raw',
                                'value'     => static function (Course $model) use ($courseBadge) {
                                    $badgeContent = Html::tag('span', Html::encode($courseBadge($model)),
                                            ['class' => 'admin-course-badge-fallback', 'aria-hidden' => 'true']);
                                    $image        = $model->getImageUrl();
                                    if ($image !== '') {
                                        $badgeContent .= Html::img($image, [
                                                'class'             => 'admin-course-badge-image',
                                                'alt'               => '',
                                                'loading'           => 'lazy',
                                                'referrerpolicy'    => 'no-referrer',
                                                'data-course-image' => true,
                                        ]);
                                    }
                                    $identity = Html::tag('span', $badgeContent, [
                                            'class'      => 'admin-course-badge',
                                            'role'       => 'img',
                                            'aria-label' => Yii::t('app', 'Illustration for {course}',
                                                    ['course' => $model->getLocalizedTitle()]),
                                    ]);
                                    $copy     = Html::tag('strong', Html::encode($model->getLocalizedTitle()))
                                                . Html::tag('span', Html::encode($model->getLocalizedDescription()));
                                    return Html::tag('span',
                                            $identity . Html::tag('span', $copy, ['class' => 'admin-course-copy']),
                                            ['class' => 'admin-course-identity']);
                                },
                        ],
                        [
                                'attribute'     => 'image',
                                'label'         => Yii::t('app', 'Illustration'),
                                'format'        => 'raw',
                                'enableSorting' => false,
                                'value'         => static function (Course $model) {
                                    $image = $model->getImageUrl();
                                    return $image === ''
                                            ? Html::tag('span', '—', ['class' => 'admin-course-empty-image'])
                                            : Html::tag('span', Html::encode(preg_replace('#^https?://#i', '', $image)),
                                                    ['class' => 'admin-course-image-url', 'title' => $image]);
                                },
                        ],
                        [
                                'attribute'      => 'created_at',
                                'label'          => Yii::t('app', 'Created At'),
                                'format'         => 'raw',
                                'value'          => static function (Course $model) {
                                    if (!$model->created_at) {
                                        return '—';
                                    }
                                    return Html::encode(Yii::$app->formatter->asDatetime($model->created_at,
                                                    'php:d/m/Y'))
                                           . '<br><small>' . Html::encode(Yii::$app->formatter->asDatetime($model->created_at,
                                                    'php:H:i')) . '</small>';
                                },
                                'contentOptions' => ['class' => 'admin-course-created'],
                        ],
                        [
                                'label'          => '',
                                'format'         => 'raw',
                                'value'          => static function (Course $model) use (
                                        $viewIcon,
                                        $editIcon,
                                        $deleteIcon
                                ) {
                                    return Html::tag('span',
                                            Html::a($viewIcon, ['view', 'id' => $model->id], [
                                                    'title'      => Yii::t('app', 'View course'),
                                                    'aria-label' => Yii::t('app', 'View course'),
                                            ])
                                            . Html::a($editIcon, ['update', 'id' => $model->id], [
                                                    'title'      => Yii::t('app', 'Edit course'),
                                                    'aria-label' => Yii::t('app', 'Edit course'),
                                            ])
                                            . Html::a($deleteIcon, ['delete', 'id' => $model->id], [
                                                    'class'        => 'is-danger',
                                                    'title'        => Yii::t('app', 'Delete course'),
                                                    'aria-label'   => Yii::t('app', 'Delete course'),
                                                    'data-method'  => 'post',
                                                    'data-confirm' => Yii::t('app',
                                                            'Delete this course? This action cannot be undone.'),
                                            ]),
                                            ['class' => 'admin-course-actions']
                                    );
                                },
                                'contentOptions' => ['class' => 'admin-course-action-cell'],
                        ],
                ],
                'emptyText'        => Yii::t('app', 'No courses match your search.'),
                'emptyTextOptions' => ['class' => 'admin-course-empty'],
                'pager'            => [
                        'options'                       => ['class' => 'pagination admin-content-pagination'],
                        'linkContainerOptions'          => ['class' => 'page-item'],
                        'linkOptions'                   => ['class' => 'page-link'],
                        'prevPageLabel'                 => '‹',
                        'nextPageLabel'                 => '›',
                        'disabledListItemSubTagOptions' => ['tag' => 'span', 'class' => 'page-link'],
                ],
        ]) ?>
    </section>
    <?php Pjax::end() ?>

    <div class="admin-course-modal<?= $openCreateModal ? ' is-open' : '' ?>" data-course-modal
         aria-hidden="<?= $openCreateModal ? 'false' : 'true' ?>"<?= $openCreateModal ? '' : ' hidden' ?>>
        <button type="button" class="admin-course-modal-backdrop" data-course-modal-close
                aria-label="<?= Html::encode(Yii::t('app', 'Close create course dialog')) ?>"></button>
        <section class="admin-course-dialog" role="dialog" aria-modal="true" aria-labelledby="course-create-title">
            <header>
                <div><span><?= Html::encode(Yii::t('app', 'New course')) ?></span>
                    <h2 id="course-create-title"><?= Html::encode(Yii::t('app', 'Create course')) ?></h2></div>
                <button type="button" class="admin-course-modal-close" data-course-modal-close
                        aria-label="<?= Html::encode(Yii::t('app', 'Close create course dialog')) ?>">×
                </button>
            </header>
            <?php $form = ActiveForm::begin([
                    'id'          => 'course-create-form',
                    'action'      => ['index'],
                    'options'     => ['enctype' => 'multipart/form-data', 'data-course-create-form' => true],
                    'fieldConfig' => ['options'      => ['class' => 'admin-course-field'],
                                      'errorOptions' => ['class' => 'admin-course-error'],
                    ],
            ]); ?>
            <?= $form->field($createModel, 'title')->textInput(['maxlength'   => true,
                                                                'placeholder' => Yii::t('app',
                                                                        'For example: Conversational English'),
                                                                'autofocus'   => $openCreateModal,
            ])->label(Html::encode(Yii::t('app', 'Course name')) . ' <small>' . Html::encode(Yii::t('app',
                            '(required)')) . '</small>', ['encode' => false]) ?>
            <?= $form->field($createModel, 'description')->textarea(['rows'                    => 4,
                                                                     'maxlength'               => 300,
                                                                     'placeholder'             => Yii::t('app',
                                                                             'Short description of the course'),
                                                                     'data-course-description' => true,
            ])->label(Yii::t('app', 'Description')) ?>
            <div class="admin-course-character-count"><span data-course-description-count>0</span> /
                300 <?= Html::encode(Yii::t('app', 'characters')) ?></div>

            <fieldset class="admin-course-image-fieldset">
                <legend><?= Html::encode(Yii::t('app', 'Illustration')) ?> <small><?= Html::encode(Yii::t('app',
                                '(optional)')) ?></small></legend>
                <div class="admin-course-image-editor">
                    <div>
                        <div class="admin-course-image-tabs" role="tablist">
                            <button type="button" class="is-active" data-course-image-tab="url" role="tab"
                                    aria-selected="true"><?= Html::encode(Yii::t('app', 'Use URL')) ?></button>
                            <button type="button" data-course-image-tab="upload" role="tab"
                                    aria-selected="false"><?= Html::encode(Yii::t('app', 'Upload image')) ?></button>
                        </div>
                        <div data-course-image-panel="url">
                            <?= $form->field($createModel, 'image',
                                    ['template' => '{input}{error}'])->textInput(['maxlength'             => true,
                                                                                  'placeholder'           => 'https://…',
                                                                                  'data-course-image-url' => true,
                            ]) ?>
                            <p><?= Html::encode(Yii::t('app',
                                        'Paste an existing image URL. Leave blank if no image is needed.')) ?></p>
                        </div>
                        <div data-course-image-panel="upload" hidden>
                            <?= $form->field($createModel, 'image_upload',
                                    ['template' => '{input}{error}'])->fileInput(['accept'                   => 'image/png,image/jpeg,image/webp',
                                                                                  'data-course-image-upload' => true,
                            ]) ?>
                            <p><?= Html::encode(Yii::t('app', 'PNG, JPG or WebP, up to 5 MB.')) ?></p>
                        </div>
                    </div>
                    <div class="admin-course-image-preview" data-course-image-preview>
                        <span><?= Html::encode(Yii::t('app', 'New')) ?></span></div>
                </div>
            </fieldset>
            <footer>
                <?= Html::button(Yii::t('app', 'Cancel'),
                        ['type' => 'button', 'class' => 'admin-secondary-button', 'data-course-modal-close' => true]) ?>
                <?= Html::submitButton(Yii::t('app', 'Create course'), ['class' => 'admin-primary-button']) ?>
            </footer>
            <?php ActiveForm::end(); ?>
        </section>
    </div>
</div>

<?php if ($openCreateModal): ?>
    <?php $this->registerJs("document.body.classList.add('admin-modal-open');"); ?>
<?php endif; ?>

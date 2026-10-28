<?php

use common\models\Word;
use yii\helpers\Html;
use yii\widgets\ActiveForm;

/** @var yii\web\View $this */
/** @var common\models\Word $model */

$this->title                         = Yii::t('app', 'Edit vocabulary word #{id}', ['id' => $model->id]);
$this->params['topbarTitle']         = '';
$this->params['breadcrumbsInTopbar'] = true;
$this->params['breadcrumbs'][]       = ['label' => Yii::t('app', 'Vocabulary'), 'url' => ['index']];
$this->params['breadcrumbs'][]       = Yii::t('app', '#{id} · Edit', ['id' => $model->id]);
$imageUrl                            = $model->getImageUrl();
$hasErrors                           = $model->hasErrors();
$speaker                             = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 9v6h4l5 4V5L9 9H5Z"></path><path d="M17 9.5a4 4 0 0 1 0 5M19.5 7a7.5 7.5 0 0 1 0 10"></path></svg>';
?>
<div class="admin-word-editor" data-word-editor data-has-errors="<?= $hasErrors ? '1' : '0' ?>"
     data-clean-label="<?= Html::encode(Yii::t('app', 'No unsaved changes')) ?>"
     data-dirty-label="<?= Html::encode(Yii::t('app', 'Unsaved changes')) ?>">
    <header class="admin-word-editor-heading">
        <?= Html::a('‹ ' . Html::encode(Yii::t('app', 'Vocabulary list')), ['index'],
                ['class' => 'admin-course-back-link']) ?>
        <small><?= Html::encode(Yii::t('app', 'Legacy vocabulary')) ?></small>
        <h1><?= Html::encode($this->title) ?></h1>
        <p><?= Html::encode(Yii::t('app', 'Update the content, pronunciation, and illustration for “{word}”.',
                    ['word' => $model->word])) ?></p>
    </header>

    <?php $form = ActiveForm::begin([
            'id'          => 'word-update-form',
            'options'     => ['enctype' => 'multipart/form-data', 'data-word-editor-form' => true],
            'fieldConfig' => [
                    'options'      => ['class' => 'admin-course-field'],
                    'errorOptions' => ['class' => 'admin-course-error'],
                    'hintOptions'  => ['class' => 'admin-course-hint'],
            ],
    ]); ?>
    <div class="admin-word-editor-layout">
        <main class="admin-word-editor-main">
            <?= $form->errorSummary($model, ['class' => 'alert alert-danger admin-course-error-summary']) ?>
            <section class="admin-panel admin-word-editor-section">
                <header><h2><?= Html::encode(Yii::t('app', 'Word content')) ?></h2>
                    <p><?= Html::encode(Yii::t('app',
                                'The word or phrase, pronunciation, and Vietnamese meaning shown on learning cards.')) ?></p>
                </header>
                <div class="admin-word-editor-fields">
                    <?= $form->field($model, 'word')->textInput([
                            'maxlength'       => true,
                            'data-word-input' => true,
                    ])->label(Yii::t('app', 'Vocabulary word') . ' <b>*</b>', ['encode' => false]) ?>
                    <?= $form->field($model, 'phonetic')->textInput([
                            'maxlength'           => true,
                            'data-phonetic-input' => true,
                    ])->hint(Yii::t('app', 'Use International Phonetic Alphabet (IPA). Optional.')) ?>
                </div>
                <div class="admin-word-editor-textarea">
                    <?= $form->field($model, 'definition')->textarea([
                            'rows'                  => 5,
                            'maxlength'             => 500,
                            'data-definition-input' => true,
                    ])->label(Yii::t('app', 'Definition') . ' <b>*</b>', ['encode' => false]) ?>
                    <p><span data-word-count="definition">0</span> / 500 <?= Html::encode(Yii::t('app',
                                'characters')) ?></p>
                </div>
            </section>

            <section class="admin-panel admin-word-editor-section">
                <header><h2><?= Html::encode(Yii::t('app', 'Example')) ?></h2>
                    <p><?= Html::encode(Yii::t('app',
                                'An example sentence helps learners remember how the word is used. Optional.')) ?></p>
                </header>
                <div class="admin-word-editor-fields">
                    <div class="admin-word-editor-textarea"><?= $form->field($model, 'example')->textarea([
                                'rows'               => 5,
                                'maxlength'          => 300,
                                'data-example-input' => true,
                        ]) ?><p><span data-word-count="example">0</span> / 300 <?= Html::encode(Yii::t('app',
                                    'characters')) ?></p></div>
                    <div class="admin-word-editor-textarea"><?= $form->field($model,
                                'example_translation')->textarea(['rows' => 5, 'maxlength' => 300]) ?><p><span
                                    data-word-count="example_translation">0</span> / 300 <?= Html::encode(Yii::t('app',
                                    'characters')) ?></p></div>
                </div>
            </section>

            <section class="admin-panel admin-word-editor-section">
                <header><h2><?= Html::encode(Yii::t('app', 'Pronunciation')) ?></h2>
                    <p><?= Html::encode(Yii::t('app',
                                'Use automatic speech or provide a stable recorded-audio URL.')) ?></p></header>
                <div class="admin-word-tabs" role="tablist">
                    <label><?= Html::activeRadio($model, 'audio_mode', [
                                'value'           => 'speech',
                                'uncheck'         => null,
                                'label'           => false,
                                'data-audio-mode' => true,
                        ]) ?><span><?= Html::encode(Yii::t('app', 'Automatic voice')) ?></span></label>
                    <label><?= Html::activeRadio($model, 'audio_mode',
                                ['value' => 'url', 'uncheck' => null, 'label' => false, 'data-audio-mode' => true]) ?>
                        <span><?= Html::encode(Yii::t('app', 'Audio URL')) ?></span></label>
                </div>
                <div data-audio-panel="speech">
                    <strong class="admin-word-field-label"><?= Html::encode(Yii::t('app', 'Voice')) ?></strong>
                    <div class="admin-word-voice-options">
                        <?php foreach ([
                                               'en-US' => Yii::t('app', 'English — US (en-US)'),
                                               'en-GB' => Yii::t('app', 'English — UK (en-GB)'),
                                               'en-AU' => Yii::t('app', 'English — Australia (en-AU)'),
                                               'zh-CN' => Yii::t('app', 'Chinese (zh-CN)'),
                                       ] as $language => $label): ?>
                            <label><?= Html::activeRadio($model, 'speech_language', [
                                        'value'                => $language,
                                        'uncheck'              => null,
                                        'label'                => false,
                                        'data-speech-language' => true,
                                ]) ?><span><?= Html::encode($label) ?></span></label>
                        <?php endforeach; ?>
                    </div>
                    <p class="admin-course-hint"><?= Html::encode(Yii::t('app',
                                'Stored as {reference}. The learner’s browser reads the word aloud.',
                                ['reference' => Word::AUDIO_SPEECH_PREFIX . $model->speech_language])) ?></p>
                </div>
                <div data-audio-panel="url">
                    <?= $form->field($model, 'audio_url')->textInput([
                            'maxlength'      => true,
                            'placeholder'    => 'https://…',
                            'data-audio-url' => true,
                    ])->hint(Yii::t('app', 'Use an HTTPS URL that remains publicly accessible.')) ?>
                </div>
            </section>

            <section class="admin-panel admin-word-editor-section">
                <header><h2><?= Html::encode(Yii::t('app', 'Illustration')) ?></h2>
                    <p><?= Html::encode(Yii::t('app',
                                'Paste an existing image URL or upload one from your device. Optional.')) ?></p>
                </header>
                <div class="admin-word-image-row">
                    <div>
                        <div class="admin-course-image-tabs">
                            <button type="button" class="is-active"
                                    data-word-image-tab="url"><?= Html::encode(Yii::t('app', 'Use URL')) ?></button>
                            <button type="button" data-word-image-tab="upload"><?= Html::encode(Yii::t('app',
                                        'Upload image')) ?></button>
                        </div>
                        <div data-word-image-panel="url"><?= $form->field($model, 'image')->textInput([
                                    'maxlength'      => true,
                                    'value'          => $imageUrl,
                                    'placeholder'    => 'https://…',
                                    'data-image-url' => true,
                            ])->hint(Yii::t('app', 'For example: https://…/illustration.jpg')) ?></div>
                        <div data-word-image-panel="upload" hidden><?= $form->field($model, 'image_upload')->fileInput([
                                    'accept'            => 'image/png,image/jpeg,image/webp',
                                    'data-image-upload' => true,
                            ])->hint(Yii::t('app', 'PNG, JPG or WebP, up to 5 MB.')) ?></div>
                    </div>
                    <div class="admin-word-image-preview"
                         data-image-preview><?php if ($imageUrl !== ''): ?><?= Html::img($imageUrl, [
                                'alt'                => '',
                                'data-preview-image' => true,
                                'referrerpolicy'     => 'no-referrer',
                        ]) ?><?php else: ?><span aria-hidden="true">▧</span><?php endif; ?></div>
                </div>
            </section>
        </main>

        <aside class="admin-word-editor-sidebar">
            <section class="admin-panel admin-word-preview">
                <h2><?= Html::encode(Yii::t('app', 'Word card preview')) ?></h2>
                <article>
                    <div><h3 data-preview-word><?= Html::encode($model->word) ?></h3><?= Html::button($speaker, [
                                'type'                      => 'button',
                                'data-course-word-audio'    => $model->getRecordedAudioUrl(),
                                'data-course-word-text'     => $model->word,
                                'data-course-word-language' => $model->getSpeechLanguage(),
                                'data-preview-audio'        => true,
                                'aria-pressed'              => 'false',
                        ]) ?></div>
                    <small data-preview-phonetic><?= Html::encode($model->phonetic ?: '—') ?></small>
                    <p data-preview-definition><?= Html::encode($model->definition) ?></p>
                </article>
                <dl>
                    <div>
                        <dt>ID</dt>
                        <dd><?= (int)$model->id ?></dd>
                    </div>
                    <div>
                        <dt><?= Html::encode(Yii::t('app', 'Created At')) ?></dt>
                        <dd><?= Html::encode(Yii::$app->formatter->asDatetime($model->created_at,
                                    'php:d/m/Y · H:i')) ?></dd>
                    </div>
                    <div>
                        <dt><?= Html::encode(Yii::t('app', 'Last updated')) ?></dt>
                        <dd><?= Html::encode(Yii::$app->formatter->asDatetime($model->updated_at,
                                    'php:d/m/Y · H:i')) ?></dd>
                    </div>
                </dl>
            </section>
            <section class="admin-panel admin-course-editor-actions admin-word-editor-actions"><p><i></i><span
                            data-word-editor-status><?= Html::encode($hasErrors ? Yii::t('app',
                                'Review the highlighted fields') : Yii::t('app', 'No unsaved changes')) ?></span>
                </p><?= Html::submitButton('✓ ' . Yii::t('app', 'Save changes'), [
                        'class'                   => 'admin-primary-button',
                        'disabled'                => !$hasErrors,
                        'data-word-editor-submit' => true,
                ]) ?><?= Html::a(Yii::t('app', 'Back to list'), ['index'], ['class' => 'admin-secondary-button']) ?>
            </section>
        </aside>
    </div>
    <?php ActiveForm::end(); ?>
</div>

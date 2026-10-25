<?php

/** @var yii\web\View $this */
/** @var common\models\SkillActivity $activity */
/** @var array $activityView */
/** @var common\models\Course $course */
/** @var string $level */
/** @var array $navigation */
/** @var array|null $latestAttempt */
/** @var array $topicOptions */
/** @var string $selectedTopic */
/** @var frontend\models\form\ListeningAttemptForm $attemptModel */
/** @var frontend\models\form\ListeningGenerationForm $generationModel */

use yii\helpers\Html;
use yii\helpers\Url;
use yii\widgets\ActiveForm;
?>

<div class="listening-practice-layout">
    <div class="listening-practice-main">
        <section class="listening-player-card">
            <div class="listening-player-visual" aria-hidden="true">
                <span class="material-symbols-outlined notranslate" translate="no">graphic_eq</span>
                <div class="listening-wave">
                    <?php for ($bar = 0; $bar < 8; $bar++): ?>
                        <span></span>
                    <?php endfor; ?>
                </div>
            </div>
            <div class="listening-player-content">
                <div class="practice-panel-badges">
                    <span class="practice-panel-badge is-skill"><?= Html::encode(Yii::t('app', 'Listening')) ?></span>
                    <?php if ($activityView['topicLabel'] !== ''): ?>
                        <span class="practice-panel-badge"><?= Html::encode(Yii::t('app', 'Topic')) ?>: <?= Html::encode($activityView['topicLabel']) ?></span>
                    <?php endif; ?>
                </div>
                <h1 class="practice-panel-title"><?= Html::encode($activityView['title']) ?></h1>
                <p id="listening-player-status">
                    <?= Html::encode(Yii::t('app', 'The transcript stays hidden until you submit your answers.')) ?>
                </p>
                <div class="listening-player-controls">
                    <button type="button" id="listening-play-button" class="listening-play-button">
                        <span class="material-symbols-outlined notranslate" translate="no">play_arrow</span>
                        <span><?= Html::encode(Yii::t('app', 'Play audio')) ?></span>
                    </button>
                    <button type="button" id="listening-stop-button" class="listening-stop-button" disabled>
                        <span class="material-symbols-outlined notranslate" translate="no">stop</span>
                        <span><?= Html::encode(Yii::t('app', 'Stop')) ?></span>
                    </button>
                    <label class="listening-rate-control" for="listening-rate-select">
                        <span><?= Html::encode(Yii::t('app', 'Speed')) ?></span>
                        <select id="listening-rate-select">
                            <?php foreach ([0.75, 1.0, 1.25] as $speechRate): ?>
                                <option
                                    value="<?= Html::encode((string)$speechRate) ?>"
                                    <?= abs((float)$attemptModel->playback_rate - $speechRate) < 0.01 ? 'selected' : '' ?>
                                ><?= Html::encode((string)$speechRate) ?>×</option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <span class="listening-play-count">
                        <?= Html::encode(Yii::t('app', 'Played')) ?>:
                        <strong id="listening-play-count-label">0</strong>
                    </span>
                </div>
                <audio id="listening-audio-player" preload="none" hidden></audio>
            </div>
        </section>

        <?php ActiveForm::begin([
            'id'     => 'listening-attempt-form',
            'action' => ['/practice/ajax-evaluate-listening'],
            'method' => 'post',
            'enableClientValidation' => false,
            'options' => [
                'class'                    => 'listening-question-form',
                'data-evaluate-url'        => Url::to(['/practice/ajax-evaluate-listening']),
                'data-speech-url'          => Url::to(['/practice/ajax-listening-speech']),
                'data-required-message'    => Yii::t('app', 'Listen to the audio and complete every answer before submitting.'),
                'data-audio-error-message' => Yii::t('app', 'Unable to load the listening audio. Please try again.'),
                'data-error-message'       => Yii::t('app', 'Unable to evaluate the listening activity. Please try again.'),
                'data-unsupported-message' => Yii::t('app', 'Your browser does not support audio playback. Please use a current version of Chrome, Safari, or Edge.'),
                'data-loading-message'     => Yii::t('app', 'Preparing the listening audio...'),
                'data-audio-ready-message' => Yii::t('app', 'The audio is ready. Press play when you are ready.'),
                'data-playing-message'     => Yii::t('app', 'Audio is playing. Listen for the key details.'),
                'data-ready-message'       => Yii::t('app', 'Playback finished. You can replay it or submit your answers.'),
                'data-replay-label'        => Yii::t('app', 'Replay audio'),
            ],
        ]); ?>
            <?= Html::activeHiddenInput($attemptModel, 'course_id', ['id' => 'listening-course-id']) ?>
            <?= Html::activeHiddenInput($attemptModel, 'activity_id', ['id' => 'listening-activity-id']) ?>
            <?= Html::activeHiddenInput($attemptModel, 'play_count', ['id' => 'listening-play-count']) ?>
            <?= Html::activeHiddenInput($attemptModel, 'playback_rate', ['id' => 'listening-playback-rate']) ?>
            <?= Html::activeHiddenInput($attemptModel, 'duration_seconds', ['id' => 'listening-duration-seconds']) ?>

            <div class="reading-question-heading">
                <div>
                    <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Listening comprehension')) ?></span>
                    <h3><?= Html::encode(Yii::t('app', 'Choose the best answer')) ?></h3>
                </div>
                <span><?= (int)$activityView['questionCount'] ?> <?= Html::encode(Yii::t('app', 'questions')) ?></span>
            </div>

            <div class="reading-question-list">
                <?php foreach ($activityView['questions'] as $questionIndex => $question): ?>
                    <fieldset class="reading-question listening-question" data-question-id="<?= Html::encode($question['id']) ?>">
                        <legend>
                            <span><?= (int)$questionIndex + 1 ?></span>
                            <?= Html::encode($question['prompt']) ?>
                        </legend>
                        <div class="reading-options">
                            <?php foreach ($question['options'] as $optionIndex => $option): ?>
                                <?php $inputId = 'listening-' . (int)$questionIndex . '-' . (int)$optionIndex; ?>
                                <label class="reading-option" for="<?= Html::encode($inputId) ?>">
                                    <?= Html::radio(
                                        'answers[' . $question['id'] . ']',
                                        false,
                                        [
                                            'id'    => $inputId,
                                            'value' => $option,
                                        ]
                                    ) ?>
                                    <span><?= Html::encode($option) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                <?php endforeach; ?>
            </div>

            <section class="listening-dictation-card">
                <div class="listening-dictation-heading">
                    <div>
                        <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Dictation')) ?></span>
                        <h3><?= Html::encode(Yii::t('app', 'Write exactly what you hear')) ?></h3>
                    </div>
                    <span class="material-symbols-outlined notranslate" translate="no">hearing</span>
                </div>
                <?= Html::activeTextarea($attemptModel, 'dictation', [
                    'id'          => 'listening-dictation',
                    'rows'        => 4,
                    'maxlength'   => 3000,
                    'placeholder' => Yii::t('app', 'Type the spoken English here...'),
                    'aria-label'  => Yii::t('app', 'Listening dictation'),
                ]) ?>
                <p><?= Html::encode(Yii::t('app', 'Punctuation and capitalization do not reduce the word accuracy score.')) ?></p>
            </section>

            <div id="listening-form-error" class="reading-form-error" role="alert" hidden></div>
            <div class="reading-submit-row">
                <span class="reading-submit-hint">
                    <span class="material-symbols-outlined notranslate" translate="no">verified_user</span>
                    <?= Html::encode(Yii::t('app', 'The transcript is not displayed and answer keys stay on the server until submission.')) ?>
                </span>
                <button type="submit" class="reading-submit-button">
                    <span class="material-symbols-outlined notranslate" translate="no">task_alt</span>
                    <span><?= Html::encode(Yii::t('app', 'Check listening')) ?></span>
                </button>
            </div>
        <?php ActiveForm::end(); ?>

        <div id="listening-result" class="reading-result-container" aria-live="polite">
            <?php if ($latestAttempt !== null): ?>
                <?= $this->render('_listening_result', ['result' => $latestAttempt]) ?>
            <?php endif; ?>
        </div>
    </div>

    <aside class="reading-practice-sidebar">
        <?php if ($topicOptions): ?>
            <section class="reading-topic-card">
                <?= Html::beginForm(['/practice/skill'], 'get', ['class' => 'reading-topic-form']) ?>
                    <?= Html::hiddenInput('course_id', (int)$course->id) ?>
                    <?= Html::hiddenInput('skill', 'listening') ?>
                    <?= Html::hiddenInput('level', $level) ?>
                    <label for="listening-topic-filter" class="reading-section-label">
                        <?= Html::encode(Yii::t('app', 'Filter by topic')) ?>
                    </label>
                    <?= Html::dropDownList(
                        'topic',
                        $selectedTopic,
                        ['' => Yii::t('app', 'All topics')] + $topicOptions,
                        [
                            'id'    => 'listening-topic-filter',
                            'class' => 'js-auto-submit',
                        ]
                    ) ?>
                <?= Html::endForm() ?>
            </section>
        <?php endif; ?>

        <section class="reading-navigation-card">
            <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Activity navigation')) ?></span>
            <strong>
                <?= Html::encode(Yii::t('app', 'Activity {position} of {total}', [
                    'position' => $navigation['position'],
                    'total'    => $navigation['total'],
                ])) ?>
            </strong>
            <div class="reading-navigation-actions">
                <?php if ($navigation['previousRoute'] !== null): ?>
                    <a href="<?= Url::to($navigation['previousRoute']) ?>" class="reading-nav-button">
                        <span class="material-symbols-outlined notranslate" translate="no">arrow_back</span>
                        <?= Html::encode(Yii::t('app', 'Previous')) ?>
                    </a>
                <?php else: ?>
                    <span class="reading-nav-button is-disabled">
                        <span class="material-symbols-outlined notranslate" translate="no">arrow_back</span>
                        <?= Html::encode(Yii::t('app', 'Previous')) ?>
                    </span>
                <?php endif; ?>

                <?php if ($navigation['nextRoute'] !== null): ?>
                    <a href="<?= Url::to($navigation['nextRoute']) ?>" class="reading-nav-button">
                        <?= Html::encode(Yii::t('app', 'Next')) ?>
                        <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
                    </a>
                <?php else: ?>
                    <span class="reading-nav-button is-disabled">
                        <?= Html::encode(Yii::t('app', 'Next')) ?>
                        <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
                    </span>
                <?php endif; ?>
            </div>
        </section>

        <section class="reading-generate-card listening-generate-card">
            <span class="material-symbols-outlined notranslate" translate="no">auto_awesome</span>
            <div>
                <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'New AI activity')) ?></span>
                <h3><?= Html::encode(Yii::t('app', 'Listen to another topic')) ?></h3>
                <p><?= Html::encode(Yii::t('app', 'Gemini creates a new transcript and comprehension questions for this level.')) ?></p>
            </div>

            <?php $generationForm = ActiveForm::begin([
                'action' => ['/practice/generate-listening'],
                'method' => 'post',
                'options' => ['class' => 'reading-generate-form'],
            ]); ?>
                <?= Html::activeHiddenInput($generationModel, 'course_id') ?>
                <?= Html::activeHiddenInput($generationModel, 'level') ?>
                <?= $generationForm->field($generationModel, 'topic', [
                    'options' => ['class' => 'reading-topic-field'],
                ])->textInput([
                    'placeholder' => Yii::t('app', 'Example: ordering food, travel, work'),
                    'aria-label'  => Yii::t('app', 'Listening topic'),
                ])->label(false) ?>
                <button type="submit">
                    <span class="material-symbols-outlined notranslate" translate="no">add_circle</span>
                    <?= Html::encode(Yii::t('app', 'Generate activity')) ?>
                </button>
            <?php ActiveForm::end(); ?>
        </section>
    </aside>
</div>

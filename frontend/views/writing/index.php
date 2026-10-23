<?php

/** @var yii\web\View $this */
/** @var common\models\Course $course */
/** @var common\models\Word[] $words */
/** @var array $exerciseMetadata */
/** @var int[] $levelCounts */
/** @var int[] $completedWordIds */
/** @var int $initialIndex */
/** @var int $attemptCount */

use frontend\assets\AppAsset;
use kartik\select2\Select2;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
use yii\web\View;

$this->title = Yii::t('app', 'Writing practice: {course}', ['course' => $course->localizedTitle]);

$exercises = array_map(static function ($word) use ($exerciseMetadata) {
    $metadata = $exerciseMetadata[(int)$word->id];

    return [
        'id'            => (int)$word->id,
        'prompt'        => (string)$word->example_translation,
        'keyword'       => (string)$word->word,
        'phonetic'      => (string)$word->phonetic,
        'level'         => $metadata['level'],
        'frequencyRank' => $metadata['frequencyRank'],
    ];
}, $words);

$levelLabels = [
    'A1' => Yii::t('app', 'A1 · Top 500 most common'),
    'A2' => Yii::t('app', 'A2 · Top 1,000 most common'),
    'B1' => Yii::t('app', 'B1 · Top 2,000 most common'),
    'B2' => Yii::t('app', 'B2 · Top 3,000 most common'),
    'C1' => Yii::t('app', 'C1 · Top 4,000 most common'),
    'C2' => Yii::t('app', 'C2 · Advanced and specialized'),
];
$levelOptions = [
    'all' => Yii::t('app', 'All levels ({count})', ['count' => count($words)]),
];
foreach ($levelLabels as $level => $label) {
    if (!empty($levelCounts[$level])) {
        $levelOptions[$level] = $label . ' (' . $levelCounts[$level] . ')';
    }
}

$clientConfig = [
    'exercises'        => $exercises,
    'completedWordIds' => $completedWordIds,
    'initialIndex'     => $initialIndex,
    'courseId'         => (int)$course->id,
    'evaluateUrl'      => Url::to(['/writing/ajax-evaluate']),
    'saveProgressUrl'  => Url::to(['/writing/ajax-save-progress']),
    'csrfParam'        => Yii::$app->request->csrfParam,
    'csrfToken'        => Yii::$app->request->csrfToken,
    'i18n'             => [
        'empty'              => Yii::t('app', 'Please write your English sentence before submitting.'),
        'error'              => Yii::t('app', 'Unable to evaluate your answer. Please try again.'),
        'loading'            => Yii::t('app', 'Evaluating...'),
        'evaluate'           => Yii::t('app', 'Evaluate'),
        'perfectDescription' => Yii::t('app', 'Excellent work — your sentence is accurate and natural.'),
        'goodDescription'    => Yii::t('app', 'Good job. A few small changes will make the sentence stronger.'),
        'retryDescription'   => Yii::t('app', 'Review the suggestions below, then try the sentence once more.'),
        'frequencyRank'      => Yii::t('app', 'Spoken frequency rank #{rank}'),
        'advancedWord'       => Yii::t('app', 'Advanced or specialized word'),
    ],
];
$this->registerJsFile(Url::to('@web/js/writing-practice.js'), [
    'depends'  => [AppAsset::class],
    'position' => View::POS_END,
]);
?>

<main class="writing-page py-6 md:py-8" id="writing-practice"
      data-config="<?= Html::encode(Json::encode($clientConfig)) ?>">
    <div class="writing-shell mx-auto px-4 md:px-gutter">
        <div class="writing-intro flex flex-col gap-5 md:flex-row md:items-center md:justify-between mb-6">
            <div class="writing-intro-copy">
                <a href="<?= Url::to(['/course/index']) ?>" class="writing-link inline-flex items-center gap-1 text-sm font-bold text-text-muted hover:text-primary mb-3">
                    <span class="material-symbols-outlined notranslate text-lg" translate="no">arrow_back</span>
                    <?= Html::encode(Yii::t('app', 'Back to courses')) ?>
                </a>
                <div class="flex items-center gap-3 mb-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-primary-container/60 text-on-primary-container px-3 py-1 text-xs font-bold uppercase tracking-wider">
                        <span class="material-symbols-outlined notranslate text-base" translate="no">edit_note</span>
                        <?= Html::encode(Yii::t('app', 'Writing')) ?>
                    </span>
                    <span class="text-sm font-semibold text-text-muted"><?= Html::encode($course->localizedTitle) ?></span>
                </div>
                <h1 class="font-headline-lg text-headline-lg text-on-surface tracking-tight"><?= Html::encode(Yii::t('app', 'Write better English, one sentence at a time')) ?></h1>
                <p class="text-text-muted mt-2 max-w-2xl"><?= Html::encode(Yii::t('app', 'Translate the Vietnamese sentence into English, then review your strengths and areas to improve.')) ?></p>
            </div>

            <?php if ($words): ?>
                <div class="flex flex-col sm:flex-row gap-3 md:items-stretch">
                    <div class="writing-level-filter bg-white border border-border-soft rounded-2xl p-4 min-w-[280px] writing-card">
                        <label for="writingLevel" class="block text-xs font-extrabold uppercase tracking-wider text-text-muted mb-2"><?= Html::encode(Yii::t('app', 'Practice level')) ?></label>
                        <?= Select2::widget([
                            'name'          => 'writing_level',
                            'id'            => 'writingLevel',
                            'value'         => 'all',
                            'data'          => $levelOptions,
                            'options'       => [
                                'aria-label' => Yii::t('app', 'Practice level'),
                            ],
                            'pluginOptions' => [
                                'allowClear'              => false,
                                'minimumResultsForSearch' => -1,
                                'width'                   => '100%',
                            ],
                        ]) ?>
                        <p class="text-xs text-text-muted mt-2 mb-0"><?= Html::encode(Yii::t('app', 'Levels are grouped by spoken-English frequency.')) ?></p>
                    </div>
                    <div class="bg-white border border-border-soft rounded-2xl p-4 min-w-[230px] writing-card">
                        <div class="flex justify-between text-sm font-bold mb-2">
                            <span class="text-text-muted"><?= Html::encode(Yii::t('app', 'Completed')) ?></span>
                            <span id="completedText" class="text-primary"><?= count($completedWordIds) ?> / <?= count($words) ?></span>
                        </div>
                        <progress id="completedBar" class="writing-progress block w-full h-2 rounded-full overflow-hidden" max="<?= count($words) ?>" value="<?= min(count($completedWordIds), count($words)) ?>"></progress>
                        <p class="text-xs text-text-muted mt-2 mb-0"><?= Html::encode(Yii::t('app', '{count} writing attempts saved', ['count' => $attemptCount])) ?></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!$words): ?>
            <section class="bg-white rounded-3xl border border-border-soft p-10 text-center writing-card">
                <div class="w-16 h-16 rounded-2xl bg-primary-container/50 text-primary mx-auto flex items-center justify-center mb-5">
                    <span class="material-symbols-outlined notranslate text-4xl" translate="no">edit_off</span>
                </div>
                <h2 class="text-2xl font-bold text-on-surface mb-2"><?= Html::encode(Yii::t('app', 'No writing exercises yet')) ?></h2>
                <p class="text-text-muted mb-6"><?= Html::encode(Yii::t('app', 'This course needs example sentences and Vietnamese translations before writing practice can begin.')) ?></p>
                <a href="<?= Url::to(['/course/index']) ?>" class="writing-link inline-flex items-center gap-2 bg-primary text-on-primary px-6 py-3 rounded-xl font-bold">
                    <?= Html::encode(Yii::t('app', 'Choose another course')) ?>
                </a>
            </section>
        <?php else: ?>
            <div class="writing-workspace grid grid-cols-1 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)] gap-6 items-start">
                <section class="writing-prompt-card bg-white rounded-3xl border border-border-soft overflow-hidden writing-card">
                    <div class="p-6 md:p-8">
                        <div class="flex items-center justify-between mb-8">
                            <span class="text-xs font-bold uppercase tracking-[.15em] text-text-muted"><?= Html::encode(Yii::t('app', 'Translate into English')) ?></span>
                            <div class="writing-exercise-pagination inline-flex items-center rounded-full bg-surface-container text-text-main">
                                <button id="previousExercise" type="button" class="writing-pagination-button inline-flex items-center justify-center" title="<?= Html::encode(Yii::t('app', 'Previous sentence')) ?>" aria-label="<?= Html::encode(Yii::t('app', 'Previous sentence')) ?>">
                                    <span class="material-symbols-outlined notranslate" translate="no">chevron_left</span>
                                </button>
                                <span id="positionText" class="px-2 text-sm font-bold"></span>
                                <button id="browseNextExercise" type="button" class="writing-pagination-button inline-flex items-center justify-center" title="<?= Html::encode(Yii::t('app', 'Next sentence')) ?>" aria-label="<?= Html::encode(Yii::t('app', 'Next sentence')) ?>">
                                    <span class="material-symbols-outlined notranslate" translate="no">chevron_right</span>
                                </button>
                            </div>
                        </div>

                        <blockquote id="promptText" class="font-headline-md text-[24px] md:text-[28px] leading-relaxed font-semibold text-on-surface m-0"></blockquote>

                        <div class="mt-8 pt-6 border-t border-border-soft">
                            <p class="text-xs font-bold uppercase tracking-wider text-text-muted mb-3"><?= Html::encode(Yii::t('app', 'Suggested vocabulary')) ?></p>
                            <div class="inline-flex items-center gap-3 rounded-xl bg-primary-container/35 border border-primary-container px-4 py-3">
                                <span class="material-symbols-outlined notranslate text-primary" translate="no">lightbulb</span>
                                <div>
                                    <strong id="keywordText" class="block text-on-surface"></strong>
                                    <span id="phoneticText" class="text-sm text-text-muted"></span>
                                    <span id="levelText" class="block text-xs font-bold text-primary mt-1"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="writing-answer-column">
                    <div class="writing-answer-card bg-white rounded-3xl border border-border-soft p-6 md:p-8 writing-card">
                        <label for="writingAnswer" class="flex items-center justify-between gap-3 font-bold text-on-surface mb-3">
                            <span><?= Html::encode(Yii::t('app', 'Your English sentence')) ?></span>
                            <span id="characterCount" class="text-xs font-medium text-text-muted">0 / 2000</span>
                        </label>
                        <textarea id="writingAnswer" maxlength="2000" class="writing-textarea w-full rounded-2xl border border-border-soft bg-surface-container-lowest px-5 py-4 text-lg leading-relaxed outline-none transition" placeholder="<?= Html::encode(Yii::t('app', 'Write your translation here...')) ?>"></textarea>
                        <p id="formError" class="hidden text-sm font-semibold text-red-600 mt-2 mb-0" role="alert"></p>

                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mt-5">
                            <p class="text-sm text-text-muted m-0 flex items-center gap-1.5">
                                <span class="material-symbols-outlined notranslate text-lg" translate="no">keyboard_return</span>
                                <?= Html::encode(Yii::t('app', 'Press Enter to submit')) ?>
                            </p>
                            <button id="submitAnswer" type="button" class="inline-flex justify-center items-center gap-2 rounded-xl bg-on-surface text-white px-6 py-3 font-bold hover:opacity-90 active:scale-95 transition disabled:opacity-50 disabled:cursor-not-allowed">
                                <span class="material-symbols-outlined notranslate" translate="no">send</span>
                                <span><?= Html::encode(Yii::t('app', 'Evaluate')) ?></span>
                            </button>
                        </div>
                    </div>
                </section>

                    <section id="feedbackPanel" class="writing-feedback-card hidden bg-white rounded-3xl border border-border-soft overflow-hidden writing-card">
                        <div id="feedbackHeader" class="p-6 md:p-7 flex items-center gap-4 border-b border-border-soft">
                            <div id="scoreRing" class="score-ring score-0 w-16 h-16 rounded-full p-[6px] shrink-0">
                                <div class="w-full h-full rounded-full bg-white flex items-center justify-center">
                                    <strong id="scoreText" class="text-lg text-on-surface">0</strong>
                                </div>
                            </div>
                            <div>
                                <p id="statusLabel" class="text-xl font-extrabold text-on-surface mb-1"></p>
                                <p id="statusDescription" class="text-sm text-text-muted m-0"></p>
                            </div>
                        </div>

                        <div class="writing-feedback-body p-6 md:p-7">
                            <div class="writing-feedback-content space-y-7">
                                <div>
                                    <h3 class="flex items-center gap-2 text-sm font-extrabold uppercase tracking-wider text-emerald-700 mb-3">
                                        <span class="material-symbols-outlined notranslate text-xl" translate="no">check_circle</span>
                                        <?= Html::encode(Yii::t('app', 'Strengths')) ?>
                                    </h3>
                                    <ul id="strengthList" class="space-y-3 m-0 p-0 list-none"></ul>
                                </div>

                                <div id="improvementSection">
                                    <h3 class="flex items-center gap-2 text-sm font-extrabold uppercase tracking-wider text-amber-700 mb-3">
                                        <span class="material-symbols-outlined notranslate text-xl" translate="no">trending_up</span>
                                        <?= Html::encode(Yii::t('app', 'Needs improvement')) ?>
                                    </h3>
                                    <ul id="improvementList" class="space-y-3 m-0 p-0 list-none"></ul>
                                </div>

                            </div>

                            <div class="writing-feedback-actions flex flex-col-reverse sm:flex-row sm:justify-end gap-3 mt-6">
                                <button id="retryAnswer" type="button" class="inline-flex justify-center items-center gap-2 rounded-xl border border-border-soft bg-white text-on-surface px-5 py-3 font-bold hover:bg-surface-container transition">
                                    <span class="material-symbols-outlined notranslate" translate="no">replay</span>
                                    <?= Html::encode(Yii::t('app', 'Try again')) ?>
                                </button>
                                <button id="nextExercise" type="button" class="inline-flex justify-center items-center gap-2 rounded-xl bg-primary-container text-on-primary-container px-5 py-3 font-bold hover:brightness-95 active:scale-95 transition">
                                    <?= Html::encode(Yii::t('app', 'Next sentence')) ?>
                                    <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
                                </button>
                            </div>
                        </div>
                    </section>

                    <section id="finishPanel" class="writing-finish-card hidden bg-white rounded-3xl border border-border-soft p-8 text-center writing-card feedback-enter">
                        <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-4">
                            <span class="material-symbols-outlined notranslate text-4xl" translate="no">verified</span>
                        </div>
                        <h2 class="text-2xl font-extrabold text-on-surface mb-2"><?= Html::encode(Yii::t('app', 'Writing practice complete!')) ?></h2>
                        <p class="text-text-muted mb-6"><?= Html::encode(Yii::t('app', 'You reached the end of this set. You can revisit any sentence to improve your score.')) ?></p>
                        <button id="restartExercises" type="button" class="inline-flex items-center gap-2 rounded-xl bg-primary text-on-primary px-6 py-3 font-bold">
                            <span class="material-symbols-outlined notranslate" translate="no">restart_alt</span>
                            <?= Html::encode(Yii::t('app', 'Practice again')) ?>
                        </button>
                    </section>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php

/** @var yii\web\View $this */
/** @var array $personalization */
/** @var common\models\Course $selectedCourse */
/** @var string $selectedLevel */

/** @var array $levelOptions */

use yii\helpers\Html;
use yii\helpers\Url;

$summary               = $personalization['summary'];
$profiles              = $personalization['profiles'];
$reviewItems           = $personalization['reviewItems'];
$frequentErrors        = $personalization['frequentErrors'];
$reviewFocusBySourceId = [];
foreach ($frequentErrors as $frequentError) {
    $reviewFocusBySourceId[$frequentError['id']] = $frequentError['sampleText'];
}
$renderErrorMessage = static function ($message, $sampleText) {
    $message    = (string)$message;
    $sampleText = trim((string)$sampleText);
    if ($sampleText === '') {
        return Html::encode($message);
    }
    $offset = mb_stripos($message, $sampleText, 0, 'UTF-8');
    if ($offset === false) {
        return Html::encode($message);
    }
    $length = mb_strlen($sampleText, 'UTF-8');
    return Html::encode(mb_substr($message, 0, $offset, 'UTF-8'))
           . Html::tag(
                    'mark',
                    Html::encode(mb_substr($message, $offset, $length, 'UTF-8')),
                    ['class' => 'learner-error-highlight']
            )
           . Html::encode(mb_substr($message, $offset + $length, null, 'UTF-8'));
};
?>

<section class="learner-dashboard" id="learner-dashboard" aria-busy="false">
    <div class="learner-dashboard-loading" aria-hidden="true">
        <span class="learner-dashboard-spinner"></span>
        <?= Html::encode(Yii::t('app', 'Loading your learning insights…')) ?>
    </div>

    <?php if (!empty($personalization['errorMessage'])): ?>
        <div class="learner-dashboard-state learner-dashboard-state--error" role="alert">
            <span class="material-symbols-outlined notranslate" translate="no">cloud_off</span>
            <div>
                <strong><?= Html::encode(Yii::t('app', 'Insights are temporarily unavailable')) ?></strong>
                <p><?= Html::encode($personalization['errorMessage']) ?></p>
            </div>
        </div>
    <?php else: ?>
        <div class="learner-dashboard-heading">
            <div>
                <p class="practice-section-eyebrow"><?= Html::encode(Yii::t('app', 'Your learning dashboard')) ?></p>
                <h2><?= Html::encode(Yii::t('app', 'A balanced plan, built from your attempts')) ?></h2>
            </div>
            <div class="learner-dashboard-actions">
                <?= Html::beginForm(['/site/index'], 'get', ['class' => 'learner-level-form']) ?>
                <?= Html::hiddenInput('course_id', (int)$selectedCourse->id) ?>
                <label for="learner-dashboard-level"><?= Html::encode(Yii::t('app', 'Current level')) ?></label>
                <?= Html::dropDownList(
                        'level',
                        $selectedLevel,
                        $levelOptions,
                        [
                                'id'    => 'learner-dashboard-level',
                                'class' => 'learner-level-select js-auto-submit',
                        ]
                ) ?>
                <?= Html::endForm() ?>
                <a class="learner-history-link" href="<?= Url::to([
                        '/practice/history',
                        'course_id' => (int)$selectedCourse->id,
                        'level'     => $selectedLevel,
                ]) ?>">
                    <?= Html::encode(Yii::t('app', 'View attempt history')) ?>
                    <span class="material-symbols-outlined notranslate" translate="no">history</span>
                </a>
            </div>
        </div>

        <div class="learner-summary-grid">
            <div class="learner-summary-card">
                <span><?= Html::encode(Yii::t('app', 'Attempts')) ?></span>
                <strong><?= (int)$summary['attemptCount'] ?></strong>
            </div>
            <div class="learner-summary-card">
                <span><?= Html::encode(Yii::t('app', 'Completed')) ?></span>
                <strong><?= (int)$summary['completedCount'] ?></strong>
            </div>
            <div class="learner-summary-card">
                <span><?= Html::encode(Yii::t('app', 'Average score')) ?></span>
                <strong><?= $summary['averageScore'] === null ? '—' : (int)$summary['averageScore'] ?></strong>
            </div>
            <div class="learner-summary-card">
                <span><?= Html::encode(Yii::t('app', 'Practice days')) ?></span>
                <strong><?= (int)$summary['practiceDays'] ?></strong>
            </div>
        </div>

        <div class="learner-insight-grid">
            <section class="learner-insight-panel">
                <div class="learner-panel-heading">
                    <div>
                        <span><?= Html::encode(Yii::t('app', 'Skill profile')) ?></span>
                        <h3><?= Html::encode(Yii::t('app', 'Strengths and focus areas')) ?></h3>
                    </div>
                </div>
                <?php if (!$profiles): ?>
                    <div class="learner-dashboard-state learner-dashboard-state--empty">
                        <span class="material-symbols-outlined notranslate" translate="no">query_stats</span>
                        <p><?= Html::encode(Yii::t('app',
                                    'Complete your first activity to unlock skill insights.')) ?></p>
                    </div>
                <?php else: ?>
                    <div class="learner-profile-list">
                        <?php foreach ($profiles as $profile): ?>
                            <article class="learner-profile-row is-<?= Html::encode($profile['state']) ?>"
                                     data-profile-skill="<?= Html::encode($profile['skill']) ?>">
                                <div class="learner-profile-label">
                                    <strong><?= Html::encode($profile['skillLabel']) ?></strong>
                                    <span><?= Html::encode($profile['level']) ?> · <?= Html::encode($profile['stateLabel']) ?></span>
                                </div>
                                <div class="learner-profile-score">
                                    <strong><?= $profile['averageScore'] === null ? '—' : (int)$profile['averageScore'] ?></strong>
                                    <span>/100</span>
                                </div>
                                <progress class="learner-profile-bar" max="100"
                                          value="<?= max(0, min(100, (int)($profile['averageScore'] ?? 0))) ?>"
                                          aria-label="<?= Html::encode(Yii::t('app', 'Average score')) ?>"></progress>
                                <div class="learner-profile-meta">
                                    <?= Html::encode(Yii::t('app', '{count} attempt(s)',
                                            ['count' => $profile['attemptCount']])) ?>
                                    <?php if ($profile['trend'] !== null && abs($profile['trend']) >= 0.5): ?>
                                        <span class="learner-trend <?= $profile['trend'] > 0 ? 'is-up' : 'is-down' ?>">
                                            <?= $profile['trend'] > 0 ? '↑' : '↓' ?> <?= abs((int)round($profile['trend'])) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section class="learner-insight-panel">
                <div class="learner-panel-heading">
                    <div>
                        <span><?= Html::encode(Yii::t('app', 'Review queue')) ?></span>
                        <h3><?= Html::encode(Yii::t('app', 'Priority practice')) ?></h3>
                    </div>
                    <span class="learner-count-badge"><?= count($reviewItems) ?></span>
                </div>
                <?php if (!$reviewItems): ?>
                    <div class="learner-dashboard-state learner-dashboard-state--empty">
                        <span class="material-symbols-outlined notranslate" translate="no">task_alt</span>
                        <p><?= Html::encode(Yii::t('app',
                                    'Nothing is due. Keep practicing to build a personalized queue.')) ?></p>
                    </div>
                <?php else: ?>
                    <div class="learner-review-list">
                        <?php foreach ($reviewItems as $item): ?>
                            <article class="learner-review-item" data-review-item="<?= (int)$item->id ?>">
                                <div>
                                    <span class="learner-priority"><?= Html::encode(Yii::t('app', 'Priority {priority}',
                                                ['priority' => (int)$item->priority])) ?></span>
                                    <h4><?= Html::encode($item->title) ?></h4>
                                    <p><?= $renderErrorMessage(
                                                $item->reason,
                                                $item->source_type === 'learner_error'
                                                        ? ($reviewFocusBySourceId[(int)$item->source_id] ?? '')
                                                        : ''
                                        ) ?></p>
                                </div>
                                <div class="learner-review-actions">
                                    <a href="<?= Url::to([
                                            '/practice/skill',
                                            'course_id'   => (int)$item->course_id,
                                            'skill'       => $item->skill,
                                            'level'       => $item->level,
                                            'activity_id' => $item->activity_id,
                                    ]) ?>"><?= Html::encode(Yii::t('app', 'Practice')) ?></a>
                                    <?= Html::beginForm(['/practice/review-complete'], 'post') ?>
                                    <?= Html::hiddenInput('id', (int)$item->id) ?>
                                    <button type="submit"><?= Html::encode(Yii::t('app', 'Mark reviewed')) ?></button>
                                    <?= Html::endForm() ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <section class="learner-errors-panel">
            <div class="learner-panel-heading">
                <div>
                    <span><?= Html::encode(Yii::t('app', 'Common errors')) ?></span>
                    <h3><?= Html::encode(Yii::t('app', 'Patterns worth revisiting')) ?></h3>
                </div>
            </div>
            <?php if (!$frequentErrors): ?>
                <p class="learner-errors-empty"><?= Html::encode(Yii::t('app',
                            'No recurring errors have been identified yet.')) ?></p>
            <?php else: ?>
                <div class="learner-error-list">
                    <?php foreach ($frequentErrors as $error): ?>
                        <article>
                            <span><?= Html::encode($error['skill']) ?> · <?= Html::encode($error['level']) ?> · <?= Html::encode($error['categoryLabel']) ?></span>
                            <strong><?= Html::encode($error['label']) ?></strong>
                            <p><?= $renderErrorMessage($error['message'], $error['sampleText']) ?></p>
                            <?php if ($error['sampleText'] !== '' && mb_stripos($error['message'], $error['sampleText'],
                                            0, 'UTF-8') === false): ?>
                                <div class="learner-error-focus">
                                    <span><?= Html::encode(Yii::t('app', 'Review this word or phrase')) ?></span>
                                    <mark class="learner-error-highlight"><?= Html::encode($error['sampleText']) ?></mark>
                                    <?php if ($error['correction'] !== ''): ?>
                                        <span aria-hidden="true">→</span>
                                        <strong><?= Html::encode($error['correction']) ?></strong>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <em><?= Html::encode(Yii::t('app', '{count} occurrence(s)',
                                        ['count' => $error['occurrenceCount']])) ?></em>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</section>

<?php

/** @var yii\web\View $this */
/** @var array $personalization */
/** @var common\models\Course $selectedCourse */

use yii\helpers\Html;
use yii\helpers\Url;

$summary = $personalization['summary'];
$profiles = $personalization['profiles'];
$reviewItems = $personalization['reviewItems'];
$frequentErrors = $personalization['frequentErrors'];

$errorsById = [];
foreach ($frequentErrors as $error) {
    $errorsById[(int)$error['id']] = $error;
}

$skillIcons = [
    'writing' => 'edit',
    'speaking' => 'mic',
    'listening' => 'headphones',
    'reading' => 'menu_book',
];

$renderErrorMessage = static function ($message, $sampleText) {
    $message = (string)$message;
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
        <div class="home-insight-grid">
            <section class="home-insight-panel home-skill-panel">
                <div class="home-section-heading">
                    <div>
                        <p class="home-eyebrow"><?= Html::encode(Yii::t('app', 'Skill profile')) ?></p>
                        <h2><?= Html::encode(Yii::t('app', 'Scores by skill')) ?></h2>
                    </div>
                </div>

                <div class="learner-summary-grid">
                    <div class="learner-summary-card">
                        <strong><?= (int)$summary['attemptCount'] ?></strong>
                        <span><?= Html::encode(Yii::t('app', 'Attempts')) ?></span>
                    </div>
                    <div class="learner-summary-card">
                        <strong><?= (int)$summary['completedCount'] ?></strong>
                        <span><?= Html::encode(Yii::t('app', 'Completed')) ?></span>
                    </div>
                    <div class="learner-summary-card">
                        <strong><?= $summary['averageScore'] === null ? '—' : (int)$summary['averageScore'] ?></strong>
                        <span><?= Html::encode(Yii::t('app', 'Average score')) ?></span>
                    </div>
                    <div class="learner-summary-card">
                        <strong><?= (int)$summary['practiceDays'] ?></strong>
                        <span><?= Html::encode(Yii::t('app', 'Practice days')) ?></span>
                    </div>
                </div>

                <?php if (!$profiles): ?>
                    <div class="learner-dashboard-state learner-dashboard-state--empty">
                        <span class="material-symbols-outlined notranslate" translate="no">query_stats</span>
                        <p><?= Html::encode(Yii::t('app', 'Complete your first activity to unlock skill insights.')) ?></p>
                    </div>
                <?php else: ?>
                    <div class="learner-profile-list">
                        <?php foreach ($profiles as $profile): ?>
                            <?php
                            $skill = (string)$profile['skill'];
                            $score = $profile['averageScore'];
                            ?>
                            <article class="learner-profile-row is-<?= Html::encode($profile['state']) ?> is-skill-<?= Html::encode($skill) ?>" data-profile-skill="<?= Html::encode($skill) ?>">
                                <span class="learner-profile-icon material-symbols-outlined notranslate" translate="no"><?= Html::encode($skillIcons[$skill] ?? 'school') ?></span>
                                <div class="learner-profile-main">
                                    <div class="learner-profile-label">
                                        <strong><?= Html::encode($profile['skillLabel']) ?></strong>
                                        <span><?= Html::encode($profile['level']) ?> · <?= Html::encode($profile['stateLabel']) ?> · <?= Html::encode(Yii::t('app', '{count} attempt(s)', ['count' => $profile['attemptCount']])) ?></span>
                                    </div>
                                    <progress class="learner-profile-bar" max="100" value="<?= max(0, min(100, (int)($score ?? 0))) ?>" aria-label="<?= Html::encode(Yii::t('app', 'Average score')) ?>"></progress>
                                </div>
                                <div class="learner-profile-score">
                                    <strong><?= $score === null ? '—' : (int)$score ?></strong>
                                    <span><?= $score === null ? '' : '/100' ?></span>
                                    <?php if ($profile['trend'] !== null && abs($profile['trend']) >= 0.5): ?>
                                        <em class="learner-trend <?= $profile['trend'] > 0 ? 'is-up' : 'is-down' ?>">
                                            <?= $profile['trend'] > 0 ? '↑' : '↓' ?><?= abs((int)round($profile['trend'])) ?>
                                        </em>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <section
                class="home-insight-panel home-review-panel learner-errors-panel"
                data-review-empty-message="<?= Html::encode(Yii::t('app', 'Nothing is due. Keep practicing to build a personalized queue.')) ?>"
                data-review-error-message="<?= Html::encode(Yii::t('app', 'Unable to update the review queue.')) ?>"
            >
                <div class="home-section-heading">
                    <div>
                        <p class="home-eyebrow"><?= Html::encode(Yii::t('app', 'Common errors')) ?></p>
                        <h2><?= Html::encode(Yii::t('app', 'Worth reviewing')) ?></h2>
                        <span><?= Html::encode(Yii::t('app', 'Sorted by priority from patterns in your attempts.')) ?></span>
                    </div>
                    <span class="learner-count-badge"><?= count($reviewItems) ?></span>
                </div>
                <p class="learner-review-status visually-hidden" role="status" aria-live="polite"></p>

                <?php if (!$reviewItems): ?>
                    <div class="learner-dashboard-state learner-dashboard-state--empty">
                        <span class="material-symbols-outlined notranslate" translate="no">task_alt</span>
                        <p><?= Html::encode(Yii::t('app', 'Nothing is due. Keep practicing to build a personalized queue.')) ?></p>
                    </div>
                <?php else: ?>
                    <div class="learner-review-list">
                        <?php foreach ($reviewItems as $item): ?>
                            <?php
                            $error = $item->source_type === 'learner_error'
                                ? ($errorsById[(int)$item->source_id] ?? null)
                                : null;
                            $sampleText = $error['sampleText'] ?? '';
                            ?>
                            <article class="learner-review-item" data-review-item="<?= (int)$item->id ?>">
                                <div class="learner-review-tags">
                                    <span><?= Html::encode(ucfirst((string)$item->skill)) ?> · <?= Html::encode($item->level) ?></span>
                                    <?php if ($error !== null): ?>
                                        <span><?= Html::encode($error['categoryLabel']) ?></span>
                                    <?php endif; ?>
                                    <em><?= Html::encode(Yii::t('app', 'Priority {priority}', ['priority' => (int)$item->priority])) ?></em>
                                </div>
                                <h3><?= Html::encode($item->title) ?></h3>
                                <p><?= $renderErrorMessage($item->reason, $sampleText) ?></p>
                                <?php if ($error !== null): ?>
                                    <?php if ($sampleText !== '' && mb_stripos((string)$item->reason, $sampleText, 0, 'UTF-8') === false): ?>
                                        <div class="learner-error-focus">
                                            <mark class="learner-error-highlight"><?= Html::encode($sampleText) ?></mark>
                                            <?php if ($error['correction'] !== ''): ?>
                                                <span aria-hidden="true">→</span>
                                                <strong><?= Html::encode($error['correction']) ?></strong>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <small>
                                        <i></i>
                                        <?= Html::encode(Yii::t('app', 'Appeared {count} time(s)', ['count' => $error['occurrenceCount']])) ?>
                                    </small>
                                <?php endif; ?>
                                <div class="learner-review-actions">
                                    <a href="<?= Url::to([
                                        '/practice/skill',
                                        'course_id' => (int)$item->course_id,
                                        'skill' => $item->skill,
                                        'level' => $item->level,
                                        'activity_id' => $item->activity_id,
                                    ]) ?>"><?= Html::encode(Yii::t('app', 'Practice')) ?></a>
                                    <?= Html::beginForm(['/practice/review-complete'], 'post', [
                                        'class' => 'js-review-complete-form',
                                    ]) ?>
                                        <?= Html::hiddenInput('id', (int)$item->id) ?>
                                        <button type="submit">
                                            <span class="material-symbols-outlined notranslate" translate="no">check</span>
                                            <?= Html::encode(Yii::t('app', 'Mark reviewed')) ?>
                                        </button>
                                    <?= Html::endForm() ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    <?php endif; ?>
</section>

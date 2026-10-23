<?php

/** @var yii\web\View $this */
/** @var array $result */

use yii\helpers\Html;

$score      = (int)$result['score'];
$scoreClass = (string)$result['scoreClass'];
$dictation  = (array)$result['dictation'];
?>

<section class="reading-result listening-result <?= Html::encode($scoreClass) ?>">
    <header class="reading-result-header">
        <div class="reading-score-ring">
            <span><strong><?= $score ?></strong><small>/100</small></span>
        </div>
        <div>
            <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Latest result')) ?></span>
            <h3><?= Html::encode($result['status']) ?></h3>
            <p><?= Html::encode($result['message']) ?></p>
        </div>
        <div class="listening-score-breakdown">
            <span>
                <?= Html::encode(Yii::t('app', 'Comprehension')) ?>
                <strong><?= (int)$result['comprehensionScore'] ?>%</strong>
            </span>
            <span>
                <?= Html::encode(Yii::t('app', 'Dictation')) ?>
                <strong><?= (int)$dictation['wordAccuracy'] ?>%</strong>
            </span>
        </div>
    </header>

    <div class="reading-result-details">
        <?php foreach ($result['questions'] as $index => $question): ?>
            <article class="reading-result-item <?= !empty($question['is_correct']) ? 'is-correct' : 'is-incorrect' ?>">
                <span class="material-symbols-outlined notranslate" translate="no">
                    <?= !empty($question['is_correct']) ? 'check_circle' : 'cancel' ?>
                </span>
                <div>
                    <strong><?= (int)$index + 1 ?>. <?= Html::encode($question['prompt']) ?></strong>
                    <p>
                        <?= Html::encode(Yii::t('app', 'Your answer:')) ?>
                        <span><?= Html::encode($question['submitted_answer']) ?></span>
                    </p>
                    <?php if (empty($question['is_correct'])): ?>
                        <p>
                            <?= Html::encode(Yii::t('app', 'Correct answer:')) ?>
                            <span><?= Html::encode($question['correct_answer']) ?></span>
                        </p>
                    <?php endif; ?>
                    <small><?= Html::encode($question['explanation']) ?></small>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div class="listening-dictation-result">
        <div>
            <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Your dictation')) ?></span>
            <p><?= Html::encode($dictation['submittedText']) ?></p>
        </div>
        <?php if (!empty($dictation['missedWords'])): ?>
            <div class="listening-word-feedback">
                <strong><?= Html::encode(Yii::t('app', 'Words to review')) ?></strong>
                <?php foreach ($dictation['missedWords'] as $word): ?>
                    <span><?= Html::encode($word) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($dictation['extraWords'])): ?>
            <div class="listening-word-feedback is-extra">
                <strong><?= Html::encode(Yii::t('app', 'Extra words')) ?></strong>
                <?php foreach ($dictation['extraWords'] as $word): ?>
                    <span><?= Html::encode($word) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="listening-transcript-result">
        <span class="material-symbols-outlined notranslate" translate="no">subtitles</span>
        <div>
            <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Transcript revealed')) ?></span>
            <p><?= Html::encode($result['transcript']) ?></p>
        </div>
    </div>
</section>

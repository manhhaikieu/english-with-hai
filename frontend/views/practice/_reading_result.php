<?php

/** @var yii\web\View $this */
/** @var array $result */

use yii\helpers\Html;

$score = (int)$result['score'];
$scoreClass = (string)$result['scoreClass'];
?>

<section class="reading-result <?= Html::encode($scoreClass) ?>">
    <header class="reading-result-header">
        <div class="reading-score-ring">
            <span><strong><?= $score ?></strong><small>/100</small></span>
        </div>
        <div>
            <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Latest result')) ?></span>
            <h3><?= Html::encode($result['status']) ?></h3>
            <p><?= Html::encode($result['message']) ?></p>
        </div>
        <strong class="reading-correct-count">
            <?= (int)$result['correctCount'] ?>/<?= (int)$result['totalCount'] ?>
            <?= Html::encode(Yii::t('app', 'correct')) ?>
        </strong>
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
</section>

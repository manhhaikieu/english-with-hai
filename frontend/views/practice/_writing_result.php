<?php

/** @var yii\web\View $this */
/** @var array $result */

use common\models\SkillAttempt;
use common\models\WritingAttempt;
use yii\helpers\Html;

$improvements = array_values((array)($result['improvements'] ?? []));
?>

<section class="reading-result writing-result <?= Html::encode((string)$result['scoreClass']) ?>">
    <header class="reading-result-header writing-result-header">
        <div class="reading-score-ring">
            <span><strong><?= (int)$result['score'] ?></strong><small>/<?= SkillAttempt::MAX_SCORE ?></small></span>
        </div>
        <div>
            <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Latest result')) ?></span>
            <h3><?= Html::encode($result['status']) ?></h3>
            <p><?= Html::encode($result['message']) ?></p>
        </div>
        <span class="writing-evaluation-source">
            <?= Html::encode(($result['evaluationSource'] ?? '') === WritingAttempt::SOURCE_AI
                ? Yii::t('app', 'AI feedback')
                : Yii::t('app', 'Local fallback')) ?>
        </span>
    </header>

    <?php if (!empty($result['answer'])): ?>
        <div class="writing-submitted-answer">
            <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Your response')) ?></span>
            <p><?= nl2br(Html::encode($result['answer'])) ?></p>
        </div>
    <?php endif; ?>

    <div class="writing-rubric-grid">
        <?php foreach ((array)$result['rubric'] as $rubric): ?>
            <div>
                <span><?= Html::encode($rubric['label']) ?></span>
                <strong><?= (int)$rubric['score'] ?></strong>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($result['strengths'])): ?>
        <div class="writing-feedback-section is-strength">
            <h4>
                <span class="material-symbols-outlined notranslate" translate="no">verified</span>
                <?= Html::encode(Yii::t('app', 'Strengths')) ?>
            </h4>
            <?php foreach ($result['strengths'] as $item): ?>
                <article>
                    <span><?= Html::encode(Yii::t('app', ucfirst((string)$item['category']))) ?></span>
                    <p><?= Html::encode($item['message']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($improvements): ?>
        <div class="writing-feedback-section is-improvement">
            <h4>
                <span class="material-symbols-outlined notranslate" translate="no">trending_up</span>
                <?= Html::encode(Yii::t('app', 'Areas to improve')) ?>
            </h4>
            <?php foreach ($improvements as $item): ?>
                <article>
                    <span><?= Html::encode(Yii::t('app', ucfirst((string)$item['category']))) ?></span>
                    <p><?= Html::encode($item['message']) ?></p>
                    <?php if (!empty($item['span']) || !empty($item['replacement'])): ?>
                        <small>
                            <?= Html::encode((string)($item['span'] ?? '')) ?>
                            <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
                            <?= Html::encode((string)($item['replacement'] ?? '')) ?>
                        </small>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <button type="button" id="writing-revise-button" class="writing-revise-button">
        <span class="material-symbols-outlined notranslate" translate="no">edit</span>
        <?= Html::encode(Yii::t('app', 'Revise and try again')) ?>
    </button>
</section>

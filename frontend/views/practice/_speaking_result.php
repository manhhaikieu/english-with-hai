<?php

/** @var yii\web\View $this */
/** @var array $result */
/** @var int $courseId */
/** @var int $activityId */

use yii\helpers\Html;
use yii\helpers\Url;

$available = !empty($result['evaluationAvailable']);
?>

<section class="speaking-result <?= Html::encode((string)$result['scoreClass']) ?>">
    <header class="speaking-result-header">
        <div class="reading-score-ring">
            <?php if ($available): ?>
                <span><strong><?= (int)$result['score'] ?></strong><small>/100</small></span>
            <?php else: ?>
                <span class="material-symbols-outlined notranslate" translate="no">schedule</span>
            <?php endif; ?>
        </div>
        <div>
            <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Latest result')) ?></span>
            <h3><?= Html::encode((string)$result['status']) ?></h3>
            <p><?= Html::encode((string)$result['message']) ?></p>
        </div>
    </header>

    <?php if ($available): ?>
        <div class="speaking-rubric-grid">
            <?php foreach ((array)$result['rubric'] as $rubric): ?>
                <article>
                    <span><?= Html::encode((string)$rubric['label']) ?></span>
                    <strong><?= (int)$rubric['score'] ?><small>/<?= (int)$rubric['maximum'] ?></small></strong>
                </article>
            <?php endforeach; ?>
        </div>
        <div class="speaking-fluency-summary">
            <span><?= Html::encode(Yii::t('app', 'Words per minute')) ?>: <strong><?= (int)$result['fluency']['wordsPerMinute'] ?></strong></span>
            <span><?= Html::encode(Yii::t('app', 'Words spoken')) ?>: <strong><?= (int)$result['fluency']['wordCount'] ?></strong></span>
            <span><?= Html::encode(Yii::t('app', 'Filler words')) ?>: <strong><?= (int)$result['fluency']['fillerCount'] ?></strong></span>
        </div>

        <div class="speaking-feedback-grid">
            <?php if (!empty($result['strengths'])): ?>
                <section>
                    <h4><?= Html::encode(Yii::t('app', 'What went well')) ?></h4>
                    <?php foreach ($result['strengths'] as $item): ?>
                        <p><strong><?= Html::encode(ucfirst((string)$item['category'])) ?>:</strong> <?= Html::encode((string)$item['message']) ?></p>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
            <?php if (!empty($result['improvements'])): ?>
                <section>
                    <h4><?= Html::encode(Yii::t('app', 'Try next')) ?></h4>
                    <?php foreach ($result['improvements'] as $item): ?>
                        <p><strong><?= Html::encode(ucfirst((string)$item['category'])) ?>:</strong> <?= Html::encode((string)$item['message']) ?></p>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="speaking-confirmed-transcript">
        <span class="material-symbols-outlined notranslate" translate="no">subtitles</span>
        <div>
            <span class="reading-section-label"><?= Html::encode(Yii::t('app', 'Confirmed transcript')) ?></span>
            <p><?= Html::encode((string)$result['transcript']) ?></p>
        </div>
    </div>

    <?php if (!empty($result['audioId'])): ?>
        <div class="speaking-saved-audio">
            <strong><?= Html::encode(Yii::t('app', 'Private saved recording')) ?></strong>
            <audio controls preload="none" src="<?= Url::to([
                '/practice/speaking-audio',
                'audio_id' => (int)$result['audioId'],
                'course_id' => $courseId,
                'activity_id' => $activityId,
            ]) ?>"></audio>
        </div>
    <?php endif; ?>

    <p class="speaking-result-disclaimer">
        <?= Html::encode(Yii::t('app', 'This beta evaluates transcript quality and a timing-based fluency proxy. It does not provide precise phoneme-level pronunciation scoring.')) ?>
    </p>
</section>

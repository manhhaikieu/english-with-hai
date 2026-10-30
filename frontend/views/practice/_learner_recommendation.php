<?php

/** @var yii\web\View $this */
/** @var array|null $recommendation */

/** @var common\models\Course $selectedCourse */

use yii\helpers\Html;
use yii\helpers\Url;

if ($recommendation === null) {
    return;
}

$renderReason = static function ($reason, $highlightText) {
    $reason = (string)$reason;
    $highlightText = trim((string)$highlightText);
    if ($highlightText === '') {
        return Html::encode($reason);
    }

    $offset = mb_stripos($reason, $highlightText, 0, 'UTF-8');
    if ($offset === false) {
        return Html::encode($reason);
    }

    $length = mb_strlen($highlightText, 'UTF-8');
    return Html::encode(mb_substr($reason, 0, $offset, 'UTF-8'))
        . Html::tag(
            'mark',
            Html::encode(mb_substr($reason, $offset, $length, 'UTF-8')),
            ['class' => 'learner-error-highlight']
        )
        . Html::encode(mb_substr($reason, $offset + $length, null, 'UTF-8'));
};
?>

<article class="learner-recommendation" data-recommendation-skill="<?= Html::encode($recommendation['skill']) ?>">
    <span class="learner-recommendation-icon" aria-hidden="true">
        <span class="material-symbols-outlined notranslate" translate="no">lightbulb</span>
    </span>
    <div class="learner-recommendation-copy">
        <span><?= Html::encode(Yii::t('app', 'What should I study today?')) ?></span>
        <h3><?= Html::encode($recommendation['title']) ?></h3>
        <p><?= $renderReason($recommendation['reason'], $recommendation['highlightText'] ?? '') ?></p>
    </div>
    <a class="practice-primary-button" href="<?= Url::to([
            '/practice/skill',
            'course_id'   => (int)$selectedCourse->id,
            'skill'       => $recommendation['skill'],
            'level'       => $recommendation['level'],
            'activity_id' => $recommendation['activityId'],
    ]) ?>">
        <?= Html::encode(Yii::t('app', 'Practice now')) ?>
        <span class="material-symbols-outlined notranslate" translate="no">arrow_forward</span>
    </a>
</article>

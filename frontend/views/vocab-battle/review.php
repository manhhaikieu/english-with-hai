<?php

use yii\helpers\Html;
use yii\helpers\Url;

/** @var common\models\VocabBattleMistake[] $mistakes */
$this->title = Yii::t('app', 'Review missed challenge words') . ' - EnglishWithHai';
$this->params['bodyClass'] = 'vocab-battle-page';
?>
<main class="battle-shell battle-review-shell">
    <header class="battle-heading">
        <a href="<?= Url::to(['/vocab-battle/index']) ?>" class="battle-back-link">← <?= Html::encode(Yii::t('app', 'Vocab Battle')) ?></a>
        <span class="battle-eyebrow"><?= Html::encode(Yii::t('app', 'REVIEW')) ?></span>
        <h1><?= Html::encode(Yii::t('app', 'Missed challenge words')) ?></h1>
        <p><?= Html::encode(Yii::t('app', 'Review the meanings of words you missed in recent matches.')) ?></p>
    </header>
    <?php if (!$mistakes): ?>
        <section class="battle-card battle-review-empty">
            <span class="material-symbols-outlined notranslate" translate="no">task_alt</span>
            <h2><?= Html::encode(Yii::t('app', 'You have reviewed all missed words')) ?></h2>
            <a class="battle-primary-button" href="<?= Url::to(['/vocab-battle/index']) ?>"><?= Html::encode(Yii::t('app', 'Back to challenges')) ?></a>
        </section>
    <?php else: ?>
        <section class="battle-review-grid" data-battle-review data-answer-url="<?= Html::encode(Url::to(['/vocab-battle/review-answer'])) ?>">
            <?php foreach ($mistakes as $mistake): ?>
                <article class="battle-card battle-review-card" data-review-item>
                    <span><?= Html::encode(Yii::t('app', 'Wrong {count} times', ['count' => $mistake->wrong_count])) ?></span>
                    <h2><?= Html::encode($mistake->word->word) ?></h2>
                    <p><?= Html::encode($mistake->word->definition) ?></p>
                    <button type="button" class="battle-secondary-button" data-review-complete data-mistake-id="<?= (int)$mistake->id ?>" data-word-id="<?= (int)$mistake->word_id ?>">
                        <?= Html::encode(Yii::t('app', 'I remember this word')) ?>
                    </button>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>

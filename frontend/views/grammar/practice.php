<?php

/** @var yii\web\View $this */
/** @var common\models\GrammarTopic $topic */
/** @var common\models\GrammarQuestion[] $questions */
/** @var string $mode */

/** @var string $submissionToken */

use common\models\GrammarQuestion;
use frontend\assets\GrammarAsset;
use yii\helpers\Html;
use yii\helpers\Url;

GrammarAsset::register($this);
$this->title                    = Yii::t('app', 'Grammar practice');
$this->params['hideSiteHeader'] = true;
?>
<main class="grammar-page grammar-practice-page">
    <header class="grammar-learning-header">
        <a class="grammar-icon-button" href="<?= Url::to(['/grammar/topic', 'slug' => $topic->slug]) ?>"
           aria-label="<?= Html::encode(Yii::t('app', 'Exit practice')) ?>"><span class="material-symbols-outlined">close</span></a>
        <div><small><?= Html::encode($topic->getLocalizedName()) ?></small>
            <progress class="grammar-practice-progress" max="<?= count($questions) ?>" value="1"></progress>
        </div>
        <span class="grammar-pill js-grammar-question-counter"><?= Html::encode(Yii::t('app',
                    'Question {current} of {total}', ['current' => 1, 'total' => count($questions)])) ?></span>
    </header>
    <?= Html::beginForm(['/grammar/submit', 'slug' => $topic->slug], 'post',
            ['class' => 'grammar-practice-form js-grammar-practice-form']) ?>
    <?= Html::hiddenInput('mode', $mode) ?>
    <?= Html::hiddenInput('submission_token', $submissionToken) ?>
    <?= Html::hiddenInput('duration_seconds', 0) ?>
    <?php foreach ($questions as $index => $question): ?>
        <section class="grammar-question-card js-grammar-question<?= $index === 0 ? ' is-active' : '' ?>"
                 data-question-index="<?= $index ?>">
            <span class="grammar-eyebrow"><?= Html::encode(Yii::t('app', 'Choose the correct answer')) ?></span>
            <h2><?= Html::encode($question->prompt) ?></h2>
            <?php if ($question->type === GrammarQuestion::TYPE_MULTIPLE_CHOICE): ?>
                <div class="grammar-option-list">
                    <?php foreach ($question->getOptions() as $optionIndex => $option): ?>
                        <label><input type="radio" name="answers[<?= (int)$question->id ?>]"
                                      value="<?= Html::encode($option) ?>"
                                      required><span><?= Html::encode(chr(65 + $optionIndex)) ?></span><strong><?= Html::encode($option) ?></strong></label>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($question->type === GrammarQuestion::TYPE_WORD_ORDER): ?>
                <?php $inputId = 'grammar-answer-' . $question->id;
                $options       = $question->getOptions();
                shuffle($options); ?>
                <input id="<?= Html::encode($inputId) ?>" class="grammar-answer-input"
                       name="answers[<?= (int)$question->id ?>]" required autocomplete="off"
                       placeholder="<?= Html::encode(Yii::t('app', 'Build your sentence here')) ?>">
                <div class="grammar-word-bank"><?php foreach ($options as $option): ?>
                        <button type="button" class="js-grammar-word" data-target="<?= Html::encode($inputId) ?>"
                                data-word="<?= Html::encode($option) ?>"><?= Html::encode($option) ?></button><?php endforeach; ?>
                </div>
            <?php else: ?>
                <input class="grammar-answer-input" name="answers[<?= (int)$question->id ?>]" required
                       autocomplete="off" placeholder="<?= Html::encode(Yii::t('app', 'Type your answer')) ?>">
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    <div class="grammar-practice-navigation">
        <button type="button" class="grammar-secondary-button js-grammar-previous" hidden><span
                    class="material-symbols-outlined">arrow_back</span><?= Html::encode(Yii::t('app', 'Back')) ?>
        </button>
        <button type="button" class="grammar-primary-button js-grammar-next"><?= Html::encode(Yii::t('app',
                    'Continue')) ?><span class="material-symbols-outlined">arrow_forward</span></button>
        <?= Html::submitButton(Html::encode(Yii::t('app',
                        'Check answers')) . '<span class="material-symbols-outlined">arrow_forward</span>',
                ['class' => 'grammar-primary-button js-grammar-submit', 'hidden' => true]) ?>
    </div>
    <?= Html::endForm() ?>
</main>

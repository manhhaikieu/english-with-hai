<?php

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = Yii::t('app', 'Vocab Battle result');
$this->params['bodyClass'] = 'vocab-battle-page';
$won = $mine->result === 'win';
$draw = $mine->result === 'draw';
$resultLabels = ['win' => Yii::t('app', 'Win'), 'loss' => Yii::t('app', 'Loss'), 'draw' => Yii::t('app', 'Draw')];
$formatTime = static function ($ms) {
    return $ms ? Yii::t('app', '{time} seconds', ['time' => number_format($ms / 1000, 1, ',', '.')]) : '—';
};
$answerText = static function ($answer) use ($formatTime) {
    if (!$answer) return Yii::t('app', 'No guess');
    if ($answer['correct']) return Yii::t('app', 'Scored · {time}', ['time' => $formatTime($answer['responseMs'])]);
    return $answer['wrongCount'] ? Yii::t('app', '{count} wrong guesses', ['count' => $answer['wrongCount']]) : Yii::t('app', 'No guess');
};
?>
<main class="battle-result-shell">
  <section class="battle-result-hero battle-card">
    <span class="battle-result-level">Vocab Battle · <?= Html::encode($match->level) ?></span>
    <h1><?= $draw ? Yii::t('app', 'Draw!') : ($won ? Yii::t('app', 'You won!') : Yii::t('app', 'Better luck next time')) ?></h1>
    <div class="battle-result-versus">
      <div><?= $this->render('_avatar', ['username' => $mine->user->username, 'avatar' => $mine->user->avatar, 'class' => 'battle-result-avatar']) ?><strong><?= Html::encode($mine->user->username) ?> <?= Yii::t('app', '(you)') ?></strong><em><?= Html::encode($resultLabels[$mine->result] ?? '') ?></em></div>
      <div class="battle-final-score"><b><?= (int)$mine->score ?> <small>–</small> <?= (int)$opponent->score ?></b><span><?= Yii::t('app', 'Rounds won (out of 10)') ?></span></div>
      <div><?= $this->render('_avatar', ['username' => $opponent->user->username, 'avatar' => $opponent->user->avatar, 'class' => 'battle-result-avatar is-opponent']) ?><strong><?= Html::encode($opponent->user->username) ?></strong><?php if (!$areFriends): ?><?= Html::beginForm(['/vocab-battle/friend-action'], 'post') ?><?= Html::hiddenInput('target_user_id', $opponent->user_id) ?><button name="action" value="send">＋ <?= Yii::t('app', 'Add friend') ?></button><?= Html::endForm() ?><?php endif; ?></div>
    </div>
    <div class="battle-rating-delta"><?= (int)$mine->rating_after - (int)$mine->rating_before >= 0 ? '+' : '' ?><?= Yii::t('app', '{points} rating points · {before} → {after}', ['points' => (int)$mine->rating_after - (int)$mine->rating_before, 'before' => Yii::$app->formatter->asInteger($mine->rating_before), 'after' => Yii::$app->formatter->asInteger($mine->rating_after)]) ?></div>
    <div class="battle-result-actions"><a class="battle-primary-button" href="<?= Url::to(['/vocab-battle/index', 'challenge' => $opponent->user_id, 'level' => $match->level]) ?>">↻ <?= Yii::t('app', 'Rematch {username}', ['username' => Html::encode($opponent->user->username)]) ?></a><a class="battle-secondary-button" href="<?= Url::to(['/vocab-battle/index']) ?>"><?= Yii::t('app', 'Find another opponent') ?></a></div>
  </section>
  <div class="battle-result-grid">
    <section class="battle-card"><h2><?= Yii::t('app', 'Compare players') ?></h2><table><thead><tr><th></th><th><?= Yii::t('app', 'You') ?></th><th><?= Html::encode($opponent->user->username) ?></th></tr></thead><tbody><tr><td><?= Yii::t('app', 'Rounds won') ?></td><th><?= (int)$mine->score ?>/10</th><th><?= (int)$opponent->score ?>/10</th></tr><tr><td><?= Yii::t('app', 'Average correct-answer time') ?></td><th><?= $formatTime($myAverageMs) ?></th><th><?= $formatTime($opponentAverageMs) ?></th></tr><tr><td><?= Yii::t('app', 'Wrong guesses') ?></td><th><?= (int)$myWrongCount ?></th><th><?= (int)$opponentWrongCount ?></th></tr></tbody></table></section>
    <section class="battle-card battle-missed"><span class="battle-step-label"><?= Yii::t('app', 'REVIEW') ?></span><h2><?= Yii::t('app', 'Words you missed') ?></h2><?php if (!$missed): ?><p><?= Yii::t('app', 'You guessed every word in this match!') ?></p><?php endif; ?><?php foreach ($missed as $item): ?><div><strong><?= Html::encode($item['word']) ?></strong><span><?= Html::encode($item['definition']) ?></span></div><?php endforeach; ?><a href="<?= Url::to(['/vocab-battle/review']) ?>">⚡ <?= Yii::t('app', 'Add to Golden Time') ?></a></section>
  </div>
  <section class="battle-card battle-round-detail"><h2><?= Yii::t('app', 'Round details') ?></h2><table><thead><tr><th><?= Yii::t('app', 'Vocabulary word') ?></th><th><?= Yii::t('app', 'You') ?></th><th><?= Html::encode($opponent->user->username) ?></th></tr></thead><tbody><?php foreach ($rounds as $round): ?><tr><td><b><?= (int)$round['number'] ?></b> <strong><?= Html::encode($round['word']) ?></strong> · <?= Html::encode($round['definition']) ?></td><td class="<?= !empty($round['answers'][$mine->user_id]['correct']) ? 'is-correct' : 'is-wrong' ?>"><?= Html::encode($answerText($round['answers'][$mine->user_id] ?? null)) ?></td><td class="<?= !empty($round['answers'][$opponent->user_id]['correct']) ? 'is-correct' : 'is-wrong' ?>"><?= Html::encode($answerText($round['answers'][$opponent->user_id] ?? null)) ?></td></tr><?php endforeach; ?></tbody></table></section>
</main>

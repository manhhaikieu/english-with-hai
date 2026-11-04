<?php
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
$this->title = 'Vocab Battle - EnglishWithHai';
$this->params['bodyClass'] = 'vocab-battle-page';
$user = Yii::$app->user->identity;
$winRate = (int)$profile->rated_matches ? (int)round((int)$profile->wins * 100 / (int)$profile->rated_matches) : 0;
$names = ['A1'=>Yii::t('app','Foundation'),'A2'=>Yii::t('app','Elementary'),'B1'=>Yii::t('app','Intermediate'),'B2'=>Yii::t('app','Upper intermediate'),'C1'=>Yii::t('app','Advanced'),'C2'=>Yii::t('app','Proficient')];
$levelIcons = ['A1'=>'looks_one','A2'=>'looks_two','B1'=>'filter_3','B2'=>'filter_4','C1'=>'filter_5','C2'=>'filter_6'];
?>
<main class="battle-shell battle-v2 battle-lobby-v3" data-vocab-battle
      data-token-url="<?= Html::encode(Url::to(['/vocab-battle/token'])) ?>"
      data-realtime-url="<?= Html::encode($realtimeUrl) ?>"
      data-result-url="<?= Html::encode(Url::to(['/vocab-battle/result'])) ?>"
      data-lobby-url="<?= Html::encode(Url::to(['/vocab-battle/index'])) ?>"
      data-user-id="<?= (int)$user->id ?>"
      data-auto-challenge="<?= (int)Yii::$app->request->get('challenge', 0) ?>"
      data-messages="<?= Html::encode(Json::encode($clientMessages)) ?>"
      data-auto-level="<?= Html::encode((string)Yii::$app->request->get('level', '')) ?>">

  <header class="battle-lobby-hero">
    <div class="battle-hero-copy">
      <span class="battle-page-kicker">VOCAB BATTLE · 1V1 REALTIME</span>
      <h1><?= Yii::t('app','Conquer vocabulary.') ?><br><em><?= Yii::t('app','Defeat your opponent.') ?></em></h1>
      <p><?= Yii::t('app','Read the clues, guess the English word and score before your opponent. Win more rounds to climb the leaderboard.') ?></p>
      <div class="battle-hero-pills"><span><i></i> Realtime</span><span><b>10</b> <?= Yii::t('app','rounds') ?></span><span><b>20s</b> <?= Yii::t('app','per round') ?></span></div>
    </div>
    <div class="battle-hero-actions">
      <div class="battle-hero-rating"><span class="material-symbols-outlined notranslate">military_tech</span><div><small><?= Yii::t('app','YOUR RATING') ?></small><strong><?= Yii::$app->formatter->asInteger($profile->rating) ?></strong></div></div>
      <a class="battle-friends-button" href="<?= Url::to(['/vocab-battle/friends']) ?>"><span class="material-symbols-outlined notranslate">group</span><div><strong><?= Yii::t('app','Friends') ?></strong><small><?= Yii::t('app','{count} connections',['count'=>count($friends)]) ?></small></div><?php if ($incomingFriendCount): ?><b><?= (int)$incomingFriendCount ?></b><?php else: ?><span class="material-symbols-outlined notranslate">arrow_forward</span><?php endif; ?></a>
    </div>
  </header>

  <div class="battle-layout">
    <section class="battle-card battle-lobby-card battle-arena-selector">
      <div class="battle-selector-heading"><div class="battle-selector-icon"><span class="material-symbols-outlined notranslate">swords</span></div><div><span class="battle-step-label"><?= Yii::t('app','STEP 1 · CHOOSE AN ARENA') ?></span><h2><?= Yii::t('app','Which level suits you?') ?></h2><p><?= Yii::t('app','Both players are matched at the same level.') ?></p></div><span class="battle-source-badge"><span class="material-symbols-outlined notranslate">verified</span> <?= Yii::t('app','From approved courses') ?></span></div>

      <div class="battle-level-grid battle-level-grid-v3" role="radiogroup" aria-label="<?= Yii::t('app','Vocabulary level') ?>">
        <?php foreach ($levels as $index => $level): $available = !empty($level['available']); ?>
          <button type="button" class="battle-level-option<?= $index === 0 && $available ? ' is-selected' : '' ?>"
                  data-battle-level="<?= Html::encode($level['level']) ?>" role="radio"
                  aria-checked="<?= $index === 0 && $available ? 'true' : 'false' ?>" <?= $available ? '' : 'disabled' ?>>
            <span class="battle-radio" aria-hidden="true"></span>
            <span class="battle-level-emblem material-symbols-outlined notranslate"><?= $levelIcons[$level['level']] ?></span>
            <span class="battle-level-copy"><span><strong><?= Html::encode($level['level']) ?></strong><em><?= Html::encode($names[$level['level']]) ?></em></span><small><?= $available ? Yii::t('app','{count} words ready',['count'=>Yii::$app->formatter->asInteger($level['count'])]) : Yii::t('app','Not enough words · {count}/40',['count'=>(int)$level['count']]) ?></small></span>
            <span class="battle-level-check material-symbols-outlined notranslate">check</span>
          </button>
        <?php endforeach; ?>
      </div>
      <p class="battle-pool-note"><span class="material-symbols-outlined notranslate">database</span> <?= Yii::t('app','Each level requires at least 40 words. Questions are taken directly from approved courses.') ?></p>

      <section class="battle-match-format">
        <div class="battle-format-title"><div><span class="battle-step-label"><?= Yii::t('app','MATCH FORMAT') ?></span><h3><?= Yii::t('app','Fast, fair and challenging') ?></h3></div><span class="battle-ranked-pill"><span class="material-symbols-outlined notranslate">workspace_premium</span> <?= Yii::t('app','Ranked') ?></span></div>
        <div class="battle-rule-grid">
          <div class="battle-rule"><span class="material-symbols-outlined notranslate">view_carousel</span><div><strong><?= Yii::t('app','10 rounds') ?></strong><p><?= Yii::t('app','Each round uses one randomly selected word.') ?></p></div><b>01</b></div>
          <div class="battle-rule"><span class="material-symbols-outlined notranslate">timer</span><div><strong><?= Yii::t('app','20 seconds per round') ?></strong><p><?= Yii::t('app','Hints appear gradually; pronunciation plays in the final 5 seconds.') ?></p></div><b>02</b></div>
          <div class="battle-rule"><span class="material-symbols-outlined notranslate">emoji_events</span><div><strong><?= Yii::t('app','Win more rounds') ?></strong><p><?= Yii::t('app','Score before your opponent to win the match.') ?></p></div><b>03</b></div>
        </div>
      </section>

      <div class="battle-action-bar"><div><span class="material-symbols-outlined notranslate">bolt</span><p><strong><?= Yii::t('app','Ready to compete?') ?></strong><small><?= Yii::t('app','The system will find an opponent with a suitable rating.') ?></small></p></div><div class="battle-actions"><button type="button" class="battle-primary-button" data-battle-quick-match><span class="material-symbols-outlined notranslate">search</span><?= Yii::t('app','Find opponent') ?></button><button type="button" class="battle-secondary-button" data-battle-create-room><span class="material-symbols-outlined notranslate">group_add</span><?= Yii::t('app','Create room') ?></button><button type="button" class="battle-link-button battle-code-button" data-battle-join-room><span class="material-symbols-outlined notranslate">key</span><?= Yii::t('app','Enter code') ?></button></div></div>
      <div class="battle-connection-status" data-battle-status aria-live="polite"><span data-battle-status-message></span><button type="button" data-battle-cancel-search hidden><span class="material-symbols-outlined notranslate">close</span><?= Yii::t('app','Cancel search') ?></button></div>
    </section>

    <aside class="battle-sidebar battle-sidebar-v3">
      <section class="battle-card battle-ranking-card">
        <div class="battle-ranking-header"><div class="battle-sidebar-title"><span class="material-symbols-outlined notranslate">leaderboard</span><div><span><?= Yii::t('app','LEADERBOARD') ?></span><h2><?= Yii::t('app','This week') ?></h2></div></div><small><?= Yii::t('app','Resets Monday') ?></small></div>
        <ol class="battle-ranking-list">
          <?php if (!$leaderboard): ?><li class="battle-ranking-empty"><span class="material-symbols-outlined notranslate">social_leaderboard</span><strong><?= Yii::t('app','No weekly rank yet') ?></strong><small><?= Yii::t('app','Complete your first match to appear here.') ?></small></li><?php endif; ?>
          <?php foreach (array_slice($leaderboard, 0, 5) as $row): ?><li class="<?= !empty($row['isCurrentUser']) ? 'is-current' : '' ?>"><span class="battle-rank-number"><?= (int)$row['rank'] ?></span><?= $this->render('_avatar', ['username' => $row['username'], 'avatar' => $row['avatar'] ?? '', 'class' => 'battle-rank-avatar']) ?><span class="battle-rank-name"><?= Html::encode($row['username']) ?><?= !empty($row['isCurrentUser']) ? ' ' . Yii::t('app','(you)') : '' ?></span><strong><?= Yii::$app->formatter->asInteger($row['score']) ?></strong></li><?php endforeach; ?>
        </ol>
        <div class="battle-rating-note"><span><?= Yii::t('app','Current rating') ?></span><strong><?= Yii::$app->formatter->asInteger($profile->rating) ?></strong><i style="--rating-progress:<?= min(100, max(8, ((int)$profile->rating - 800) / 8)) ?>%"></i></div>
      </section>

      <section class="battle-card battle-online-card">
        <div class="battle-ranking-header"><div class="battle-sidebar-title"><span class="material-symbols-outlined notranslate">group</span><div><span><?= Yii::t('app','FRIENDS') ?></span><h2><?= Yii::t('app','Online now') ?></h2></div></div><a href="<?= Url::to(['/vocab-battle/friends']) ?>"><?= Yii::t('app','View all') ?></a></div>
        <div data-friend-presence-list>
          <?php if (!$friends): ?><div class="battle-sidebar-empty"><span class="material-symbols-outlined notranslate">person_add</span><div><strong><?= Yii::t('app','No friends yet') ?></strong><p><?= Yii::t('app','Connect to challenge friends directly.') ?></p></div><a href="<?= Url::to(['/vocab-battle/friends', 'tab' => 'add']) ?>"><?= Yii::t('app','Add friend') ?></a></div><?php endif; ?>
          <?php foreach (array_slice($friends, 0, 3) as $friend): ?><div class="battle-online-friend" data-friend-user="<?= (int)$friend['id'] ?>" hidden><?= $this->render('_avatar', ['username' => $friend['username'], 'avatar' => $friend['avatar'] ?? '', 'class' => 'battle-rank-avatar', 'showPresence' => true]) ?><strong><?= Html::encode($friend['username']) ?></strong><button type="button" data-challenge-friend="<?= (int)$friend['id'] ?>"><?= Yii::t('app','Challenge') ?></button></div><?php endforeach; ?>
        </div>
      </section>

      <section class="battle-card battle-achievement-card battle-achievement-v3"><div class="battle-achievement-head"><div><span class="battle-step-label"><?= Yii::t('app','PLAYER PROFILE') ?></span><h2><?= Yii::t('app','Your achievements') ?></h2></div><span class="material-symbols-outlined notranslate">shield_person</span></div><div class="battle-achievements"><div><span class="material-symbols-outlined notranslate">sports_esports</span><strong><?= (int)$profile->rated_matches ?></strong><small><?= Yii::t('app','Matches played') ?></small></div><div><span class="material-symbols-outlined notranslate">percent</span><strong><?= $winRate ?>%</strong><small><?= Yii::t('app','Win rate') ?></small></div><div><span class="material-symbols-outlined notranslate">local_fire_department</span><strong><?= (int)$profile->current_streak ?></strong><small><?= Yii::t('app','Win streak') ?></small></div></div></section>
    </aside>
  </div>

  <div class="battle-room-dialog" data-battle-room-dialog hidden><div class="battle-room-dialog-card" role="dialog" aria-modal="true"><button type="button" class="battle-dialog-close" data-battle-dialog-close>×</button><span class="battle-step-label"><?= Yii::t('app','PRIVATE ROOM') ?></span><h2><?= Yii::t('app','Enter room code') ?></h2><p><?= Yii::t('app','The code has 6 characters and is not case-sensitive.') ?></p><input type="text" maxlength="6" autocomplete="off" data-battle-room-code><button type="button" class="battle-primary-button" data-battle-room-submit><?= Yii::t('app','Join room') ?></button></div></div>

  <section class="battle-arena battle-play-screen battle-play-v2" data-battle-arena hidden aria-live="polite">
    <div class="battle-play-content">
      <div class="battle-match-card">
      <div class="battle-scoreboard">
        <div class="battle-player" data-battle-player-one></div>
        <div class="battle-score-round"><small><?= Yii::t('app','PROGRESS') ?></small><strong><?= Yii::t('app','Round') ?> <b data-battle-rail-round>1</b> <span>/ 10</span></strong></div>
        <div class="battle-score-center"><small><?= Yii::t('app','ROUND SCORE') ?></small><strong data-battle-score>0 – 0</strong><span><?= Yii::t('app','The player who wins more rounds wins the match') ?></span></div>
        <div class="battle-player is-opponent" data-battle-player-two></div>
      </div>
      <div class="battle-round-layout">
        <div class="battle-round-main">
          <div class="battle-question-card">
            <div class="battle-question-heading"><div><span class="battle-step-label"><?= Yii::t('app','GUESS THE ENGLISH WORD') ?></span><h2><?= Yii::t('app','Which word matches the clues?') ?></h2></div><button type="button" class="battle-audio-badge" data-battle-audio-trigger disabled><span class="material-symbols-outlined notranslate">volume_up</span> <?= Yii::t('app','Pronunciation in the final 5 seconds') ?></button></div>
            <div class="battle-timer"><span data-battle-timer></span></div>
            <div class="battle-hint-row"><span><span class="material-symbols-outlined notranslate">lightbulb</span><b data-battle-hint-status><?= Yii::t('app','First hint in 5 seconds') ?></b></span></div>
            <div class="battle-word-result"><div class="battle-letter-boxes" data-battle-letters></div><span class="battle-result-mark material-symbols-outlined notranslate" data-battle-result-mark hidden aria-label="<?= Yii::t('app','Correct') ?>">check</span></div>
            <div class="battle-clue" data-battle-clue></div>
            <div class="battle-answer-dock">
              <div class="battle-round-feedback" data-battle-feedback role="status" aria-live="polite"></div>
              <form class="battle-answer-form" data-battle-answer-form><div><input id="battle-answer-input" type="text" autocomplete="off" maxlength="60" placeholder="<?= Yii::t('app','Type an English word…') ?>" aria-label="<?= Yii::t('app','Enter an English answer; capitalization is ignored') ?>" data-battle-answer><button type="submit"><?= Yii::t('app','Send') ?> <span class="material-symbols-outlined notranslate">arrow_forward</span></button></div></form>
              <div class="battle-input-tip"><span class="material-symbols-outlined notranslate">info</span> <?= Yii::t('app','You can guess multiple times before time runs out.') ?></div>
            </div>
          </div>
          <aside class="battle-answer-panel">
            <div class="battle-guesses"><div class="battle-guesses-heading"><span class="material-symbols-outlined notranslate">history</span><div><span class="battle-step-label"><?= Yii::t('app','GUESS HISTORY') ?></span><strong><?= Yii::t('app','Entered words') ?></strong></div></div><div data-battle-guesses><p class="battle-no-guesses"><?= Yii::t('app','No guesses yet.') ?></p></div></div>
            <button type="button" class="battle-exit-button" data-battle-exit><span class="material-symbols-outlined notranslate">logout</span><?= Yii::t('app','Leave match') ?></button>
          </aside>
        </div>
      </div>
      </div>
    </div>
  </section>
</main>

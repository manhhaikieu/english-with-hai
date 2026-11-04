<?php
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;
$this->title = Yii::t('app','Friends - Vocab Battle');
$this->params['bodyClass'] = 'vocab-battle-page';
/** @var string $realtimeUrl */
$counts = ['friends' => count($friends), 'requests' => count($incoming), 'add' => null];
$tabLabels = ['friends' => ['group', Yii::t('app','Friends')], 'requests' => ['mail', Yii::t('app','Friend request tab')], 'add' => ['person_add', Yii::t('app','Add friend')]];
?>
<main class="battle-social-shell battle-social-v2" data-battle-friends
      data-token-url="<?= Html::encode(Url::to(['/vocab-battle/token'])) ?>"
      data-messages="<?= Html::encode(Json::encode($clientMessages)) ?>"
      data-lobby-url="<?= Html::encode(Url::to(['/vocab-battle/index'])) ?>"
      data-realtime-url="<?= Html::encode($realtimeUrl) ?>">
  <header class="battle-social-heading">
    <div><span class="battle-page-kicker"><?= Yii::t('app','CONNECT & CHALLENGE') ?></span><h1><?= Yii::t('app','Friends') ?></h1><p><?= Yii::t('app','Connect with learners, track their status and start a vocabulary match anytime.') ?></p></div>
    <div class="battle-social-summary"><div><strong><?= count($friends) ?></strong><span><?= Yii::t('app','Friends') ?></span></div><i></i><div><strong><?= count($incoming) ?></strong><span><?= Yii::t('app','New requests') ?></span></div></div>
  </header>

  <div class="battle-social-layout">
    <section class="battle-card battle-friends-panel">
      <nav class="battle-friend-tabs" aria-label="<?= Yii::t('app','Manage friends') ?>">
        <?php foreach ($tabLabels as $key => $tab): ?>
          <a class="<?= $activeTab === $key ? 'is-active' : '' ?>" href="<?= Url::to(['/vocab-battle/friends', 'tab' => $key]) ?>">
            <span class="material-symbols-outlined notranslate"><?= $tab[0] ?></span><span><?= $tab[1] ?></span>
            <?php if ($counts[$key]): ?><b><?= $counts[$key] ?></b><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>

      <?php if ($activeTab === 'friends'): ?>
        <div class="battle-panel-heading"><div><span class="material-symbols-outlined notranslate">diversity_3</span></div><section><h2><?= Yii::t('app','Friend list') ?></h2><p><?= Yii::t('app','Challenge friends as soon as they are online.') ?></p></section><strong><?= Yii::t('app','{count} people',['count'=>count($friends)]) ?></strong></div>
        <div class="battle-friend-list">
          <?php if (!$friends): ?><div class="battle-empty-state"><span class="material-symbols-outlined notranslate">group_add</span><h2><?= Yii::t('app','Build your first team') ?></h2><p><?= Yii::t('app','Add friends by nickname to practice and compete together.') ?></p><a href="<?= Url::to(['/vocab-battle/friends', 'tab' => 'add']) ?>"><?= Yii::t('app','Find friends now') ?> <span>→</span></a></div><?php endif; ?>
          <?php foreach ($friends as $friend): ?>
            <article class="battle-friend-row" data-friend-user="<?= (int)$friend['id'] ?>">
              <?= $this->render('_avatar', ['username' => $friend['username'], 'avatar' => $friend['avatar'] ?? '', 'class' => 'battle-social-avatar', 'showPresence' => true]) ?>
              <div class="battle-friend-name"><strong><?= Html::encode($friend['username']) ?></strong><small data-friend-status><?= Yii::t('app','Friend offline') ?></small></div>
              <div class="battle-friend-stats"><span><b><?= Yii::$app->formatter->asInteger($friend['rating']) ?></b> <?= Yii::t('app','rating') ?></span><span><?= Yii::t('app','Head-to-head') ?> <b><?= (int)$friend['wins'] ?>–<?= (int)$friend['losses'] ?></b></span></div>
              <button type="button" data-challenge-friend="<?= (int)$friend['id'] ?>" disabled><?= Yii::t('app','Friend offline') ?></button>
            </article>
          <?php endforeach; ?>
        </div>
      <?php elseif ($activeTab === 'requests'): ?>
        <div class="battle-panel-heading"><div><span class="material-symbols-outlined notranslate">mark_email_unread</span></div><section><h2><?= Yii::t('app','Friend requests') ?></h2><p><?= Yii::t('app','Manage people who want to connect with you.') ?></p></section></div>
        <div class="battle-request-group"><h3><?= Yii::t('app','Incoming') ?> <b><?= count($incoming) ?></b></h3>
          <?php if (!$incoming): ?><p class="battle-quiet-state"><?= Yii::t('app','You have no new friend requests.') ?></p><?php endif; ?>
          <?php foreach ($incoming as $friend): ?><article class="battle-friend-row"><?= $this->render('_avatar', ['username' => $friend['username'], 'avatar' => $friend['avatar'] ?? '', 'class' => 'battle-social-avatar is-purple']) ?><div class="battle-friend-name"><strong><?= Html::encode($friend['username']) ?></strong><small><?= Yii::$app->formatter->asInteger($friend['rating']) ?> <?= Yii::t('app','rating') ?></small></div><div class="battle-inline-actions"><?= Html::beginForm(['/vocab-battle/friend-action'], 'post') ?><?= Html::hiddenInput('relation_id', $friend['relationId']) ?><button name="action" value="accept"><?= Yii::t('app','Accept') ?></button><button class="is-link" name="action" value="decline"><?= Yii::t('app','Decline') ?></button><?= Html::endForm() ?></div></article><?php endforeach; ?>
        </div>
        <div class="battle-request-group"><h3><?= Yii::t('app','Sent') ?> <b><?= count($outgoing) ?></b></h3>
          <?php if (!$outgoing): ?><p class="battle-quiet-state"><?= Yii::t('app','There are no pending requests.') ?></p><?php endif; ?>
          <?php foreach ($outgoing as $friend): ?><article class="battle-friend-row"><?= $this->render('_avatar', ['username' => $friend['username'], 'avatar' => $friend['avatar'] ?? '', 'class' => 'battle-social-avatar']) ?><div class="battle-friend-name"><strong><?= Html::encode($friend['username']) ?></strong><small><span class="battle-pending-dot"></span> <?= Yii::t('app','Awaiting acceptance') ?></small></div><?= Html::beginForm(['/vocab-battle/friend-action'], 'post', ['class' => 'battle-inline-actions']) ?><?= Html::hiddenInput('relation_id', $friend['relationId']) ?><button class="is-link" name="action" value="cancel"><?= Yii::t('app','Cancel request') ?></button><?= Html::endForm() ?></article><?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="battle-panel-heading"><div><span class="material-symbols-outlined notranslate">person_search</span></div><section><h2><?= Yii::t('app','Find a companion') ?></h2><p><?= Yii::t('app','Enter an exact nickname to find someone and send a friend request.') ?></p></section></div>
        <form class="battle-friend-search" method="get" action="<?= Html::encode(Yii::$app->request->scriptUrl) ?>">
          <input type="hidden" name="r" value="vocab-battle/friends"><input type="hidden" name="tab" value="add">
          <label for="battle-nickname-search"><?= Yii::t('app',"Friend's nickname") ?></label>
          <div class="battle-search-control"><span class="material-symbols-outlined notranslate">search</span><input id="battle-nickname-search" name="nickname" value="<?= Html::encode($searchNickname) ?>" placeholder="<?= Yii::t('app','Example: thao_pham') ?>" autocomplete="off" autofocus><button><?= Yii::t('app','Find friend') ?></button></div>
          <small><span class="material-symbols-outlined notranslate">info</span> <?= Yii::t('app','Nicknames distinguish dots and underscores.') ?></small>
        </form>

        <?php if ($searchNickname !== ''): ?>
          <div class="battle-search-result">
            <?php if (!$searchResult): ?>
              <div class="battle-search-empty"><span class="material-symbols-outlined notranslate">person_off</span><div><strong><?= Yii::t('app','No user found for “{nickname}”',['nickname'=>Html::encode($searchNickname)]) ?></strong><p><?= Yii::t('app','Check the spelling or ask your friend for their exact nickname.') ?></p></div></div>
            <?php else: ?>
              <span class="battle-result-label"><?= Yii::t('app','SEARCH RESULT') ?></span>
              <article class="battle-profile-result">
                <?= $this->render('_avatar', ['username' => $searchResult['username'], 'avatar' => $searchResult['avatar'] ?? '', 'class' => 'battle-social-avatar battle-profile-avatar']) ?>
                <div class="battle-profile-identity"><strong><?= Html::encode($searchResult['username']) ?></strong><span><i></i> <?= Yii::t('app','EnglishWithHai learner') ?></span></div>
                <div class="battle-profile-metrics"><div><strong><?= Yii::$app->formatter->asInteger($searchResult['rating']) ?></strong><span><?= Yii::t('app','Rating') ?></span></div><div><strong><?= (int)$searchResult['wins'] ?>–<?= (int)$searchResult['losses'] ?></strong><span><?= Yii::t('app','Head-to-head') ?></span></div></div>
                <div class="battle-profile-action">
                  <?php if (!$searchResult['relationStatus']): ?><?= Html::beginForm(['/vocab-battle/friend-action'], 'post') ?><?= Html::hiddenInput('target_user_id', $searchResult['id']) ?><button name="action" value="send"><span class="material-symbols-outlined notranslate">person_add</span> <?= Yii::t('app','Add friend') ?></button><?= Html::endForm() ?>
                  <?php elseif ($searchResult['relationStatus'] === 'accepted'): ?><span class="battle-relation-badge is-friend"><span class="material-symbols-outlined notranslate">check_circle</span> <?= Yii::t('app','Already friends') ?></span>
                  <?php else: ?><span class="battle-relation-badge"><span class="material-symbols-outlined notranslate">schedule</span> <?= $searchResult['requestedByMe'] ? Yii::t('app','Request sent') : Yii::t('app','Awaiting your confirmation') ?></span><?php endif; ?>
                </div>
              </article>
            <?php endif; ?>
          </div>
        <?php else: ?>
          <div class="battle-discovery-tip"><span class="material-symbols-outlined notranslate">lightbulb</span><div><strong><?= Yii::t('app','Quick tip') ?></strong><p><?= Yii::t('app','Copy your nickname from the card on the right and send it to friends.') ?></p></div></div>
        <?php endif; ?>
      <?php endif; ?>
    </section>

    <aside class="battle-social-side">
      <section class="battle-card battle-identity-card"><div class="battle-card-orb"></div><span class="battle-step-label"><?= Yii::t('app','YOUR NICKNAME') ?></span><h2><?= Yii::t('app','Share to connect') ?></h2><p><?= Yii::t('app','This is your unique identity in Vocab Battle.') ?></p><div class="battle-nickname"><span>@</span><?= Html::encode($nickname) ?></div><button type="button" data-copy-nickname="<?= Html::encode($nickname) ?>"><span class="material-symbols-outlined notranslate">content_copy</span> <?= Yii::t('app','Copy nickname') ?></button></section>
      <section class="battle-card battle-howto-card"><div class="battle-side-title"><span class="material-symbols-outlined notranslate">swords</span><div><span class="battle-step-label"><?= Yii::t('app','CHALLENGE') ?></span><h2><?= Yii::t('app','From friendship to a match') ?></h2></div></div><ol><li><b>1</b><div><strong><?= Yii::t('app','Choose an online friend') ?></strong><span><?= Yii::t('app','Status updates in real time.') ?></span></div></li><li><b>2</b><div><strong><?= Yii::t('app','Send a challenge') ?></strong><span><?= Yii::t('app','Choose a level suitable for both players.') ?></span></div></li><li><b>3</b><div><strong><?= Yii::t('app','Start the match') ?></strong><span><?= Yii::t('app','Accept the invitation and enter the match immediately.') ?></span></div></li></ol><div class="battle-ranked-note"><span class="material-symbols-outlined notranslate">workspace_premium</span> <?= Yii::t('app','Matches with friends still count toward the weekly ranking.') ?></div></section>
    </aside>
  </div>
</main>

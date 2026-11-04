<?php

use yii\helpers\Html;

$username = (string)($username ?? '');
$avatar = trim((string)($avatar ?? ''));
$class = trim((string)($class ?? ''));
$showPresence = !empty($showPresence);
$initial = mb_strtoupper(mb_substr($username !== '' ? $username : '?', 0, 1));
?>
<span class="<?= Html::encode($class) ?>">
  <?php if ($avatar !== ''): ?>
    <?= Html::img($avatar, ['alt' => Yii::t('app', 'Avatar of {username}', ['username' => $username]), 'loading' => 'lazy']) ?>
  <?php else: ?>
    <?= Html::encode($initial) ?>
  <?php endif; ?>
  <?php if ($showPresence): ?><i></i><?php endif; ?>
</span>

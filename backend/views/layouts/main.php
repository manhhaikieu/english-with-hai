<?php

/** @var \yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use common\widgets\Alert;
use yii\bootstrap5\Breadcrumbs;
use yii\bootstrap5\Html;
use yii\helpers\Url;

AppAsset::register($this);
$controllerId = Yii::$app->controller->id;
$user         = Yii::$app->user->identity;
$username     = $user === null ? '' : (string)$user->username;
$initial      = $username === '' ? 'A' : mb_strtoupper(mb_substr($username, 0, 1, 'UTF-8'), 'UTF-8');
$avatar       = $user === null ? '' : trim((string)$user->avatar);
$avatarUrl    = $avatar === '' ? '' : (strpos($avatar, '/uploads/avatars/') === 0
    ? Url::to(['/site/avatar', 'id' => $user->id])
    : $avatar);
$navigation   = [
    [
        'label' => Yii::t('app', 'Overview'),
        'items' => [
            ['controller' => 'site', 'label' => Yii::t('app', 'Dashboard'), 'icon' => 'OV', 'url' => ['/site/index']],
        ],
    ],
    [
        'label' => Yii::t('app', 'Learning management'),
        'items' => [
            ['controller' => 'skill-activity', 'label' => Yii::t('app', 'Content'), 'icon' => 'CT', 'url' => ['/skill-activity/index']],
            ['controller' => 'content-catalog', 'label' => Yii::t('app', 'Content catalog'), 'icon' => 'TX', 'url' => ['/content-catalog/index']],
            ['controller' => 'user', 'label' => Yii::t('app', 'Learners'), 'icon' => 'LR', 'url' => ['/user/index']],
            ['controller' => 'skill-attempt', 'label' => Yii::t('app', 'Attempts'), 'icon' => 'AT', 'url' => ['/skill-attempt/index']],
            ['controller' => 'skill-progress', 'label' => Yii::t('app', 'Skill progress'), 'icon' => 'SP', 'url' => ['/skill-progress/index']],
            ['controller' => 'course', 'label' => Yii::t('app', 'Courses'), 'icon' => 'CO', 'url' => ['/course/index']],
            ['controller' => 'user-course', 'label' => Yii::t('app', 'Enrollments'), 'icon' => 'EN', 'url' => ['/user-course/index']],
        ],
    ],
    [
        'label' => Yii::t('app', 'Operations'),
        'items' => [
            ['controller' => 'ai-operations', 'label' => Yii::t('app', 'AI Operations'), 'icon' => 'AI', 'url' => ['/ai-operations/index']],
        ],
    ],
    [
        'label' => Yii::t('app', 'Vocabulary'),
        'items' => [
            ['controller' => 'word', 'label' => Yii::t('app', 'Words'), 'icon' => 'WO', 'url' => ['/word/index']],
            ['controller' => 'user-word-progress', 'label' => Yii::t('app', 'Word progress'), 'icon' => 'WP', 'url' => ['/user-word-progress/index']],
        ],
    ],
];
$topbarEyebrowByController = [
    'site' => Yii::t('app', 'Overview'),
    'skill-activity' => Yii::t('app', 'Learning management'),
    'content-catalog' => Yii::t('app', 'Learning management'),
    'skill-attempt' => Yii::t('app', 'Learning management'),
    'skill-progress' => Yii::t('app', 'Learning management'),
    'user' => Yii::t('app', 'Learning management'),
    'course' => Yii::t('app', 'Learning management'),
    'user-course' => Yii::t('app', 'Learning management'),
    'ai-operations' => Yii::t('app', 'Operations'),
    'word' => Yii::t('app', 'Vocabulary'),
    'user-word-progress' => Yii::t('app', 'Vocabulary'),
];
$indexTitleByController = [];
foreach ($navigation as $navigationGroup) {
    foreach ($navigationGroup['items'] as $navigationItem) {
        $indexTitleByController[$navigationItem['controller']] = $navigationItem['label'];
    }
}
$defaultTopbarTitle = Yii::$app->controller->action->id === 'index'
    ? ($indexTitleByController[$controllerId] ?? $this->title)
    : $this->title;
$topbarTitle = trim((string)($this->params['topbarTitle'] ?? $defaultTopbarTitle));
$topbarEyebrow = (string)($this->params['topbarEyebrow']
    ?? $topbarEyebrowByController[$controllerId]
    ?? Yii::t('app', 'Administration'));
$breadcrumbsInTopbar = !empty($this->params['breadcrumbsInTopbar'])
    && !empty($this->params['breadcrumbs']);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>">
<head>
    <meta charset="<?= Html::encode(Yii::$app->charset) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?> · EnglishWithHai Admin</title>
    <?php $this->head() ?>
</head>
<body class="admin-body">
<?php $this->beginBody() ?>

<?php if (!Yii::$app->user->isGuest): ?>
    <div class="admin-shell" id="admin-shell">
        <aside class="admin-sidebar" id="admin-sidebar" aria-label="Administration navigation">
            <div class="admin-brand-row">
                <a class="admin-brand" href="<?= Url::to(['/site/index']) ?>">
                    <span class="admin-brand-mark" aria-hidden="true">e</span>
                    <span class="admin-brand-copy">
                        <strong>EnglishWithHai</strong>
                        <small><?= Html::encode(Yii::t('app', 'Administration')) ?></small>
                    </span>
                </a>
                <button
                    type="button"
                    class="admin-sidebar-collapse"
                    data-admin-sidebar-collapse
                    data-expand-label="<?= Html::encode(Yii::t('app', 'Expand navigation')) ?>"
                    data-collapse-label="<?= Html::encode(Yii::t('app', 'Collapse navigation')) ?>"
                    aria-controls="admin-sidebar"
                    aria-expanded="true"
                    aria-label="<?= Html::encode(Yii::t('app', 'Collapse navigation')) ?>"
                    title="<?= Html::encode(Yii::t('app', 'Collapse navigation')) ?>"
                ><span data-admin-sidebar-collapse-icon aria-hidden="true">‹</span></button>
                <button type="button" class="admin-sidebar-close" data-admin-sidebar-close aria-label="<?= Html::encode(Yii::t('app', 'Close navigation')) ?>">×</button>
            </div>

            <nav class="admin-navigation">
                <?php foreach ($navigation as $group): ?>
                    <section class="admin-nav-group" aria-label="<?= Html::encode($group['label']) ?>">
                        <h2><?= Html::encode($group['label']) ?></h2>
                        <?php foreach ($group['items'] as $item): ?>
                            <a
                                href="<?= Url::to($item['url']) ?>"
                                class="admin-nav-link<?= $controllerId === $item['controller'] ? ' is-active' : '' ?>"
                                title="<?= Html::encode($item['label']) ?>"
                                <?= $controllerId === $item['controller'] ? 'aria-current="page"' : '' ?>
                            >
                                <span class="admin-nav-icon" aria-hidden="true"><?= Html::encode($item['icon']) ?></span>
                                <span class="admin-nav-label"><?= Html::encode($item['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            </nav>

            <div class="admin-sidebar-account">
                <?= Html::beginForm(['/site/logout'], 'post') ?>
                    <button type="submit" class="admin-nav-link admin-logout-button">
                        <span class="admin-nav-icon" aria-hidden="true">↗</span>
                        <span class="admin-nav-label"><?= Html::encode(Yii::t('app', 'Sign out')) ?></span>
                    </button>
                <?= Html::endForm() ?>
            </div>
        </aside>

        <button type="button" class="admin-sidebar-overlay" data-admin-sidebar-close aria-label="<?= Html::encode(Yii::t('app', 'Close navigation')) ?>"></button>

        <div class="admin-main">
            <header class="admin-topbar">
                <div class="admin-topbar-heading">
                    <button
                        type="button"
                        class="admin-sidebar-toggle"
                        data-admin-sidebar-toggle
                        aria-controls="admin-sidebar"
                        aria-expanded="false"
                        aria-label="<?= Html::encode(Yii::t('app', 'Open navigation')) ?>"
                    >
                        <span aria-hidden="true">☰</span>
                    </button>
                    <?php if ($breadcrumbsInTopbar): ?>
                        <div class="admin-topbar-breadcrumbs">
                            <?= Breadcrumbs::widget(['links' => $this->params['breadcrumbs']]) ?>
                        </div>
                    <?php elseif ($topbarTitle !== ''): ?>
                        <div class="admin-topbar-page-title">
                            <?php if ($topbarEyebrow !== ''): ?>
                                <small><?= Html::encode($topbarEyebrow) ?></small>
                            <?php endif; ?>
                            <h1><?= Html::encode($topbarTitle) ?></h1>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="admin-topbar-actions">
                    <?= $this->render('_language_switcher') ?>
                    <div class="admin-account-summary">
                        <div class="admin-account-copy">
                            <strong><?= Html::encode($username) ?></strong>
                            <span><?= Html::encode(Yii::t('app', 'Administrator')) ?></span>
                        </div>
                        <?php if ($avatarUrl !== ''): ?>
                            <?= Html::img($avatarUrl, [
                                'class' => 'admin-avatar-image',
                                'alt' => Yii::t('app', '{username} avatar', ['username' => $username]),
                                'referrerpolicy' => 'no-referrer',
                            ]) ?>
                        <?php else: ?>
                            <span class="admin-avatar-fallback" aria-label="<?= Html::encode($username) ?>"><?= Html::encode($initial) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </header>

            <main class="admin-content<?= $topbarTitle !== '' ? ' has-topbar-title' : '' ?>" id="main-content">
                <?php if (!$breadcrumbsInTopbar && !empty($this->params['breadcrumbs'])): ?>
                    <div class="admin-breadcrumbs">
                        <?= Breadcrumbs::widget(['links' => $this->params['breadcrumbs']]) ?>
                    </div>
                <?php endif; ?>
                <?= Alert::widget() ?>
                <?= $content ?>
            </main>
        </div>
    </div>
<?php else: ?>
    <?= Alert::widget() ?>
    <?= $content ?>
<?php endif; ?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage(); ?>

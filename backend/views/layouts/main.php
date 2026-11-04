<?php

/** @var \yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use backend\models\BrandLogoUploadForm;
use common\components\BrandLogoStorage;
use common\widgets\Alert;
use yii\bootstrap5\Breadcrumbs;
use yii\bootstrap5\Html;
use yii\helpers\Url;
use yii\helpers\Json;

AppAsset::register($this);
$controllerId = Yii::$app->controller->id;
$user         = Yii::$app->user->identity;
$username     = $user === null ? '' : (string)$user->username;
$initial      = $username === '' ? 'A' : mb_strtoupper(mb_substr($username, 0, 1, 'UTF-8'), 'UTF-8');
$avatar       = $user === null ? '' : trim((string)$user->avatar);
$avatarUrl    = $avatar === '' ? '' : (strpos($avatar, '/uploads/avatars/') === 0
    ? Url::to(['/site/avatar', 'id' => $user->id])
    : $avatar);
$brandLogoForm = new BrandLogoUploadForm();
$brandLogo = (new BrandLogoStorage())->current();
$brandLogoUrl = $brandLogo === null
    ? ''
    : Url::to(['/site/logo', 'v' => $brandLogo['key']]);
$navigation   = [
    [
        'label' => Yii::t('app', 'Overview'),
        'items' => [
            ['controller' => 'site', 'label' => Yii::t('app', 'Dashboard'), 'icon' => 'dashboard', 'url' => ['/site/index']],
        ],
    ],
    [
        'label' => Yii::t('app', 'Learning management'),
        'items' => [
            ['controller' => 'skill-activity', 'label' => Yii::t('app', 'Content'), 'icon' => 'content', 'url' => ['/skill-activity/index']],
            ['controller' => 'content-catalog', 'label' => Yii::t('app', 'Content catalog'), 'icon' => 'catalog', 'url' => ['/content-catalog/index']],
            ['controller' => 'grammar-topic', 'controllers' => ['grammar-topic', 'grammar-lesson', 'grammar-question'], 'label' => Yii::t('app', 'Grammar'), 'icon' => 'grammar', 'url' => ['/grammar-topic/index']],
            ['controller' => 'user', 'label' => Yii::t('app', 'Learners'), 'icon' => 'learners', 'url' => ['/user/index']],
            ['controller' => 'skill-attempt', 'label' => Yii::t('app', 'Attempts'), 'icon' => 'attempts', 'url' => ['/skill-attempt/index']],
            ['controller' => 'skill-progress', 'label' => Yii::t('app', 'Skill progress'), 'icon' => 'skill-progress', 'url' => ['/skill-progress/index']],
            ['controller' => 'course', 'label' => Yii::t('app', 'Courses'), 'icon' => 'courses', 'url' => ['/course/index']],
            ['controller' => 'user-course', 'label' => Yii::t('app', 'Enrollments'), 'icon' => 'enrollments', 'url' => ['/user-course/index']],
        ],
    ],
    [
        'label' => Yii::t('app', 'Operations'),
        'items' => [
            ['controller' => 'ai-operations', 'label' => Yii::t('app', 'AI Operations'), 'icon' => 'ai', 'url' => ['/ai-operations/index']],
        ],
    ],
    [
        'label' => Yii::t('app', 'Vocabulary'),
        'items' => [
            ['controller' => 'word', 'label' => Yii::t('app', 'Words'), 'icon' => 'words', 'url' => ['/word/index']],
            ['controller' => 'user-word-progress', 'label' => Yii::t('app', 'Word progress'), 'icon' => 'word-progress', 'url' => ['/user-word-progress/index']],
        ],
    ],
];
$navigationIcons = [
    'dashboard' => '<svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>',
    'content' => '<svg viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6z"/><path d="M14 3v5h5M9 12h6M9 16h6"/></svg>',
    'catalog' => '<svg viewBox="0 0 24 24"><path d="M3.5 7.5V4h3.5L20 17l-3 3L4 7z"/><circle cx="7" cy="7" r="1"/></svg>',
    'grammar' => '<svg viewBox="0 0 24 24"><path d="M4 18 8.5 6 13 18M5.8 14h5.4"/><path d="M15 11.5h5M17.5 8v9.5"/></svg>',
    'learners' => '<svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3.5 20v-2a5.5 5.5 0 0 1 11 0v2M16 5.5a3 3 0 0 1 0 5.8M17 14a5 5 0 0 1 3.5 4.8V20"/></svg>',
    'attempts' => '<svg viewBox="0 0 24 24"><path d="M3 12h4l2-7 4 14 2-7h6"/></svg>',
    'skill-progress' => '<svg viewBox="0 0 24 24"><path d="M5 20V10M12 20V4M19 20v-7"/></svg>',
    'courses' => '<svg viewBox="0 0 24 24"><path d="m3 8 9-5 9 5-9 5z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg>',
    'enrollments' => '<svg viewBox="0 0 24 24"><rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V2h6v2M9 13l2 2 4-5"/></svg>',
    'ai' => '<svg viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M1 9h3M1 15h3M20 9h3M20 15h3M9 10h.01M15 10h.01M9 14h6"/></svg>',
    'words' => '<svg viewBox="0 0 24 24"><path d="M4 5.5A3.5 3.5 0 0 1 7.5 2H11v18H7.5A3.5 3.5 0 0 0 4 23zM20 5.5A3.5 3.5 0 0 0 16.5 2H13v18h3.5A3.5 3.5 0 0 1 20 23z"/></svg>',
    'word-progress' => '<svg viewBox="0 0 24 24"><path d="M3 18 9 12l4 4 8-10"/><path d="M15 6h6v6"/></svg>',
    'logout' => '<svg viewBox="0 0 24 24"><path d="M10 4H5v16h5M14 8l4 4-4 4M8 12h10"/></svg>',
];
$topbarEyebrowByController = [
    'site' => Yii::t('app', 'Overview'),
    'skill-activity' => Yii::t('app', 'Learning management'),
    'content-catalog' => Yii::t('app', 'Learning management'),
    'grammar-topic' => Yii::t('app', 'Learning management'),
    'grammar-lesson' => Yii::t('app', 'Learning management'),
    'grammar-question' => Yii::t('app', 'Learning management'),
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
                <div class="admin-brand">
                    <?= Html::beginForm(['/site/update-logo'], 'post', [
                        'class' => 'admin-brand-logo-form',
                        'enctype' => 'multipart/form-data',
                        'data-brand-logo-form' => true,
                    ]) ?>
                        <label
                            class="admin-brand-mark admin-brand-logo-control"
                            title="<?= Html::encode(Yii::t('app', 'Update brand logo')) ?>"
                            aria-label="<?= Html::encode(Yii::t('app', 'Update brand logo')) ?>"
                            tabindex="0"
                            data-brand-logo-control
                        >
                            <?php if ($brandLogoUrl !== ''): ?>
                                <img class="admin-brand-logo-image" src="<?= Html::encode($brandLogoUrl) ?>" alt="">
                            <?php else: ?>
                                <span aria-hidden="true">e</span>
                            <?php endif; ?>
                            <span class="admin-brand-logo-edit" aria-hidden="true">
                                <svg viewBox="0 0 24 24"><path d="M12 5h3l1.5 2H20a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2h3.5L9 5z"/><circle cx="12" cy="13" r="4"/></svg>
                            </span>
                            <?= Html::activeFileInput($brandLogoForm, 'logo', [
                                'class' => 'visually-hidden',
                                'accept' => 'image/png,image/jpeg,image/webp',
                                'data-brand-logo-upload' => true,
                                'data-max-size' => 2 * 1024 * 1024,
                                'data-max-width' => 2048,
                                'data-max-height' => 2048,
                                'data-size-error' => Yii::t('app', 'The logo must not exceed 2 MB.'),
                                'data-dimensions-error' => Yii::t('app', 'The logo dimensions must not exceed 2048 × 2048 pixels.'),
                                'data-type-error' => Yii::t('app', 'Please select a PNG, JPG, or WebP image.'),
                            ]) ?>
                        </label>
                        <?= Html::hiddenInput('returnUrl', Yii::$app->request->url) ?>
                    <?= Html::endForm() ?>
                    <a class="admin-brand-copy" href="<?= Url::to(['/site/index']) ?>">
                        <strong>EnglishWithHai</strong>
                        <small><?= Html::encode(Yii::t('app', 'Administration')) ?></small>
                    </a>
                </div>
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
                                class="admin-nav-link<?= in_array($controllerId, $item['controllers'] ?? [$item['controller']], true) ? ' is-active' : '' ?>"
                                title="<?= Html::encode($item['label']) ?>"
                                <?= in_array($controllerId, $item['controllers'] ?? [$item['controller']], true) ? 'aria-current="page"' : '' ?>
                            >
                                <span class="admin-nav-icon" aria-hidden="true"><?= $navigationIcons[$item['icon']] ?></span>
                                <span class="admin-nav-label"><?= Html::encode($item['label']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </section>
                <?php endforeach; ?>
            </nav>

            <div class="admin-sidebar-account">
                <?= Html::beginForm(['/site/logout'], 'post') ?>
                    <button type="submit" class="admin-nav-link admin-logout-button">
                        <span class="admin-nav-icon" aria-hidden="true"><?= $navigationIcons['logout'] ?></span>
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

<script type="application/json" id="admin-i18n"><?= Json::htmlEncode([
    'attempts14' => Yii::t('app', 'Attempts over the last 14 days'),
    'attempts7' => Yii::t('app', 'Attempts over the last 7 days'),
    'noneSelected' => Yii::t('app', 'No activities selected'),
    'codeRequired' => Yii::t('app', 'Code required'),
    'free' => Yii::t('app', 'Free'),
    'unsaved' => Yii::t('app', 'Unsaved changes'),
    'saved' => Yii::t('app', 'No unsaved changes'),
    'pronunciationUnavailable' => Yii::t('app', 'Unable to play pronunciation. Please try again.'),
]) ?></script>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage(); ?>

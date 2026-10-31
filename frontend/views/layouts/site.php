<?php
use frontend\assets\AppAsset;
use frontend\assets\SiteThemeAsset;
use frontend\widgets\CourseNavigation;
use frontend\widgets\ProfileModal;
use common\components\BrandLogoStorage;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this \yii\web\View */
/* @var $content string */
AppAsset::register($this);
SiteThemeAsset::register($this);

$isGuest = Yii::$app->user->isGuest;
$currentRoute = Yii::$app->controller->route;
$brandLogo = (new BrandLogoStorage())->current();
$brandLogoUrl = $brandLogo === null
    ? ''
    : Url::to(['/site/logo', 'v' => $brandLogo['key']]);
$accountInitial = $isGuest
    ? ''
    : mb_strtoupper(mb_substr((string)Yii::$app->user->identity->username, 0, 1, 'UTF-8'), 'UTF-8');
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <meta content="#fbf9f2" name="theme-color"/>
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->registerCsrfMetaTags() ?>
    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('englishWithHaiTheme');
                var preferredTheme = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
                    ? 'dark'
                    : 'light';
                document.documentElement.setAttribute('data-theme', savedTheme || preferredTheme);
            } catch (error) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        }());
    </script>
    <?php $this->head() ?>
</head>
<body class="<?= Html::encode(trim('site-body ' . ($this->params['bodyClass'] ?? ''))) ?>">
<?php $this->beginBody() ?>

<?php if (empty($this->params['hideSiteHeader'])): ?>
<header class="site-desktop-header">
    <div class="site-header-inner">
        <a href="<?= Url::to(['/site/index']) ?>" class="site-brand">
            <?php if ($brandLogoUrl !== ''): ?>
                <img
                    class="site-brand-logo"
                    src="<?= Html::encode($brandLogoUrl) ?>"
                    alt="EnglishWithHai"
                >
            <?php else: ?>
                <span class="site-brand-mark" aria-hidden="true">e</span>
                <span>EnglishWithHai</span>
            <?php endif; ?>
        </a>
        
        <nav class="site-main-nav" id="site-main-navigation" aria-label="<?= Html::encode(Yii::t('app', 'Main navigation')) ?>">
            <?php if ($isGuest): ?>
                <a class="site-nav-link" href="<?= Url::to(['/site/index']) ?>"><?= Html::encode(Yii::t('app', 'Home')) ?></a>
                <?= CourseNavigation::widget(['currentRoute' => $currentRoute]) ?>
                <a class="site-nav-link" href="<?= Url::to(['/practice/index']) ?>"><?= Html::encode(Yii::t('app', 'Practice skills')) ?></a>
                <a class="site-nav-link" href="<?= Url::to(['/grammar/index']) ?>"><?= Html::encode(Yii::t('app', 'Grammar')) ?></a>
                <a class="site-nav-link <?= $currentRoute === 'site/about' ? 'is-active' : '' ?>" href="<?= Url::to(['/site/about']) ?>"><?= Html::encode(Yii::t('app', 'About')) ?></a>
            <?php else: ?>
                <a class="site-nav-link <?= $currentRoute === 'site/index' ? 'is-active' : '' ?>" href="<?= Url::to(['/site/index']) ?>"><?= Html::encode(Yii::t('app', 'Home')) ?></a>
                <?= CourseNavigation::widget(['currentRoute' => $currentRoute]) ?>
                <a class="site-nav-link <?= strpos($currentRoute, 'practice/') === 0 && !in_array($currentRoute, ['practice/history', 'practice/attempt'], true) ? 'is-active' : '' ?>" href="<?= Url::to(['/practice/index']) ?>"><?= Html::encode(Yii::t('app', 'Practice skills')) ?></a>
                <a class="site-nav-link <?= strpos($currentRoute, 'grammar/') === 0 ? 'is-active' : '' ?>" href="<?= Url::to(['/grammar/index']) ?>"><?= Html::encode(Yii::t('app', 'Grammar')) ?></a>
                <a class="site-nav-link <?= in_array($currentRoute, ['practice/history', 'practice/attempt'], true) ? 'is-active' : '' ?>" href="<?= Url::to(['/practice/history']) ?>"><?= Html::encode(Yii::t('app', 'History')) ?></a>
            <?php endif; ?>

            <div class="site-mobile-nav-actions">
                <?php if ($isGuest): ?>
                    <a href="<?= Url::to(['/site/login']) ?>" class="site-mobile-nav-account-link">
                        <span class="material-symbols-outlined notranslate" translate="no">login</span>
                        <span><?= Html::encode(Yii::t('app', 'Login')) ?></span>
                    </a>
                <?php else: ?>
                    <a href="<?= Url::to(['/site/index']) ?>#golden-time" class="site-mobile-nav-account-link js-golden-time-link">
                        <span class="material-symbols-outlined notranslate" translate="no">bolt</span>
                        <span><?= Html::encode(Yii::t('app', 'Golden Time')) ?></span>
                        <strong class="js-golden-time-count" hidden>0</strong>
                    </a>
                    <a href="#" class="site-mobile-nav-account-link js-user-modal-open">
                        <span class="material-symbols-outlined notranslate" translate="no">account_circle</span>
                        <span><?= Html::encode(Yii::t('app', 'Account')) ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </nav>
        
        <div class="site-header-actions">
            <?php if ($isGuest): ?>
                <?= $this->render('_theme_toggle', ['mobile' => false]) ?>
                <?= $this->render('_language_switcher', ['mobile' => false]) ?>
                <a href="<?= Url::to(['/site/login']) ?>" class="site-header-login-link"><?= Html::encode(Yii::t('app', 'Login')) ?></a>
            <?php else: ?>
                <a href="<?= Url::to(['/site/index']) ?>#golden-time" class="site-golden-time-link js-golden-time-link">
                    <span class="material-symbols-outlined notranslate" translate="no">bolt</span>
                    <span><?= Html::encode(Yii::t('app', 'Golden Time')) ?></span>
                    <strong class="js-golden-time-count" hidden>0</strong>
                </a>
                <?= $this->render('_theme_toggle', ['mobile' => false]) ?>
                <?= $this->render('_language_switcher', ['mobile' => false]) ?>
                <a href="#" class="site-account-link js-user-modal-open" title="<?= Html::encode(Yii::t('app', 'Account')) ?>">
                    <?php if (Yii::$app->user->identity->avatar): ?>
                        <img src="<?= yii\helpers\Html::encode(Yii::$app->user->identity->avatar) ?>" alt="Avatar" class="site-account-avatar">
                    <?php else: ?>
                        <span class="site-account-initial"><?= Html::encode($accountInitial) ?></span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        </div>

        <div class="site-mobile-header-actions">
            <?= $this->render('_theme_toggle', ['mobile' => false]) ?>
            <?= $this->render('_language_switcher', ['mobile' => false]) ?>
            <button
                type="button"
                class="site-mobile-menu-toggle js-site-mobile-menu-toggle"
                aria-controls="site-main-navigation"
                aria-expanded="false"
                aria-label="<?= Html::encode(Yii::t('app', 'Main navigation')) ?>"
            >
                <span class="material-symbols-outlined notranslate" translate="no">menu</span>
            </button>
        </div>
    </div>
</header>
<?php endif; ?>

<?php foreach (Yii::$app->session->getAllFlashes() as $type => $message): ?>
    <?php
        $flashClass = $type === 'error'
            ? 'site-flash--error'
            : ($type === 'success'
                ? 'site-flash--success'
                : 'site-flash--info');
    ?>
    <div class="site-flash-container">
        <div class="site-flash <?= $flashClass ?>" role="alert">
            <?= Html::encode($message) ?>
        </div>
    </div>
<?php endforeach; ?>

<?= $content ?>

<?= ProfileModal::widget() ?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage(); ?>

<?php

/** @var \yii\web\View $this */
/** @var string $content */

use backend\assets\AppAsset;
use common\widgets\Alert;
use yii\bootstrap5\Breadcrumbs;
use yii\bootstrap5\Html;
use yii\helpers\Url;

AppAsset::register($this);
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Yii::$app->language ?>" class="h-100">
<head>
    <meta charset="<?= Yii::$app->charset ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <?php $this->registerCsrfMetaTags() ?>
    <title><?= Html::encode($this->title) ?></title>
    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />
    <?php $this->head() ?>
</head>
<body>
<?php $this->beginBody() ?>

<?php if (!Yii::$app->user->isGuest): ?>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="brand">
            CONCEPT
        </div>
        
        <div class="menu-label mt-3">Menu</div>
        
        <a href="<?= Url::to(['/site/index']) ?>" class="nav-link <?= Yii::$app->controller->id == 'site' ? 'active' : '' ?>">
            <span class="material-symbols-outlined">dashboard</span>
            Dashboard
        </a>
        <a href="<?= Url::to(['/user/index']) ?>" class="nav-link <?= Yii::$app->controller->id == 'user' ? 'active' : '' ?>">
            <span class="material-symbols-outlined">group</span>
            Users
        </a>
        <a href="<?= Url::to(['/course/index']) ?>" class="nav-link <?= Yii::$app->controller->id == 'course' ? 'active' : '' ?>">
            <span class="material-symbols-outlined">school</span>
            Courses
        </a>
        <a href="<?= Url::to(['/word/index']) ?>" class="nav-link <?= Yii::$app->controller->id == 'word' ? 'active' : '' ?>">
            <span class="material-symbols-outlined">menu_book</span>
            Words
        </a>
        <a href="<?= Url::to(['/user-course/index']) ?>" class="nav-link <?= Yii::$app->controller->id == 'user-course' ? 'active' : '' ?>">
            <span class="material-symbols-outlined">collections_bookmark</span>
            User Courses
        </a>
        <a href="<?= Url::to(['/user-word-progress/index']) ?>" class="nav-link <?= Yii::$app->controller->id == 'user-word-progress' ? 'active' : '' ?>">
            <span class="material-symbols-outlined">monitoring</span>
            User Progress
        </a>
        
        <div class="menu-label mt-4">Account</div>
        <?= Html::beginForm(['/site/logout'], 'post', ['class' => 'm-0 p-0']) ?>
            <button type="submit" class="nav-link bg-transparent border-0 w-100 text-start" style="cursor:pointer">
                <span class="material-symbols-outlined text-danger">logout</span>
                Logout
            </button>
        <?= Html::endForm() ?>
    </div>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <!-- Topbar -->
        <div class="topbar">
            <div class="topbar-left">
                <span class="text-concept-blue fw-bold fs-4">CONCEPT</span>
            </div>
            <div class="topbar-right d-flex align-items-center gap-4">
                <input type="text" class="search-box" placeholder="Search..">
                <span class="material-symbols-outlined text-muted" style="cursor:pointer;">notifications</span>
                <span class="material-symbols-outlined text-muted" style="cursor:pointer;">grid_view</span>
                <div class="user-profile">
                    <?php if (Yii::$app->user->identity->avatar): ?>
                        <img src="<?= Html::encode(Yii::$app->user->identity->avatar) ?>" alt="User Avatar">
                    <?php else: ?>
                        <img src="https://ui-avatars.com/api/?name=<?= urlencode(Yii::$app->user->identity->username) ?>&background=007bff&color=fff" alt="User Avatar">
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Content Area -->
        <div class="content-area">
            <?= Breadcrumbs::widget([
                'links' => isset($this->params['breadcrumbs']) ? $this->params['breadcrumbs'] : [],
            ]) ?>
            <?= Alert::widget() ?>
            <?= $content ?>
        </div>
    </div>
<?php else: ?>
    <!-- Login layout (No sidebar) -->
    <div class="container-fluid p-0">
        <?= Alert::widget() ?>
        <?= $content ?>
    </div>
<?php endif; ?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage(); ?>

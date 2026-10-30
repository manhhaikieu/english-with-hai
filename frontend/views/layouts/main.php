<?php

/** @var \yii\web\View $this */
/** @var string $content */

use common\widgets\Alert;
use frontend\assets\AppAsset;
use yii\bootstrap5\Breadcrumbs;
use yii\bootstrap5\Html;
use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;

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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@300..700&display=swap" rel="stylesheet">
    <link rel="icon" type="image/jpeg" href="<?= Yii::getAlias('@web/images/logo.jpg') ?>">
    <?php $this->head() ?>
    <style>
        body {
            font-family: 'Quicksand', sans-serif;
            background-color: #f8fafc;
            background-image: 
                radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.12) 0px, transparent 50%),
                radial-gradient(at 50% 0%, rgba(139, 92, 246, 0.1) 0px, transparent 50%),
                radial-gradient(at 100% 0%, rgba(236, 72, 153, 0.08) 0px, transparent 50%),
                radial-gradient(at 50% 100%, rgba(99, 102, 241, 0.06) 0px, transparent 50%);
            background-attachment: fixed;
            color: #0f172a;
            min-height: 100vh;
            padding-top: 120px !important;
            position: relative;
        }
        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: radial-gradient(rgba(99, 102, 241, 0.04) 1px, transparent 0);
            background-size: 24px 24px;
            pointer-events: none;
            z-index: -1;
        }
        .navbar-custom {
            background: rgba(255, 255, 255, 0.75) !important;
            backdrop-filter: blur(16px) !important;
            -webkit-backdrop-filter: blur(16px) !important;
            border-bottom: 1px solid rgba(99, 102, 241, 0.08) !important;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.02) !important;
            padding: 12px 24px !important;
            transition: all 0.3s ease;
        }
        .navbar-custom .navbar-brand {
            padding-top: 0;
            padding-bottom: 0;
            display: flex;
            align-items: center;
        }
        .navbar-custom .nav-link {
            color: #475569 !important;
            font-weight: 500;
            font-size: 15px;
            padding: 6px 16px !important;
            border-radius: 8px;
            transition: all 0.2s ease;
            margin: 0 2px;
        }
        .navbar-custom .nav-link:hover, .navbar-custom .nav-link.active {
            color: #4f46e5 !important;
            background: rgba(99, 102, 241, 0.06);
        }
        .navbar-logged-in .nav-link {
            color: #4b5563 !important;
            font-weight: 600 !important;
            font-size: 15px !important;
            padding: 8px 12px !important;
            margin: 0 8px !important;
            border-radius: 0 !important;
            border-bottom: 2px solid transparent !important;
            background: transparent !important;
        }
        .navbar-logged-in .nav-link:hover, .navbar-logged-in .nav-link.active {
            color: #1d4ed8 !important;
            border-bottom-color: #1d4ed8 !important;
        }
        .navbar-custom .logout-btn {
            background: rgba(239, 68, 68, 0.06) !important;
            color: #ef4444 !important;
            border: 1px solid rgba(239, 68, 68, 0.15) !important;
            font-weight: 600;
            font-size: 14px;
            padding: 8px 16px !important;
            border-radius: 10px !important;
            transition: all 0.2s ease;
        }
        .navbar-custom .logout-btn:hover {
            background: #ef4444 !important;
            color: #ffffff !important;
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.2);
        }
        .navbar-custom .login-btn {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%) !important;
            color: #ffffff !important;
            font-weight: 600;
            font-size: 14px;
            padding: 8px 18px !important;
            border-radius: 10px !important;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.15);
            transition: all 0.2s ease;
            text-decoration: none !important;
        }
        .navbar-custom .login-btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 15px rgba(99, 102, 241, 0.25);
        }
        .dropdown-menu {
            background: rgba(255, 255, 255, 0.9) !important;
            backdrop-filter: blur(16px) !important;
            -webkit-backdrop-filter: blur(16px) !important;
            border: 1px solid rgba(99, 102, 241, 0.08) !important;
            border-radius: 14px !important;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08) !important;
            padding: 8px !important;
            animation: dropdownFadeIn 0.25s ease-out forwards;
        }
        @keyframes dropdownFadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .dropdown-item {
            color: #475569 !important;
            font-size: 14px;
            font-weight: 500;
            padding: 8px 16px !important;
            border-radius: 8px !important;
            transition: all 0.2s ease;
        }
        .dropdown-item:hover {
            background: rgba(99, 102, 241, 0.06) !important;
            color: #4f46e5 !important;
        }
        .dropdown-divider {
            border-top: 1px solid rgba(99, 102, 241, 0.08) !important;
            margin: 6px 0 !important;
        }
        
        /* Nested dropdown CSS */
        .dropdown-submenu-container {
            position: relative;
        }
        .dropdown-submenu-container > a {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .dropdown-submenu-container > a::after {
            content: "";
            display: inline-block;
            margin-left: 0.255em;
            vertical-align: 0.255em;
            border-top: 0.3em solid transparent;
            border-right: 0;
            border-bottom: 0.3em solid transparent;
            border-left: 0.3em solid;
            margin-top: 2px;
        }
        /* Override default caret on items inside nav */
        .dropdown-submenu-container > a.dropdown-toggle::after {
            border-top: 0.3em solid transparent;
            border-right: 0;
            border-bottom: 0.3em solid transparent;
            border-left: 0.3em solid;
        }
        .dropdown-submenu-container > .dropdown-menu {
            top: 0;
            left: 100%;
            margin-top: -8px;
            margin-left: 2px;
            display: none;
            opacity: 0;
            transform: translateY(0) translateX(10px);
        }
        .dropdown-submenu-container:hover > .dropdown-menu {
            display: block;
            opacity: 1;
            transform: translateY(0) translateX(0);
            animation: none; /* override default animation */
            transition: opacity 0.2s ease, transform 0.2s ease;
        }
    </style>
</head>
<body class="<?= Html::encode(trim('d-flex flex-column h-100 ' . ($this->params['bodyClass'] ?? ''))) ?>">
<?php $this->beginBody() ?>

<header>
    <?php
    $isGuest = Yii::$app->user->isGuest;
    
    NavBar::begin([
        'brandLabel' => Html::img('@web/images/logo.jpg', ['alt' => Yii::$app->name, 'style' => 'height: 70px; border-radius: 8px;']),
        'brandUrl' => Yii::$app->homeUrl,
        'options' => [
            'class' => 'navbar navbar-expand-md navbar-light navbar-custom fixed-top' . ($isGuest ? '' : ' navbar-logged-in'),
            'style' => $isGuest ? '' : 'padding: 12px 40px !important; border-bottom: 1px solid #e5e7eb !important; background: #ffffff !important;',
        ],
    ]);
    
    $menuItems = [
        ['label' => Yii::t('app', 'Home'), 'url' => ['/site/index']],
    ];
    
    if (!$isGuest) {
        $courses = \common\models\Course::find()->all();
        
        // Group courses by their category
        $groupedCourses = [];
        foreach ($courses as $c) {
            $cat = $c->getCategory();
            $groupedCourses[$cat][] = $c;
        }

        $courseDropdownItems = [];
        
        $categoryConfig = [
            \common\models\Course::CATEGORY_BASIC_ENGLISH => ['icon' => '📘'],
            \common\models\Course::CATEGORY_BASIC_CHINESE => ['icon' => '🏮'],
            \common\models\Course::CATEGORY_COMMUNICATION => ['icon' => '💼'],
            \common\models\Course::CATEGORY_SPECIALIZED_ENGLISH => ['icon' => '💻'],
            \common\models\Course::CATEGORY_EXAM_PREPARATION => ['icon' => '🎓'],
        ];

        foreach ($categoryConfig as $catName => $conf) {
            if (isset($groupedCourses[$catName])) {
                $subItems = [];
                foreach ($groupedCourses[$catName] as $c) {
                    $subItems[] = [
                        'label' => $c->localizedTitle,
                        'url' => ['/course/view', 'id' => $c->id],
                    ];
                }
                $courseDropdownItems[] = [
                    'label' => $conf['icon'] . ' ' . Yii::t('app', $catName),
                    'items' => $subItems,
                    'options' => ['class' => 'dropdown-submenu-container'],
                ];
            }
        }
        
        $courseDropdownItems[] = '-';
        $courseDropdownItems[] = [
            'label' => Yii::t('app', 'All Courses'),
            'url' => ['/course/index'],
            'linkOptions' => ['style' => 'font-weight: 600; color: #4f46e5; margin-top: 4px; text-align: center;'],
        ];

        $menuItems[] = [
            'label' => Yii::t('app', 'Courses'),
            'items' => $courseDropdownItems,
        ];
    }
    
    $menuItems[] = ['label' => Yii::t('app', 'About'), 'url' => ['/site/about']];
    $menuItems[] = ['label' => Yii::t('app', 'Contact'), 'url' => ['/site/contact']];

    if ($isGuest) {
        $menuItems[] = ['label' => Yii::t('app', 'Sign Up'), 'url' => ['/site/signup']];
    }

    echo Nav::widget([
        'options' => ['class' => 'navbar-nav me-auto mb-2 mb-md-0'],
        'items' => $menuItems,
    ]);
    
    if ($isGuest) {
        echo Html::tag('div', Html::a(Yii::t('app', 'Login'), ['/site/login'], ['class' => 'login-btn']), ['class' => 'd-flex']);
    } else {
        // Right side for logged in
        echo '<div class="d-flex align-items-center ms-auto">';
        echo '<a href="#" class="text-decoration-none me-4" style="color: #1d4ed8; font-size: 20px;"><i class="fa-regular fa-bell"></i></a>';
        echo '<img src="https://placehold.co/100x100/e2e8f0/475569?text=User" alt="User" style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; margin-right: 12px;">';
        
        echo Html::beginForm(['/site/logout'], 'post', ['class' => 'd-flex m-0 p-0'])
            . Html::submitButton(
                Yii::t('app', 'Logout ({username})', ['username' => Yii::$app->user->identity->username]),
                ['class' => 'btn btn-link p-0 text-decoration-none', 'style' => 'font-weight: 600; color: #1d4ed8; font-size: 15px; border: none; background: transparent; box-shadow: none;']
            )
            . Html::endForm();
        echo '</div>';
    }
    
    NavBar::end();
    ?>
</header>

<main role="main" class="flex-shrink-0">
    <div class="container">
        <?= Breadcrumbs::widget([
            'links' => isset($this->params['breadcrumbs']) ? $this->params['breadcrumbs'] : [],
        ]) ?>
        <?= Alert::widget() ?>
        <?= $content ?>
    </div>
</main>

<footer class="footer mt-auto py-3 text-muted">
    <div class="container">
        <p class="float-start">&copy; <?= Html::encode(Yii::$app->name) ?> <?= date('Y') ?></p>
        <p class="float-end"><?= Yii::powered() ?></p>
    </div>
</footer>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage();

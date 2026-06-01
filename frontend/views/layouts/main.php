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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php $this->head() ?>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            background-image: 
                radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.12) 0px, transparent 50%),
                radial-gradient(at 50% 0%, rgba(139, 92, 246, 0.1) 0px, transparent 50%),
                radial-gradient(at 100% 0%, rgba(236, 72, 153, 0.08) 0px, transparent 50%),
                radial-gradient(at 50% 100%, rgba(99, 102, 241, 0.06) 0px, transparent 50%);
            background-attachment: fixed;
            color: #0f172a;
            min-height: 100vh;
            padding-top: 86px !important;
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
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 22px;
            background: linear-gradient(to right, #4f46e5, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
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
    </style>
</head>
<body class="d-flex flex-column h-100">
<?php $this->beginBody() ?>

<header>
    <?php
    NavBar::begin([
        'brandLabel' => 'English with Hai',
        'brandUrl' => Yii::$app->homeUrl,
        'options' => [
            'class' => 'navbar navbar-expand-md navbar-light navbar-custom fixed-top',
        ],
    ]);
    
    $menuItems = [
        ['label' => 'Trang Chủ', 'url' => ['/site/index']],
    ];
    
    if (!Yii::$app->user->isGuest) {
        $courses = \common\models\Course::find()->all();
        
        // Group courses by their category
        $groupedCourses = [];
        foreach ($courses as $c) {
            $cat = $c->getCategory();
            $groupedCourses[$cat][] = $c;
        }

        $courseDropdownItems = [];
        
        // Custom icons and order for categories
        $categoryConfig = [
            'Tiếng Anh cơ bản' => ['icon' => '📘'],
            'Giao tiếp & Công sở' => ['icon' => '💼'],
            'Tiếng Anh chuyên ngành' => ['icon' => '💻'],
            'Luyện thi chứng chỉ' => ['icon' => '🎓'],
        ];

        $isFirst = true;
        foreach ($categoryConfig as $catName => $conf) {
            if (isset($groupedCourses[$catName])) {
                if (!$isFirst) {
                    $courseDropdownItems[] = '-'; // Divider between categories
                }
                $isFirst = false;
                
                // Add a bold dropdown header
                $courseDropdownItems[] = [
                    'label' => $conf['icon'] . ' ' . $catName,
                    'options' => [
                        'class' => 'dropdown-header', 
                        'style' => 'font-weight: 700; color: #1e1b4b; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; padding-top: 6px; padding-bottom: 4px; opacity: 0.8;'
                    ],
                ];
                
                // Add courses of this category
                foreach ($groupedCourses[$catName] as $c) {
                    $courseDropdownItems[] = [
                        'label' => $c->title,
                        'url' => ['/lesson/index', 'course_id' => $c->id],
                        'linkOptions' => ['style' => 'padding-left: 28px;'],
                    ];
                }
            }
        }
        
        // General catalog link at the bottom
        $courseDropdownItems[] = '-';
        $courseDropdownItems[] = [
            'label' => 'Tất Cả Khóa Học',
            'url' => ['/course/index'],
            'linkOptions' => ['style' => 'font-weight: 600; color: #4f46e5; margin-top: 4px;'],
        ];

        $menuItems[] = [
            'label' => 'Khóa Học',
            'items' => $courseDropdownItems,
        ];
    }
    
    $menuItems[] = ['label' => 'Giới Thiệu', 'url' => ['/site/about']];
    $menuItems[] = ['label' => 'Liên Hệ', 'url' => ['/site/contact']];

    if (Yii::$app->user->isGuest) {
        $menuItems[] = ['label' => 'Đăng Ký', 'url' => ['/site/signup']];
    }

    echo Nav::widget([
        'options' => ['class' => 'navbar-nav me-auto mb-2 mb-md-0'],
        'items' => $menuItems,
    ]);
    
    if (Yii::$app->user->isGuest) {
        echo Html::tag('div', Html::a('Đăng Nhập', ['/site/login'], ['class' => 'login-btn']), ['class' => 'd-flex']);
    } else {
        echo Html::beginForm(['/site/logout'], 'post', ['class' => 'd-flex'])
            . Html::submitButton(
                'Đăng Xuất (' . Yii::$app->user->identity->username . ')',
                ['class' => 'btn btn-link logout logout-btn text-decoration-none']
            )
            . Html::endForm();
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

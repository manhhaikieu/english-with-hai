<?php
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this \yii\web\View */
/* @var $content string */
$isGuest = Yii::$app->user->isGuest;
$currentRoute = Yii::$app->controller->route;
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?= Html::encode($this->title) ?></title>
    <?php $this->registerCsrfMetaTags() ?>
    <?php $this->head() ?>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:ital,opsz,wght@0,6..12,200..1000;1,6..12,200..1000&family=Quicksand:wght@300..700&display=swap" rel="stylesheet"/>
    <script id="tailwind-config">
        tailwind.config = {
          darkMode: "class",
          theme: {
            extend: {
              "colors": {
                      "tertiary-fixed": "#79f5ff",
                      "on-tertiary-fixed-variant": "#004f54",
                      "inverse-on-surface": "#f0f1f2",
                      "on-primary-fixed-variant": "#544600",
                      "level-1": "#FF6B6B",
                      "on-error-container": "#93000a",
                      "surface-container-lowest": "#ffffff",
                      "level-3": "#FFEE58",
                      "secondary-fixed": "#ffe07d",
                      "on-tertiary": "#ffffff",
                      "on-error": "#ffffff",
                      "border-soft": "#DFE6E9",
                      "on-primary-fixed": "#221b00",
                      "background": "#f8f9fa",
                      "on-surface-variant": "#4d4732",
                      "on-tertiary-container": "#006a70",
                      "text-muted": "#636E72",
                      "secondary": "#725c00",
                      "text-main": "#2D3436",
                      "on-secondary-container": "#705b00",
                      "error": "#ba1a1a",
                      "primary": "#705d00",
                      "outline-variant": "#d0c6ab",
                      "tertiary": "#00696f",
                      "on-primary-container": "#705e00",
                      "on-background": "#191c1d",
                      "inverse-primary": "#e9c400",
                      "surface-container-high": "#e7e8e9",
                      "level-2": "#FF9F43",
                      "on-primary": "#ffffff",
                      "on-secondary-fixed": "#231b00",
                      "on-secondary-fixed-variant": "#564500",
                      "on-tertiary-fixed": "#002022",
                      "on-secondary": "#ffffff",
                      "surface-container-low": "#f3f4f5",
                      "surface-dim": "#d9dadb",
                      "primary-fixed": "#ffe16d",
                      "secondary-container": "#fed330",
                      "primary-container": "#ffd700",
                      "surface-variant": "#e1e3e4",
                      "surface": "#f8f9fa",
                      "surface-bright": "#f8f9fa",
                      "secondary-fixed-dim": "#ebc31a",
                      "on-surface": "#191c1d",
                      "level-4": "#9BE36D",
                      "surface-container-highest": "#e1e3e4",
                      "primary-fixed-dim": "#e9c400",
                      "tertiary-container": "#00f1ff",
                      "level-5": "#4ECDC4",
                      "surface-tint": "#705d00",
                      "inverse-surface": "#2e3132",
                      "surface-container": "#edeeef",
                      "error-container": "#ffdad6",
                      "tertiary-fixed-dim": "#00dbe8",
                      "outline": "#7e775f"
              },
              "borderRadius": {
                      "DEFAULT": "1rem",
                      "lg": "2rem",
                      "xl": "3rem",
                      "full": "9999px"
              },
              "spacing": {
                      "section-gap": "64px",
                      "margin-mobile": "16px",
                      "container-max": "1140px",
                      "gutter": "24px",
                      "unit": "8px"
              },
              "fontFamily": {
                      "display-xl": ["Quicksand"],
                      "label-bold": ["Nunito Sans"],
                      "headline-lg": ["Quicksand"],
                      "headline-lg-mobile": ["Quicksand"],
                      "body-md": ["Nunito Sans"],
                      "label-sm": ["Nunito Sans"],
                      "body-lg": ["Nunito Sans"],
                      "headline-md": ["Quicksand"]
              },
              "fontSize": {
                      "display-xl": ["48px", {"lineHeight": "56px", "letterSpacing": "-0.02em", "fontWeight": "700"}],
                      "label-bold": ["14px", {"lineHeight": "20px", "letterSpacing": "0.05em", "fontWeight": "700"}],
                      "headline-lg": ["32px", {"lineHeight": "40px", "fontWeight": "700"}],
                      "headline-lg-mobile": ["28px", {"lineHeight": "36px", "fontWeight": "700"}],
                      "body-md": ["16px", {"lineHeight": "24px", "fontWeight": "400"}],
                      "label-sm": ["12px", {"lineHeight": "16px", "fontWeight": "600"}],
                      "body-lg": ["18px", {"lineHeight": "28px", "fontWeight": "400"}],
                      "headline-md": ["24px", {"lineHeight": "32px", "fontWeight": "600"}]
              }
            }
          }
        }
    </script>
    <style>
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        .mochi-shadow, .shadow-mochi {
            box-shadow: 0 20px 40px rgba(112, 93, 0, 0.05);
        }
        .mochi-shadow-hover:hover, .shadow-mochi-hover:hover {
            box-shadow: 0 10px 20px rgba(112, 93, 0, 0.08);
            transform: translateY(2px) scale(0.99);
            transition: all 0.2s ease;
        }
        @keyframes pulse-soft {
            0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(255, 215, 0, 0.4); }
            50% { transform: scale(1.05); box-shadow: 0 0 0 15px rgba(255, 215, 0, 0); }
        }
        .animate-pulse-soft {
            animation: pulse-soft 2s infinite;
        }
        /* Custom scrollbar for the recent words list to maintain minimalist aesthetic */
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: transparent;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background-color: theme('colors.border-soft');
            border-radius: 20px;
        }
    </style>
</head>
<body class="bg-background text-on-background min-h-screen pb-24 md:pb-0 font-body-md text-body-md antialiased selection:bg-primary-container selection:text-on-primary-container">
<?php $this->beginBody() ?>

<header class="hidden md:flex bg-surface shadow-[0_20px_40px_rgba(0,0,0,0.05)] w-full sticky top-0 z-40">
    <div class="flex justify-between items-center w-full px-gutter max-w-container-max mx-auto h-16">
        <a href="<?= Url::to(['/site/index']) ?>" class="font-display-xl text-[28px] leading-[36px] font-bold text-primary tracking-tight" style="text-decoration: none;">MochiLearn</a>
        
<?php
        // Fetch and group courses for dropdown
        $allCourses = \common\models\Course::find()->all();
        $groupedCourses = [];
        foreach ($allCourses as $c) {
            $cat = $c->getCategory();
            $groupedCourses[$cat][] = $c;
        }
        $categoryConfig = [
            'Tiếng Anh cơ bản' => ['icon' => '📘'],
            'Giao tiếp & Công sở' => ['icon' => '💼'],
            'Tiếng Anh chuyên ngành' => ['icon' => '💻'],
            'Luyện thi chứng chỉ' => ['icon' => '🎓'],
        ];
        
        $renderCourseDropdown = function($isCurrentRoute) use ($groupedCourses, $categoryConfig) {
            $activeClass = $isCurrentRoute ? 'text-primary font-bold relative after:absolute after:-bottom-1 after:left-0 after:w-full after:h-[2px] after:bg-primary' : 'text-on-surface-variant font-medium relative';
            $html = '<div class="relative group flex items-center">';
            $html .= '<a class="' . $activeClass . ' font-label-bold text-label-bold hover:text-primary transition-colors duration-200 flex items-center gap-1" style="text-decoration: none;" href="' . Url::to(['/course/index']) . '">';
            $html .= 'Khóa Học <span class="material-symbols-outlined text-sm">expand_more</span></a>';
            
            // Dropdown Menu
            $html .= '<div class="absolute top-full left-0 mt-3 w-64 bg-surface rounded-2xl shadow-mochi border border-border-soft opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50 overflow-hidden">';
            $html .= '<div class="py-2">';
            
            foreach ($categoryConfig as $catName => $conf) {
                if (isset($groupedCourses[$catName])) {
                    $html .= '<div class="px-5 py-3 font-bold text-sm text-primary uppercase tracking-wider bg-surface-variant/30 border-b border-border-soft/50 flex items-center gap-2">' . $conf['icon'] . ' ' . $catName . '</div>';
                    foreach ($groupedCourses[$catName] as $c) {
                        $courseUrl = Url::to(['/course/view', 'id' => $c->id]);
                        $html .= '<a href="' . $courseUrl . '" class="block px-5 py-3 font-body-md text-text-main hover:bg-primary-container hover:text-on-primary-container transition-colors" style="text-decoration: none;">' . Html::encode($c->title) . '</a>';
                    }
                }
            }
            
            $html .= '</div></div></div>';
            return $html;
        };
        ?>
        
        <nav class="flex gap-8 items-center">
            <?php if ($isGuest): ?>
                <a class="text-on-surface-variant font-medium relative font-label-bold text-label-bold hover:text-primary transition-colors duration-200" style="text-decoration: none;" href="<?= Url::to(['/site/index']) ?>">Trang Chủ</a>
                <?= $renderCourseDropdown($currentRoute == 'course/index') ?>
                <a class="text-on-surface-variant font-medium relative font-label-bold text-label-bold hover:text-primary transition-colors duration-200" style="text-decoration: none;" href="#">Giới Thiệu</a>
            <?php else: ?>
                <a class="<?= $currentRoute == 'site/index' ? 'text-primary font-bold relative after:absolute after:-bottom-1 after:left-0 after:w-full after:h-[2px] after:bg-primary' : 'text-on-surface-variant font-medium relative' ?> font-label-bold text-label-bold hover:text-primary transition-colors duration-200" style="text-decoration: none;" href="<?= Url::to(['/site/index']) ?>">Dashboard</a>
                <?= $renderCourseDropdown($currentRoute == 'course/index') ?>
                <a class="text-on-surface-variant font-medium relative font-label-bold text-label-bold hover:text-primary transition-colors duration-200" style="text-decoration: none;" href="#">Bảng Xếp Hạng</a>
            <?php endif; ?>
        </nav>
        
        <div class="flex items-center gap-4">
            <?php if ($isGuest): ?>
                <a href="<?= Url::to(['/site/login']) ?>" class="hidden md:flex bg-primary-container text-on-primary-container px-4 py-2 rounded-full font-label-bold text-label-bold hover:shadow-md active:scale-95 transition-all duration-200" style="text-decoration: none;">Đăng nhập</a>
            <?php else: ?>
                <a href="#" class="active:scale-95 transition-transform text-primary hover:bg-surface-variant p-2 rounded-full flex items-center justify-center" style="text-decoration: none;" title="Tài khoản">
                    <span class="material-symbols-outlined text-3xl" style="font-variation-settings: 'FILL' 0;">account_circle</span>
                </a>
                <a href="<?= Url::to(['/site/logout']) ?>" data-method="post" class="active:scale-95 transition-transform text-primary hover:bg-surface-variant p-2 rounded-full flex items-center justify-center" title="Đăng xuất" style="text-decoration: none;">
                    <span class="material-symbols-outlined text-3xl">logout</span>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?= $content ?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage(); ?>

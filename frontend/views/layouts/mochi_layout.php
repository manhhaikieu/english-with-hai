<?php
use frontend\assets\AppAsset;
use yii\helpers\Html;
use yii\helpers\Url;

/* @var $this \yii\web\View */
/* @var $content string */
AppAsset::register($this);

$isGuest = Yii::$app->user->isGuest;
$currentRoute = Yii::$app->controller->route;
?>
<?php $this->beginPage() ?>
<!DOCTYPE html>
<html lang="<?= Html::encode(Yii::$app->language) ?>">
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
        <a href="<?= Url::to(['/site/index']) ?>" class="font-display-xl text-[28px] leading-[36px] font-bold text-primary tracking-tight" style="text-decoration: none;">EnglishWithHai</a>
        
<?php
        // Fetch and group courses for dropdown
        $allCourses = \common\models\Course::find()->all();
        $groupedCourses = [];
        foreach ($allCourses as $c) {
            $cat = $c->getCategory();
            $groupedCourses[$cat][] = $c;
        }
        $categoryConfig = [
            \common\models\Course::CATEGORY_BASIC_ENGLISH => ['icon' => '📘'],
            \common\models\Course::CATEGORY_BASIC_CHINESE => ['icon' => '🏮'],
            \common\models\Course::CATEGORY_COMMUNICATION => ['icon' => '💼'],
            \common\models\Course::CATEGORY_SPECIALIZED_ENGLISH => ['icon' => '💻'],
            \common\models\Course::CATEGORY_EXAM_PREPARATION => ['icon' => '🎓'],
        ];
        
        $renderCourseDropdown = function($isCurrentRoute) use ($groupedCourses, $categoryConfig) {
            $activeClass = $isCurrentRoute ? 'text-primary font-bold relative after:absolute after:-bottom-1 after:left-0 after:w-full after:h-[2px] after:bg-primary' : 'text-on-surface-variant font-medium relative';
            $html = '<div class="relative group flex items-center">';
            $html .= '<a class="' . $activeClass . ' font-label-bold text-label-bold hover:text-primary transition-colors duration-200 flex items-center gap-1" style="text-decoration: none;" href="' . Url::to(['/course/index']) . '">';
            $html .= Html::encode(Yii::t('app', 'Courses')) . ' <span class="material-symbols-outlined notranslate text-sm" translate="no">expand_more</span></a>';
            
            // Dropdown Menu
            $html .= '<div class="absolute top-full left-0 mt-3 w-max min-w-[16rem] bg-surface rounded-2xl shadow-mochi border border-border-soft opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50 overflow-hidden whitespace-nowrap">';
            $html .= '<div class="py-2">';
            $html .= '<a href="' . Url::to(['/writing/index']) . '" class="writing-link block px-5 py-4 font-bold text-sm text-on-primary-container bg-primary-container/35 hover:bg-primary-container uppercase tracking-wider border-b border-border-soft/50 flex items-center gap-2 transition-colors">✍️ ' . Html::encode(Yii::t('app', 'Writing')) . '</a>';
            
            foreach ($categoryConfig as $catName => $conf) {
                if (isset($groupedCourses[$catName])) {
                    $catUrl = Url::to(['/course/index', 'category' => $catName]);
                    $html .= '<a href="' . $catUrl . '" class="block px-5 py-4 font-bold text-sm text-text-main hover:text-primary hover:bg-surface-variant/50 uppercase tracking-wider border-b border-border-soft/50 flex items-center gap-2 transition-colors" style="text-decoration: none;">' . $conf['icon'] . ' ' . Html::encode(Yii::t('app', $catName)) . '</a>';
                }
            }
            
            $html .= '</div></div></div>';
            return $html;
        };
        ?>
        
        <nav class="flex gap-8 items-center">
            <?php if ($isGuest): ?>
                <a class="text-on-surface-variant font-medium relative font-label-bold text-label-bold hover:text-primary transition-colors duration-200" style="text-decoration: none;" href="<?= Url::to(['/site/index']) ?>"><?= Html::encode(Yii::t('app', 'Home')) ?></a>
                <?= $renderCourseDropdown($currentRoute == 'course/index' || strpos($currentRoute, 'writing/') === 0) ?>
                <a class="<?= $currentRoute == 'course/enrolled' ? 'text-primary font-bold relative after:absolute after:-bottom-1 after:left-0 after:w-full after:h-[2px] after:bg-primary' : 'text-on-surface-variant font-medium relative' ?> font-label-bold text-label-bold hover:text-primary transition-colors duration-200" style="text-decoration: none;" href="<?= Url::to(['/course/enrolled']) ?>"><?= Html::encode(Yii::t('app', 'Enrolled Courses')) ?></a>
                <a class="text-on-surface-variant font-medium relative font-label-bold text-label-bold hover:text-primary transition-colors duration-200" style="text-decoration: none;" href="#"><?= Html::encode(Yii::t('app', 'About')) ?></a>
            <?php else: ?>
                <a class="<?= $currentRoute == 'site/index' ? 'text-primary font-bold relative after:absolute after:-bottom-1 after:left-0 after:w-full after:h-[2px] after:bg-primary' : 'text-on-surface-variant font-medium relative' ?> font-label-bold text-label-bold hover:text-primary transition-colors duration-200" style="text-decoration: none;" href="<?= Url::to(['/site/index']) ?>"><?= Html::encode(Yii::t('app', 'Dashboard')) ?></a>
                <?= $renderCourseDropdown($currentRoute == 'course/index' || strpos($currentRoute, 'writing/') === 0) ?>
                <a class="<?= strpos($currentRoute, 'practice/') === 0 ? 'text-primary font-bold relative after:absolute after:-bottom-1 after:left-0 after:w-full after:h-[2px] after:bg-primary' : 'text-on-surface-variant font-medium relative' ?> font-label-bold text-label-bold hover:text-primary transition-colors duration-200 no-underline" href="<?= Url::to(['/practice/index']) ?>"><?= Html::encode(Yii::t('app', 'Practice skills')) ?></a>
                <a class="<?= $currentRoute == 'course/enrolled' ? 'text-primary font-bold relative after:absolute after:-bottom-1 after:left-0 after:w-full after:h-[2px] after:bg-primary' : 'text-on-surface-variant font-medium relative' ?> font-label-bold text-label-bold hover:text-primary transition-colors duration-200" style="text-decoration: none;" href="<?= Url::to(['/course/enrolled']) ?>"><?= Html::encode(Yii::t('app', 'Enrolled Courses')) ?></a>
            <?php endif; ?>
        </nav>
        
        <div class="flex items-center gap-4">
            <?= $this->render('_language_switcher', ['mobile' => false]) ?>
            <?php if ($isGuest): ?>
                <a href="<?= Url::to(['/site/login']) ?>" class="hidden md:flex bg-primary-container text-on-primary-container px-4 py-2 rounded-full font-label-bold text-label-bold hover:shadow-md active:scale-95 transition-all duration-200" style="text-decoration: none;"><?= Html::encode(Yii::t('app', 'Login')) ?></a>
            <?php else: ?>
                <a href="#" onclick="document.getElementById('user-info-modal').classList.remove('hidden'); document.getElementById('user-info-modal').classList.add('flex'); return false;" class="active:scale-95 transition-transform text-primary hover:bg-surface-variant p-2 rounded-full flex items-center justify-center" style="text-decoration: none;" title="<?= Html::encode(Yii::t('app', 'Account')) ?>">
                    <?php if (Yii::$app->user->identity->avatar): ?>
                        <img src="<?= yii\helpers\Html::encode(Yii::$app->user->identity->avatar) ?>" alt="Avatar" class="w-8 h-8 rounded-full object-cover">
                    <?php else: ?>
                        <span class="material-symbols-outlined notranslate text-3xl" translate="no" style="font-variation-settings: 'FILL' 0;">account_circle</span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>

<?= $this->render('_language_switcher', ['mobile' => true]) ?>

<?php foreach (Yii::$app->session->getAllFlashes() as $type => $message): ?>
    <?php
        $flashClass = $type === 'error'
            ? 'bg-red-50 text-red-700 border-red-200'
            : ($type === 'success'
                ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                : 'bg-blue-50 text-blue-700 border-blue-200');
    ?>
    <div class="max-w-container-max mx-auto px-gutter pt-4">
        <div class="<?= $flashClass ?> border rounded-xl px-4 py-3 font-medium" role="alert">
            <?= Html::encode($message) ?>
        </div>
    </div>
<?php endforeach; ?>

<?= $content ?>

<?php if (!$isGuest): ?>
<!-- User Info Modal -->
<div id="user-info-modal" class="hidden fixed inset-0 z-50 items-center justify-center bg-black/50 backdrop-blur-sm transition-all duration-300">
    <div class="bg-white rounded-3xl p-8 w-full max-w-sm shadow-xl relative animate-fade-in-up">
        <!-- Close button -->
        <button onclick="document.getElementById('user-info-modal').classList.add('hidden'); document.getElementById('user-info-modal').classList.remove('flex');" class="absolute top-4 right-4 text-gray-400 hover:text-gray-600 p-2 rounded-full hover:bg-gray-100 transition-colors">
            <span class="material-symbols-outlined notranslate" translate="no">close</span>
        </button>
        
        <?php 
            $user = Yii::$app->user->identity; 
            $successFlash = Yii::$app->session->getFlash('success');
            $errorFlash = Yii::$app->session->getFlash('error');
        ?>

        <?php if ($successFlash): ?>
            <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-xl text-center font-medium"><?= Html::encode($successFlash) ?></div>
        <?php endif; ?>
        <?php if ($errorFlash): ?>
            <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-xl text-center font-medium"><?= Html::encode($errorFlash) ?></div>
        <?php endif; ?>

        <?= yii\helpers\Html::beginForm(['/site/update-profile'], 'post', ['class' => 'space-y-4', 'enctype' => 'multipart/form-data']) ?>
            <div class="flex flex-col items-center mt-2 mb-2">
                <label for="avatar-upload" class="relative w-24 h-24 bg-primary-container text-primary rounded-full flex items-center justify-center mb-3 shadow-md overflow-hidden cursor-pointer group ring-4 ring-white transition-transform hover:scale-105 active:scale-95">
                    <?php if ($user->avatar): ?>
                        <img src="<?= yii\helpers\Html::encode($user->avatar) ?>" alt="Avatar" class="w-full h-full object-cover" id="avatar-preview">
                    <?php else: ?>
                        <span id="avatar-icon" class="material-symbols-outlined notranslate text-5xl" translate="no" style="font-variation-settings: 'FILL' 1;">account_circle</span>
                        <img src="" alt="Avatar" class="w-full h-full object-cover hidden" id="avatar-preview">
                    <?php endif; ?>
                    
                    <!-- Hover Overlay -->
                    <div class="absolute inset-0 bg-black/40 flex flex-col items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                        <span class="material-symbols-outlined notranslate text-white text-3xl" translate="no">photo_camera</span>
                    </div>
                </label>
                <input id="avatar-upload" type="file" name="avatar" accept="image/*" class="hidden" onchange="if(this.files[0]) { const reader = new FileReader(); reader.onload = function(e) { document.getElementById('avatar-preview').src = e.target.result; document.getElementById('avatar-preview').classList.remove('hidden'); const icon = document.getElementById('avatar-icon'); if(icon) icon.classList.add('hidden'); }; reader.readAsDataURL(this.files[0]); }">
                <h3 class="text-xl font-bold text-on-surface"><?= Html::encode(Yii::t('app', 'Update profile')) ?></h3>
            </div>
            
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1"><?= Html::encode(Yii::t('app', 'Display name')) ?></label>
                <input type="text" name="username" value="<?= Html::encode($user->username) ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all" required>
            </div>
            
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Email</label>
                <input type="email" name="email" value="<?= Html::encode($user->email) ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all" required>
            </div>
            
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1"><?= Html::encode(Yii::t('app', 'Phone number')) ?></label>
                <input type="text" name="phone" value="<?= Html::encode($user->phone ?? '') ?>" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all">
            </div>
            
            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1"><?= Html::encode(Yii::t('app', 'New password (leave blank to keep the current password)')) ?></label>
                <input type="password" name="password" class="w-full px-4 py-2 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary focus:border-primary outline-none transition-all">
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full flex items-center justify-center gap-2 bg-primary hover:bg-primary/90 text-on-primary font-bold py-3 px-4 rounded-xl transition-colors shadow-sm">
                    <span class="material-symbols-outlined notranslate" translate="no">save</span>
                    <?= Html::encode(Yii::t('app', 'Save changes')) ?>
                </button>
            </div>
        <?= Html::endForm() ?>

        <div class="mt-4 border-t border-gray-100 pt-4">
            <a href="<?= Url::to(['/site/logout']) ?>" data-method="post" class="w-full flex items-center justify-center gap-2 bg-[#FEE2E2] hover:bg-[#FECACA] text-[#DC2626] font-bold py-3 px-4 rounded-xl transition-colors" style="text-decoration: none;">
                <span class="material-symbols-outlined notranslate" translate="no">logout</span>
                <?= Html::encode(Yii::t('app', 'Logout')) ?>
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<?php $this->endBody() ?>
</body>
</html>
<?php $this->endPage(); ?>

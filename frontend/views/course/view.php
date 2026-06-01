<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $course->title . ' - MochiLearn';
$this->params['breadcrumbs'][] = ['label' => 'Khóa Học', 'url' => ['index']];
$this->params['breadcrumbs'][] = $course->title;

$totalWords = (int) $course->getWords()->count();
$imgSrc = !empty($course->image) ? htmlspecialchars($course->image) : 'https://placehold.co/800x400/fbbf24/ffffff?text=' . urlencode($course->title);

// Register Google Icons
$this->registerCssFile('https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap');
?>

<div class="max-w-container-md mx-auto px-gutter py-12">
    
    <!-- Course Detail Card -->
    <div class="bg-surface rounded-3xl overflow-hidden shadow-mochi border border-white/50 flex flex-col mb-10">
        
        <!-- Hero Image Header -->
        <div class="relative h-72 md:h-80 w-full overflow-hidden">
            <img src="<?= $imgSrc ?>" alt="<?= Html::encode($course->title) ?>" class="w-full h-full object-cover">
            <!-- Gradient Overlay -->
            <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent"></div>
            
            <!-- Title -->
            <div class="absolute bottom-8 left-8 right-8">
                <h1 class="font-headline-lg text-[32px] md:text-[40px] font-bold text-white mb-2 tracking-tight drop-shadow-md">
                    <?= Html::encode($course->title) ?>
                </h1>
            </div>
        </div>
        
        <!-- Content Area -->
        <div class="p-8 md:p-10 flex flex-col md:flex-row gap-10">
            
            <!-- Left: Description -->
            <div class="flex-1">
                <h3 class="font-headline-sm text-[22px] font-bold text-on-surface mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary" style="font-variation-settings: 'FILL' 1;">info</span>
                    Giới thiệu khóa học
                </h3>
                <div class="font-body-lg text-text-muted leading-relaxed mb-8 whitespace-pre-wrap"><?= Html::encode($course->description ?: 'Một khóa học tuyệt vời giúp bạn nâng cao vốn từ vựng tiếng Anh nhanh chóng. Áp dụng phương pháp ghi nhớ ngắt quãng (Spaced Repetition) thông minh.') ?></div>
                
                <!-- Stats Box -->
                <div class="inline-flex items-center gap-4 bg-primary-container/50 border border-primary/20 py-4 px-6 rounded-2xl">
                    <div class="w-12 h-12 bg-primary rounded-xl flex items-center justify-center text-on-primary shadow-sm">
                        <span class="material-symbols-outlined text-2xl" style="font-variation-settings: 'FILL' 1;">menu_book</span>
                    </div>
                    <div>
                        <div class="font-label-bold text-sm text-on-surface-variant uppercase tracking-wider mb-1">Tổng số từ vựng</div>
                        <div class="font-headline-md text-3xl font-extrabold text-primary"><?= $totalWords ?></div>
                    </div>
                </div>
            </div>
            
            <!-- Right: Action Panel -->
            <div class="w-full md:w-[320px] shrink-0">
                <div class="bg-surface-container-lowest border border-border-soft rounded-3xl p-8 text-center shadow-sm">
                    
                    <?php if ($isEnrolled): ?>
                        <div class="mb-6">
                            <div class="w-16 h-16 bg-level-5/10 text-level-5 rounded-2xl flex items-center justify-center mx-auto mb-4 border border-level-5/20">
                                <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                            </div>
                            <h3 class="font-headline-sm text-xl font-bold text-on-surface mb-2">Đã đăng ký</h3>
                            <p class="font-body-md text-text-muted">Bạn đang học khóa này.</p>
                        </div>
                        
                        <a href="<?= Url::to(['/lesson/index', 'course_id' => $course->id]) ?>" class="block w-full bg-primary text-on-primary font-label-bold text-[16px] py-4 rounded-2xl hover:brightness-105 active:scale-95 transition-all duration-200 shadow-md shadow-primary/30" style="text-decoration: none;">
                            VÀO HỌC NGAY
                        </a>
                        
                    <?php else: ?>
                        <div class="mb-6">
                            <div class="w-16 h-16 bg-primary-container text-primary rounded-2xl flex items-center justify-center mx-auto mb-4 border border-primary/20">
                                <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">rocket_launch</span>
                            </div>
                            <h3 class="font-headline-sm text-xl font-bold text-on-surface mb-2">Tham gia ngay</h3>
                            <p class="font-body-md text-text-muted">Bắt đầu hành trình chinh phục <?= $totalWords ?> từ vựng này.</p>
                        </div>
                        
                        <?= Html::a('ĐĂNG KÝ KHÓA HỌC', ['enroll', 'id' => $course->id], [
                            'class' => 'block w-full bg-primary text-on-primary font-label-bold text-[16px] py-4 rounded-2xl hover:brightness-105 active:scale-95 transition-all duration-200 shadow-md shadow-primary/30 text-center',
                            'style' => 'text-decoration: none;',
                            'data-method' => 'post'
                        ]) ?>
                    <?php endif; ?>
                    
                </div>
            </div>
            
        </div>
    </div>
    
</div>

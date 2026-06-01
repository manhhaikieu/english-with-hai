<?php

/** @var yii\web\View $this */
/** @var common\models\Course[] $courses */
/** @var string|null $activeCategory */

use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $activeCategory ? Html::encode($activeCategory) . ' - MochiLearn' : 'Lộ Trình Khóa Học - MochiLearn';

// Register Google Icons
$this->registerCssFile('https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap');
?>

<div class="max-w-container-max mx-auto px-gutter py-12">
    <!-- Main header selection -->
    <div class="text-center mb-16 max-w-2xl mx-auto">
        <h1 class="font-headline-lg text-headline-lg text-on-surface mb-4 tracking-tight"><?= $activeCategory ? Html::encode($activeCategory) : 'Lộ Trình Khóa Học' ?></h1>
        <p class="font-body-lg text-body-lg text-text-muted">
            Chọn mục tiêu từ vựng của bạn để kích hoạt hệ thống nhắc nhở thông minh <strong class="text-primary font-bold">Thời Điểm Vàng (SRS)</strong>, tối ưu ghi nhớ dài hạn.
        </p>
    </div>

    <?php
    // Group courses by their category
    $groupedCourses = [];
    foreach ($courses as $course) {
        $cat = $course->getCategory();
        $groupedCourses[$cat][] = $course;
    }

    // Category layout configs
    $categoryConfig = [
        'Tiếng Anh cơ bản' => [
            'icon' => 'menu_book', 
            'desc' => 'Hệ thống bài học từ vựng cốt lõi thiết lập nền tảng ngôn ngữ vững chắc.'
        ],
        'Tiếng Trung cơ bản' => [
            'icon' => 'language', 
            'desc' => 'Hệ thống từ vựng tiếng Trung căn bản dành cho người mới bắt đầu.'
        ],
        'Giao tiếp & Công sở' => [
            'icon' => 'work', 
            'desc' => 'Tự tin đàm thoại đời sống và thăng tiến vượt bậc trong môi trường làm việc.'
        ],
        'Tiếng Anh chuyên ngành' => [
            'icon' => 'computer', 
            'desc' => 'Học thuật và thuật ngữ chuyên sâu phục vụ đắc lực cho các ngành nghề phổ biến.'
        ],
        'Luyện thi chứng chỉ' => [
            'icon' => 'school', 
            'desc' => 'Nâng tầm kỹ năng học thuật, chinh phục điểm số cao trong kỳ thi quốc tế.'
        ],
    ];
    ?>

    <?php foreach ($categoryConfig as $catName => $conf): ?>
        <?php if (isset($groupedCourses[$catName])): ?>
            
            <div class="mb-16">
                <!-- Category Section Header -->
                <div class="flex items-center gap-5 mb-8 pb-4 border-b-2 border-border-soft/30">
                    <div class="w-16 h-16 rounded-[20px] bg-primary-container text-primary flex items-center justify-center shadow-sm border border-primary/10">
                        <span class="material-symbols-outlined text-3xl" style="font-variation-settings: 'FILL' 1;"><?= $conf['icon'] ?></span>
                    </div>
                    <div>
                        <h2 class="font-headline-md text-[28px] font-extrabold text-on-surface mb-1 tracking-tight"><?= $catName ?></h2>
                        <p class="font-body-lg text-text-muted"><?= $conf['desc'] ?></p>
                    </div>
                </div>

                <!-- Courses Cards Grid for this category -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <?php foreach ($groupedCourses[$catName] as $course): ?>
                        <?php 
                            $totalWords = (int) $course->getWords()->count();
                            $userId = Yii::$app->user->id;
                            
                            $memorizedCount = 0;
                            $learningCount = 0;
                            
                            if ($userId) {
                                // Get progress counts if logged in
                                $progressQuery = (new \yii\db\Query())
                                    ->from('{{%user_word_progress}}')
                                    ->innerJoin('{{%course_word}}', '{{%user_word_progress}}.word_id = {{%course_word}}.word_id')
                                    ->where(['{{%course_word}}.course_id' => $course->id, '{{%user_word_progress}}.user_id' => $userId]);
                                    
                                $memorizedCount = (int) (clone $progressQuery)->andWhere(['{{%user_word_progress}}.level' => 5])->count();
                                $learningCount = (int) (clone $progressQuery)->andWhere(['between', '{{%user_word_progress}}.level', 1, 4])->count();
                            }
                            
                            $notLearnedCount = max(0, $totalWords - $memorizedCount - $learningCount);
                            
                            // Calculate percentages for the visual bar
                            $memorizedPercent = $totalWords > 0 ? ($memorizedCount / $totalWords) * 100 : 0;
                            $learningPercent = $totalWords > 0 ? ($learningCount / $totalWords) * 100 : 0;
                            $notLearnedPercent = $totalWords > 0 ? ($notLearnedCount / $totalWords) * 100 : 0;
                        ?>
                        <div class="bg-surface rounded-3xl overflow-hidden shadow-mochi border border-white/50 flex flex-col hover:-translate-y-2 hover:shadow-lg transition-all duration-300 group">
                            
                            <div class="relative h-48 overflow-hidden">
                                <img class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" src="<?= $course->image ?>" alt="<?= Html::encode($course->title) ?>" onerror="this.src='https://placehold.co/600x400/fbbf24/ffffff?text=Course';">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                                
                                <div class="absolute bottom-4 left-4 bg-surface/95 backdrop-blur text-text-main px-3 py-1.5 rounded-full font-label-bold text-xs flex items-center gap-1.5 shadow-sm">
                                    <span class="material-symbols-outlined text-primary text-sm" style="font-variation-settings: 'FILL' 1;">book</span>
                                    <span><?= $totalWords ?> <?= ($catName === 'Giao tiếp & Công sở') ? 'câu' : 'từ vựng' ?></span>
                                </div>
                            </div>
                            
                            <div class="p-6 flex flex-col flex-grow">
                                <h3 class="font-headline-sm text-[22px] leading-[28px] font-bold text-on-surface mb-2 group-hover:text-primary transition-colors"><?= Html::encode($course->title) ?></h3>
                                <p class="font-body-md text-text-muted mb-6 flex-grow line-clamp-2"><?= Html::encode($course->description) ?></p>
                                
                                <?php 
                                    $isEnrolled = false;
                                    if ($userId) {
                                        $isEnrolled = \common\models\UserCourse::find()
                                            ->where(['user_id' => $userId, 'course_id' => $course->id])
                                            ->exists();
                                    }
                                ?>
                                
                                <?php if ($isEnrolled): ?>
                                <!-- SRS Progress Panel -->
                                <div class="bg-surface-container-lowest rounded-2xl p-4 border border-border-soft/50 mb-6">
                                    <div class="flex justify-between gap-2 mb-4">
                                        <div class="flex flex-col items-center justify-center bg-emerald-50 rounded-md py-1.5 px-2 flex-1 border border-emerald-200">
                                            <div class="flex items-center gap-0.5 text-emerald-700 font-bold text-[9px] uppercase tracking-wide mb-0.5 whitespace-nowrap">
                                                <span class="material-symbols-outlined text-[12px]" style="font-variation-settings: 'FILL' 1;">task_alt</span> Thuộc
                                            </div>
                                            <span class="font-bold text-base text-emerald-700"><?= $memorizedCount ?></span>
                                        </div>
                                        <div class="flex flex-col items-center justify-center bg-amber-50 rounded-md py-1.5 px-2 flex-1 border border-amber-200">
                                            <div class="flex items-center gap-0.5 text-amber-700 font-bold text-[9px] uppercase tracking-wide mb-0.5 whitespace-nowrap">
                                                <span class="material-symbols-outlined text-[12px]" style="font-variation-settings: 'FILL' 1;">hourglass_bottom</span> Đang học
                                            </div>
                                            <span class="font-bold text-base text-amber-700"><?= $learningCount ?></span>
                                        </div>
                                        <div class="flex flex-col items-center justify-center bg-slate-50 rounded-md py-1.5 px-2 flex-1 border border-slate-200">
                                            <div class="flex items-center gap-0.5 text-slate-700 font-bold text-[9px] uppercase tracking-wide mb-0.5 whitespace-nowrap">
                                                <span class="material-symbols-outlined text-[12px]" style="font-variation-settings: 'FILL' 1;">radio_button_unchecked</span> Chưa học
                                            </div>
                                            <span class="font-bold text-base text-slate-700"><?= $notLearnedCount ?></span>
                                        </div>
                                    </div>
                                    
                                    <div class="flex h-2.5 rounded-full overflow-hidden bg-surface-variant w-full">
                                        <div class="h-full bg-level-5 transition-all duration-500" style="width: <?= $memorizedPercent ?>%"></div>
                                        <div class="h-full bg-level-3 transition-all duration-500" style="width: <?= $learningPercent ?>%"></div>
                                        <div class="h-full bg-border-soft transition-all duration-500" style="width: <?= $notLearnedPercent ?>%"></div>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($isEnrolled): ?>
                                    <a href="<?= Url::to(['/lesson/index', 'course_id' => $course->id]) ?>" class="w-full bg-primary text-on-primary font-label-bold text-label-bold py-3.5 rounded-xl hover:brightness-105 shadow-sm hover:shadow-md active:scale-95 transition-all duration-200 flex items-center justify-center gap-2" style="text-decoration: none;">
                                        HỌC NGAY
                                        <span class="material-symbols-outlined text-lg">play_arrow</span>
                                    </a>
                                <?php else: ?>
                                    <a href="javascript:void(0);" onclick="var code = prompt('Vui lòng nhập mã đăng ký khoá học:'); if(code === 'kieumanhhai') { window.location.href='<?= Url::to(['course/enroll', 'id' => $course->id]) ?>'; } else if (code !== null) { alert('Mã code không chính xác!'); }" class="w-full bg-primary-container text-on-primary-container font-label-bold text-label-bold py-3.5 rounded-xl hover:bg-primary hover:text-on-primary hover:shadow-md active:scale-95 transition-all duration-200 flex items-center justify-center gap-2" style="text-decoration: none;">
                                        ĐĂNG KÝ KHOÁ HỌC
                                        <span class="material-symbols-outlined text-lg">arrow_forward</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

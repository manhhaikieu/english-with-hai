<?php

/** @var yii\web\View $this */
/** @var common\models\Course[] $courses */

$this->title = 'Khóa Học Tiếng Anh - Thời Điểm Vàng (SRS)';

// Register Google Fonts and FontAwesome for premium design
$this->registerCssFile('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap');
$this->registerCssFile('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

$this->registerCss("
    h1, h2, h3, .font-outfit {
        font-family: 'Outfit', sans-serif;
    }
    
    .course-page-container {
        max-width: 1100px;
        margin: 50px auto;
        padding: 0 20px;
    }
    
    .course-header {
        text-align: center;
        margin-bottom: 50px;
        animation: courseFadeIn 0.6s ease-out forwards;
    }
    
    @keyframes courseFadeIn {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .course-main-title {
        font-size: 38px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 12px;
        letter-spacing: -0.5px;
    }
    
    .course-main-desc {
        color: #475569;
        font-size: 16px;
        max-width: 600px;
        margin: 0 auto;
        line-height: 1.6;
    }
    
    /* Course Grid Layout */
    .course-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 30px;
        animation: courseFadeIn 0.8s ease-out forwards;
    }
    
    /* Course Cards */
    .course-card {
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.6);
        border-radius: 24px;
        overflow: hidden;
        box-shadow: 0 15px 35px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
    }
    
    .course-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 25px 50px rgba(15, 23, 42, 0.1);
        border-color: rgba(99, 102, 241, 0.3);
    }
    
    /* Image section */
    .course-image-wrapper {
        position: relative;
        height: 200px;
        overflow: hidden;
    }
    
    .course-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .course-card:hover .course-image {
        transform: scale(1.08);
    }
    
    .course-image-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(to bottom, rgba(15, 23, 42, 0) 40%, rgba(15, 23, 42, 0.7) 100%);
    }
    
    /* Word count badge */
    .word-count-badge {
        position: absolute;
        bottom: 16px;
        left: 20px;
        background: rgba(255, 255, 255, 0.95);
        color: #0f172a;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 6px;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15);
    }
    
    .word-count-badge i {
        color: #6366f1;
    }
    
    /* Content section */
    .course-content {
        padding: 24px;
        display: flex;
        flex-direction: column;
        flex-grow: 1;
        justify-content: space-between;
    }
    
    .course-title {
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 10px;
        line-height: 1.3;
    }
    
    .course-desc {
        color: #475569;
        font-size: 14px;
        line-height: 1.5;
        margin-bottom: 24px;
        flex-grow: 1;
    }
    
    /* Button action */
    .btn-study {
        background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
        color: #ffffff !important;
        padding: 14px 20px;
        border-radius: 14px;
        font-weight: 600;
        text-align: center;
        text-decoration: none !important;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        box-shadow: 0 8px 16px rgba(99, 102, 241, 0.2);
        transition: all 0.3s ease;
    }
    
    .btn-study:hover {
        box-shadow: 0 12px 22px rgba(99, 102, 241, 0.3);
        transform: translateY(-1px);
    }
    
    .btn-study i {
        transition: transform 0.3s ease;
    }
    
    .btn-study:hover i {
        transform: translateX(4px);
    }
    
    /* SRS Multi-segment Progress Bar styling */
    .srs-progress-panel {
        margin-bottom: 24px;
        background: rgba(15, 23, 42, 0.02);
        padding: 14px;
        border-radius: 16px;
        border: 1px solid rgba(15, 23, 42, 0.05);
    }
    
    .srs-indicator-labels {
        display: flex;
        justify-content: space-between;
        font-size: 11px;
        font-weight: 600;
        margin-bottom: 10px;
        gap: 6px;
        flex-wrap: wrap;
    }
    
    .label-item {
        display: flex;
        align-items: center;
        gap: 4px;
    }
    
    .label-item.memorized { color: #10b981; } /* Emerald */
    .label-item.learning { color: #f59e0b; }  /* Amber */
    .label-item.unlearned { color: #64748b; } /* Slate */
    
    .srs-multi-bar {
        display: flex;
        height: 6px;
        border-radius: 10px;
        overflow: hidden;
        background: #e2e8f0;
    }
    
    .bar-segment {
        height: 100%;
        transition: width 0.4s ease;
    }
    
    .segment-memorized { background: #10b981; }
    .segment-learning { background: #f59e0b; }
    .segment-unlearned { background: #cbd5e1; }
    
    /* Category Section headers */
    .category-section-header {
        margin-top: 45px;
        margin-bottom: 24px;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(99, 102, 241, 0.08);
        animation: courseFadeIn 0.6s ease-out forwards;
    }
    
    .category-title {
        font-size: 26px;
        font-weight: 700;
        color: #1e1b4b;
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 0;
    }
    
    .category-title i {
        color: #6366f1;
        font-size: 22px;
    }
    
    .category-subtitle {
        color: #64748b;
        font-size: 14px;
        margin: 6px 0 0 0;
        font-weight: 500;
    }
");

?>

<div class="course-page-container">
    <!-- Main header selection -->
    <div class="course-header">
        <h1 class="course-main-title font-outfit">Lộ Trình Khóa Học</h1>
        <p class="course-main-desc">Chọn mục tiêu từ vựng của bạn để kích hoạt hệ thống nhắc nhở thông minh **Thời Điểm Vàng (SRS)** tối ưu ghi nhớ dài hạn.</p>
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
            'icon' => 'fa-book-open', 
            'desc' => 'Hệ thống bài học từ vựng cốt lõi thiết lập nền tảng ngôn ngữ vững chắc.'
        ],
        'Giao tiếp & Công sở' => [
            'icon' => 'fa-briefcase', 
            'desc' => 'Tự tin đàm thoại đời sống và thăng tiến vượt bậc trong môi trường làm việc.'
        ],
        'Tiếng Anh chuyên ngành' => [
            'icon' => 'fa-laptop-code', 
            'desc' => 'Học thuật và thuật ngữ chuyên sâu phục vụ đắc lực cho các ngành nghề phổ biến.'
        ],
        'Luyện thi chứng chỉ' => [
            'icon' => 'fa-graduation-cap', 
            'desc' => 'Nâng tầm kỹ năng học thuật, chinh phục điểm số cao trong kỳ thi quốc tế.'
        ],
    ];
    ?>

    <?php foreach ($categoryConfig as $catName => $conf): ?>
        <?php if (isset($groupedCourses[$catName])): ?>
            <!-- Category Section Header -->
            <div class="category-section-header">
                <h2 class="category-title font-outfit"><i class="fa-solid <?= $conf['icon'] ?>"></i> <?= $catName ?></h2>
                <p class="category-subtitle"><?= $conf['desc'] ?></p>
            </div>

            <!-- Courses Cards Grid for this category -->
            <div class="course-grid">
                <?php foreach ($groupedCourses[$catName] as $course): ?>
                    <?php 
                        $totalWords = (int) $course->getWords()->count();
                        $userId = Yii::$app->user->id;
                        
                        // Get progress counts
                        $progressQuery = (new \yii\db\Query())
                            ->from('{{%user_word_progress}}')
                            ->innerJoin('{{%course_word}}', '{{%user_word_progress}}.word_id = {{%course_word}}.word_id')
                            ->where(['{{%course_word}}.course_id' => $course->id, '{{%user_word_progress}}.user_id' => $userId]);
                            
                        $memorizedCount = (int) (clone $progressQuery)->andWhere(['{{%user_word_progress}}.level' => 5])->count();
                        $learningCount = (int) (clone $progressQuery)->andWhere(['between', '{{%user_word_progress}}.level', 1, 4])->count();
                        $notLearnedCount = max(0, $totalWords - $memorizedCount - $learningCount);
                        
                        // Calculate percentages for the visual bar
                        $memorizedPercent = $totalWords > 0 ? ($memorizedCount / $totalWords) * 100 : 0;
                        $learningPercent = $totalWords > 0 ? ($learningCount / $totalWords) * 100 : 0;
                        $notLearnedPercent = $totalWords > 0 ? ($notLearnedCount / $totalWords) * 100 : 0;
                    ?>
                    <div class="course-card">
                        <div class="course-image-wrapper">
                            <img class="course-image" src="<?= $course->image ?>" alt="<?= htmlspecialchars($course->title) ?>" onerror="this.src='https://placehold.co/400x200/6366f1/ffffff?text=Course';">
                            <div class="course-image-overlay"></div>
                            
                            <!-- Total words badge -->
                            <div class="word-count-badge">
                                <i class="fa-solid fa-book"></i>
                                <span><?= $totalWords ?> từ vựng</span>
                            </div>
                        </div>
                        
                        <div class="course-content">
                            <div>
                                <h2 class="course-title font-outfit"><?= htmlspecialchars($course->title) ?></h2>
                                <p class="course-desc"><?= htmlspecialchars($course->description) ?></p>
                                
                                <!-- SRS Multi-segment Progress Panel -->
                                <div class="srs-progress-panel">
                                    <div class="srs-indicator-labels">
                                        <span class="label-item memorized"><i class="fa-solid fa-circle-check"></i> Đã thuộc: <strong><?= $memorizedCount ?></strong></span>
                                        <span class="label-item learning"><i class="fa-solid fa-hourglass-half"></i> Đang học: <strong><?= $learningCount ?></strong></span>
                                        <span class="label-item unlearned"><i class="fa-solid fa-circle-minus"></i> Chưa học: <strong><?= $notLearnedCount ?></strong></span>
                                    </div>
                                    
                                    <div class="srs-multi-bar">
                                        <div class="bar-segment segment-memorized" style="width: <?= $memorizedPercent ?>%" title="Đã thuộc: <?= $memorizedCount ?> từ"></div>
                                        <div class="bar-segment segment-learning" style="width: <?= $learningPercent ?>%" title="Đang học: <?= $learningCount ?> từ"></div>
                                        <div class="bar-segment segment-unlearned" style="width: <?= $notLearnedPercent ?>%" title="Chưa học: <?= $notLearnedCount ?> từ"></div>
                                    </div>
                                </div>
                            </div>
                            
                            <a href="<?= yii\helpers\Url::to(['lesson/index', 'course_id' => $course->id]) ?>" class="btn-study">
                                Học Ngay <i class="fa-solid fa-arrow-right-long"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

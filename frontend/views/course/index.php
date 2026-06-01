<?php

/** @var yii\web\View $this */
/** @var common\models\Course[] $courses */

$this->title = 'Khóa Học Tiếng Anh - Thời Điểm Vàng (SRS)';

// Register Google Fonts and FontAwesome for premium design
$this->registerCssFile('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap');
$this->registerCssFile('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

$this->registerCss("
    body {
        font-family: 'Inter', sans-serif;
        background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%) !important;
        color: #0f172a;
        min-height: 100vh;
    }
    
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
");

?>

<div class="course-page-container">
    <!-- Main header selection -->
    <div class="course-header">
        <h1 class="course-main-title font-outfit">Lộ Trình Khóa Học</h1>
        <p class="course-main-desc">Chọn mục tiêu từ vựng của bạn để kích hoạt hệ thống nhắc nhở thông minh **Thời Điểm Vàng (SRS)** tối ưu ghi nhớ dài hạn.</p>
    </div>

    <!-- Courses Cards Grid -->
    <div class="course-grid">
        <?php foreach ($courses as $course): ?>
            <?php 
                $wordsCount = (int) $course->getWords()->count();
            ?>
            <div class="course-card">
                <div class="course-image-wrapper">
                    <img class="course-image" src="<?= $course->image ?>" alt="<?= htmlspecialchars($course->title) ?>" onerror="this.src='https://placehold.co/400x200/6366f1/ffffff?text=Course';">
                    <div class="course-image-overlay"></div>
                    
                    <!-- Total words badge -->
                    <div class="word-count-badge">
                        <i class="fa-solid fa-book"></i>
                        <span><?= $wordsCount ?> từ vựng</span>
                    </div>
                </div>
                
                <div class="course-content">
                    <div>
                        <h2 class="course-title font-outfit"><?= htmlspecialchars($course->title) ?></h2>
                        <p class="course-desc"><?= htmlspecialchars($course->description) ?></p>
                    </div>
                    
                    <a href="<?= yii\helpers\Url::to(['lesson/index', 'course_id' => $course->id]) ?>" class="btn-study">
                        Học Ngay <i class="fa-solid fa-arrow-right-long"></i>
                    </a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

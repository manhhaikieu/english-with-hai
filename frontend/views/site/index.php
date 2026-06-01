<?php

/** @var yii\web\View $this */
/** @var common\models\Course[] $learningCourses */

use yii\helpers\Url;
use yii\helpers\Html;

$this->title = Yii::$app->user->isGuest ? Yii::t('app', 'Home - Explore language potential') : Yii::t('app', 'Home - My Courses');

// Register Google Fonts and FontAwesome
$this->registerCssFile('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap');
$this->registerCssFile('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

?>

<?php if (Yii::$app->user->isGuest): ?>
    <div class="landing-page">
        <!-- Hero Section -->
        <div class="landing-section hero-section">
            <div class="hero-content">
                <h1 class="hero-title font-outfit"><?= Yii::t('app', 'Master a new language every day') ?></h1>
                <p class="hero-desc"><?= Yii::t('app', 'Smart, fun and effective learning method with a community of millions of learners. Explore your language potential today.') ?></p>
                <a href="<?= Url::to(['site/signup']) ?>" class="btn-primary">
                    <?= Yii::t('app', 'Start now for free') ?> <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
            <div class="hero-image">
                <!-- Fallback to a placeholder matching the illustration vibe -->
                <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Students learning together">
            </div>
        </div>

        <!-- Featured Languages -->
        <div class="landing-section">
            <div class="section-header">
                <h2 class="section-title font-outfit"><?= Yii::t('app', 'Featured Languages') ?></h2>
                <p class="section-subtitle"><?= Yii::t('app', 'Choose a language and start your journey') ?></p>
            </div>
            
            <div class="languages-grid">
                <div class="lang-card-main">
                    <i class="fa-solid fa-language"></i>
                    <h3 class="font-outfit"><?= Yii::t('app', 'English') ?></h3>
                    <p><?= Yii::t('app', '12.5M learners') ?></p>
                </div>
                
                <div class="lang-subgrid">
                    <div class="lang-card-small">
                        <img src="https://flagcdn.com/w80/jp.png" alt="Japan" class="lang-flag">
                        <div class="lang-info">
                            <h4 class="font-outfit"><?= Yii::t('app', 'Japanese') ?></h4>
                            <p><?= Yii::t('app', '5.2M learners') ?></p>
                        </div>
                    </div>
                    <div class="lang-card-small">
                        <img src="https://flagcdn.com/w80/kr.png" alt="Korea" class="lang-flag">
                        <div class="lang-info">
                            <h4 class="font-outfit"><?= Yii::t('app', 'Korean') ?></h4>
                            <p><?= Yii::t('app', '3.8M learners') ?></p>
                        </div>
                    </div>
                    <div class="lang-card-small">
                        <img src="https://flagcdn.com/w80/cn.png" alt="China" class="lang-flag">
                        <div class="lang-info">
                            <h4 class="font-outfit"><?= Yii::t('app', 'Chinese') ?></h4>
                            <p><?= Yii::t('app', '8.1M learners') ?></p>
                        </div>
                    </div>
                    <div class="lang-card-small">
                        <img src="https://flagcdn.com/w80/fr.png" alt="France" class="lang-flag">
                        <div class="lang-info">
                            <h4 class="font-outfit"><?= Yii::t('app', 'French') ?></h4>
                            <p><?= Yii::t('app', '2.5M learners') ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Features -->
        <div class="landing-section">
            <div class="section-header">
                <h2 class="section-title font-outfit"><?= Yii::t('app', 'Why choose English with Hai?') ?></h2>
            </div>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon icon-blue"><i class="fa-solid fa-gamepad"></i></div>
                    <h3 class="feature-title font-outfit"><?= Yii::t('app', 'Learn through games') ?></h3>
                    <p class="feature-desc"><?= Yii::t('app', 'Turn learning into fun challenges, helping you stay motivated and remember longer.') ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon icon-green"><i class="fa-solid fa-headset"></i></div>
                    <h3 class="feature-title font-outfit"><?= Yii::t('app', 'Native teachers') ?></h3>
                    <p class="feature-desc"><?= Yii::t('app', 'Practice standard pronunciation and communicate naturally with thousands of experienced native teachers.') ?></p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon icon-orange"><i class="fa-solid fa-route"></i></div>
                    <h3 class="feature-title font-outfit"><?= Yii::t('app', 'Personalized roadmap') ?></h3>
                    <p class="feature-desc"><?= Yii::t('app', 'Smart AI system automatically adjusts lessons to suit your level and goals.') ?></p>
                </div>
            </div>
        </div>

        <!-- Testimonials -->
        <div class="testimonials-wrap">
            <div class="landing-section" style="padding-top: 0; padding-bottom: 0;">
                <div class="section-header">
                    <h2 class="section-title font-outfit"><?= Yii::t('app', 'What do our learners say about us?') ?></h2>
                </div>
                
                <div class="testimonials-grid">
                    <div class="testimonial-card">
                        <div class="quote-mark">"</div>
                        <p class="testimonial-text"><?= Yii::t('app', '"English with Hai really changed the way I learn English. The games are very engaging, I don\'t feel like I \'have to\' learn."') ?></p>
                        <div class="testimonial-author">
                            <img src="https://i.pravatar.cc/150?img=5" alt="Minh Trang" class="author-avatar">
                            <div class="author-info">
                                <h5 class="font-outfit">Minh Trang</h5>
                                <p><?= Yii::t('app', 'University student') ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="testimonial-card">
                        <div class="quote-mark">"</div>
                        <p class="testimonial-text"><?= Yii::t('app', '"The learning path is very clear. I was confident in basic Japanese communication after only 3 months of using the app every day."') ?></p>
                        <div class="testimonial-author">
                            <img src="https://i.pravatar.cc/150?img=11" alt="Hoàng Nam" class="author-avatar">
                            <div class="author-info">
                                <h5 class="font-outfit">Hoàng Nam</h5>
                                <p><?= Yii::t('app', 'Software engineer') ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- CTA Section -->
        <div class="cta-section">
            <div class="cta-box">
                <h2 class="cta-title font-outfit"><?= Yii::t('app', 'Ready to start your journey?') ?></h2>
                <p class="cta-desc"><?= Yii::t('app', 'Sign up today to get a 7-day free trial of all premium courses.') ?></p>
                <a href="<?= Url::to(['site/signup']) ?>" class="btn-primary" style="padding: 18px 40px; font-size: 18px;">
                    <?= Yii::t('app', 'Create a free account') ?>
                </a>
            </div>
        </div>
    </div>

<?php else: ?>
    <!-- LOGGED IN VIEW -->
    <div class="course-page-container">
        <div class="dashboard-header">
            <h1 class="dashboard-title">Tiếp tục hành trình chinh phục ngôn ngữ</h1>
            <p class="dashboard-subtitle">Chào mừng bạn trở lại! Hãy hoàn thành mục tiêu hôm nay nhé.</p>
        </div>

        <?php if (empty($learningCourses)): ?>
            <div class="empty-state" style="margin-bottom: 60px;">
                <i class="fa-solid fa-seedling empty-icon"></i>
                <h3 class="font-outfit mb-3"><?= Yii::t('app', 'You haven\'t started any courses yet!') ?></h3>
                <p class="text-muted mb-4"><?= Yii::t('app', 'Choose a course that fits your goals to start building vocabulary and activate the smart reminder system.') ?></p>
                <a href="<?= Url::to(['course/index']) ?>" class="new-btn-study d-inline-flex align-items-center justify-content-center" style="width: auto; padding: 12px 30px;">
                    <i class="fa-solid fa-compass me-2"></i> <?= Yii::t('app', 'Explore courses') ?>
                </a>
            </div>
        <?php else: ?>
            <div class="new-course-grid">
                <?php foreach ($learningCourses as $course): ?>
                    <?php 
                        $totalWords = (int) $course->getWords()->count();
                        $userId = Yii::$app->user->id;
                        
                        $progressQuery = (new \yii\db\Query())
                            ->from('{{%user_word_progress}}')
                            ->innerJoin('{{%course_word}}', '{{%user_word_progress}}.word_id = {{%course_word}}.word_id')
                            ->where(['{{%course_word}}.course_id' => $course->id, '{{%user_word_progress}}.user_id' => $userId]);
                            
                        $memorizedCount = (int) (clone $progressQuery)->andWhere(['{{%user_word_progress}}.level' => 5])->count();
                        $unmemorizedCount = max(0, $totalWords - $memorizedCount);
                        
                        $imgSrc = !empty($course->image) ? htmlspecialchars($course->image) : 'https://placehold.co/400x200/f3f4f6/a1a1aa?text=' . urlencode($course->title);
                    ?>
                    <div class="new-course-card">
                        <img class="new-course-image" src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($course->title) ?>" onerror="this.src='https://placehold.co/400x200/f3f4f6/a1a1aa?text=Course';">
                        <div class="new-course-content">
                            <h2 class="new-course-title"><?= htmlspecialchars($course->title) ?></h2>
                            
                            <div class="stats-panel" style="margin-bottom: 24px;">
                                <div class="stat-item">
                                    <span class="stat-label"><i class="fa-solid fa-book" style="color: #6366f1;"></i> <?= Yii::t('app', 'Total words') ?></span>
                                    <span class="stat-value"><?= $totalWords ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label"><i class="fa-solid fa-circle-check" style="color: #10b981;"></i> <?= Yii::t('app', 'Memorized') ?></span>
                                    <span class="stat-value learned"><?= $memorizedCount ?></span>
                                </div>
                                <div class="stat-item">
                                    <span class="stat-label"><i class="fa-solid fa-circle-minus" style="color: #ef4444;"></i> <?= Yii::t('app', 'Not memorized') ?></span>
                                    <span class="stat-value unlearned"><?= $unmemorizedCount ?></span>
                                </div>
                            </div>
                            
                            <a href="<?= Url::to(['lesson/index', 'course_id' => $course->id]) ?>" class="new-btn-study" style="border-radius: 12px; font-size: 16px;">
                                Học Ngay <i class="fa-solid fa-play" style="margin-left: 6px; font-size: 14px;"></i>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Suggestions Section -->
        <div class="suggestions-header">
            <h2 class="suggestions-title">Gợi ý cho bạn</h2>
            <a href="#" class="suggestions-view-all">Xem tất cả</a>
        </div>
        
        <div class="suggestions-grid">
            <div class="suggestion-card card-blue">
                <div class="suggestion-icon">
                    <i class="fa-solid fa-brain"></i>
                </div>
                <div class="suggestion-info">
                    <h4>Phương pháp Memory Palace</h4>
                    <p>Luyện ghi nhớ 100 từ mỗi ngày</p>
                </div>
            </div>
            <div class="suggestion-card card-green">
                <div class="suggestion-icon">
                    <i class="fa-solid fa-headset"></i>
                </div>
                <div class="suggestion-info">
                    <h4>Luyện nói AI (Shadowing)</h4>
                    <p>Sửa phát âm chuẩn bản xứ</p>
                </div>
            </div>
            <div class="suggestion-card card-gray">
                <div class="suggestion-icon">
                    <i class="fa-solid fa-users"></i>
                </div>
                <div class="suggestion-info">
                    <h4>Cộng đồng học thuật</h4>
                    <p>Giao lưu với 50.000+ học viên</p>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

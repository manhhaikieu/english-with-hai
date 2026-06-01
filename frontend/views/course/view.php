<?php
use yii\helpers\Html;
use yii\helpers\Url;

$this->title = $course->title;
$this->params['breadcrumbs'][] = ['label' => 'Khóa Học', 'url' => ['index']];
$this->params['breadcrumbs'][] = $this->title;

$totalWords = (int) $course->getWords()->count();
$imgSrc = !empty($course->image) ? htmlspecialchars($course->image) : 'https://placehold.co/800x400/f3f4f6/a1a1aa?text=' . urlencode($course->title);
?>
<div class="course-view-container" style="max-width: 900px; margin: 0 auto; padding: 40px 20px;">
    
    <div class="glass-card" style="border-radius: 20px; overflow: hidden; background: #ffffff; box-shadow: 0 10px 30px rgba(0,0,0,0.05); margin-bottom: 40px;">
        <div style="width: 100%; height: 350px; overflow: hidden; position: relative;">
            <img src="<?= $imgSrc ?>" alt="<?= htmlspecialchars($course->title) ?>" style="width: 100%; height: 100%; object-fit: cover;">
            <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 50%; background: linear-gradient(to top, rgba(0,0,0,0.6), transparent);"></div>
            <h1 style="position: absolute; bottom: 30px; left: 40px; color: #fff; font-family: 'Montserrat', sans-serif; font-size: 36px; font-weight: 700; text-shadow: 0 2px 10px rgba(0,0,0,0.3); margin: 0;">
                <?= Html::encode($course->title) ?>
            </h1>
        </div>
        
        <div style="padding: 40px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 40px; flex-wrap: wrap;">
                
                <div style="flex: 1; min-width: 300px;">
                    <h3 style="font-family: 'Montserrat', sans-serif; font-weight: 600; font-size: 20px; color: #111827; margin-bottom: 16px;">
                        Giới thiệu khóa học
                    </h3>
                    <p style="font-size: 16px; line-height: 1.6; color: #4b5563;">
                        <?= nl2br(Html::encode($course->description ?: 'Một khóa học tuyệt vời giúp bạn nâng cao vốn từ vựng tiếng Anh nhanh chóng. Áp dụng phương pháp ghi nhớ ngắt quãng (Spaced Repetition) thông minh.')) ?>
                    </p>
                    
                    <div style="margin-top: 32px; display: flex; gap: 24px;">
                        <div style="display: flex; align-items: center; gap: 12px; background: #f8fafc; padding: 16px 24px; border-radius: 12px;">
                            <div style="width: 48px; height: 48px; border-radius: 12px; background: #e0e7ff; color: #4f46e5; display: flex; align-items: center; justify-content: center; font-size: 20px;">
                                <i class="fa-solid fa-book"></i>
                            </div>
                            <div>
                                <div style="font-size: 14px; color: #64748b;">Tổng số từ vựng</div>
                                <div style="font-family: 'Montserrat', sans-serif; font-size: 24px; font-weight: 700; color: #1e293b;"><?= $totalWords ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div style="width: 320px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 16px; padding: 32px; text-align: center;">
                    <?php if ($isEnrolled): ?>
                        <div style="margin-bottom: 24px;">
                            <div style="width: 64px; height: 64px; background: #dcfce7; color: #16a34a; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 16px;">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            <h3 style="font-family: 'Montserrat', sans-serif; font-size: 18px; font-weight: 600; color: #111827; margin-bottom: 8px;">Đã đăng ký</h3>
                            <p style="color: #64748b; font-size: 14px;">Bạn đang học khóa này.</p>
                        </div>
                        <a href="<?= Url::to(['/lesson/index', 'course_id' => $course->id]) ?>" 
                           style="display: block; width: 100%; padding: 14px 0; background: #1d4ed8; color: #fff; font-family: 'Montserrat', sans-serif; font-weight: 600; font-size: 16px; border-radius: 12px; text-decoration: none; transition: all 0.2s;">
                            VÀO HỌC NGAY
                        </a>
                    <?php else: ?>
                        <div style="margin-bottom: 24px;">
                            <div style="width: 64px; height: 64px; background: #e0e7ff; color: #4f46e5; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; margin: 0 auto 16px;">
                                <i class="fa-solid fa-graduation-cap"></i>
                            </div>
                            <h3 style="font-family: 'Montserrat', sans-serif; font-size: 18px; font-weight: 600; color: #111827; margin-bottom: 8px;">Tham gia ngay</h3>
                            <p style="color: #64748b; font-size: 14px;">Bắt đầu hành trình chinh phục <?= $totalWords ?> từ vựng này.</p>
                        </div>
                        <?= Html::a('ĐĂNG KÝ KHÓA HỌC', ['enroll', 'id' => $course->id], [
                            'class' => 'btn-enroll',
                            'style' => 'display: block; width: 100%; padding: 14px 0; background: #1d4ed8; color: #fff; font-family: \'Montserrat\', sans-serif; font-weight: 600; font-size: 16px; border-radius: 12px; text-decoration: none; transition: all 0.2s;',
                            'data-method' => 'post'
                        ]) ?>
                    <?php endif; ?>
                </div>
                
            </div>
        </div>
    </div>
</div>

<style>
.btn-enroll:hover {
    background: #1e40af !important;
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(29, 78, 216, 0.3);
}
</style>

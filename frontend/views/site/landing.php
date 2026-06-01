<?php
use yii\helpers\Url;
?>
<main class="flex-grow flex flex-col items-center w-full px-margin-mobile md:px-gutter max-w-container-max mx-auto py-section-gap gap-section-gap">
    <!-- Hero Section -->
    <section class="flex flex-col md:flex-row items-center justify-between w-full gap-8">
        <div class="flex-1 flex flex-col gap-6 items-start">
            <div class="inline-block bg-primary-container text-on-primary-container font-label-bold text-label-bold px-4 py-2 rounded-full">
                Spaced Repetition System
            </div>
            <h1 class="font-display-xl text-display-xl text-on-background">
                Học từ mới thần tốc với <span class="text-primary">Golden Time</span>
            </h1>
            <p class="font-body-lg text-body-lg text-text-muted max-w-lg">
                Thuật toán thông minh tính toán thời điểm vàng để bạn ôn tập. Ghi nhớ lâu hơn, học ít hơn. Trải nghiệm phương pháp học tập không áp lực, hiệu quả cao.
            </p>
            <a href="<?= Url::to(['/site/signup']) ?>" class="bg-primary-container text-on-primary-container font-label-bold text-label-bold px-8 py-4 rounded-full text-lg mochi-shadow-hover flex items-center gap-2" style="text-decoration: none;">
                Bắt đầu ngay
                <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">arrow_forward</span>
            </a>
        </div>
        <div class="flex-1 w-full max-w-md relative">
            <div class="absolute inset-0 bg-primary-container rounded-full opacity-20 blur-3xl"></div>
            <img alt="Cute yellow Mochi mascot" class="w-full h-auto relative z-10 drop-shadow-xl animate-[bounce_3s_ease-in-out_infinite]" src="https://lh3.googleusercontent.com/aida-public/AB6AXuD1zN2LR254vCEtLXuETmPphIen5oA0XlXz10UaUYBWspejgVdNzj5pGKjyV6Q5KJ9mrYrAbOBxNgRsti3u18gIbVpSIuZVjR8jpogNS5JcVq1msyFCfpbFHA7-86olnpYnUhfLPIB5HJF2vt_AgfZ2kPB6CHxheND_jQzICR2hLPAGBYJqsN9bQ0V4Hax-dhVPs_Ntndy3AgPiqTq9Aeoi-Pd45JQp1fMeLdxLCqYFEBMOLNBwNwfW6xvSm-PT9GolRjZPuFF4j_30"/>
        </div>
    </section>

    <!-- How it Works -->
    <section class="w-full flex flex-col items-center gap-12">
        <div class="text-center max-w-2xl">
            <h2 class="font-headline-lg text-headline-lg text-on-background mb-4">Phương pháp học tập khoa học</h2>
            <p class="font-body-md text-body-md text-text-muted">Chỉ cần 3 bước đơn giản để làm chủ từ vựng</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 w-full">
            <div class="bg-surface-container-lowest rounded-DEFAULT p-8 mochi-shadow flex flex-col items-center text-center gap-4 relative overflow-hidden group">
                <div class="absolute -right-4 -top-4 w-24 h-24 bg-level-1/10 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
                <div class="w-16 h-16 bg-level-1/20 text-level-1 rounded-full flex items-center justify-center mb-2 z-10">
                    <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">auto_stories</span>
                </div>
                <h3 class="font-headline-md text-headline-md text-on-background z-10">1. Học từ mới</h3>
                <p class="font-body-md text-body-md text-text-muted z-10">Tiếp xúc với từ vựng qua flashcard thông minh, thiết kế tối giản giúp tập trung cao độ.</p>
            </div>
            <div class="bg-surface-container-lowest rounded-DEFAULT p-8 mochi-shadow flex flex-col items-center text-center gap-4 relative overflow-hidden group">
                <div class="absolute -right-4 -top-4 w-24 h-24 bg-level-3/10 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
                <div class="w-16 h-16 bg-level-3/20 text-on-primary-fixed-variant rounded-full flex items-center justify-center mb-2 z-10">
                    <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">memory</span>
                </div>
                <h3 class="font-headline-md text-headline-md text-on-background z-10">2. Thuật toán tính toán</h3>
                <p class="font-body-md text-body-md text-text-muted z-10">Hệ thống phân tích lịch sử học tập của bạn để dự đoán chính xác thời điểm bạn sắp quên từ.</p>
            </div>
            <div class="bg-surface-container-lowest rounded-DEFAULT p-8 mochi-shadow flex flex-col items-center text-center gap-4 relative overflow-hidden group">
                <div class="absolute -right-4 -top-4 w-24 h-24 bg-level-5/10 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
                <div class="w-16 h-16 bg-level-5/20 text-level-5 rounded-full flex items-center justify-center mb-2 z-10">
                    <span class="material-symbols-outlined text-4xl" style="font-variation-settings: 'FILL' 1;">alarm_on</span>
                </div>
                <h3 class="font-headline-md text-headline-md text-on-background z-10">3. Thời điểm vàng</h3>
                <p class="font-body-md text-body-md text-text-muted z-10">Nhắc nhở ôn tập đúng lúc (Golden Time) - giúp chuyển từ vựng vào trí nhớ dài hạn hiệu quả nhất.</p>
            </div>
        </div>
    </section>

    <!-- Bottom CTA -->
    <section class="w-full bg-surface-container-low rounded-xl p-12 text-center flex flex-col items-center gap-6 mt-8">
        <h2 class="font-headline-lg text-headline-lg text-on-background">Sẵn sàng để ghi nhớ tốt hơn?</h2>
        <p class="font-body-md text-body-md text-text-muted max-w-md">Hàng ngàn người dùng đã cải thiện vốn từ vựng của họ với MochiLearn.</p>
        <a href="<?= Url::to(['/site/signup']) ?>" class="bg-primary-container text-on-primary-container font-label-bold text-label-bold px-8 py-4 rounded-full text-lg mochi-shadow-hover mt-4" style="text-decoration: none;">
            Tạo tài khoản miễn phí
        </a>
    </section>
</main>

<!-- BottomNavBar (Mobile Only) -->
<nav class="fixed bottom-0 w-full z-50 flex justify-around items-center px-4 py-2 md:hidden bg-surface shadow-[0_-10px_30px_rgba(0,0,0,0.05)] rounded-t-xl">
    <a href="<?= Url::to(['/site/index']) ?>" class="flex flex-col items-center justify-center bg-primary-container text-on-primary-container rounded-xl p-2 active:scale-90 transition-all duration-150 w-16" style="text-decoration: none;">
        <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">home</span>
        <span class="font-label-sm text-label-sm mt-1">Home</span>
    </a>
    <a href="<?= Url::to(['/site/login']) ?>" class="flex flex-col items-center justify-center text-on-surface-variant p-2 hover:bg-surface-variant rounded-xl active:scale-90 transition-all duration-150 w-16" style="text-decoration: none;">
        <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 0;">person</span>
        <span class="font-label-sm text-label-sm mt-1">Login</span>
    </a>
</nav>

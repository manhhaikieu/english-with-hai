<?php

/** @var yii\web\View $this */
/** @var common\models\Word[] $words */
/** @var common\models\Course $course */

$this->title = 'Khóa Học: ' . $course->title . ' - Thời Điểm Vàng (SRS)';

// Register Google Fonts and FontAwesome for premium design
$this->registerCssFile('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap');
$this->registerCssFile('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

// Add beautiful CSS
$this->registerCss("
    body {
        font-family: 'Inter', sans-serif;
        background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%);
        color: #f1f5f9;
        min-height: 100vh;
    }
    
    h1, h2, h3, .font-outfit {
        font-family: 'Outfit', sans-serif;
    }
    
    .srs-container {
        max-width: 800px;
        margin: 40px auto;
        padding: 20px;
        position: relative;
    }
    
    /* Header styling */
    .srs-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        background: rgba(30, 41, 59, 0.4);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        padding: 16px 24px;
        border-radius: 20px;
        border: 1px solid rgba(255, 255, 255, 0.05);
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.2);
    }
    
    .srs-title {
        font-size: 24px;
        font-weight: 700;
        background: linear-gradient(to right, #a78bfa, #818cf8);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin: 0;
    }
    
    .progress-bar-container {
        flex-grow: 1;
        max-width: 300px;
        margin: 0 20px;
        background: rgba(255, 255, 255, 0.1);
        height: 8px;
        border-radius: 10px;
        overflow: hidden;
        position: relative;
    }
    
    .progress-bar-fill {
        height: 100%;
        background: linear-gradient(to right, #818cf8, #a78bfa);
        width: 0%;
        transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .progress-text {
        font-size: 14px;
        color: #94a3b8;
        font-weight: 500;
        min-width: 50px;
        text-align: right;
    }
    
    /* Flashcard Container and CSS 3D Flip */
    .flashcard-wrapper {
        perspective: 1200px;
        width: 100%;
        max-width: 550px;
        height: 380px;
        margin: 0 auto 30px auto;
        cursor: pointer;
    }
    
    .flashcard {
        width: 100%;
        height: 100%;
        position: relative;
        transform-style: preserve-3d;
        transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
        border-radius: 24px;
    }
    
    .flashcard.flipped {
        transform: rotateY(180deg);
    }
    
    .card-face {
        position: absolute;
        width: 100%;
        height: 100%;
        backface-visibility: hidden;
        -webkit-backface-visibility: hidden;
        border-radius: 24px;
        padding: 30px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        align-items: center;
        box-sizing: border-box;
        border: 1px solid rgba(255, 255, 255, 0.08);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
    }
    
    /* Front face of card */
    .card-front {
        background: linear-gradient(135deg, rgba(30, 41, 59, 0.7) 0%, rgba(15, 23, 42, 0.8) 100%);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
    }
    
    /* Back face of card */
    .card-back {
        background: linear-gradient(135deg, rgba(15, 23, 42, 0.8) 0%, rgba(30, 41, 59, 0.7) 100%);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        transform: rotateY(180deg);
    }
    
    /* Card content components */
    .word-image {
        width: 120px;
        height: 120px;
        object-fit: cover;
        border-radius: 20px;
        border: 2px solid rgba(255, 255, 255, 0.1);
        margin-bottom: 10px;
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
    }
    
    .word-text {
        font-size: 38px;
        font-weight: 700;
        letter-spacing: -0.5px;
        margin: 10px 0 5px 0;
        background: linear-gradient(to right, #ffffff, #e2e8f0);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    
    .word-phonetic {
        font-size: 18px;
        color: #a78bfa;
        font-weight: 500;
        margin-bottom: 15px;
    }
    
    .audio-btn {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: rgba(129, 140, 248, 0.15);
        border: 1px solid rgba(129, 140, 248, 0.3);
        color: #818cf8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .audio-btn:hover {
        background: #818cf8;
        color: #ffffff;
        transform: scale(1.1);
        box-shadow: 0 0 15px rgba(129, 140, 248, 0.4);
    }
    
    .flip-hint {
        font-size: 13px;
        color: #64748b;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    
    /* Back card content */
    .word-definition {
        font-size: 26px;
        font-weight: 600;
        color: #f1f5f9;
        text-align: center;
        margin-top: 20px;
    }
    
    .example-container {
        background: rgba(255, 255, 255, 0.03);
        padding: 18px 22px;
        border-radius: 16px;
        border: 1px solid rgba(255, 255, 255, 0.05);
        width: 100%;
        margin-top: 15px;
    }
    
    .word-example {
        font-style: italic;
        color: #cbd5e1;
        font-size: 15px;
        line-height: 1.5;
        text-align: center;
        margin-bottom: 8px;
    }
    
    .word-example-translation {
        color: #94a3b8;
        font-size: 14px;
        text-align: center;
        margin: 0;
    }
    
    /* Buttons action panel */
    .action-panel {
        display: flex;
        justify-content: center;
        gap: 20px;
        width: 100%;
        max-width: 550px;
        margin: 0 auto;
    }
    
    .srs-btn {
        flex: 1;
        padding: 16px 28px;
        border-radius: 16px;
        font-size: 16px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: none;
        outline: none;
    }
    
    .btn-wrong {
        background: rgba(239, 68, 68, 0.1);
        border: 1px solid rgba(239, 68, 68, 0.25);
        color: #f87171;
    }
    
    .btn-wrong:hover {
        background: #ef4444;
        color: #ffffff;
        box-shadow: 0 8px 20px rgba(239, 68, 68, 0.4);
        transform: translateY(-2px);
    }
    
    .btn-correct {
        background: rgba(16, 185, 129, 0.1);
        border: 1px solid rgba(16, 185, 129, 0.25);
        color: #34d399;
    }
    
    .btn-correct:hover {
        background: #10b981;
        color: #ffffff;
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);
        transform: translateY(-2px);
    }
    
    /* Success / Finish screen */
    .finish-screen {
        text-align: center;
        padding: 50px 30px;
        background: rgba(30, 41, 59, 0.4);
        backdrop-filter: blur(16px);
        border-radius: 30px;
        border: 1px solid rgba(255, 255, 255, 0.05);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        max-width: 550px;
        margin: 40px auto;
        display: none;
        animation: fadeIn 0.5s ease-out forwards;
    }
    
    .finish-icon {
        font-size: 80px;
        color: #10b981;
        margin-bottom: 20px;
        filter: drop-shadow(0 0 15px rgba(16, 185, 129, 0.3));
        animation: scaleIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
    }
    
    .finish-title {
        font-size: 32px;
        font-weight: 700;
        margin-bottom: 12px;
        background: linear-gradient(to right, #34d399, #6ee7b7);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    
    .finish-desc {
        color: #94a3b8;
        font-size: 16px;
        line-height: 1.6;
        margin-bottom: 30px;
    }
    
    .btn-restart {
        background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
        color: #ffffff;
        padding: 14px 30px;
        border-radius: 14px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        box-shadow: 0 8px 20px rgba(99, 102, 241, 0.3);
        transition: all 0.3s ease;
    }
    
    .btn-restart:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 25px rgba(99, 102, 241, 0.4);
    }
    
    /* Animations */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @keyframes scaleIn {
        from { transform: scale(0.5); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    
    .card-transition {
        animation: cardNext 0.4s cubic-bezier(0.4, 0, 0.2, 1) forwards;
    }
    
    @keyframes cardNext {
        0% { transform: scale(1) translateY(0); opacity: 1; }
        50% { transform: scale(0.8) translateY(-20px); opacity: 0; }
        51% { transform: rotateY(0deg) scale(0.8) translateY(20px); opacity: 0; }
        100% { transform: rotateY(0deg) scale(1) translateY(0); opacity: 1; }
    }
    
    /* Ripple indicator for feedback */
    .ripple-feedback {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        border-radius: 24px;
        pointer-events: none;
        opacity: 0;
        z-index: 10;
        transition: all 0.4s ease;
    }
    
    .ripple-correct {
        box-shadow: inset 0 0 50px rgba(16, 185, 129, 0.6);
        animation: flashRipple 0.5s ease-out;
    }
    
    .ripple-wrong {
        box-shadow: inset 0 0 50px rgba(239, 68, 68, 0.6);
        animation: flashRipple 0.5s ease-out;
    }
    
    @keyframes flashRipple {
        0% { opacity: 0; }
        50% { opacity: 1; }
        100% { opacity: 0; }
    }
");

?>

<div class="srs-container">
    <?php if (empty($words)): ?>
        <!-- Already caught up screen -->
        <div class="finish-screen" style="display: block;">
            <div class="finish-icon"><i class="fa-solid fa-circle-check"></i></div>
            <h2 class="finish-title">Tuyệt Vời!</h2>
            <p class="finish-desc">Hiện tại bạn đã ôn tập hết toàn bộ từ vựng đến hạn. <br>Hãy quay lại khi hệ thống kích hoạt thông báo "Thời Điểm Vàng" ôn tập tiếp theo nhé!</p>
            <a href="<?= yii\helpers\Url::to(['course/index']) ?>" class="btn-restart">
                <i class="fa-solid fa-list"></i> Chọn Khóa Học Khác
            </a>
        </div>
    <?php else: ?>
        <!-- Header session progress -->
        <div class="srs-header">
            <h1 class="srs-title font-outfit"><?= htmlspecialchars($course->title) ?></h1>
            <div class="progress-bar-container">
                <div id="progressBar" class="progress-bar-fill"></div>
            </div>
            <span id="progressText" class="progress-text">0 / <?= count($words) ?></span>
        </div>

        <!-- Flashcard Interface -->
        <div class="flashcard-wrapper" onclick="flipCard()">
            <div id="flashcard" class="flashcard">
                <div id="rippleFeedback" class="ripple-feedback"></div>
                
                <!-- Mặt trước -->
                <div class="card-face card-front">
                    <!-- Image illustration -->
                    <img id="cardImage" class="word-image" src="" alt="word illustration" onerror="this.src='https://placehold.co/150x150/1e1b4b/ffffff?text=Vocabulary';">
                    
                    <div class="text-center" style="display: flex; flex-direction: column; align-items: center;">
                        <h2 id="cardWord" class="word-text font-outfit"></h2>
                        <span id="cardPhonetic" class="word-phonetic"></span>
                    </div>

                    <!-- Speaker audio playing -->
                    <button class="audio-btn" onclick="playPronunciation(event)">
                        <i class="fa-solid fa-volume-high"></i>
                    </button>

                    <div class="flip-hint">
                        <i class="fa-solid fa-rotate"></i> Nhấp chuột để xem nghĩa từ
                    </div>
                </div>

                <!-- Mặt sau -->
                <div class="card-face card-back">
                    <div style="height: 48px;"></div> <!-- placeholder balance -->
                    
                    <div style="display: flex; flex-direction: column; align-items: center;">
                        <h3 id="cardDefinition" class="word-definition"></h3>
                        
                        <div class="example-container">
                            <p id="cardExample" class="word-example"></p>
                            <p id="cardExampleTranslation" class="word-example-translation"></p>
                        </div>
                    </div>

                    <div class="flip-hint">
                        <i class="fa-solid fa-rotate"></i> Nhấp chuột để quay lại mặt trước
                    </div>
                </div>
            </div>
        </div>

        <!-- Interaction Buttons Panel -->
        <div class="action-panel">
            <button class="srs-btn btn-wrong" onclick="submitReview(false)">
                <i class="fa-solid fa-circle-xmark"></i> Chưa thuộc
            </button>
            <button class="srs-btn btn-correct" onclick="submitReview(true)">
                <i class="fa-solid fa-circle-check"></i> Đã thuộc
            </button>
        </div>

        <!-- Finish Screen (Initially Hidden) -->
        <div id="finishScreen" class="finish-screen">
            <div class="finish-icon"><i class="fa-solid fa-circle-check"></i></div>
            <h2 class="finish-title">Hoàn Thành Phiên Học!</h2>
            <p id="finishDetailText" class="finish-desc"></p>
            <a href="<?= yii\helpers\Url::to(['course/index']) ?>" class="btn-restart">
                <i class="fa-solid fa-list"></i> Chọn Khóa Học Khác
            </a>
        </div>
    <?php endif; ?>
</div>

<audio id="srsAudioPlayer" style="display: none;"></audio>

<script>
    // Safe parse of PHP array of words
    const wordsList = <?= json_encode(array_map(function($word) {
        return [
            'id' => $word->id,
            'word' => $word->word,
            'phonetic' => $word->phonetic ?: '',
            'definition' => $word->definition,
            'audio' => $word->audio ?: '',
            'example' => $word->example ?: '',
            'example_translation' => $word->example_translation ?: '',
            'image' => $word->image ?: ''
        ];
    }, $words)) ?>;

    let currentIndex = 0;
    const totalWords = wordsList.length;

    // Initialize the card data on page load
    document.addEventListener("DOMContentLoaded", () => {
        if (totalWords > 0) {
            loadWord(currentIndex);
            updateProgressBar();
        }
    });

    // Flip Card Action
    function flipCard() {
        const card = document.getElementById("flashcard");
        if (card) {
            card.classList.toggle("flipped");
        }
    }

    // Load detailed data into card faces
    function loadWord(index) {
        if (index >= totalWords) return;
        
        const data = wordsList[index];
        
        document.getElementById("cardWord").textContent = data.word;
        document.getElementById("cardPhonetic").textContent = data.phonetic ? `/${data.phonetic}/` : '';
        document.getElementById("cardDefinition").textContent = data.definition;
        document.getElementById("cardExample").textContent = data.example;
        document.getElementById("cardExampleTranslation").textContent = data.example_translation;
        
        const cardImg = document.getElementById("cardImage");
        if (data.image) {
            cardImg.src = data.image;
        } else {
            cardImg.src = "https://placehold.co/150x150/1e1b4b/ffffff?text=" + encodeURIComponent(data.word);
        }
        
        // Auto pronunce word when loading new card
        setTimeout(() => {
            speakWord(data.word, data.audio);
        }, 300);
    }

    // Play pronunciation (triggered manually or automatically)
    function playPronunciation(event) {
        if (event) {
            event.stopPropagation(); // Prevent card from flipping when clicking audio btn
        }
        const data = wordsList[currentIndex];
        speakWord(data.word, data.audio);
    }

    // Speech functionality (HTML5 SpeechSynthesis fallback if no audio URL is defined)
    function speakWord(text, audioUrl) {
        if (audioUrl) {
            const player = document.getElementById("srsAudioPlayer");
            player.src = audioUrl;
            player.play().catch(e => {
                // Fallback to TTS if audio fails
                fallbackSpeak(text);
            });
        } else {
            fallbackSpeak(text);
        }
    }

    function fallbackSpeak(text) {
        if ('speechSynthesis' in window) {
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'en-US';
            utterance.rate = 0.9;
            window.speechSynthesis.speak(utterance);
        }
    }

    // Update Progress Indicators
    function updateProgressBar() {
        const fill = document.getElementById("progressBar");
        const text = document.getElementById("progressText");
        
        if (fill && text) {
            const percentage = (currentIndex / totalWords) * 100;
            fill.style.width = percentage + "%";
            text.textContent = `${currentIndex} / ${totalWords}`;
        }
    }

    // AJAX submit to review action on button click
    function submitReview(isCorrect) {
        if (currentIndex >= totalWords) return;

        const activeWord = wordsList[currentIndex];
        const card = document.getElementById("flashcard");
        const ripple = document.getElementById("rippleFeedback");
        
        // Add visual ripple response
        if (ripple) {
            ripple.className = "ripple-feedback " + (isCorrect ? "ripple-correct" : "ripple-wrong");
        }

        // Send results asynchronously via POST
        const formData = new FormData();
        formData.append("word_id", activeWord.id);
        formData.append("is_correct", isCorrect ? 1 : 0);
        formData.append("<?= Yii::$app->request->csrfParam ?>", "<?= Yii::$app->request->csrfToken ?>");

        fetch("<?= yii\helpers\Url::to(['lesson/review']) ?>", {
            method: "POST",
            body: formData,
            headers: {
                "X-Requested-With": "XMLHttpRequest"
            }
        })
        .then(response => response.json())
        .then(res => {
            if (res.success) {
                // Trigger transitions to next card
                handleNextTransition();
            } else {
                console.error("Failed to save progress:", res.message);
                handleNextTransition(); // Bypass to ensure flow is unbroken even if server fails
            }
        })
        .catch(err => {
            console.error("AJAX Error:", err);
            handleNextTransition(); // Bypass
        });
    }

    // Handles the transition animation and logic for moving to next card
    function handleNextTransition() {
        const card = document.getElementById("flashcard");
        
        // Apply card sliding translation effect
        card.classList.add("card-transition");
        
        setTimeout(() => {
            card.classList.remove("flipped"); // Ensure next card starts on the front side
        }, 200);

        setTimeout(() => {
            currentIndex++;
            updateProgressBar();
            
            if (currentIndex < totalWords) {
                loadWord(currentIndex);
                card.classList.remove("card-transition");
            } else {
                // Done with session, show stats finish panel
                document.querySelector(".srs-header").style.display = "none";
                document.querySelector(".flashcard-wrapper").style.display = "none";
                document.querySelector(".action-panel").style.display = "none";
                
                const finishText = document.getElementById("finishDetailText");
                finishText.innerHTML = `Chúc mừng bạn đã hoàn thành ôn tập <strong>${totalWords} từ vựng</strong>!<br>Các thuật toán "Thời điểm vàng" đã được tính toán lại thành công để tối ưu khả năng ghi nhớ dài hạn của bạn.`;
                document.getElementById("finishScreen").style.display = "block";
            }
        }, 400);
    }
</script>

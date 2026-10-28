<?php

/** @var yii\web\View $this */
/** @var common\models\Word[] $words */
/** @var common\models\Course $course */
/** @var array $progressLevels */

use yii\helpers\Html;
use yii\helpers\Json;

$this->title = Yii::t('app', 'Course: {course} - Golden Time Review (SRS)', [
    'course' => $course->localizedTitle,
]);

// Register Google Fonts and FontAwesome for premium design
$this->registerCssFile('https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap');
$this->registerCssFile('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

// Add beautiful premium CSS
$this->registerCss("
    body {
        font-family: 'Inter', sans-serif;
        background-color: #0f172a !important;
        background-image: 
            radial-gradient(at 0% 0%, rgba(99, 102, 241, 0.22) 0px, transparent 50%),
            radial-gradient(at 50% 0%, rgba(139, 92, 246, 0.18) 0px, transparent 50%),
            radial-gradient(at 100% 0%, rgba(236, 72, 153, 0.12) 0px, transparent 50%),
            radial-gradient(at 50% 100%, rgba(99, 102, 241, 0.08) 0px, transparent 50%) !important;
        background-attachment: fixed !important;
        color: #f1f5f9 !important;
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
        margin-bottom: 25px;
        background: rgba(30, 41, 59, 0.4);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        padding: 16px 24px;
        border-radius: 20px;
        border: 1px solid rgba(255, 255, 255, 0.05);
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.2);
    }
    
    .srs-title {
        font-size: 20px;
        font-weight: 700;
        background: linear-gradient(to right, #a78bfa, #818cf8);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin: 0;
    }
    
    .progress-bar-container {
        flex-grow: 1;
        max-width: 250px;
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

    /* SRS Level Pill Badges */
    .level-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 15px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    .level-1 { background: rgba(59, 130, 246, 0.15); border: 1px solid rgba(59, 130, 246, 0.4); color: #60a5fa; }
    .level-2 { background: rgba(245, 158, 11, 0.15); border: 1px solid rgba(245, 158, 11, 0.4); color: #fbbf24; }
    .level-3 { background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.4); color: #f87171; }
    .level-4 { background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.4); color: #34d399; }
    .level-5 { background: rgba(139, 92, 246, 0.2); border: 1px solid rgba(139, 92, 246, 0.5); color: #a78bfa; animation: crownGlow 2s infinite alternate; }

    @keyframes crownGlow {
        0% { box-shadow: 0 0 8px rgba(139, 92, 246, 0.2); }
        100% { box-shadow: 0 0 16px rgba(139, 92, 246, 0.6); }
    }

    /* Main Box Area */
    .srs-main-card {
        background: linear-gradient(135deg, rgba(30, 41, 59, 0.65) 0%, rgba(15, 23, 42, 0.8) 100%);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 28px;
        padding: 35px;
        box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
        margin-bottom: 25px;
        position: relative;
        min-height: 400px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: all 0.3s ease;
    }

    /* Glowing border when answers correctly */
    .card-correct { border-color: rgba(16, 185, 129, 0.4); box-shadow: 0 0 30px rgba(16, 185, 129, 0.25); }
    .card-wrong { border-color: rgba(239, 68, 68, 0.4); box-shadow: 0 0 30px rgba(239, 68, 68, 0.25); animation: cardShake 0.4s ease; }

    @keyframes cardShake {
        0%, 100% { transform: translateX(0); }
        20%, 60% { transform: translateX(-8px); }
        40%, 80% { transform: translateX(8px); }
    }
    
    /* Sleek Real-Time Countdown Timer Bar */
    .timer-container {
        width: 100%;
        background: rgba(255, 255, 255, 0.05);
        height: 6px;
        border-radius: 4px;
        overflow: hidden;
        margin-bottom: 20px;
        display: none; /* Only shown in quiz mode */
    }
    
    .timer-fill {
        height: 100%;
        background: #10b981;
        width: 100%;
        transition: width 0.1s linear, background-color 0.3s ease;
    }
    
    /* Flashcard mode card flip styles */
    .flashcard-wrapper {
        perspective: 1000px;
        width: 100%;
        height: 250px;
        cursor: pointer;
        margin-bottom: 20px;
    }
    
    .flashcard {
        width: 100%;
        height: 100%;
        position: relative;
        transform-style: preserve-3d;
        transition: transform 0.6s cubic-bezier(0.4, 0, 0.2, 1);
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
        border-radius: 20px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        padding: 20px;
        box-sizing: border-box;
    }
    
    .card-front {
        background: transparent;
    }
    
    .card-back {
        background: transparent;
        transform: rotateY(180deg);
    }
    
    .word-text {
        font-size: 42px;
        font-weight: 700;
        letter-spacing: -0.5px;
        margin: 10px 0;
        background: linear-gradient(to right, #ffffff, #e2e8f0);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }
    
    .word-phonetic {
        font-size: 20px;
        color: #a78bfa;
        font-weight: 500;
        margin-bottom: 15px;
    }
    
    .word-definition {
        font-size: 28px;
        font-weight: 600;
        color: #34d399;
        text-align: center;
        margin-bottom: 10px;
    }
    
    .example-container {
        background: rgba(255, 255, 255, 0.03);
        padding: 14px 20px;
        border-radius: 14px;
        border: 1px solid rgba(255, 255, 255, 0.05);
        width: 90%;
        text-align: center;
    }
    
    .word-example {
        font-style: italic;
        color: #cbd5e1;
        font-size: 15px;
        line-height: 1.5;
        margin-bottom: 6px;
    }
    
    .word-example-translation {
        color: #94a3b8;
        font-size: 14px;
        margin: 0;
    }

    /* Speaker sound icon styling */
    .audio-btn {
        width: 46px;
        height: 46px;
        border-radius: 50%;
        background: rgba(129, 140, 248, 0.15);
        border: 1px solid rgba(129, 140, 248, 0.3);
        color: #818cf8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        transition: all 0.3s ease;
        margin-bottom: 10px;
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
        margin-top: 15px;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    /* Quiz Layout Styles */
    .quiz-layout {
        display: none;
        flex-direction: column;
        justify-content: center;
        align-items: center;
        width: 100%;
        animation: fadeIn 0.4s ease-out forwards;
    }
    
    .quiz-title {
        font-size: 18px;
        color: #94a3b8;
        font-weight: 500;
        margin-bottom: 15px;
        text-align: center;
    }
    
    .quiz-question-word {
        font-size: 38px;
        font-weight: 700;
        color: #ffffff;
        margin-bottom: 25px;
        text-align: center;
    }
    
    .quiz-options-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        width: 100%;
    }
    
    @media (max-width: 600px) {
        .quiz-options-grid {
            grid-template-columns: 1fr;
        }
    }
    
    .quiz-option-btn {
        background: rgba(255, 255, 255, 0.03);
        border: 1px solid rgba(255, 255, 255, 0.08);
        border-radius: 16px;
        padding: 18px 24px;
        color: #e2e8f0;
        font-size: 16px;
        font-weight: 500;
        text-align: left;
        cursor: pointer;
        transition: all 0.25s ease;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    
    .quiz-option-btn:hover:not(:disabled) {
        background: rgba(129, 140, 248, 0.1);
        border-color: rgba(129, 140, 248, 0.3);
        color: #ffffff;
        transform: translateY(-2px);
    }
    
    .quiz-option-btn:disabled {
        cursor: default;
    }
    
    .quiz-option-btn.opt-correct {
        background: rgba(16, 185, 129, 0.15) !important;
        border-color: #10b981 !important;
        color: #34d399 !important;
        font-weight: 600;
    }
    
    .quiz-option-btn.opt-wrong {
        background: rgba(239, 68, 68, 0.15) !important;
        border-color: #ef4444 !important;
        color: #f87171 !important;
    }
    
    /* Type word input style */
    .quiz-input-container {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 15px;
        width: 100%;
        max-width: 450px;
    }
    
    .quiz-input-field {
        width: 100%;
        background: rgba(15, 23, 42, 0.5);
        border: 2px solid rgba(255, 255, 255, 0.1);
        border-radius: 16px;
        padding: 16px 20px;
        color: #ffffff;
        font-size: 20px;
        text-align: center;
        font-weight: 600;
        letter-spacing: 0.5px;
        outline: none;
        transition: all 0.3s ease;
    }
    
    .quiz-input-field:focus {
        border-color: #818cf8;
        box-shadow: 0 0 15px rgba(129, 140, 248, 0.2);
    }
    
    .quiz-input-field.correct-input { border-color: #10b981; box-shadow: 0 0 15px rgba(16, 185, 129, 0.2); }
    .quiz-input-field.wrong-input { border-color: #ef4444; box-shadow: 0 0 15px rgba(239, 68, 68, 0.2); }

    .quiz-input-hint {
        font-size: 13px;
        color: #64748b;
        text-align: center;
    }

    /* Actions buttons */
    .session-actions {
        width: 100%;
        display: flex;
        justify-content: center;
        gap: 15px;
    }
    
    .action-btn {
        flex: 1;
        max-width: 300px;
        padding: 16px 28px;
        border-radius: 16px;
        font-size: 16px;
        font-weight: 600;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.3s ease;
        border: none;
        outline: none;
    }
    
    .btn-study-start {
        background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
        color: #ffffff;
        box-shadow: 0 8px 20px rgba(99, 102, 241, 0.25);
    }
    
    .btn-study-start:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 25px rgba(99, 102, 241, 0.35);
    }
    
    .btn-next-word {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: #ffffff;
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.25);
        display: none; /* Only shown after answer is completed */
    }
    
    .btn-next-word:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 25px rgba(16, 185, 129, 0.35);
    }

    /* Finished panel */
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
        animation: scaleIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
    }
    
    .finish-icon {
        font-size: 80px;
        color: #10b981;
        margin-bottom: 20px;
        filter: drop-shadow(0 0 15px rgba(16, 185, 129, 0.3));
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
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @keyframes scaleIn {
        from { transform: scale(0.8); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
");

?>

<div class="srs-container">
    <?php if (empty($words)): ?>
        <!-- Already caught up screen -->
        <div class="finish-screen" style="display: block;">
            <div class="finish-icon"><i class="fa-solid fa-circle-check"></i></div>
            <h2 class="finish-title"><?= Html::encode(Yii::t('app', 'Excellent!')) ?></h2>
            <p class="finish-desc"><?= Html::encode(Yii::t('app', 'You have reviewed all vocabulary currently due.')) ?> <br><?= Html::encode(Yii::t('app', 'Come back when the next Golden Time review is ready!')) ?></p>
            <a href="<?= yii\helpers\Url::to(['course/index']) ?>" class="btn-restart">
                <i class="fa-solid fa-list"></i> <?= Html::encode(Yii::t('app', 'Choose Another Course')) ?>
            </a>
        </div>
    <?php else: ?>
        <!-- Header session progress -->
        <div class="srs-header">
            <h1 class="srs-title font-outfit"><?= Html::encode($course->localizedTitle) ?></h1>
            <div class="progress-bar-container">
                <div id="progressBar" class="progress-bar-fill"></div>
            </div>
            <span id="progressText" class="progress-text">0 / <?= count($words) ?></span>
        </div>

        <!-- Main Card Area -->
        <div id="mainCard" class="srs-main-card">
            <div>
                <!-- Top Level Indicator Badge -->
                <div class="text-left">
                    <span id="levelBadge" class="level-badge"></span>
                </div>

                <!-- Timer Bar Container -->
                <div id="timerContainer" class="timer-container">
                    <div id="timerProgressFill" class="timer-fill"></div>
                </div>

                <!-- 1. STUDY VIEW (Mode 1: Learn new word) -->
                <div id="studyView">
                    <div class="flashcard-wrapper" onclick="flipCard()">
                        <div id="flashcard" class="flashcard">
                            <!-- Front face -->
                            <div class="card-face card-front">
                                <button class="audio-btn" onclick="playPronunciation(event)">
                                    <i class="fa-solid fa-volume-high"></i>
                                </button>
                                <h2 id="cardWord" class="word-text font-outfit"></h2>
                                <span id="cardPhonetic" class="word-phonetic"></span>
                                <div class="flip-hint">
                                    <i class="fa-solid fa-rotate"></i> <?= Html::encode(Yii::t('app', 'Click to view the definition')) ?>
                                </div>
                            </div>
                            
                            <!-- Back face -->
                            <div class="card-face card-back">
                                <h3 id="cardDefinition" class="word-definition"></h3>
                                <div class="example-container">
                                    <p id="cardExample" class="word-example"></p>
                                    <p id="cardExampleTranslation" class="word-example-translation"></p>
                                </div>
                                <div class="flip-hint">
                                    <i class="fa-solid fa-rotate"></i> <?= Html::encode(Yii::t('app', 'Click to return to the front')) ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. INTERACTIVE QUIZ VIEW (Mode 2: Dynamic quizzes) -->
                <div id="quizView" class="quiz-layout">
                    <!-- Quiz Title / Category -->
                    <p id="quizTitle" class="quiz-title"></p>
                    
                    <!-- Main Question Word / Sound -->
                    <div id="quizQuestionContainer" class="text-center" style="width: 100%;">
                        <h2 id="quizQuestionText" class="quiz-question-word font-outfit"></h2>
                        <!-- Sound play buttons if in sound test -->
                        <button id="quizAudioBtn" class="audio-btn mx-auto" onclick="playPronunciation(event)" style="display: none; margin: 0 auto 20px auto;">
                            <i class="fa-solid fa-volume-high"></i>
                        </button>
                    </div>

                    <!-- Answer options grid -->
                    <div id="quizOptionsGrid" class="quiz-options-grid"></div>

                    <!-- Type Word Input field (For typing quiz) -->
                    <div id="quizTypeContainer" class="quiz-input-container" style="display: none;">
                        <input id="quizInputField" type="text" class="quiz-input-field" placeholder="<?= Html::encode(Yii::t('app', 'Enter the corresponding English word...')) ?>" autocomplete="off">
                        <p class="quiz-input-hint"><?= Html::encode(Yii::t('app', 'Type the correct spelling and press Enter to answer.')) ?></p>
                    </div>
                </div>
            </div>

            <!-- Bottom Session Actions Panel -->
            <div class="session-actions">
                <button id="btnStartQuiz" class="action-btn btn-study-start" onclick="enterQuizMode()">
                    <i class="fa-solid fa-graduation-cap"></i> <?= Html::encode(Yii::t('app', 'Start the quiz challenge')) ?>
                </button>
                <button id="btnNextWord" class="action-btn btn-next-word" onclick="goToNextCard()">
                    <span><?= Html::encode(Yii::t('app', 'Next')) ?></span> <i class="fa-solid fa-arrow-right-long"></i>
                </button>
            </div>
        </div>

        <!-- Finish Screen (Initially Hidden) -->
        <div id="finishScreen" class="finish-screen">
            <div class="finish-icon"><i class="fa-solid fa-circle-check"></i></div>
            <h2 class="finish-title"><?= Html::encode(Yii::t('app', 'Review Session Complete!')) ?></h2>
            <p id="finishDetailText" class="finish-desc"></p>
            <a href="<?= yii\helpers\Url::to(['course/index']) ?>" class="btn-restart">
                <i class="fa-solid fa-list"></i> <?= Html::encode(Yii::t('app', 'Choose Another Course')) ?>
            </a>
        </div>
    <?php endif; ?>
</div>

<audio id="srsAudioPlayer" style="display: none;"></audio>

<script>
    // Load words list dynamically from PHP database mapping
    const wordsList = <?= Json::htmlEncode(array_map(function($word) use ($progressLevels) {
        $level = isset($progressLevels[$word->id]) ? (int) $progressLevels[$word->id] : 1;
        return [
            'id' => $word->id,
            'word' => $word->word,
            'phonetic' => $word->phonetic ?: '',
            'definition' => $word->definition,
            'audio' => $word->audio ?: '',
            'example' => $word->example ?: '',
            'example_translation' => $word->example_translation ?: '',
            'image' => $word->getImageUrl(),
            'level' => $level
        ];
    }, $words)) ?>;

    const i18n = <?= Json::htmlEncode([
        'level' => Yii::t('app', 'Level'),
        'level1' => Yii::t('app', 'Level 1: New'),
        'level2' => Yii::t('app', 'Level 2: Faint memory'),
        'level3' => Yii::t('app', 'Level 3: Basic recall'),
        'level4' => Yii::t('app', 'Level 4: Strong recall'),
        'level5' => Yii::t('app', 'Level 5: Mastered'),
        'chooseDefinition' => Yii::t('app', 'Choose the correct Vietnamese definition:'),
        'listenAndChoose' => Yii::t('app', 'Listen and choose the matching word:'),
        'typeWord' => Yii::t('app', 'Type the exact English word that means:'),
        'example' => Yii::t('app', 'Example:'),
        'youWrote' => Yii::t('app', 'You wrote:'),
        'empty' => Yii::t('app', 'Empty'),
        'timeUp' => Yii::t('app', 'Time is up!'),
        'fallbackDefinition' => Yii::t('app', 'An outstanding achievement or result'),
        'correctFast' => Yii::t('app', 'CORRECT AND FAST! Next'),
        'correctSlow' => Yii::t('app', 'Correct, but a little slow! Next'),
        'incorrect' => Yii::t('app', 'NOT QUITE! Next'),
        'finish' => Yii::t('app', 'Congratulations! You completed the review and studied {count} vocabulary words. Golden Time has recorded your results and scheduled the next review.', [
            'count' => '__COUNT__',
        ]),
    ]) ?>;

    let currentIndex = 0;
    const totalWords = wordsList.length;
    
    // Timer details
    let timeLeft = 0;
    let totalTime = 0;
    let timerInterval = null;
    let isAnswered = false;
    let studyStartTime = 0;
    let quizTimeLimit = 7; // Default 7 seconds limit

    // SRS Level descriptive text labels
    const levelLabels = {
        1: '<i class="fa-solid fa-star-half-stroke"></i> ' + i18n.level1,
        2: '<i class="fa-solid fa-star"></i> ' + i18n.level2,
        3: '<i class="fa-solid fa-award"></i> ' + i18n.level3,
        4: '<i class="fa-solid fa-shield-halved"></i> ' + i18n.level4,
        5: '<i class="fa-solid fa-crown"></i> ' + i18n.level5
    };

    document.addEventListener("DOMContentLoaded", () => {
        if (totalWords > 0) {
            loadWordSession(currentIndex);
            updateProgressBar();
        }
    });

    // Flip card for flashcard review
    function flipCard() {
        const card = document.getElementById("flashcard");
        if (card && document.getElementById("studyView").style.display !== "none") {
            card.classList.toggle("flipped");
        }
    }

    // Set level badge details
    function setLevelBadge(level) {
        const badge = document.getElementById("levelBadge");
        if (!badge) return;
        badge.className = "level-badge level-" + level;
        badge.innerHTML = levelLabels[level] || i18n.level + ' ' + level;
    }

    // Dynamic loading of review session states
    function loadWordSession(index) {
        if (index >= totalWords) return;
        isAnswered = false;
        clearInterval(timerInterval);
        
        const data = wordsList[index];
        setLevelBadge(data.level);
        
        // Dynamic styling resets
        const mainCard = document.getElementById("mainCard");
        mainCard.className = "srs-main-card";
        
        // Hide next button, hide timers
        document.getElementById("btnNextWord").style.display = "none";
        document.getElementById("timerContainer").style.display = "none";
        
        // Level 1 words are shown as flashcards before the quiz.
        if (data.level === 1) {
            showStudyView(data);
        } else {
            // If already met before, immediately direct to Quiz mode
            showQuizView(data);
        }
    }

    // Mode 1: Display flashcard details
    function showStudyView(data) {
        document.getElementById("studyView").style.display = "block";
        document.getElementById("quizView").style.display = "none";
        document.getElementById("btnStartQuiz").style.display = "flex";
        
        // Populate card faces
        document.getElementById("cardWord").textContent = data.word;
        document.getElementById("cardPhonetic").textContent = data.phonetic ? `/${data.phonetic}/` : '';
        document.getElementById("cardDefinition").textContent = data.definition;
        document.getElementById("cardExample").textContent = data.example;
        document.getElementById("cardExampleTranslation").textContent = data.example_translation;
        
        const card = document.getElementById("flashcard");
        if (card) {
            card.classList.remove("flipped");
        }
        
        // Auto audio pronunce
        setTimeout(() => {
            speakWord(data.word, data.audio);
        }, 300);
    }

    // Start Quiz Mode manually on button click
    function enterQuizMode() {
        const data = wordsList[currentIndex];
        showQuizView(data);
    }

    // Mode 2: Show and initialize dynamic Quiz view
    function showQuizView(data) {
        document.getElementById("studyView").style.display = "none";
        document.getElementById("quizView").style.display = "flex";
        document.getElementById("btnStartQuiz").style.display = "none";
        document.getElementById("timerContainer").style.display = "none"; // Disabled by user request
        
        // Choose a random quiz type: 
        // 1: Choose the definition.
        // 2: Listen and choose the spelling.
        // 3: Type the spelling.
        const quizType = Math.floor(Math.random() * 3) + 1;
        
        // Reset UI components
        document.getElementById("quizQuestionText").style.display = "block";
        document.getElementById("quizAudioBtn").style.display = "none";
        document.getElementById("quizOptionsGrid").style.display = "none";
        document.getElementById("quizTypeContainer").style.display = "none";
        
        studyStartTime = Date.now();
        
        if (quizType === 1) {
            setupMultipleChoiceDefinition(data);
        } else if (quizType === 2) {
            setupListeningChoice(data);
        } else {
            setupTypingQuiz(data);
        }
    }

    // Quiz 1: Choose the matching definition.
    function setupMultipleChoiceDefinition(data) {
        document.getElementById("quizTitle").innerHTML = '<i class="fa-solid fa-circle-question"></i> ' + i18n.chooseDefinition;
        document.getElementById("quizQuestionText").textContent = data.word;
        
        const grid = document.getElementById("quizOptionsGrid");
        grid.style.display = "grid";
        grid.innerHTML = "";
        
        // Generate options: 1 correct + 3 distractors
        const distractors = getDistractors(data.word, 'definition');
        const options = [...distractors, data.definition];
        options.sort(() => 0.5 - Math.random()); // Shuffle
        
        options.forEach(opt => {
            const btn = document.createElement("button");
            btn.className = "quiz-option-btn font-outfit";
            const icon = document.createElement("i");
            icon.className = "fa-regular fa-circle";
            const label = document.createElement("span");
            label.textContent = opt;
            btn.append(icon, label);
            btn.onclick = () => selectChoice(btn, opt, data.definition);
            grid.appendChild(btn);
        });
        
        quizTimeLimit = 7; // 7 seconds
        startQuizTimer(quizTimeLimit, () => {
            handleQuizAnswer(false, false); // Wrong due to timeout
            highlightCorrectOption(data.definition);
        });
        
        // Speak word spelling
        speakWord(data.word, data.audio);
    }

    // Quiz 2: Listen and choose the spelling.
    function setupListeningChoice(data) {
        document.getElementById("quizTitle").innerHTML = '<i class="fa-solid fa-ear-listen"></i> ' + i18n.listenAndChoose;
        document.getElementById("quizQuestionText").style.display = "none";
        
        const audioBtn = document.getElementById("quizAudioBtn");
        audioBtn.style.display = "flex";
        
        const grid = document.getElementById("quizOptionsGrid");
        grid.style.display = "grid";
        grid.innerHTML = "";
        
        const distractors = getDistractors(data.word, 'word');
        const options = [...distractors, data.word];
        options.sort(() => 0.5 - Math.random());
        
        options.forEach(opt => {
            const btn = document.createElement("button");
            btn.className = "quiz-option-btn font-outfit";
            const icon = document.createElement("i");
            icon.className = "fa-regular fa-circle";
            const label = document.createElement("span");
            label.textContent = opt;
            btn.append(icon, label);
            btn.onclick = () => selectChoice(btn, opt, data.word);
            grid.appendChild(btn);
        });
        
        quizTimeLimit = 7; // 7 seconds
        startQuizTimer(quizTimeLimit, () => {
            handleQuizAnswer(false, false);
            highlightCorrectOption(data.word);
        });
        
        // Immediately play pronunciation
        speakWord(data.word, data.audio);
    }

    // Quiz 3: Typing input quiz
    function setupTypingQuiz(data) {
        document.getElementById("quizTitle").innerHTML = '<i class="fa-solid fa-keyboard"></i> ' + i18n.typeWord;
        
        // Construct blank example if possible
        const question = document.getElementById("quizQuestionText");
        question.textContent = data.definition;
        if (data.example) {
            // Replace occurrences of correct word inside example with blank lines
            const escapedWord = data.word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            const regex = new RegExp('\\b' + escapedWord + '\\b', 'gi');
            const blankedExample = data.example.replace(regex, "______");
            const example = document.createElement("span");
            example.style.cssText = "font-size:14px;color:#94a3b8;font-style:italic;display:block;margin-top:8px;";
            example.textContent = `${i18n.example} ${blankedExample}`;
            question.appendChild(example);
        }
        
        const typeContainer = document.getElementById("quizTypeContainer");
        typeContainer.style.display = "flex";
        
        const input = document.getElementById("quizInputField");
        input.className = "quiz-input-field";
        input.value = "";
        input.disabled = false;
        setTimeout(() => input.focus(), 200);
        
        // Listen to enter key response
        input.onkeypress = (e) => {
            if (e.key === 'Enter' && !isAnswered) {
                const answer = input.value.trim().toLowerCase().replace(/[.,!?'"]/g, '');
                const correct = data.word.trim().toLowerCase().replace(/[.,!?'"]/g, '');
                
                isAnswered = true;
                clearInterval(timerInterval);
                
                const timeSpent = (Date.now() - studyStartTime) / 1000;
                const isFast = timeSpent <= 12; // Fast if within 12 seconds
                
                if (answer === correct) {
                    input.classList.add("correct-input");
                    handleQuizAnswer(true, isFast);
                } else {
                    input.classList.add("wrong-input");
                    input.value = `${data.word} (${i18n.youWrote} ${answer || i18n.empty})`;
                    handleQuizAnswer(false, false);
                }
            }
        };
        
        quizTimeLimit = 12; // 12 seconds for typing
        startQuizTimer(quizTimeLimit, () => {
            input.disabled = true;
            input.classList.add("wrong-input");
            input.value = `${data.word} (${i18n.timeUp})`;
            handleQuizAnswer(false, false);
        });
    }

    // Help extract other terms in session as options
    function getDistractors(correctWord, type) {
        let others = wordsList.filter(w => w.word.toLowerCase() !== correctWord.toLowerCase());
        others.sort(() => 0.5 - Math.random());
        let distractors = others.slice(0, 3).map(w => type === 'definition' ? w.definition : w.word);
        
        // Padding if not enough terms
        while (distractors.length < 3) {
            distractors.push(type === 'definition' ? i18n.fallbackDefinition : 'achievement');
        }
        return distractors;
    }

    // Handles picking a choice in multiple choice quiz
    function selectChoice(selectedBtn, chosenOpt, correctOpt) {
        if (isAnswered) return;
        isAnswered = true;
        clearInterval(timerInterval);
        
        // Disable other buttons
        const btns = document.querySelectorAll(".quiz-option-btn");
        btns.forEach(b => b.disabled = true);
        
        const timeSpent = (Date.now() - studyStartTime) / 1000;
        const isFast = timeSpent <= 7; // Fast if within 7 seconds
        
        if (chosenOpt === correctOpt) {
            selectedBtn.className = "quiz-option-btn opt-correct";
            selectedBtn.querySelector("i").className = "fa-solid fa-circle-check";
            handleQuizAnswer(true, isFast);
        } else {
            selectedBtn.className = "quiz-option-btn opt-wrong";
            selectedBtn.querySelector("i").className = "fa-solid fa-circle-xmark";
            highlightCorrectOption(correctOpt);
            handleQuizAnswer(false, false);
        }
    }

    // Highlight correct option in green when wrong is selected
    function highlightCorrectOption(correctOpt) {
        const btns = document.querySelectorAll(".quiz-option-btn");
        btns.forEach(b => {
            const text = b.querySelector("span").textContent;
            if (text === correctOpt) {
                b.className = "quiz-option-btn opt-correct";
                b.querySelector("i").className = "fa-solid fa-circle-check";
            }
        });
    }

    // JS Timer countdown loop
    function startQuizTimer(seconds, onTimeout) {
        // Disabled timer upon user request to allow unlimited time
        clearInterval(timerInterval);
    }

    // Handle posting SRS grades to database controller
    function handleQuizAnswer(isCorrect, isFast) {
        const activeWord = wordsList[currentIndex];
        const mainCard = document.getElementById("mainCard");
        
        if (isCorrect) {
            mainCard.classList.add("card-correct");
        } else {
            mainCard.classList.add("card-wrong");
        }
        
        // Show correct answers details page below quiz or inside flipped cards
        setTimeout(() => {
            showResultBanner(isCorrect, isFast);
        }, 500);
        
        // Send post request to save progress
        const formData = new FormData();
        formData.append("word_id", activeWord.id);
        formData.append("is_correct", isCorrect ? 1 : 0);
        formData.append("is_fast", isFast ? 1 : 0);
        formData.append("response_ms", Math.min(300000, Math.max(0, Date.now() - studyStartTime)));
        formData.append("course_id", "<?= $course->id ?>");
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
                // Update dynamic level inside memory
                wordsList[currentIndex].level = res.new_level;
                setLevelBadge(res.new_level);
            }
        })
        .catch(err => console.error("SRS API error:", err));
    }

    // Reveal Flashcard details and study view after quiz is completed
    function showResultBanner(isCorrect, isFast) {
        const activeWord = wordsList[currentIndex];
        
        // Switch back to study view so they can review the correct detail cards
        document.getElementById("quizView").style.display = "none";
        document.getElementById("studyView").style.display = "block";
        document.getElementById("timerContainer").style.display = "none";
        
        // Force flipped back face to let them see meanings and examples
        const card = document.getElementById("flashcard");
        if (card) {
            card.classList.add("flipped");
        }
        
        const nextBtn = document.getElementById("btnNextWord");
        nextBtn.style.display = "flex";
        
        if (isCorrect) {
            nextBtn.className = "action-btn btn-next-word";
            nextBtn.innerHTML = isFast 
                ? '<span>' + i18n.correctFast + ' <i class="fa-solid fa-circle-check"></i></span>'
                : '<span>' + i18n.correctSlow + ' <i class="fa-solid fa-hourglass-half"></i></span>';
        } else {
            nextBtn.className = "action-btn btn-next-word";
            nextBtn.style.background = "linear-gradient(135deg, #ef4444 0%, #dc2626 100%)";
            nextBtn.style.boxShadow = "0 8px 20px rgba(239, 68, 68, 0.25)";
            nextBtn.innerHTML = '<span>' + i18n.incorrect + ' <i class="fa-solid fa-triangle-exclamation"></i></span>';
        }
    }

    // Navigate to next vocabulary
    function goToNextCard() {
        currentIndex++;
        updateProgressBar();
        
        if (currentIndex < totalWords) {
            loadWordSession(currentIndex);
        } else {
            // Done with session, show stats finish panel
            document.querySelector(".srs-header").style.display = "none";
            document.getElementById("mainCard").style.display = "none";
            
            const finishText = document.getElementById("finishDetailText");
            finishText.textContent = i18n.finish.replace('__COUNT__', totalWords);
            document.getElementById("finishScreen").style.display = "block";
        }
    }

    // Pronunciation speaker
    function playPronunciation(event) {
        if (event) {
            event.stopPropagation(); // Stop card flip when sound clicked
        }
        const data = wordsList[currentIndex];
        speakWord(data.word, data.audio);
    }

    function speakWord(text, audioUrl) {
        // Clean text: remove anything in parentheses (like pinyin or translations)
        let cleanText = text.replace(/\s*\([^)]*\)/g, '').trim();
        
        if (audioUrl && !audioUrl.startsWith('speech:')) {
            const player = document.getElementById("srsAudioPlayer");
            player.src = audioUrl;
            player.play().catch(e => playGoogleTTS(cleanText));
        } else {
            playGoogleTTS(cleanText);
        }
    }

    function playGoogleTTS(text) {
        // Detect if text contains Chinese characters
        const isChinese = /[\u4e00-\u9fa5]/.test(text);
        const lang = isChinese ? 'zh-CN' : 'en';
        
        // Use Google Translate TTS (tw-ob client allows direct audio play)
        const googleTtsUrl = `https://translate.google.com/translate_tts?ie=UTF-8&tl=${lang}&client=tw-ob&q=${encodeURIComponent(text)}`;
        
        const player = document.getElementById("srsAudioPlayer");
        player.src = googleTtsUrl;
        player.play().catch(e => {
            console.error("Google TTS failed, falling back to browser TTS", e);
            fallbackSpeak(text, isChinese);
        });
    }

    function fallbackSpeak(text, isChinese) {
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
            
            const utterance = new SpeechSynthesisUtterance(text);
            utterance.rate = 0.85; 
            utterance.pitch = 1.0;
            
            const voices = window.speechSynthesis.getVoices();
            
            if (isChinese) {
                utterance.lang = 'zh-CN';
                if (voices.length > 0) {
                    const zhVoice = voices.find(v => v.lang.includes('zh') || v.lang.includes('cmn'));
                    if (zhVoice) utterance.voice = zhVoice;
                }
            } else {
                utterance.lang = 'en-US';
                if (voices.length > 0) {
                    const premiumVoice = voices.find(v => v.name.includes('Google US English') || v.name.includes('Samantha') || (v.lang === 'en-US' && v.localService === false));
                    if (premiumVoice) {
                        utterance.voice = premiumVoice;
                    } else {
                        const enVoice = voices.find(v => v.lang.includes('en-US'));
                        if (enVoice) utterance.voice = enVoice;
                    }
                }
            }
            
            window.speechSynthesis.speak(utterance);
        }
    }

    function updateProgressBar() {
        const fill = document.getElementById("progressBar");
        const text = document.getElementById("progressText");
        
        if (fill && text) {
            const percentage = (currentIndex / totalWords) * 100;
            fill.style.width = percentage + "%";
            text.textContent = `${currentIndex} / ${totalWords}`;
        }
    }
</script>

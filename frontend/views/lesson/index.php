<?php

/** @var yii\web\View $this */
/** @var common\models\Word[] $words */
/** @var common\models\Course|null $course */
/** @var int[] $sessionCourseIds */
/** @var int[] $sessionLevels */
/** @var int $remainingNewWordCount */
/** @var bool $isGlobalDueSession */

use yii\helpers\Html;
use yii\helpers\Json;

$sessionTitle = $course === null ? Yii::t('app', 'Golden Time') : $course->localizedTitle;
$this->title = Yii::t('app', 'Course: {course} - Golden Time Review (SRS)', [
    'course' => $sessionTitle,
]);
$this->params['bodyClass'] = 'lesson-srs-body';

// Font Awesome provides the review-session icons; Quicksand is loaded globally.
$this->registerCssFile('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

?>

<div class="srs-container">
    <?php if (empty($words)): ?>
        <!-- Already caught up screen -->
        <div class="finish-screen is-visible">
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
            <a class="srs-close-button" href="<?= yii\helpers\Url::to(['site/index']) ?>" aria-label="<?= Html::encode(Yii::t('app', 'Back to dashboard')) ?>">
                <i class="fa-solid fa-xmark"></i>
            </a>
            <div class="srs-header-progress">
                <h1 class="srs-title font-outfit"><?= Html::encode($sessionTitle) ?></h1>
                <div class="progress-bar-container">
                    <div id="progressBar" class="progress-bar-fill"></div>
                </div>
            </div>
            <div class="srs-progress-copy">
                <strong id="progressText" class="progress-text"><?= Html::encode(Yii::t('app', 'Word')) ?> 1 / <?= count($words) ?></strong>
                <span id="progressLevelText" class="progress-level-text"></span>
            </div>
        </div>

        <!-- Main Card Area -->
        <div id="mainCard" class="srs-main-card">
            <div>
                <!-- Top Level Indicator Badge -->
                <div class="srs-card-topbar">
                    <span id="levelBadge" class="level-badge"></span>
                    <span id="reviewModeLabel" class="srs-review-label"><?= Html::encode(Yii::t('app', 'Memorize the word')) ?></span>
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
                                <div id="cardImageWrap" class="word-image-wrap">
                                    <img id="cardImage" class="word-image" alt="">
                                </div>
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
                                <div id="cardAnswerImageWrap" class="word-image-wrap word-image-wrap-answer">
                                    <img id="cardAnswerImage" class="word-image" alt="">
                                </div>
                                <h2 id="cardAnswerWord" class="word-answer-text font-outfit"></h2>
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
                    <div id="quizQuestionContainer" class="quiz-question-container text-center">
                        <div id="quizImageWrap" class="word-image-wrap quiz-word-image-wrap">
                            <img id="quizImage" class="word-image" alt="">
                        </div>
                        <h2 id="quizQuestionText" class="quiz-question-word font-outfit"></h2>
                        <!-- Sound play buttons if in sound test -->
                        <button id="quizAudioBtn" class="audio-btn quiz-audio-button mx-auto" onclick="playPronunciation(event)">
                            <i class="fa-solid fa-volume-high"></i>
                        </button>
                    </div>

                    <!-- Answer options grid -->
                    <div id="quizOptionsGrid" class="quiz-options-grid"></div>

                    <!-- Type Word Input field (For typing quiz) -->
                    <div id="quizTypeContainer" class="quiz-input-container is-initially-hidden">
                        <input id="quizInputField" type="text" class="quiz-input-field" placeholder="<?= Html::encode(Yii::t('app', 'Enter the corresponding English word...')) ?>" autocomplete="off">
                        <p class="quiz-input-hint"><?= Html::encode(Yii::t('app', 'Type the correct spelling and press Enter to answer.')) ?></p>
                    </div>
                </div>
            </div>

            <div id="resultBanner" class="srs-result-banner" role="status" aria-live="polite">
                <i id="resultBannerIcon" class="fa-solid fa-circle-info"></i>
                <div>
                    <strong id="resultBannerTitle"></strong>
                    <p id="resultBannerText"></p>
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
            <?php if ($isGlobalDueSession): ?>
                <a href="<?= yii\helpers\Url::to(['site/index']) ?>" class="btn-restart">
                    <i class="fa-solid fa-house"></i>
                    <?= Html::encode(Yii::t('app', 'Back to dashboard')) ?>
                </a>
            <?php elseif ($remainingNewWordCount > 0): ?>
                <a href="<?= yii\helpers\Url::to(['lesson/index', 'course_id' => (int)$course->id]) ?>" class="btn-restart">
                    <i class="fa-solid fa-arrow-right"></i>
                    <?= Html::encode(Yii::t('app', 'Learn more new words')) ?>
                </a>
            <?php else: ?>
                <a href="<?= yii\helpers\Url::to(['course/index']) ?>" class="btn-restart">
                    <i class="fa-solid fa-list"></i> <?= Html::encode(Yii::t('app', 'Choose Another Course')) ?>
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<audio id="srsAudioPlayer" hidden></audio>

<script>
    // Load words list dynamically from PHP database mapping
    const wordsList = <?= Json::htmlEncode(array_map(function($word, $index) use ($sessionCourseIds, $sessionLevels) {
        return [
            'id' => $word->id,
            'course_id' => (int)$sessionCourseIds[$index],
            'word' => $word->word,
            'phonetic' => $word->phonetic ?: '',
            'definition' => $word->definition,
            'audio' => $word->audio ?: '',
            'example' => $word->hasContextualExample() ? $word->example : '',
            'example_translation' => $word->hasContextualExample() ? ($word->example_translation ?: '') : '',
            'image' => $word->getImageUrl(),
            'level' => (int)$sessionLevels[$index]
        ];
    }, $words, array_keys($words))) ?>;

    const i18n = <?= Json::htmlEncode([
        'level1' => Yii::t('app', 'New word'),
        'level2' => Yii::t('app', 'Faint memory'),
        'level3' => Yii::t('app', 'Basic recall'),
        'level4' => Yii::t('app', 'Strong recall'),
        'level5' => Yii::t('app', 'Mastered'),
        'wordProgress' => Yii::t('app', 'Word {current} / {total}'),
        'correctTitle' => Yii::t('app', 'Correct!'),
        'correctDetail' => Yii::t('app', 'The word has been recorded and scheduled for its next Golden Time review.'),
        'incorrectTitle' => Yii::t('app', 'Not correct yet.'),
        'incorrectDetail' => Yii::t('app', 'Answer: {word}, {definition}. This word will appear again soon.'),
        'memorizeWord' => Yii::t('app', 'Memorize the word'),
        'chooseMeaning' => Yii::t('app', 'Choose the correct meaning'),
        'listenAndRecognize' => Yii::t('app', 'Listen and recognize the word'),
        'rememberAndType' => Yii::t('app', 'Remember and type the word'),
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
        badge.innerHTML = levelLabels[level] || i18n.level1;

        const progressLevelText = document.getElementById("progressLevelText");
        if (progressLevelText) {
            progressLevelText.textContent = badge.textContent.trim();
        }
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
        mainCard.style.removeProperty("border-color");

        const resultBanner = document.getElementById("resultBanner");
        resultBanner.className = "srs-result-banner";
        
        // Hide next button, hide timers
        document.getElementById("btnNextWord").style.display = "none";
        document.getElementById("timerContainer").style.display = "none";
        
        // Level 1 words are shown as flashcards before the quiz.
        if (data.level === 1) {
            showStudyView(data);
        } else {
            // Previously learned words go straight to the quiz, but their
            // flashcard must still be populated for the answer review screen.
            populateFlashcard(data);
            showQuizView(data);
        }
    }

    function populateFlashcard(data) {
        document.getElementById("cardWord").textContent = data.word;
        document.getElementById("cardAnswerWord").textContent = data.word;
        document.getElementById("cardPhonetic").textContent = data.phonetic ? `/${data.phonetic}/` : '';
        document.getElementById("cardDefinition").textContent = data.definition;
        setHighlightedText("cardExample", data.example, getExampleTargetWord(data.word));

        const primaryMeaning = (data.definition || '').split(/[,;/]/)[0].trim();
        setHighlightedText("cardExampleTranslation", data.example_translation, primaryMeaning);

        setWordImage("cardImageWrap", "cardImage", data);
        setWordImage("cardAnswerImageWrap", "cardAnswerImage", data);

        const card = document.getElementById("flashcard");
        if (card) {
            card.classList.remove("flipped");
        }
    }

    function getExampleTargetWord(word) {
        return (word || '').replace(/\s*\(([^)]+)\)/g, ' $1').trim();
    }

    function setHighlightedText(elementId, text, phrase) {
        const element = document.getElementById(elementId);
        if (!element) return;

        const source = text || '';
        const target = (phrase || '').trim();
        element.replaceChildren();

        if (!target) {
            element.textContent = source;
            return;
        }

        const lowerSource = source.toLocaleLowerCase();
        const lowerTarget = target.toLocaleLowerCase();
        let cursor = 0;
        let matchIndex = lowerSource.indexOf(lowerTarget, cursor);

        if (matchIndex === -1) {
            element.textContent = source;
            return;
        }

        while (matchIndex !== -1) {
            element.append(document.createTextNode(source.slice(cursor, matchIndex)));

            const highlighted = document.createElement("strong");
            highlighted.className = "srs-learned-word";
            highlighted.textContent = source.slice(matchIndex, matchIndex + target.length);
            element.append(highlighted);

            cursor = matchIndex + target.length;
            matchIndex = lowerSource.indexOf(lowerTarget, cursor);
        }

        element.append(document.createTextNode(source.slice(cursor)));
    }

    function setWordImage(wrapperId, imageId, data) {
        const wrapper = document.getElementById(wrapperId);
        const image = document.getElementById(imageId);
        if (!wrapper || !image) return;

        if (!data.image) {
            wrapper.hidden = true;
            image.removeAttribute("src");
            return;
        }

        wrapper.hidden = false;
        image.alt = data.definition || data.word;
        image.src = data.image;
        image.onerror = () => {
            wrapper.hidden = true;
        };
    }

    // Mode 1: Display flashcard details
    function showStudyView(data) {
        document.getElementById("studyView").style.display = "block";
        document.getElementById("quizView").style.display = "none";
        document.getElementById("btnStartQuiz").style.display = "flex";
        document.getElementById("reviewModeLabel").textContent = i18n.memorizeWord;

        populateFlashcard(data);
        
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
        setWordImage("quizImageWrap", "quizImage", data);
        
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
        document.getElementById("reviewModeLabel").textContent = i18n.chooseMeaning;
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
        document.getElementById("reviewModeLabel").textContent = i18n.listenAndRecognize;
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
        document.getElementById("reviewModeLabel").textContent = i18n.rememberAndType;
        document.getElementById("quizTitle").innerHTML = '<i class="fa-solid fa-keyboard"></i> ' + i18n.typeWord;
        
        // Construct blank example if possible
        const question = document.getElementById("quizQuestionText");
        question.textContent = data.definition;
        if (data.example) {
            // Replace occurrences of correct word inside example with blank lines
            const exampleTargetWord = getExampleTargetWord(data.word);
            const escapedWord = exampleTargetWord.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            const regex = new RegExp('\\b' + escapedWord + '\\b', 'gi');
            const blankedExample = data.example.replace(regex, "______");
            const example = document.createElement("span");
            example.className = "quiz-question-example";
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
        formData.append("course_id", activeWord.course_id);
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
        nextBtn.className = "action-btn btn-next-word";
        nextBtn.style.removeProperty("background");
        nextBtn.style.removeProperty("box-shadow");
        nextBtn.innerHTML = '<span><?= Html::encode(Yii::t('app', 'Continue')) ?></span> <i class="fa-solid fa-arrow-right-long"></i>';

        const resultBanner = document.getElementById("resultBanner");
        const resultIcon = document.getElementById("resultBannerIcon");
        const resultTitle = document.getElementById("resultBannerTitle");
        const resultText = document.getElementById("resultBannerText");
        resultBanner.className = "srs-result-banner is-visible " + (isCorrect ? "is-correct" : "is-wrong");
        resultIcon.className = isCorrect
            ? "fa-solid fa-circle-check"
            : "fa-solid fa-circle-exclamation";
        resultTitle.textContent = isCorrect ? i18n.correctTitle : i18n.incorrectTitle;
        resultText.textContent = isCorrect
            ? i18n.correctDetail
            : i18n.incorrectDetail
                .replace("{word}", activeWord.word)
                .replace("{definition}", activeWord.definition);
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
            const visibleIndex = Math.min(currentIndex + 1, totalWords);
            const percentage = totalWords > 0 ? (currentIndex / totalWords) * 100 : 0;
            fill.style.width = percentage + "%";
            text.textContent = i18n.wordProgress
                .replace("{current}", visibleIndex)
                .replace("{total}", totalWords);
        }
    }
</script>

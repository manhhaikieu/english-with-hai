(function ($) {
    'use strict';

    const $root = $('#writing-practice');
    if (!$root.length) {
        return;
    }

    let config;
    try {
        config = JSON.parse($root.attr('data-config') || '{}');
    } catch (error) {
        return;
    }

    const allExercises = Array.isArray(config.exercises) ? config.exercises : [];
    if (!allExercises.length) {
        return;
    }

    let exercises = allExercises.slice();
    const completed = new Set(config.completedWordIds || []);
    const messages = config.i18n || {};
    const $answer = $('#writingAnswer');
    const $submitButton = $('#submitAnswer');
    const $submitLabel = $submitButton.find('span:last-child');
    const $feedbackPanel = $('#feedbackPanel');
    const $formError = $('#formError');
    const $levelFilter = $('#writingLevel');
    const $finishPanel = $('#finishPanel');
    const $previousExercise = $('#previousExercise');
    const $browseNextExercise = $('#browseNextExercise');
    let currentIndex = Number(config.initialIndex) || 0;

    function saveCurrentPosition() {
        const exercise = exercises[currentIndex];
        if (!exercise || !config.saveProgressUrl) {
            return;
        }

        const requestData = {
            course_id: config.courseId,
            word_id: exercise.id
        };
        requestData[config.csrfParam] = config.csrfToken;

        $.ajax({
            url: config.saveProgressUrl,
            type: 'POST',
            dataType: 'json',
            data: requestData,
            global: false
        });
    }

    function renderExercise() {
        const exercise = exercises[currentIndex];

        $root.removeClass('has-feedback');

        $('#promptText').text(exercise.prompt);
        $('#keywordText').text(exercise.keyword);
        $('#phoneticText').text(exercise.phonetic ? '/' + exercise.phonetic + '/' : '');
        $('#levelText').text(exercise.frequencyRank
            ? exercise.level + ' · ' + messages.frequencyRank.replace('{rank}', exercise.frequencyRank)
            : exercise.level + ' · ' + messages.advancedWord
        );
        $('#positionText').text((currentIndex + 1) + ' / ' + exercises.length);
        $previousExercise.prop('disabled', currentIndex === 0);
        $browseNextExercise.prop('disabled', currentIndex + 1 >= exercises.length);

        $answer.val('').prop('disabled', false);
        $submitButton.prop('disabled', false);
        $feedbackPanel.addClass('hidden').removeClass('feedback-enter');
        $finishPanel.addClass('hidden');
        $formError.addClass('hidden');

        updateCharacterCount();
        updateProgress();
        saveCurrentPosition();

        window.setTimeout(function () {
            $answer.trigger('focus');
        }, 100);
    }

    function updateProgress() {
        const completedCount = exercises.filter(function (exercise) {
            return completed.has(exercise.id);
        }).length;

        $('#completedText').text(completedCount + ' / ' + exercises.length);
        $('#completedBar')
            .attr('max', exercises.length)
            .val(Math.min(completedCount, exercises.length));
    }

    function applyLevelFilter() {
        const selectedLevel = $levelFilter.length ? $levelFilter.val() : 'all';

        exercises = selectedLevel === 'all'
            ? allExercises.slice()
            : allExercises.filter(function (exercise) {
                return exercise.level === selectedLevel;
            });
        currentIndex = exercises.findIndex(function (exercise) {
            return !completed.has(exercise.id);
        });

        if (currentIndex < 0) {
            currentIndex = 0;
        }

        renderExercise();
    }

    function updateCharacterCount() {
        $('#characterCount').text(($answer.val() || '').length + ' / 2000');
    }

    function browseExercise(offset) {
        const targetIndex = currentIndex + offset;
        if (targetIndex < 0 || targetIndex >= exercises.length) {
            return;
        }

        currentIndex = targetIndex;
        renderExercise();
    }

    function renderList(elementId, items, colorClass, icon) {
        const $list = $('#' + elementId).empty();

        $.each(items, function (index, item) {
            const $row = $('<li>', {
                class: 'flex gap-3 text-sm leading-relaxed text-slate-700'
            });
            const $marker = $('<span>', {
                class: 'material-symbols-outlined notranslate text-lg ' + colorClass + ' shrink-0 mt-0.5',
                translate: 'no',
                text: icon
            });
            const $text = $('<span>', {text: item});

            $row.append($marker, $text).appendTo($list);
        });
    }

    function updateScoreRing(score) {
        $('#scoreRing')
            .removeClass(function (index, className) {
                return (className.match(/(^|\s)score-\d+/g) || []).join(' ');
            })
            .addClass('score-' + score);
    }

    function showFeedback(result) {
        const improvements = Array.isArray(result.improvements) ? result.improvements : [];

        $('#scoreText').text(result.score);
        $('#statusLabel').text(result.statusLabel);
        $('#statusDescription').text(result.status === 'perfect'
            ? messages.perfectDescription
            : (result.status === 'good' ? messages.goodDescription : messages.retryDescription)
        );
        updateScoreRing(result.score);
        renderList('strengthList', result.strengths, 'text-emerald-600', 'check');
        renderList('improvementList', improvements, 'text-amber-600', 'arrow_forward');
        $('#improvementSection').toggleClass('hidden', !improvements.length);

        if (result.completed) {
            completed.add(exercises[currentIndex].id);
            updateProgress();
        }

        $answer.prop('disabled', true);
        $root.addClass('has-feedback');
        $feedbackPanel.removeClass('hidden').addClass('feedback-enter');
        $feedbackPanel.find('.writing-feedback-content').scrollTop(0);

        if ($(window).width() < 1280) {
            $('html, body').animate({
                scrollTop: $feedbackPanel.offset().top - 24
            }, 300);
        }
    }

    function submitAnswer() {
        if ($submitButton.prop('disabled')) {
            return;
        }

        const value = $.trim($answer.val());
        if (!value) {
            $formError.text(messages.empty).removeClass('hidden');
            $answer.trigger('focus');
            return;
        }

        $formError.addClass('hidden');
        $submitButton.prop('disabled', true);
        $submitLabel.text(messages.loading);

        const requestData = {
            course_id: config.courseId,
            word_id: exercises[currentIndex].id,
            answer: value
        };
        requestData[config.csrfParam] = config.csrfToken;

        $.ajax({
            url: config.evaluateUrl,
            type: 'POST',
            dataType: 'json',
            data: requestData
        }).done(function (payload) {
            if (!payload.result) {
                $formError.text(payload.message || messages.error).removeClass('hidden');
                $submitButton.prop('disabled', false);
                return;
            }

            showFeedback(payload.data);
        }).fail(function (jqXHR) {
            const payload = jqXHR.responseJSON || {};

            $formError.text(payload.message || messages.error).removeClass('hidden');
            $submitButton.prop('disabled', false);
        }).always(function () {
            $submitLabel.text(messages.evaluate);
        });
    }

    $answer.on('input', updateCharacterCount);
    $answer.on('keydown', function (event) {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            submitAnswer();
        }
    });
    $submitButton.on('click', submitAnswer);
    $previousExercise.on('click', function () {
        browseExercise(-1);
    });
    $browseNextExercise.on('click', function () {
        browseExercise(1);
    });
    $('#retryAnswer').on('click', function () {
        $root.removeClass('has-feedback');
        $feedbackPanel.addClass('hidden');
        $answer.prop('disabled', false).trigger('focus').trigger('select');
        $submitButton.prop('disabled', false);
    });
    $('#nextExercise').on('click', function () {
        if (currentIndex + 1 >= exercises.length) {
            $feedbackPanel.addClass('hidden');
            $finishPanel.removeClass('hidden');
            return;
        }

        browseExercise(1);
    });
    $('#restartExercises').on('click', function () {
        currentIndex = 0;
        renderExercise();
    });
    $levelFilter.on('change', applyLevelFilter);

    renderExercise();
}(jQuery));

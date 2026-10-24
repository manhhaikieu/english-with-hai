(function ($) {
    'use strict';

    var MILLISECONDS_PER_SECOND = 1000;
    var RESULT_SCROLL_OFFSET = 96;
    var ANSWER_SCROLL_OFFSET = 150;
    var RESULT_SCROLL_DURATION = 250;
    var ANSWER_SCROLL_DURATION = 200;

    $(function () {
        var $form = $('#writing-skill-form');
        if (!$form.length) {
            return;
        }

        var startedAt = Date.now();
        var $answer = $('#writing-skill-answer');
        var $counter = $('#writing-word-count');
        var $error = $('#writing-skill-error');
        var $hintPanel = $('#writing-hint-panel');
        var $result = $('#writing-skill-result');

        updateWordCount();

        $answer.on('input', updateWordCount);
        $answer.on('keydown', function (event) {
            if (event.key === 'Enter' && event.ctrlKey) {
                event.preventDefault();
                $form.trigger('submit');
            }
        });

        $form.on('click', '.writing-hint-button', function () {
            var $button = $(this);
            if ($button.prop('disabled')) {
                return;
            }
            $error.prop('hidden', true).text('');
            $button.prop('disabled', true).addClass('is-loading');
            $.ajax({
                url: $form.data('hint-url'),
                type: 'POST',
                dataType: 'json',
                data: {
                    course_id: $('#writing-skill-course-id').val(),
                    activity_id: $('#writing-skill-activity-id').val(),
                    hint_level: $button.data('hint-level'),
                    draft: $answer.val()
                }
            }).done(function (response) {
                if (!response || response.result !== true || !response.hint) {
                    showError($form.data('hint-error-message'));
                    return;
                }
                $('<article>', {
                    'class': 'writing-hint-item',
                    'text': response.hint.hint
                }).prepend(
                    $('<strong>', {
                        'text': String($form.data('hint-label-template'))
                            .replace('%level%', response.hint.level)
                    })
                ).appendTo($hintPanel.empty().prop('hidden', false));
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                showError(response.message || $form.data('hint-error-message'));
            }).always(function () {
                $button.prop('disabled', false).removeClass('is-loading');
            });
        });

        $form.on('submit', function (event) {
            event.preventDefault();
            if (!$.trim($answer.val())) {
                showError($form.data('empty-message'));
                $answer.trigger('focus');
                return;
            }

            $error.prop('hidden', true).text('');
            $('#writing-skill-duration').val(Math.max(
                0,
                Math.round((Date.now() - startedAt) / MILLISECONDS_PER_SECOND)
            ));
            var $button = $form.find('button[type="submit"]');
            $button.prop('disabled', true).addClass('is-loading');

            $.ajax({
                url: $form.data('evaluate-url'),
                type: 'POST',
                dataType: 'json',
                data: $form.serialize()
            }).done(function (response) {
                if (!response || response.result !== true || !response.view) {
                    showError($form.data('error-message'));
                    return;
                }
                $result.html(response.view);
                $('html, body').animate({
                    scrollTop: Math.max(0, $result.offset().top - RESULT_SCROLL_OFFSET)
                }, RESULT_SCROLL_DURATION);
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                showError(response.message || $form.data('error-message'));
            }).always(function () {
                $button.prop('disabled', false).removeClass('is-loading');
            });
        });

        $result.on('click', '#writing-revise-button', function () {
            $('html, body').animate({
                scrollTop: Math.max(0, $answer.offset().top - ANSWER_SCROLL_OFFSET)
            }, ANSWER_SCROLL_DURATION, function () {
                $answer.trigger('focus');
            });
        });

        function updateWordCount() {
            var text = $.trim($answer.val());
            var count = text ? text.split(/\s+/).length : 0;
            var maximum = Number($counter.data('maximum')) || 0;
            $counter.text(count + (maximum ? ' / ' + maximum : ''));
            $counter.toggleClass('is-over-limit', maximum > 0 && count > maximum);
        }

        function showError(message) {
            $error.prop('hidden', false).text(message || $form.data('error-message'));
        }
    });
})(jQuery);

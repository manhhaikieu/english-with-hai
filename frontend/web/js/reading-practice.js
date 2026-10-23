(function ($) {
    'use strict';

    $(function () {
        var $form = $('#reading-attempt-form');
        if (!$form.length) {
            return;
        }

        var startedAt = Date.now();
        var $error = $('#reading-form-error');
        var $result = $('#reading-result');

        $form.on('change', 'input[type="radio"]', function () {
            $(this).closest('.reading-question').removeClass('is-missing');
        });

        $form.on('submit', function (event) {
            event.preventDefault();

            var hasMissingAnswer = false;
            $form.find('.reading-question').each(function () {
                var $question = $(this);
                var answered = $question.find('input[type="radio"]:checked').length > 0;
                $question.toggleClass('is-missing', !answered);
                hasMissingAnswer = hasMissingAnswer || !answered;
            });

            if (hasMissingAnswer) {
                showError($form.data('required-message'));
                return;
            }

            $error.prop('hidden', true).text('');
            $('#reading-duration-seconds').val(
                Math.max(0, Math.round((Date.now() - startedAt) / 1000))
            );

            var $button = $form.find('button[type="submit"]');
            $button.prop('disabled', true).addClass('is-loading');

            $.ajax({
                url: $form.data('evaluate-url'),
                type: 'POST',
                dataType: 'json',
                data: $form.serialize()
            }).done(function (response) {
                if (!response || response.result !== true || !response.html) {
                    showError($form.data('error-message'));
                    return;
                }

                $result.html(response.html);
                $('html, body').animate({
                    scrollTop: Math.max(0, $result.offset().top - 96)
                }, 250);
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                showError(response.message || $form.data('error-message'));
            }).always(function () {
                $button.prop('disabled', false).removeClass('is-loading');
            });
        });

        function showError(message) {
            $error.prop('hidden', false).text(message || $form.data('error-message'));
        }
    });
})(jQuery);

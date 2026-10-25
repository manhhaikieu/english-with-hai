(function ($) {
    'use strict';

    $(function () {
        var $dashboard = $('#learner-dashboard');
        var $homeDashboard = $('.home-dashboard');

        if ($homeDashboard.length) {
            var dueCount = Number($homeDashboard.data('golden-time-count')) || 0;
            var goldenTimeUrl = $homeDashboard.data('golden-time-url');
            var $goldenTimeCount = $('.js-golden-time-count');

            $goldenTimeCount.text(dueCount).prop('hidden', false);
            if (goldenTimeUrl) {
                $('.js-golden-time-link').attr('href', goldenTimeUrl);
            }
        }

        $('.learner-level-form').on('submit', function () {
            $dashboard.addClass('is-loading').attr('aria-busy', 'true');
        });

        $('.history-filters').on('submit', function () {
            $(this).addClass('is-loading').attr('aria-busy', 'true');
        });

        $('.js-history-filter-control').on('change', function () {
            $(this.form).trigger('submit');
        });

        $(document).on('submit', '.js-review-complete-form', function (event) {
            event.preventDefault();

            var $form = $(this);
            if ($form.data('submitting')) {
                return;
            }

            var $item = $form.closest('.learner-review-item');
            var $panel = $form.closest('.learner-errors-panel');
            var $button = $form.find('button[type="submit"]');
            var $icon = $button.find('.material-symbols-outlined');
            var originalIcon = $icon.text();
            var completed = false;

            function showError(message) {
                var $error = $item.children('.learner-review-request-error');
                if (!$error.length) {
                    $error = $('<p>', {
                        'class': 'learner-review-request-error',
                        role: 'alert'
                    }).appendTo($item);
                }
                $error.text(message || $panel.data('review-error-message'));
            }

            $form.data('submitting', true);
            $item.children('.learner-review-request-error').remove();
            $button.prop('disabled', true).addClass('is-loading');
            $icon.text('progress_activity');

            $.ajax({
                url: $form.attr('action'),
                type: 'POST',
                dataType: 'json',
                data: $form.serialize()
            }).done(function (response) {
                if (!response || response.success !== true) {
                    showError(response && response.message);
                    return;
                }

                completed = true;
                $panel.find('.learner-review-status').text(response.message || '');

                var $list = $item.closest('.learner-review-list');
                $item.stop(true, true).fadeOut(180, function () {
                    $item.remove();
                    var remaining = $list.children('.learner-review-item').length;
                    $panel.find('.learner-count-badge').text(remaining);

                    if (remaining === 0) {
                        var $emptyState = $('<div>', {
                            'class': 'learner-dashboard-state learner-dashboard-state--empty'
                        });
                        $('<span>', {
                            'class': 'material-symbols-outlined notranslate',
                            translate: 'no',
                            text: 'task_alt'
                        }).appendTo($emptyState);
                        $('<p>', {
                            text: $panel.data('review-empty-message')
                        }).appendTo($emptyState);
                        $list.replaceWith($emptyState);
                    }
                });
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                showError(response.message);
            }).always(function () {
                if (!completed) {
                    $form.data('submitting', false);
                    $button.prop('disabled', false).removeClass('is-loading');
                    $icon.text(originalIcon);
                }
            });
        });
    });
})(window.jQuery);

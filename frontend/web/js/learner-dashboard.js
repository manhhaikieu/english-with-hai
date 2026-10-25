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

        var $historyFilters = $('.history-filters');

        if ($historyFilters.length) {
            var historyRequest = null;

            function getFilterUrl() {
                var url = new URL($historyFilters.attr('action'), window.location.href);
                $.each($historyFilters.serializeArray(), function (_, field) {
                    if (field.value === '') {
                        url.searchParams.delete(field.name);
                    } else {
                        url.searchParams.set(field.name, field.value);
                    }
                });
                url.searchParams.delete('page');
                return url.toString();
            }

            function syncFilters(url) {
                var params = new URL(url, window.location.href).searchParams;
                $.each(['course_id', 'skill', 'level'], function (_, name) {
                    var $control = $historyFilters.find('[name="' + name + '"]');
                    var value = name === 'course_id' && !params.has(name)
                        ? $control.val()
                        : (params.get(name) || '');
                    $control.val(value).trigger('change.select2');
                });
            }

            function loadHistory(url, pushState) {
                if (historyRequest) {
                    historyRequest.abort();
                }

                $('.history-filter-error').prop('hidden', true).text('');
                $historyFilters.addClass('is-loading').attr('aria-busy', 'true');
                $('#history-results').attr('aria-busy', 'true');

                var request = $.ajax({
                    url: url,
                    type: 'GET',
                    dataType: 'html'
                }).done(function (html) {
                    var $response = $('<div>').append($.parseHTML(html, document, false));
                    var $results = $response.find('#history-results');
                    if (!$results.length) {
                        $('.history-filter-error')
                            .text($historyFilters.data('error-message'))
                            .prop('hidden', false);
                        return;
                    }

                    $('#history-results').replaceWith($results);
                    syncFilters(url);

                    var courseId = $historyFilters.find('[name="course_id"]').val();
                    var clearUrl = new URL($historyFilters.attr('action'), window.location.href);
                    if (courseId) {
                        clearUrl.searchParams.set('course_id', courseId);
                    }
                    $('.history-clear-link').attr('href', clearUrl.toString());

                    if (pushState) {
                        window.history.pushState({historyFilters: true}, '', url);
                    }
                }).fail(function (xhr, status) {
                    if (status !== 'abort') {
                        $('.history-filter-error')
                            .text($historyFilters.data('error-message'))
                            .prop('hidden', false);
                    }
                }).always(function () {
                    if (historyRequest === request) {
                        historyRequest = null;
                        $historyFilters.removeClass('is-loading').removeAttr('aria-busy');
                        $('#history-results').removeAttr('aria-busy');
                    }
                });
                historyRequest = request;
            }

            var initialState = $.extend({}, window.history.state, {historyFilters: true});
            window.history.replaceState(initialState, '', window.location.href);

            $historyFilters.on('submit', function (event) {
                event.preventDefault();
                loadHistory(getFilterUrl(), true);
            });

            $('.js-history-filter-control').on('change', function () {
                $historyFilters.trigger('submit');
            });

            $(document).on('click', '#history-results .pagination a', function (event) {
                event.preventDefault();
                loadHistory(this.href, true);
            });

            $('.history-clear-link').on('click', function (event) {
                event.preventDefault();
                $historyFilters.find('[name="skill"], [name="level"]')
                    .val('')
                    .trigger('change.select2');
                $historyFilters.trigger('submit');
            });

            $(window).on('popstate.historyFilters', function (event) {
                if (event.originalEvent.state && event.originalEvent.state.historyFilters) {
                    loadHistory(window.location.href, false);
                }
            });
        }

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

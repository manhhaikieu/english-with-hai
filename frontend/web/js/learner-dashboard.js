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
    });
})(window.jQuery);

(function ($) {
    'use strict';

    $(function () {
        var $dashboard = $('#learner-dashboard');
        $('.learner-level-form, .learner-history-filters').on('submit', function () {
            $dashboard.addClass('is-loading').attr('aria-busy', 'true');
        });
    });
})(window.jQuery);

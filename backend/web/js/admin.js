(function ($) {
    'use strict';

    var $shell = $('#admin-shell');
    var $toggle = $('[data-admin-sidebar-toggle]');

    if (!$shell.length) {
        return;
    }

    function setSidebarOpen(isOpen) {
        $shell.toggleClass('is-sidebar-open', isOpen);
        $toggle.attr('aria-expanded', isOpen ? 'true' : 'false');
    }

    $toggle.on('click', function () {
        setSidebarOpen(!$shell.hasClass('is-sidebar-open'));
    });

    $('[data-admin-sidebar-close]').on('click', function () {
        setSidebarOpen(false);
    });

    $('.admin-sidebar a').on('click', function () {
        if (window.matchMedia('(max-width: 991.98px)').matches) {
            setSidebarOpen(false);
        }
    });

    $(document).on('keydown', function (event) {
        if (event.key === 'Escape') {
            setSidebarOpen(false);
        }
    });

    $(window).on('resize', function () {
        if (!window.matchMedia('(max-width: 991.98px)').matches) {
            setSidebarOpen(false);
        }
    });

    $('[data-learner-avatar]').each(function () {
        var image = this;
        var hideBrokenImage = function () {
            image.hidden = true;
        };

        $(image).one('error', hideBrokenImage);
        if (image.complete && image.naturalWidth === 0) {
            hideBrokenImage();
        }
    });

    var $chart = $('.admin-column-chart');
    if ($chart.length) {
        var $chartTooltip = $chart.find('[data-chart-tooltip]');

        function showChartTooltip($segment) {
            var chartRect = $chart[0].getBoundingClientRect();
            var segmentRect = $segment[0].getBoundingClientRect();
            var left = segmentRect.left + segmentRect.width / 2 - chartRect.left;
            left = Math.max(90, Math.min(chartRect.width - 90, left));

            $chartTooltip.find('[data-chart-tooltip-title]').text($segment.data('tooltip-title'));
            $chartTooltip.find('[data-chart-tooltip-detail]').text(
                $segment.data('tooltip-count') + ' · ' + $segment.data('tooltip-date')
            );
            $chartTooltip.css({
                left: left + 'px',
                top: Math.max(42, segmentRect.top - chartRect.top - 10) + 'px'
            }).addClass('is-visible').attr('aria-hidden', 'false');
        }

        function hideChartTooltip() {
            $chartTooltip.removeClass('is-visible').attr('aria-hidden', 'true');
        }

        $chart.on('mouseenter focusin', '[data-skill-value]', function () {
            showChartTooltip($(this));
        }).on('mouseleave focusout', '[data-skill-value]', hideChartTooltip);

        var maximum = 1;
        $chart.find('[data-chart-point]').each(function () {
            maximum = Math.max(maximum, Number($(this).data('maximum')) || 1);
        }).each(function () {
            var barHeight = 0;
            $(this).find('[data-skill-value]').each(function () {
                var value = Number($(this).data('skill-value')) || 0;
                var height = value === 0 ? 0 : Math.max(3, Math.round(value * 160 / maximum));
                this.style.setProperty('--segment-height', height + 'px');
                barHeight += height;
            });
            this.style.setProperty('--bar-height', Math.max(2, barHeight) + 'px');
        });

        $('[data-chart-period]').on('click', function () {
            var days = Number($(this).data('chart-period')) === 14 ? 14 : 7;
            $('[data-chart-period]').removeClass('is-active').attr('aria-pressed', 'false');
            $(this).addClass('is-active').attr('aria-pressed', 'true');
            $chart.find('[data-chart-point]').each(function (index) {
                $(this).toggleClass('is-older', days === 7 && index < 7);
            });

            var total = days === 14 ? $chart.data('fourteen-total') : $chart.data('seven-total');
            var peak = 0;
            $chart.find('[data-chart-point]:visible').each(function () {
                peak = Math.max(peak, Number($(this).data('value')) || 0);
            });
            var template = $('[data-chart-summary]').data('template') || '';
            $('[data-chart-summary]').text(template.replace('{count}', total).replace('{peak}', peak));
            $('[data-chart-legend]').each(function () {
                var count = days === 14 ? $(this).data('fourteen-count') : $(this).data('seven-count');
                $(this).find('[data-chart-skill-count]').text(count);
            });
            $('[data-chart-title]').text(days === 14
                ? $('html').attr('lang') === 'vi-VN' ? 'Lượt làm bài trong 14 ngày qua' : 'Attempts over the last 14 days'
                : $('html').attr('lang') === 'vi-VN' ? 'Lượt làm bài trong 7 ngày qua' : 'Attempts over the last 7 days');
        });
    }

    $('[data-dashboard-refresh]').on('click', function () {
        var $button = $(this);
        $button.prop('disabled', true).attr('aria-busy', 'true');
        window.location.reload();
    });
})(jQuery);

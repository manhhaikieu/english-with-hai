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
})(jQuery);

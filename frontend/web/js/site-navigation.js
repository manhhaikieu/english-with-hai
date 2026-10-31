(function ($) {
    'use strict';

    var menuSelector = '.js-course-nav-menu';
    var toggleSelector = '.js-course-nav-toggle';
    var mobileMenuToggleSelector = '.js-site-mobile-menu-toggle';

    function closeMobileMenu() {
        var $header = $('.site-desktop-header');
        var $toggle = $(mobileMenuToggleSelector);

        $header.removeClass('is-mobile-menu-open');
        $toggle.attr('aria-expanded', 'false');
        $toggle.find('.material-symbols-outlined').text('menu');
    }

    function closeCourseMenus($except) {
        $(menuSelector).each(function () {
            var $menu = $(this);

            if ($except && $menu.is($except)) {
                return;
            }

            $menu.removeClass('is-open');
            $menu.find(toggleSelector).attr('aria-expanded', 'false');
        });
    }

    $(document)
        .on('change', '.js-auto-submit', function () {
            $(this).closest('form').trigger('submit');
        })
        .on('click', toggleSelector, function (event) {
            event.preventDefault();
            event.stopPropagation();

            var $menu = $(this).closest(menuSelector);
            var shouldOpen = !$menu.hasClass('is-open');

            closeCourseMenus($menu);
            $menu.toggleClass('is-open', shouldOpen);
            $(this).attr('aria-expanded', shouldOpen ? 'true' : 'false');
        })
        .on('click', mobileMenuToggleSelector, function (event) {
            event.preventDefault();
            event.stopPropagation();

            var $header = $(this).closest('.site-desktop-header');
            var shouldOpen = !$header.hasClass('is-mobile-menu-open');

            $header.toggleClass('is-mobile-menu-open', shouldOpen);
            $(this).attr('aria-expanded', shouldOpen ? 'true' : 'false');
            $(this).find('.material-symbols-outlined').text(shouldOpen ? 'close' : 'menu');
        })
        .on('click', '.site-main-nav a:not(.course-nav-primary-link)', function () {
            if (window.matchMedia('(max-width: 767px)').matches) {
                closeMobileMenu();
            }
        })
        .on('click', '.js-course-nav-dropdown', function (event) {
            event.stopPropagation();
        })
        .on('click', '.js-user-modal-open', function (event) {
            event.preventDefault();
            $('#user-info-modal').addClass('is-open').attr('aria-hidden', 'false');
        })
        .on('click', '.js-user-modal-close', function () {
            $('#user-info-modal').removeClass('is-open').attr('aria-hidden', 'true');
        })
        .on('change', '#avatar-upload', function () {
            var file = this.files && this.files[0];
            if (!file) {
                return;
            }

            var reader = new FileReader();
            reader.onload = function (event) {
                $('#avatar-preview').attr('src', event.target.result).removeClass('is-hidden');
                $('#avatar-icon').addClass('is-hidden');
            };
            reader.readAsDataURL(file);
        })
        .on('click', function () {
            closeCourseMenus();
        })
        .on('keydown', function (event) {
            if (event.key === 'Escape') {
                closeCourseMenus();
                closeMobileMenu();
            }
        });

    $(window).on('resize', function () {
        if (window.matchMedia('(min-width: 768px)').matches) {
            closeMobileMenu();
        }
    });
})(jQuery);

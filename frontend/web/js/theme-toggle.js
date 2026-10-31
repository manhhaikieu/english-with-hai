(function () {
    'use strict';

    var storageKey = 'englishWithHaiTheme';
    var mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

    function savedTheme() {
        try {
            return window.localStorage.getItem(storageKey);
        } catch (error) {
            return null;
        }
    }

    function persistTheme(theme) {
        try {
            window.localStorage.setItem(storageKey, theme);
        } catch (error) {
            // The selected theme still applies for the current page when storage is unavailable.
        }
    }

    function updateControls(theme) {
        var isDark = theme === 'dark';
        var controls = document.querySelectorAll('.js-theme-toggle');

        controls.forEach(function (control) {
            var label = isDark ? control.dataset.labelLight : control.dataset.labelDark;
            var labelNode = control.querySelector('.js-theme-toggle-label');

            control.setAttribute('aria-pressed', isDark ? 'true' : 'false');
            control.setAttribute('aria-label', label);
            control.setAttribute('title', label);
            if (labelNode) {
                labelNode.textContent = label;
            }
        });

        var themeMeta = document.querySelector('meta[name="theme-color"]');
        if (themeMeta) {
            themeMeta.setAttribute('content', isDark ? '#17212b' : '#fbf9f2');
        }
    }

    function applyTheme(theme, shouldPersist) {
        var normalizedTheme = theme === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', normalizedTheme);
        updateControls(normalizedTheme);

        if (shouldPersist) {
            persistTheme(normalizedTheme);
        }
    }

    function initializeTheme() {
        var initialTheme = document.documentElement.getAttribute('data-theme')
            || savedTheme()
            || (mediaQuery && mediaQuery.matches ? 'dark' : 'light');

        applyTheme(initialTheme, false);

        document.addEventListener('click', function (event) {
            var control = event.target.closest('.js-theme-toggle');
            if (!control) {
                return;
            }

            var currentTheme = document.documentElement.getAttribute('data-theme');
            applyTheme(currentTheme === 'dark' ? 'light' : 'dark', true);
        });

        if (mediaQuery) {
            var syncSystemTheme = function (event) {
                if (!savedTheme()) {
                    applyTheme(event.matches ? 'dark' : 'light', false);
                }
            };

            if (typeof mediaQuery.addEventListener === 'function') {
                mediaQuery.addEventListener('change', syncSystemTheme);
            } else if (typeof mediaQuery.addListener === 'function') {
                mediaQuery.addListener(syncSystemTheme);
            }
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeTheme);
    } else {
        initializeTheme();
    }
}());

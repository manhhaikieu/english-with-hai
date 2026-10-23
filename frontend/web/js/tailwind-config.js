(function (window) {
    'use strict';

    var colorNames = [
        'tertiary-fixed',
        'on-tertiary-fixed-variant',
        'inverse-on-surface',
        'on-primary-fixed-variant',
        'level-1',
        'on-error-container',
        'surface-container-lowest',
        'level-3',
        'secondary-fixed',
        'on-tertiary',
        'on-error',
        'border-soft',
        'on-primary-fixed',
        'background',
        'on-surface-variant',
        'on-tertiary-container',
        'text-muted',
        'secondary',
        'text-main',
        'on-secondary-container',
        'error',
        'primary',
        'outline-variant',
        'tertiary',
        'on-primary-container',
        'on-background',
        'inverse-primary',
        'surface-container-high',
        'level-2',
        'on-primary',
        'on-secondary-fixed',
        'on-secondary-fixed-variant',
        'on-tertiary-fixed',
        'on-secondary',
        'surface-container-low',
        'surface-dim',
        'primary-fixed',
        'secondary-container',
        'primary-container',
        'surface-variant',
        'surface',
        'surface-bright',
        'secondary-fixed-dim',
        'on-surface',
        'level-4',
        'surface-container-highest',
        'primary-fixed-dim',
        'tertiary-container',
        'level-5',
        'surface-tint',
        'inverse-surface',
        'surface-container',
        'error-container',
        'tertiary-fixed-dim',
        'outline'
    ];
    var colors = {};

    colorNames.forEach(function (colorName) {
        colors[colorName] = 'rgb(var(--mochi-' + colorName + ') / <alpha-value>)';
    });

    window.tailwind.config = {
        darkMode: 'class',
        theme: {
            extend: {
                colors: colors,
                borderRadius: {
                    DEFAULT: '1rem',
                    lg: '2rem',
                    xl: '3rem',
                    full: '9999px'
                },
                spacing: {
                    'section-gap': '64px',
                    'margin-mobile': '16px',
                    'container-max': '1140px',
                    gutter: '24px',
                    unit: '8px'
                },
                fontFamily: {
                    'display-xl': ['Quicksand'],
                    'label-bold': ['Nunito Sans'],
                    'headline-lg': ['Quicksand'],
                    'headline-lg-mobile': ['Quicksand'],
                    'body-md': ['Nunito Sans'],
                    'label-sm': ['Nunito Sans'],
                    'body-lg': ['Nunito Sans'],
                    'headline-md': ['Quicksand']
                },
                fontSize: {
                    'display-xl': ['48px', {lineHeight: '56px', letterSpacing: '-0.02em', fontWeight: '700'}],
                    'label-bold': ['14px', {lineHeight: '20px', letterSpacing: '0.05em', fontWeight: '700'}],
                    'headline-lg': ['32px', {lineHeight: '40px', fontWeight: '700'}],
                    'headline-lg-mobile': ['28px', {lineHeight: '36px', fontWeight: '700'}],
                    'body-md': ['16px', {lineHeight: '24px', fontWeight: '400'}],
                    'label-sm': ['12px', {lineHeight: '16px', fontWeight: '600'}],
                    'body-lg': ['18px', {lineHeight: '28px', fontWeight: '400'}],
                    'headline-md': ['24px', {lineHeight: '32px', fontWeight: '600'}]
                }
            }
        }
    };
})(window);

(function ($) {
    'use strict';

    var $shell = $('#admin-shell');
    var $toggle = $('[data-admin-sidebar-toggle]');
    var $collapseToggle = $('[data-admin-sidebar-collapse]');
    var sidebarStorageKey = 'englishWithHai.adminSidebarCollapsed';

    if (!$shell.length) {
        return;
    }

    function setSidebarOpen(isOpen) {
        $shell.toggleClass('is-sidebar-open', isOpen);
        $toggle.attr('aria-expanded', isOpen ? 'true' : 'false');
    }

    function setSidebarCollapsed(isCollapsed, persist) {
        if (window.matchMedia('(max-width: 991.98px)').matches) {
            isCollapsed = false;
        }

        $('html').toggleClass('admin-sidebar-collapsed', isCollapsed);
        $shell.toggleClass('is-sidebar-collapsed', isCollapsed);
        $collapseToggle.attr('aria-expanded', isCollapsed ? 'false' : 'true');
        var label = String($collapseToggle.data(isCollapsed ? 'expand-label' : 'collapse-label') || '');
        $collapseToggle.attr({'aria-label': label, title: label});
        $collapseToggle.find('[data-admin-sidebar-collapse-icon]').text(isCollapsed ? '›' : '‹');

        if (persist) {
            try {
                window.localStorage.setItem(sidebarStorageKey, isCollapsed ? '1' : '0');
            } catch (error) {}
        }
    }

    var storedCollapsed = false;
    try {
        storedCollapsed = window.localStorage.getItem(sidebarStorageKey) === '1';
    } catch (error) {}
    setSidebarCollapsed(storedCollapsed, false);

    $collapseToggle.on('click', function () {
        setSidebarCollapsed(!$shell.hasClass('is-sidebar-collapsed'), true);
    });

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
            var storedCollapsed = false;
            try {
                storedCollapsed = window.localStorage.getItem(sidebarStorageKey) === '1';
            } catch (error) {}
            setSidebarCollapsed(storedCollapsed, false);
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

    var activityTypes = {
        reading: ['multiple_choice'],
        listening: ['listen_and_choose'],
        writing: ['sentence_translation', 'paragraph'],
        speaking: ['read_aloud', 'short_answer', 'role_play']
    };
    var $activityEditor = $('[data-activity-editor]');
    if ($activityEditor.length) {
        var $skill = $activityEditor.find('[data-activity-skill]');
        var $type = $activityEditor.find('[data-activity-type]');
        var updateActivityFields = function () {
            var selectedSkill = $skill.val();
            var allowedTypes = activityTypes[selectedSkill] || [];
            $type.find('option').each(function () {
                $(this).prop('hidden', allowedTypes.indexOf(this.value) === -1);
            });
            if (allowedTypes.indexOf($type.val()) === -1) {
                $type.val(allowedTypes[0] || '');
            }
            $activityEditor.find('[data-activity-section]').each(function () {
                var skills = String($(this).data('activity-section') || '').split(/\s+/);
                $(this).prop('hidden', skills.indexOf(selectedSkill) === -1);
            });
        };
        $skill.on('change', updateActivityFields);
        updateActivityFields();
    }

    function initializeContentManager($scope) {
        var $contentFilters = $scope.find('[data-content-filters]');
        if ($contentFilters.length) {
            $contentFilters.off('.adminContent').on('change.adminContent', '[data-content-filter]', function () {
                $contentFilters.trigger('submit');
            });
        }

        var $contentBulk = $scope.find('[data-content-bulk]');
        if (!$contentBulk.length) {
            return;
        }

        var $selectAll = $contentBulk.find('[data-select-all]');
        var $selectionLabel = $contentBulk.find('[data-content-selection-label]');
        var $bulkActions = $contentBulk.find('[data-bulk-action]');

        function updateContentSelection() {
            var $checkboxes = $contentBulk.find('[data-activity-select]');
            var $selected = $checkboxes.filter(':checked');
            var count = $selected.length;
            var template = String($selectionLabel.data('template') || '{count} activities selected');

            $selectionLabel.text(count === 0
                ? ($('html').attr('lang') === 'vi-VN' ? 'Chưa chọn bài nào' : 'No activities selected')
                : template.replace('{count}', count));
            $bulkActions.prop('disabled', count === 0);
            $selectAll.prop('checked', $checkboxes.length > 0 && count === $checkboxes.length);
            $selectAll.prop('indeterminate', count > 0 && count < $checkboxes.length);
            $checkboxes.each(function () {
                $(this).closest('[data-content-row]').toggleClass('is-selected', this.checked);
            });
        }

        $selectAll.off('.adminContent').on('change.adminContent', function () {
            $contentBulk.find('[data-activity-select]').prop('checked', this.checked);
            updateContentSelection();
        });
        $contentBulk.off('.adminContent')
            .on('change.adminContent', '[data-activity-select]', updateContentSelection)
            .on('click.adminContent', '[data-status-toggle]', function () {
                var $button = $(this);
                if (!window.confirm(String($button.data('confirm') || ''))) {
                    return;
                }

                var csrfData = {};
                csrfData[yii.getCsrfParam()] = yii.getCsrfToken();
                $button.prop('disabled', true).attr('aria-busy', 'true');
                $.ajax({
                    url: String($button.data('url')),
                    type: 'POST',
                    dataType: 'json',
                    data: csrfData
                }).done(function () {
                    $.pjax.reload({
                        container: '#activity-library-results',
                        push: false,
                        replace: false,
                        scrollTo: false,
                        timeout: 10000
                    });
                }).fail(function () {
                    $button.prop('disabled', false).attr('aria-busy', 'false');
                    window.alert(String($button.data('error-message') || 'Unable to update activity status.'));
                });
            })
            .on('click.adminContent', '[data-clear-selection]', function () {
                $contentBulk.find('[data-activity-select], [data-select-all]').prop('checked', false);
                updateContentSelection();
            });
        updateContentSelection();
    }

    initializeContentManager($(document));

    function initializeLearnerManager($scope) {
        var $filters = $scope.find('[data-learner-filters]');
        if (!$filters.length) {
            return;
        }
        var searchTimer;
        $filters.off('.adminLearners').on('input.adminLearners', '[data-learner-search]', function () {
            window.clearTimeout(searchTimer);
            searchTimer = window.setTimeout(function () {
                $filters.trigger('submit');
            }, 350);
        }).on('keydown.adminLearners', '[data-learner-search]', function (event) {
            if (event.key === 'Enter') {
                window.clearTimeout(searchTimer);
            }
        });
        $scope.off('click.adminLearnerAccess', '[data-user-lock-toggle], [data-user-status-toggle]')
            .on('click.adminLearnerAccess', '[data-user-lock-toggle], [data-user-status-toggle]', function () {
                var $button = $(this);
                if (!window.confirm(String($button.data('confirm') || ''))) {
                    return;
                }
                var csrfData = {};
                csrfData[yii.getCsrfParam()] = yii.getCsrfToken();
                $button.prop('disabled', true).attr('aria-busy', 'true');
                $.ajax({
                    url: String($button.data('url')),
                    type: 'POST',
                    dataType: 'json',
                    data: csrfData
                }).done(function () {
                    $.pjax.reload({
                        container: '#learner-directory-results',
                        push: false,
                        replace: false,
                        scrollTo: false,
                        timeout: 10000
                    });
                }).fail(function (xhr) {
                    var response = xhr.responseJSON || {};
                    window.alert(String(response.message || $button.data('error-message') || 'Unable to update learner status.'));
                    $button.prop('disabled', false).attr('aria-busy', 'false');
                });
            });
        $scope.find('[data-learner-avatar]').each(function () {
            var image = this;
            $(image).off('.adminLearners').one('error.adminLearners', function () {
                $(image).attr('hidden', true);
            });
        });
    }

    initializeLearnerManager($(document));

    $(document)
        .on('pjax:beforeSend', '#activity-library-results', function () {
            $(this).addClass('is-loading').attr('aria-busy', 'true');
        })
        .on('pjax:end', '#activity-library-results', function () {
            var $region = $(this).removeClass('is-loading').attr('aria-busy', 'false');
            initializeContentManager($region);
        })
        .on('pjax:beforeSend', '#learner-directory-results', function () {
            $(this).addClass('is-loading').attr('aria-busy', 'true');
        })
        .on('pjax:end', '#learner-directory-results', function () {
            var $region = $(this).removeClass('is-loading').attr('aria-busy', 'false');
            initializeLearnerManager($region);
        });
})(jQuery);

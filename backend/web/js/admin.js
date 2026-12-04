(function ($) {
    'use strict';
    var adminMessages = {};
    try { adminMessages = JSON.parse(document.getElementById('admin-i18n').textContent || '{}'); } catch (error) { adminMessages = {}; }
    function adminText(key, fallback) { return adminMessages[key] || fallback; }

    var $shell = $('#admin-shell');
    var $toggle = $('[data-admin-sidebar-toggle]');
    var $collapseToggle = $('[data-admin-sidebar-collapse]');
    var sidebarStorageKey = 'englishWithHai.adminSidebarCollapsed';

    function showGrowl(message, type) {
        if (typeof window.appGrowl === 'function') {
            window.appGrowl(String(message || ''), type || 'info');
            return;
        }
        window.console.error(String(message || ''));
    }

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

    $(document).on('change.adminBrandLogo', '[data-brand-logo-upload]', function () {
        if (!this.files || !this.files.length) {
            return;
        }

        var input = this;
        var file = input.files[0];
        var $input = $(input);
        var allowedTypes = ['image/png', 'image/jpeg', 'image/webp'];
        var maxSize = Number($input.data('max-size')) || 2 * 1024 * 1024;
        var maxWidth = Number($input.data('max-width')) || 2048;
        var maxHeight = Number($input.data('max-height')) || 2048;

        function rejectUpload(message) {
            input.value = '';
            showGrowl(message || 'Unable to update brand logo.', 'error');
        }

        function submitUpload() {
            var $form = $input.closest('[data-brand-logo-form]');
            $form.addClass('is-uploading').attr('aria-busy', 'true');
            $form.trigger('submit');
        }

        if (allowedTypes.indexOf(file.type) === -1) {
            rejectUpload($input.data('type-error'));
            return;
        }

        if (file.size > maxSize) {
            rejectUpload($input.data('size-error'));
            return;
        }

        var objectUrl = window.URL.createObjectURL(file);
        var image = new Image();
        image.onload = function () {
            window.URL.revokeObjectURL(objectUrl);
            if (image.naturalWidth > maxWidth || image.naturalHeight > maxHeight) {
                rejectUpload($input.data('dimensions-error'));
                return;
            }
            submitUpload();
        };
        image.onerror = function () {
            window.URL.revokeObjectURL(objectUrl);
            rejectUpload($input.data('type-error'));
        };
        image.src = objectUrl;
    });

    $(document).on('keydown.adminBrandLogo', '[data-brand-logo-control]', function (event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            $(this).find('[data-brand-logo-upload]').trigger('click');
        }
    });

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
                ? adminText('attempts14', 'Attempts over the last 14 days')
                : adminText('attempts7', 'Attempts over the last 7 days'));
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
                ? adminText('noneSelected', 'No activities selected')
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
                    showGrowl($button.data('error-message') || 'Unable to update activity status.', 'error');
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
                    showGrowl(response.message || $button.data('error-message') || 'Unable to update learner status.', 'error');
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

    function initializeCourseDirectory($scope) {
        var $filters = $scope.find('[data-course-search-form]');
        if ($filters.length) {
            var searchTimer;
            $filters.off('.adminCourses').on('input.adminCourses', '[data-course-search]', function () {
                window.clearTimeout(searchTimer);
                searchTimer = window.setTimeout(function () {
                    $filters.trigger('submit');
                }, 350);
            }).on('keydown.adminCourses', '[data-course-search]', function (event) {
                if (event.key === 'Enter') {
                    window.clearTimeout(searchTimer);
                }
            });
        }

        $scope.find('[data-course-image]').each(function () {
            var image = this;
            $(image).off('.adminCourses').one('error.adminCourses', function () {
                $(image).prop('hidden', true);
            });
            if (image.complete && image.naturalWidth === 0) {
                $(image).prop('hidden', true);
            }
        });
    }

    initializeCourseDirectory($(document));

    var $courseModal = $('[data-course-modal]');
    if ($courseModal.length) {
        var $courseDialog = $courseModal.find('.admin-course-dialog');
        var $courseDescription = $courseModal.find('[data-course-description]');
        var $courseDescriptionCount = $courseModal.find('[data-course-description-count]');
        var $coursePreview = $courseModal.find('[data-course-image-preview]');
        var lastCourseModalTrigger = null;

        function updateCourseDescriptionCount() {
            $courseDescriptionCount.text(String($courseDescription.val() || '').length);
        }

        function setCourseImageTab(tab) {
            $courseModal.find('[data-course-image-tab]').each(function () {
                var active = $(this).data('course-image-tab') === tab;
                $(this).toggleClass('is-active', active).attr('aria-selected', active ? 'true' : 'false');
            });
            $courseModal.find('[data-course-image-panel]').each(function () {
                $(this).prop('hidden', $(this).data('course-image-panel') !== tab);
            });
        }

        function updateCoursePreview(source) {
            $coursePreview.find('img').remove();
            if (!source) {
                $coursePreview.removeClass('has-image');
                return;
            }
            $('<img>', {src: source, alt: ''}).one('load', function () {
                $coursePreview.addClass('has-image');
            }).one('error', function () {
                $(this).remove();
                $coursePreview.removeClass('has-image');
            }).prependTo($coursePreview);
        }

        function openCourseModal(trigger) {
            lastCourseModalTrigger = trigger || document.activeElement;
            $courseModal.prop('hidden', false).attr('aria-hidden', 'false');
            window.requestAnimationFrame(function () {
                $courseModal.addClass('is-open');
                $('body').addClass('admin-modal-open');
                $courseDialog.find('input:visible, textarea:visible, button:visible').first().trigger('focus');
            });
        }

        function closeCourseModal() {
            $courseModal.removeClass('is-open').attr('aria-hidden', 'true');
            $('body').removeClass('admin-modal-open');
            window.setTimeout(function () {
                $courseModal.prop('hidden', true);
            }, 180);
            if (lastCourseModalTrigger) {
                $(lastCourseModalTrigger).trigger('focus');
            }
        }

        $(document).on('click.adminCourses', '[data-course-modal-open]', function () {
            openCourseModal(this);
        });
        $courseModal.on('click.adminCourses', '[data-course-modal-close]', closeCourseModal)
            .on('click.adminCourses', '[data-course-image-tab]', function () {
                setCourseImageTab($(this).data('course-image-tab'));
            })
            .on('input.adminCourses', '[data-course-description]', updateCourseDescriptionCount)
            .on('input.adminCourses', '[data-course-image-url]', function () {
                updateCoursePreview(String($(this).val() || '').trim());
            })
            .on('change.adminCourses', '[data-course-image-upload]', function () {
                var file = this.files && this.files[0];
                updateCoursePreview(file ? window.URL.createObjectURL(file) : '');
            });
        $(document).on('keydown.adminCourses', function (event) {
            if (event.key === 'Escape' && $courseModal.hasClass('is-open')) {
                closeCourseModal();
            }
        });

        updateCourseDescriptionCount();
        updateCoursePreview(String($courseModal.find('[data-course-image-url]').val() || '').trim());
        if ($courseModal.find('.field-course-image_upload.has-error').length) {
            setCourseImageTab('upload');
        }
    }

    var $courseEditor = $('[data-course-editor]');
    if ($courseEditor.length) {
        var $editorForm = $courseEditor.find('[data-course-editor-form]');
        var $editorSave = $courseEditor.find('[data-editor-save]');
        var $editorStatus = $courseEditor.find('[data-editor-status]');
        var $editorThumb = $courseEditor.find('[data-editor-thumb]');
        var $editorPreviewMedia = $courseEditor.find('[data-editor-preview-media]');
        var editorLanguage = String($courseEditor.data('preview-language') || 'vi');
        var initialEditorState = $editorForm.serialize();
        var editorHasErrors = $courseEditor.data('has-errors') === 1;

        function editorText(type, language) {
            var primary = String($courseEditor.find('[data-editor-' + type + '="' + language + '"]').val() || '').trim();
            var fallbackLanguage = language === 'vi' ? 'en' : 'vi';
            return primary || String($courseEditor.find('[data-editor-' + type + '="' + fallbackLanguage + '"]').val() || '').trim();
        }

        function editorBadge(title) {
            var numeric = String(title).match(/\b\d{3,4}\b/);
            if (numeric) {
                return numeric[0];
            }
            var words = String(title).trim().split(/\s+/).filter(Boolean).slice(0, 4);
            return words.map(function (word) { return Array.from(word)[0] || ''; }).join('').toUpperCase() || '—';
        }

        function updateEditorCopy() {
            var title = editorText('title', editorLanguage);
            var description = editorText('description', editorLanguage);
            $courseEditor.find('[data-editor-preview-title]').text(title || '—');
            $courseEditor.find('[data-editor-preview-description]').text(description || '—');
            $courseEditor.find('[data-editor-badge], [data-editor-preview-badge]').text(editorBadge(title));
            $courseEditor.find('[data-editor-count]').each(function () {
                var language = $(this).data('editor-count');
                $(this).text(String($courseEditor.find('[data-editor-description="' + language + '"]').val() || '').length);
            });
        }

        function setEditorImage(source) {
            $editorThumb.find('img').remove();
            $editorPreviewMedia.find('img').remove();
            if (!source) {
                return;
            }
            [$editorThumb, $editorPreviewMedia].forEach(function ($target) {
                $('<img>', {src: source, alt: ''}).one('error', function () {
                    $(this).remove();
                }).appendTo($target);
            });
        }

        function setEditorImageTab(tab) {
            $courseEditor.find('[data-editor-image-tab]').each(function () {
                var active = $(this).data('editor-image-tab') === tab;
                $(this).toggleClass('is-active', active).attr('aria-selected', active ? 'true' : 'false');
            });
            $courseEditor.find('[data-editor-image-panel]').each(function () {
                $(this).prop('hidden', $(this).data('editor-image-panel') !== tab);
            });
        }

        function updateEditorAccess() {
            var access = String($courseEditor.find('[data-editor-access]:checked').val() || 'free');
            $courseEditor.find('.admin-course-access-option').each(function () {
                $(this).toggleClass('is-selected', $(this).find('[data-editor-access]').is(':checked'));
            });
            $courseEditor.find('[data-editor-code-field]').prop('hidden', access !== 'code');
            $courseEditor.find('[data-editor-preview-access]').text(access === 'code'
                ? adminText('codeRequired', 'Code required')
                : adminText('free', 'Free'));
        }

        function updateEditorDirtyState() {
            var hasFile = Boolean($courseEditor.find('[data-editor-image-upload]').val());
            var dirty = editorHasErrors || hasFile || $editorForm.serialize() !== initialEditorState;
            $editorSave.prop('disabled', !dirty);
            $editorStatus.text(dirty
                ? adminText('unsaved', 'Unsaved changes')
                : adminText('saved', 'No unsaved changes'));
            $courseEditor.find('.admin-course-editor-actions').toggleClass('has-changes', dirty);
        }

        $courseEditor.on('input.adminCourseEditor change.adminCourseEditor', 'input, textarea', function () {
            updateEditorCopy();
            updateEditorAccess();
            updateEditorDirtyState();
        }).on('click.adminCourseEditor', '[data-editor-language]', function () {
            editorLanguage = $(this).data('editor-language');
            $courseEditor.find('[data-editor-language]').removeClass('is-active').attr('aria-pressed', 'false');
            $(this).addClass('is-active').attr('aria-pressed', 'true');
            updateEditorCopy();
        }).on('click.adminCourseEditor', '[data-editor-image-tab]', function () {
            setEditorImageTab($(this).data('editor-image-tab'));
        }).on('input.adminCourseEditor', '[data-editor-image-url]', function () {
            setEditorImage(String($(this).val() || '').trim());
        }).on('change.adminCourseEditor', '[data-editor-image-upload]', function () {
            var file = this.files && this.files[0];
            setEditorImage(file ? window.URL.createObjectURL(file) : String($courseEditor.find('[data-editor-image-url]').val() || '').trim());
        });

        updateEditorCopy();
        updateEditorAccess();
        updateEditorDirtyState();
        setEditorImage(String($courseEditor.find('[data-editor-image-url]').val() || '').trim());
        if ($courseEditor.find('.field-course-image_upload.has-error').length) {
            setEditorImageTab('upload');
        }
    }

    var courseWordAudio = null;
    var courseWordUtterance = null;
    var $courseWordAudioButton = $();

    function resetCourseWordAudio() {
        if (courseWordAudio) {
            courseWordAudio.pause();
            courseWordAudio.currentTime = 0;
        }
        if (courseWordUtterance && window.speechSynthesis) {
            courseWordUtterance.onend = null;
            courseWordUtterance.onerror = null;
            window.speechSynthesis.cancel();
        }
        $courseWordAudioButton.removeClass('is-playing').attr('aria-pressed', 'false');
        courseWordAudio = null;
        courseWordUtterance = null;
        $courseWordAudioButton = $();
    }

    function initializeWordEditor($scope) {
        $scope.find('[data-word-editor]').each(function () {
            var $editor = $(this);
            if ($editor.data('wordEditorReady')) return;
            $editor.data('wordEditorReady', true);
            var $form = $editor.find('[data-word-editor-form]');
            var hasFileChange = false;

            function value(selector) { return String($editor.find(selector).val() || ''); }
            function checkedValue(selector) { return String($editor.find(selector + ':checked').val() || ''); }
            function refreshPanels() {
                var mode = checkedValue('[data-audio-mode]') || 'speech';
                $editor.find('[data-audio-panel]').prop('hidden', true).filter('[data-audio-panel="' + mode + '"]').prop('hidden', false);
                $editor.find('[data-preview-audio]')
                    .attr('data-course-word-audio', mode === 'url' ? value('[data-audio-url]') : '')
                    .attr('data-course-word-language', checkedValue('[data-speech-language]') || 'en-US');
            }
            function refreshPreview() {
                var word = value('[data-word-input]');
                $editor.find('[data-preview-word]').text(word || '—');
                $editor.find('[data-preview-phonetic]').text(value('[data-phonetic-input]') || '—');
                $editor.find('[data-preview-definition]').text(value('[data-definition-input]') || '—');
                $editor.find('[data-preview-audio]').attr('data-course-word-text', word);
                ['definition', 'example', 'example_translation'].forEach(function (name) {
                    var $input = $editor.find('[name="Word[' + name + ']"]');
                    $editor.find('[data-word-count="' + name + '"]').text(String($input.val() || '').length);
                });
                refreshPanels();
            }
            function refreshImage(url) {
                var $preview = $editor.find('[data-image-preview]');
                var $image = $preview.find('img');
                if (!$image.length) $image = $('<img alt="" data-preview-image>').appendTo($preview.empty());
                if (url) $image.attr('src', url).prop('hidden', false); else $image.prop('hidden', true);
            }

            refreshPreview();
            var initialState = $form.serialize();
            function refreshDirty() {
                var dirty = hasFileChange || $form.serialize() !== initialState || $editor.attr('data-has-errors') === '1';
                $editor.find('.admin-word-editor-actions').toggleClass('has-changes', dirty);
                $editor.find('[data-word-editor-status]').text(dirty ? $editor.attr('data-dirty-label') : $editor.attr('data-clean-label'));
                $editor.find('[data-word-editor-submit]').prop('disabled', !dirty);
            }
            $editor.on('input.adminWordEditor change.adminWordEditor', 'input, textarea, select', function () { refreshPreview(); refreshDirty(); });
            $editor.on('click.adminWordEditor', '[data-word-image-tab]', function () {
                var tab = $(this).attr('data-word-image-tab');
                $editor.find('[data-word-image-tab]').removeClass('is-active');
                $(this).addClass('is-active');
                $editor.find('[data-word-image-panel]').prop('hidden', true).filter('[data-word-image-panel="' + tab + '"]').prop('hidden', false);
            });
            $editor.on('input.adminWordEditor', '[data-image-url]', function () { refreshImage(String($(this).val() || '').trim()); });
            $editor.on('change.adminWordEditor', '[data-image-upload]', function () {
                var file = this.files && this.files[0];
                hasFileChange = !!file;
                if (file) refreshImage(URL.createObjectURL(file));
                refreshDirty();
            });
            refreshDirty();
        });
    }

    function initializeEnrollmentEditor($scope) {
        $scope.find('[data-enrollment-editor]').each(function () {
            var $editor = $(this);
            if ($editor.data('enrollmentEditorReady')) {
                return;
            }
            $editor.data('enrollmentEditorReady', true);
            var $form = $editor.find('[data-enrollment-editor-form]');
            var enrolledByUser = {};
            try {
                enrolledByUser = JSON.parse(String($editor.attr('data-enrolled-courses') || '{}'));
            } catch (error) {
                enrolledByUser = {};
            }

            function selectedValue(selector) {
                return String($editor.find(selector + ':checked').val() || '');
            }

            function refreshSelectedCards() {
                $editor.find('.admin-enrollment-choice, .admin-enrollment-course-choice, .admin-course-access-option')
                    .removeClass('is-selected')
                    .has('input:checked')
                    .addClass('is-selected');
            }

            function refreshCourseAvailability() {
                var userId = selectedValue('[data-editor-learner]');
                var enrolledIds = (enrolledByUser[userId] || []).map(String);
                $editor.find('[data-course-choice]').each(function () {
                    var $choice = $(this);
                    var $input = $choice.find('[data-editor-course]');
                    var enrolled = enrolledIds.indexOf(String($choice.attr('data-course-id'))) !== -1;
                    $choice.toggleClass('is-enrolled', enrolled);
                    $choice.find('[data-enrolled-badge]').prop('hidden', !enrolled);
                    $input.prop('disabled', enrolled && !$input.prop('checked'));
                });
            }

            function updateSummary() {
                var $learner = $editor.find('[data-editor-learner]:checked').closest('[data-learner-choice]');
                var $course = $editor.find('[data-editor-course]:checked').closest('[data-course-choice]');
                var method = selectedValue('[data-enrollment-method]');
                $editor.find('[data-summary-learner-name]').text($learner.attr('data-learner-name') || '—');
                $editor.find('[data-summary-learner-email]').text($learner.attr('data-learner-email') || '—');
                $editor.find('[data-summary-learner-initial]').text($learner.attr('data-learner-initial') || '—');
                $editor.find('[data-summary-course-title]').text($course.attr('data-course-title') || '—');
                $editor.find('[data-summary-course-badge]').text($course.attr('data-course-badge') || '—');
                $editor.find('[data-summary-method]')
                    .toggleClass('is-free', method !== 'code')
                    .toggleClass('is-code', method === 'code')
                    .text(method === 'code' ? $editor.attr('data-code-label') : $editor.attr('data-free-label'));
                $editor.find('[data-enrollment-code-field]').prop('hidden', method !== 'code');

                var dateValue = String($editor.find('[name="UserCourseForm[enrolled_at]"]').val() || '');
                if (dateValue) {
                    var parts = dateValue.split('T');
                    var dateParts = parts[0].split('-');
                    if (dateParts.length === 3) {
                        $editor.find('[data-summary-created]').text(dateParts[2] + '/' + dateParts[1] + '/' + dateParts[0] + ' · ' + (parts[1] || '00:00'));
                    }
                }
            }

            refreshCourseAvailability();
            refreshSelectedCards();
            updateSummary();
            var initialState = $form.serialize();

            function refreshDirtyState() {
                var dirty = $form.serialize() !== initialState || $editor.attr('data-has-errors') === '1';
                $editor.find('.admin-enrollment-editor-actions').toggleClass('has-changes', dirty);
                $editor.find('[data-enrollment-editor-status]').text(dirty
                    ? $editor.attr('data-dirty-label')
                    : $editor.attr('data-clean-label'));
                $editor.find('[data-enrollment-editor-submit]').prop('disabled', !dirty);
            }

            $editor.on('change.adminEnrollmentEditor input.adminEnrollmentEditor', '[data-editor-learner], [data-editor-course], [data-enrollment-method], [name="UserCourseForm[enrolled_at]"], [name="UserCourseForm[enrollment_code]"]', function () {
                refreshCourseAvailability();
                refreshSelectedCards();
                updateSummary();
                refreshDirtyState();
            });
            $editor.on('input.adminEnrollmentEditor', '[data-enrollment-course-search]', function () {
                var query = String($(this).val() || '').trim().toLocaleLowerCase();
                var visible = 0;
                $editor.find('[data-course-choice]').each(function () {
                    var matches = query === '' || String($(this).attr('data-search-value') || '').indexOf(query) !== -1;
                    $(this).prop('hidden', !matches);
                    if (matches) {
                        visible += 1;
                    }
                });
                $editor.find('[data-course-empty]').prop('hidden', visible !== 0);
            });
            refreshDirtyState();
        });
    }

    function initializeEnrollmentDirectory($scope) {
        $scope.find('[data-enrollment-image]').each(function () {
            var image = this;
            $(image).off('.adminEnrollments').one('error.adminEnrollments', function () {
                $(image).prop('hidden', true);
            });
            if (image.complete && image.naturalWidth === 0) {
                $(image).prop('hidden', true);
            }
        });
    }

    initializeEnrollmentDirectory($(document));
    initializeEnrollmentEditor($(document));
    initializeWordEditor($(document));

    function speakCourseWord($button) {
        var text = String($button.attr('data-course-word-text') || '').trim();
        if (!text || !window.speechSynthesis || !window.SpeechSynthesisUtterance) {
            resetCourseWordAudio();
            showGrowl(adminText('pronunciationUnavailable', 'Unable to play pronunciation. Please try again.'), 'error');
            return;
        }

        var speech = window.speechSynthesis;
        var language = String($button.attr('data-course-word-language') || 'en-US');
        var voices = speech.getVoices();
        var normalizedLanguage = language.toLowerCase();
        var preferredVoiceNames = normalizedLanguage.indexOf('zh') === 0
            ? ['Ting-Ting', 'Meijia', 'Sinji', 'Google 普通话']
            : ['Samantha', 'Daniel', 'Google US English', 'Microsoft Aria Online'];
        var voice = null;

        preferredVoiceNames.some(function (name) {
            voice = voices.find(function (candidate) {
                return String(candidate.name || '').indexOf(name) !== -1;
            }) || null;
            return voice !== null;
        });
        if (!voice) {
            voice = voices.find(function (candidate) {
                return String(candidate.lang || '').toLowerCase() === normalizedLanguage;
            }) || voices.find(function (candidate) {
                return String(candidate.lang || '').toLowerCase().indexOf(normalizedLanguage.split('-')[0]) === 0;
            }) || null;
        }

        speech.cancel();
        courseWordAudio = null;
        courseWordUtterance = new window.SpeechSynthesisUtterance(text);
        courseWordUtterance.lang = language;
        courseWordUtterance.rate = 0.88;
        courseWordUtterance.pitch = 1;
        courseWordUtterance.volume = 1;
        if (voice) {
            courseWordUtterance.voice = voice;
        }
        courseWordUtterance.onend = resetCourseWordAudio;
        courseWordUtterance.onerror = function (event) {
            var error = String(event && event.error || '');
            resetCourseWordAudio();
            if (error !== 'canceled' && error !== 'interrupted') {
                showGrowl(adminText('pronunciationUnavailable', 'Unable to play pronunciation. Please try again.'), 'error');
            }
        };
        $button.addClass('is-playing').attr('aria-pressed', 'true');
        speech.resume();
        speech.speak(courseWordUtterance);
    }

    function playCourseWordAudioSource($button, source, onFailure) {
        var fallbackStarted = false;
        var useFallback = function () {
            if (fallbackStarted || !$courseWordAudioButton.is($button)) {
                return;
            }
            fallbackStarted = true;
            if (courseWordAudio) {
                courseWordAudio.pause();
            }
            onFailure();
        };

        courseWordAudio = new window.Audio(source);
        courseWordAudio.preload = 'auto';
        courseWordAudio.addEventListener('ended', resetCourseWordAudio, {once: true});
        courseWordAudio.addEventListener('error', useFallback, {once: true});
        courseWordAudio.play().then(function () {
            $button.addClass('is-playing').attr('aria-pressed', 'true');
        }).catch(useFallback);
    }

    function playGeneratedCourseWordAudio($button) {
        var text = String($button.attr('data-course-word-text') || '').trim();
        if (!text) {
            speakCourseWord($button);
            return;
        }

        var language = String($button.attr('data-course-word-language') || 'en-US');
        var generatedLanguage = language.toLowerCase().indexOf('zh') === 0 ? 'zh-CN' : 'en';
        var generatedSource = 'https://translate.googleapis.com/translate_tts?ie=UTF-8&client=gtx&tl='
            + encodeURIComponent(generatedLanguage)
            + '&q=' + encodeURIComponent(text);
        playCourseWordAudioSource($button, generatedSource, function () {
            speakCourseWord($button);
        });
    }

    function playCourseWordAudio($button) {
        var source = String($button.attr('data-course-word-audio') || '').trim();
        if (!source) {
            playGeneratedCourseWordAudio($button);
            return;
        }

        playCourseWordAudioSource($button, source, function () {
            if (/--_us_1\.mp3(?:\?.*)?$/i.test(source)) {
                playCourseWordAudioSource($button, source.replace(/--_us_1\.mp3/i, '--_gb_1.mp3'), function () {
                    playGeneratedCourseWordAudio($button);
                });
                return;
            }
            playGeneratedCourseWordAudio($button);
        });
    }

    $(document)
        .on('click.adminCourseWordAudio', '[data-course-word-audio]', function () {
            var $button = $(this);
            if ($courseWordAudioButton.is($button) && (courseWordAudio || courseWordUtterance)) {
                resetCourseWordAudio();
                return;
            }
            resetCourseWordAudio();
            $courseWordAudioButton = $button;
            playCourseWordAudio($button);
        })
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
        })
        .on('pjax:beforeSend', '#course-directory-results', function () {
            $(this).addClass('is-loading').attr('aria-busy', 'true');
        })
        .on('pjax:end', '#course-directory-results', function () {
            var $region = $(this).removeClass('is-loading').attr('aria-busy', 'false');
            initializeCourseDirectory($region);
        })
        .on('pjax:beforeSend', '#course-word-results', function () {
            resetCourseWordAudio();
            $(this).addClass('is-loading').attr('aria-busy', 'true');
        })
        .on('pjax:end', '#course-word-results', function () {
            $(this).removeClass('is-loading').attr('aria-busy', 'false');
        })
        .on('pjax:beforeSend', '#enrollment-directory-results', function () {
            $(this).addClass('is-loading').attr('aria-busy', 'true');
        })
        .on('pjax:end', '#enrollment-directory-results', function () {
            var $region = $(this).removeClass('is-loading').attr('aria-busy', 'false');
            initializeEnrollmentDirectory($region);
        })
        .on('pjax:beforeSend', '#word-directory-results', function () {
            resetCourseWordAudio();
            $(this).addClass('is-loading').attr('aria-busy', 'true');
        })
        .on('pjax:end', '#word-directory-results', function () {
            $(this).removeClass('is-loading').attr('aria-busy', 'false');
        })
        .on('pjax:beforeSend', '#word-progress-results', function () {
            $(this).addClass('is-loading').attr('aria-busy', 'true');
        })
        .on('pjax:end', '#word-progress-results', function () {
            $(this).removeClass('is-loading').attr('aria-busy', 'false');
        });
})(jQuery);

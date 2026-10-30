(function ($) {
    'use strict';

    $(function () {
        var initializeGrammarGroupSelect = function () {
            var $select = $('#grammar-group-filter');
            if (!$select.length || $select.hasClass('select2-hidden-accessible') || !$.fn.select2) return;
            $select.select2({
                allowClear: false,
                minimumResultsForSearch: -1,
                theme: 'default',
                width: '100%'
            });
        };

        var scopeRequest = null;
        var scopeFromHash = function () {
            var match = window.location.hash.match(/^#grammar-tenses-(core|full)$/);
            return match ? match[1] : '';
        };
        var renderGrammarScope = function (scope, updateHash) {
            var $control = $('.grammar-scope-control');
            if (!$control.length || ['core', 'full'].indexOf(scope) === -1) return;

            $control.attr('data-current-scope', scope);
            $control.find('.js-grammar-scope-tab').each(function () {
                var active = String($(this).data('grammar-scope')) === scope;
                $(this).toggleClass('is-active', active).attr('aria-selected', active ? 'true' : 'false');
            });
            $('.grammar-topic-card[data-grammar-extended="1"]').prop('hidden', scope === 'core');
            $('.js-grammar-group-count').each(function () {
                var $count = $(this);
                var visibleCount = $count.closest('.grammar-topic-group').find('.grammar-topic-card:not([hidden])').length;
                $count.text(String($count.data('template')).replace('{count}', visibleCount));
            });
            $('[data-grammar-stat]').each(function () {
                $(this).text($(this).attr('data-' + scope + '-value'));
            });
            $('.grammar-status-filters .grammar-filter span').each(function () {
                $(this).text($(this).attr('data-' + scope + '-value'));
            });
            $control.find('.js-grammar-scope-description').text($control.attr('data-' + scope + '-description'));

            if (updateHash && window.history && window.history.replaceState) {
                window.history.replaceState(null, '', window.location.pathname + window.location.search + '#grammar-tenses-' + scope);
            }
        };
        var persistGrammarScope = function (scope) {
            var $control = $('.grammar-scope-control');
            var url = String($control.data('scope-url') || '');
            if (!url) return;
            if (scopeRequest && scopeRequest.readyState !== 4) scopeRequest.abort();
            var data = {scope: scope};
            if (window.yii && yii.getCsrfParam && yii.getCsrfToken) {
                data[yii.getCsrfParam()] = yii.getCsrfToken();
            }
            scopeRequest = $.ajax({url: url, method: 'POST', data: data, dataType: 'json'});
        };
        var initializeGrammarScope = function () {
            var $control = $('.grammar-scope-control');
            if (!$control.length) return;
            renderGrammarScope(scopeFromHash() || String($control.data('current-scope')), false);
        };

        $(document).on('click', '.js-grammar-scope-tab', function (event) {
            event.preventDefault();
            var scope = String($(this).data('grammar-scope'));
            renderGrammarScope(scope, true);
            persistGrammarScope(scope);
        });
        $(window).on('hashchange', function () {
            var scope = scopeFromHash();
            if (scope) {
                renderGrammarScope(scope, false);
                persistGrammarScope(scope);
            }
        });
        initializeGrammarScope();

        var $form = $('.js-grammar-practice-form');
        if ($form.length) {
            var startedAt = Date.now();
            var $questions = $form.find('.js-grammar-question');
            var currentQuestion = 0;
            var showQuestion = function (index) {
                currentQuestion = Math.max(0, Math.min($questions.length - 1, index));
                $questions.removeClass('is-active').attr('aria-hidden', 'true');
                $questions.eq(currentQuestion).addClass('is-active').removeAttr('aria-hidden');
                $('.js-grammar-previous').prop('hidden', currentQuestion === 0);
                $('.js-grammar-next').prop('hidden', currentQuestion === $questions.length - 1);
                $('.js-grammar-submit').prop('hidden', currentQuestion !== $questions.length - 1);
                $('.grammar-practice-progress').val(currentQuestion + 1);
                $('.js-grammar-question-counter').text((currentQuestion + 1) + ' / ' + $questions.length);
                window.scrollTo({top: 0, behavior: 'smooth'});
            };
            $('.js-grammar-next').on('click', function () {
                var input = $questions.eq(currentQuestion).find(':input[required]').get(0);
                if (input && !input.checkValidity()) {
                    input.reportValidity();
                    return;
                }
                showQuestion(currentQuestion + 1);
            });
            $('.js-grammar-previous').on('click', function () { showQuestion(currentQuestion - 1); });
            $form.on('submit', function () {
                $form.find('[name="duration_seconds"]').val(Math.max(0, Math.round((Date.now() - startedAt) / 1000)));
                $form.find('button[type="submit"]').prop('disabled', true).addClass('is-loading');
            });
            showQuestion(0);
        }

        $(document).on('click', '.js-grammar-word', function () {
            var $button = $(this);
            var target = String($button.data('target'));
            var $input = $('#' + target);
            if ($button.hasClass('is-selected')) {
                $button.removeClass('is-selected').removeAttr('data-selection-order');
            } else {
                var nextOrder = Number($input.data('selection-counter') || 0) + 1;
                $input.data('selection-counter', nextOrder);
                $button.addClass('is-selected').attr('data-selection-order', nextOrder);
            }
            var selected = $('.js-grammar-word.is-selected').filter(function () {
                return String($(this).data('target')) === target;
            }).get().sort(function (left, right) {
                return Number($(left).attr('data-selection-order')) - Number($(right).attr('data-selection-order'));
            });
            $input.val(selected.map(function (element) {
                return String($(element).data('word'));
            }).join(' ')).trigger('change');
        });

        $(document).on('click', '.js-grammar-speak', function () {
            var button = this;
            var text = String($(button).data('text') || '').trim();
            if (!text || !('speechSynthesis' in window)) return;
            window.speechSynthesis.cancel();
            var utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'en-US';
            utterance.rate = 0.88;
            utterance.pitch = 1;
            $(button).addClass('is-speaking');
            utterance.onend = utterance.onerror = function () { $(button).removeClass('is-speaking'); };
            var voices = window.speechSynthesis.getVoices();
            var englishVoice = voices.find(function (voice) { return /^en(-|_)/i.test(voice.lang); });
            if (englishVoice) utterance.voice = englishVoice;
            window.speechSynthesis.speak(utterance);
        });

        $(document)
            .on('pjax:send', '#grammar-catalog-pjax', function () {
                $(this).addClass('is-loading').attr('aria-busy', 'true');
            })
            .on('pjax:complete pjax:error', '#grammar-catalog-pjax', function () {
                $(this).removeClass('is-loading').removeAttr('aria-busy');
                initializeGrammarGroupSelect();
                initializeGrammarScope();
            });
    });
})(jQuery);

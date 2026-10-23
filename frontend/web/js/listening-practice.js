(function ($) {
    'use strict';

    $(function () {
        var $form = $('#listening-attempt-form');
        if (!$form.length) {
            return;
        }

        var startedAt = Date.now();
        var audioPlayer = document.getElementById('listening-audio-player');
        var audioUrls = {};
        var activeRate = null;
        var isLoading = false;
        var playCount = 0;
        var $playButton = $('#listening-play-button');
        var $stopButton = $('#listening-stop-button');
        var $rateSelect = $('#listening-rate-select');
        var $playerStatus = $('#listening-player-status');
        var $playerCard = $('.listening-player-card');
        var $playCountInput = $('#listening-play-count');
        var $playCountLabel = $('#listening-play-count-label');
        var $playbackRateInput = $('#listening-playback-rate');
        var $dictation = $('#listening-dictation');
        var $error = $('#listening-form-error');
        var $result = $('#listening-result');

        if (!audioPlayer || typeof audioPlayer.play !== 'function') {
            $playButton.prop('disabled', true);
            showError($form.data('unsupported-message'));
            return;
        }

        $rateSelect.on('change', function () {
            stopAudio(false);
            activeRate = null;
            $playbackRateInput.val($(this).val());
            $playerStatus.text($form.data('audio-ready-message'));
        });

        $playButton.on('click', function () {
            if (isLoading) {
                return;
            }

            $error.prop('hidden', true).text('');
            var rate = String($rateSelect.val() || '1');
            $playbackRateInput.val(rate);
            if (audioUrls[rate]) {
                setAudioSource(audioUrls[rate], rate);
                playAudio();
                return;
            }

            loadAudio(rate);
        });

        $stopButton.on('click', function () {
            stopAudio(true);
        });

        $(audioPlayer)
            .on('play', function () {
                $playerCard.addClass('is-playing');
                $stopButton.prop('disabled', false);
                playCount++;
                $playCountInput.val(playCount);
                $playCountLabel.text(playCount);
                $playButton.find('.material-symbols-outlined').text('replay');
                $playButton.find('span:last').text($form.data('replay-label'));
                $playerStatus.text($form.data('playing-message'));
            })
            .on('ended', function () {
                finishAudio();
            })
            .on('waiting', function () {
                $playerStatus.text($form.data('loading-message'));
            })
            .on('error', function () {
                finishAudio();
                $playerStatus.text($form.data('audio-error-message'));
                showError($form.data('audio-error-message'));
            });

        $form.on('change', 'input[type="radio"]', function () {
            $(this).closest('.listening-question').removeClass('is-missing');
        });

        $dictation.on('input', function () {
            $(this).toggleClass('is-missing', $.trim($(this).val()) === '');
        });

        $form.on('submit', function (event) {
            event.preventDefault();
            var hasMissingAnswer = false;
            $form.find('.listening-question').each(function () {
                var $question = $(this);
                var answered = $question.find('input[type="radio"]:checked').length > 0;
                $question.toggleClass('is-missing', !answered);
                hasMissingAnswer = hasMissingAnswer || !answered;
            });

            var hasDictation = $.trim($dictation.val()) !== '';
            $dictation.toggleClass('is-missing', !hasDictation);
            if (hasMissingAnswer || !hasDictation || playCount < 1) {
                showError($form.data('required-message'));
                return;
            }

            stopAudio(false);
            $error.prop('hidden', true).text('');
            $('#listening-duration-seconds').val(
                Math.max(0, Math.round((Date.now() - startedAt) / 1000))
            );
            var $button = $form.find('button[type="submit"]');
            $button.prop('disabled', true).addClass('is-loading');

            $.ajax({
                url: $form.data('evaluate-url'),
                type: 'POST',
                dataType: 'json',
                data: $form.serialize()
            }).done(function (response) {
                if (!response || response.result !== true || !response.html) {
                    showError($form.data('error-message'));
                    return;
                }
                $result.html(response.html);
                $('html, body').animate({
                    scrollTop: Math.max(0, $result.offset().top - 96)
                }, 250);
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                showError(response.message || $form.data('error-message'));
            }).always(function () {
                $button.prop('disabled', false).removeClass('is-loading');
            });
        });

        $(window).on('beforeunload', function () {
            stopAudio(false);
        });

        function loadAudio(rate) {
            isLoading = true;
            $playButton.prop('disabled', true).addClass('is-loading');
            $playerStatus.text($form.data('loading-message'));

            $.ajax({
                url: $form.data('speech-url'),
                type: 'POST',
                dataType: 'json',
                data: {
                    course_id: $('#listening-course-id').val(),
                    activity_id: $('#listening-activity-id').val(),
                    playback_rate: rate
                }
            }).done(function (response) {
                var payload = response && response.payload ? response.payload : {};
                if (response.result !== true || !payload.audioUrl) {
                    showError($form.data('audio-error-message'));
                    $playerStatus.text($form.data('audio-error-message'));
                    return;
                }

                audioUrls[rate] = payload.audioUrl;
                setAudioSource(payload.audioUrl, rate);
                playAudio();
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                showError(response.message || $form.data('audio-error-message'));
                $playerStatus.text($form.data('audio-error-message'));
            }).always(function () {
                isLoading = false;
                $playButton.prop('disabled', false).removeClass('is-loading');
            });
        }

        function setAudioSource(url, rate) {
            if (activeRate === rate && audioPlayer.getAttribute('src') === url) {
                return;
            }

            stopAudio(false);
            activeRate = rate;
            audioPlayer.setAttribute('src', url);
            audioPlayer.load();
        }

        function playAudio() {
            if (!audioPlayer.paused) {
                audioPlayer.pause();
            }
            audioPlayer.currentTime = 0;
            $playerStatus.text($form.data('loading-message'));
            var playPromise = audioPlayer.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(function () {
                    finishAudio();
                    $playerStatus.text($form.data('audio-error-message'));
                    showError($form.data('audio-error-message'));
                });
            }
        }

        function stopAudio(updateStatus) {
            if (!audioPlayer.paused) {
                audioPlayer.pause();
            }
            if (Number.isFinite(audioPlayer.duration)) {
                audioPlayer.currentTime = 0;
            }
            $playerCard.removeClass('is-playing');
            $stopButton.prop('disabled', true);
            if (updateStatus) {
                $playerStatus.text($form.data('ready-message'));
            }
        }

        function finishAudio() {
            $playerCard.removeClass('is-playing');
            $stopButton.prop('disabled', true);
            $playerStatus.text($form.data('ready-message'));
        }

        function showError(message) {
            $error.prop('hidden', false).text(message || $form.data('error-message'));
        }
    });
})(jQuery);

(function ($) {
    'use strict';

    $(function () {
        var $form = $('#speaking-attempt-form');
        if (!$form.length) {
            return;
        }

        var startedAt = Date.now();
        var mediaRecorder = null;
        var mediaStream = null;
        var chunks = [];
        var recordingBlob = null;
        var previewUrl = null;
        var recordingStartedAt = 0;
        var timerId = null;
        var maximumSeconds = Number($form.data('max-duration')) || 120;
        var $recordButton = $('#speaking-record-button');
        var $stopButton = $('#speaking-stop-button');
        var $retakeButton = $('#speaking-retake-button');
        var $deleteButton = $('#speaking-delete-button');
        var $consent = $('#speaking-consent');
        var $status = $('#speaking-recorder-status');
        var $timer = $('#speaking-timer');
        var $preview = $('#speaking-audio-preview');
        var $transcript = $('#speaking-transcript');
        var $confirmed = $('#speaking-transcript-confirmed');
        var $retainAudio = $('#speaking-retain-audio');
        var $recordingDuration = $('#speaking-recording-duration');
        var $recordingSource = $('#speaking-recording-source');
        var $error = $('#speaking-form-error');
        var $result = $('#speaking-result');

        if (!isRecordingSupported()) {
            $recordButton.prop('disabled', true);
            $status.text($form.data('unsupported-message')).addClass('is-warning');
        }

        $recordButton.on('click', startRecording);
        $stopButton.on('click', stopRecording);
        $retakeButton.on('click', function () {
            clearRecording(true);
            startRecording();
        });
        $deleteButton.on('click', function () {
            clearRecording(true);
            $status.text($form.data('unsupported-message').replace(
                'Microphone recording is not supported in this browser. ',
                ''
            ));
        });
        $transcript.on('input', function () {
            $confirmed.prop('checked', false);
        });

        $form.on('beforeSubmit', function (event) {
            event.preventDefault();
            if (!$.trim($transcript.val())) {
                showError($form.data('transcript-required-message'));
                $transcript.trigger('focus');
                return false;
            }
            if (!$confirmed.prop('checked')) {
                showError($form.data('confirm-required-message'));
                $confirmed.trigger('focus');
                return false;
            }

            $('#speaking-total-duration').val(Math.max(0, Math.round((Date.now() - startedAt) / 1000)));
            var data = new FormData($form[0]);
            if ($retainAudio.prop('checked') && recordingBlob) {
                data.append('recording_audio', recordingBlob, buildFileName(recordingBlob.type));
            }
            var $submit = $form.find('button[type="submit"]');
            $submit.prop('disabled', true).addClass('is-loading');
            $error.prop('hidden', true).text('');
            $.ajax({
                url: $form.data('evaluate-url'),
                type: 'POST',
                dataType: 'json',
                data: data,
                processData: false,
                contentType: false
            }).done(function (response) {
                if (!response || response.result !== true || !response.html) {
                    showError($form.data('submit-error-message'));
                    return;
                }
                $result.html(response.html);
                $('html, body').animate({
                    scrollTop: Math.max(0, $result.offset().top - 96)
                }, 250);
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                showError(response.message || $form.data('submit-error-message'));
            }).always(function () {
                $submit.prop('disabled', false).removeClass('is-loading');
            });
            return false;
        });

        $(window).on('beforeunload', function () {
            releaseStream();
            revokePreviewUrl();
        });

        function isRecordingSupported() {
            return Boolean(window.MediaRecorder && navigator.mediaDevices && navigator.mediaDevices.getUserMedia);
        }

        function startRecording() {
            if (!$consent.prop('checked')) {
                showError($form.data('consent-message'));
                $consent.trigger('focus');
                return;
            }
            if (!isRecordingSupported()) {
                showError($form.data('unsupported-message'));
                return;
            }
            clearRecording(false);
            $error.prop('hidden', true).text('');
            navigator.mediaDevices.getUserMedia({audio: true}).then(function (stream) {
                mediaStream = stream;
                var options = getRecorderOptions();
                mediaRecorder = options ? new MediaRecorder(stream, options) : new MediaRecorder(stream);
                chunks = [];
                mediaRecorder.ondataavailable = function (event) {
                    if (event.data && event.data.size > 0) {
                        chunks.push(event.data);
                    }
                };
                mediaRecorder.onerror = function () {
                    stopRecording();
                    showError($form.data('transcription-error-message'));
                };
                mediaRecorder.onstop = finalizeRecording;
                mediaRecorder.start(500);
                recordingStartedAt = Date.now();
                $recordButton.prop('disabled', true);
                $stopButton.prop('disabled', false);
                $retakeButton.prop('hidden', true);
                $deleteButton.prop('hidden', true);
                $status.removeClass('is-warning').text('Recording…');
                updateTimer();
                timerId = window.setInterval(updateTimer, 250);
            }).catch(function () {
                releaseStream();
                $status.text($form.data('permission-message')).addClass('is-warning');
                showError($form.data('permission-message'));
            });
        }

        function stopRecording() {
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                mediaRecorder.stop();
            }
            stopTimer();
            $stopButton.prop('disabled', true);
        }

        function finalizeRecording() {
            var duration = Math.max(0.1, (Date.now() - recordingStartedAt) / 1000);
            var mimeType = mediaRecorder && mediaRecorder.mimeType
                ? mediaRecorder.mimeType.split(';')[0]
                : (chunks[0] && chunks[0].type ? chunks[0].type.split(';')[0] : 'audio/webm');
            recordingBlob = new Blob(chunks, {type: mimeType});
            releaseStream();
            mediaRecorder = null;
            $recordingDuration.val(duration.toFixed(2));
            $recordingSource.val('recorded');
            $recordButton.prop('disabled', false);
            $retakeButton.prop('hidden', false);
            $deleteButton.prop('hidden', false);
            $retainAudio.prop('disabled', false);
            setPreview(recordingBlob);
            transcribeRecording(duration);
        }

        function transcribeRecording(duration) {
            var data = new FormData();
            data.append(getCsrfParam(), getCsrfToken());
            data.append('course_id', $('#speaking-course-id').val());
            data.append('activity_id', $('#speaking-activity-id').val());
            data.append('recording_duration_seconds', duration.toFixed(2));
            data.append('consent_to_process', '1');
            data.append('audio', recordingBlob, buildFileName(recordingBlob.type));
            $status.text('Transcribing…');
            $.ajax({
                url: $form.data('transcribe-url'),
                type: 'POST',
                dataType: 'json',
                data: data,
                processData: false,
                contentType: false
            }).done(function (response) {
                if (!response || response.result !== true) {
                    transcriptionFallback();
                    return;
                }
                if (response.transcriptionAvailable && response.transcript) {
                    $transcript.val(response.transcript).trigger('input');
                }
                $status.text(response.message || $form.data('transcription-error-message'))
                    .toggleClass('is-warning', !response.transcriptionAvailable);
                $transcript.trigger('focus');
            }).fail(transcriptionFallback);
        }

        function transcriptionFallback() {
            $status.text($form.data('transcription-error-message')).addClass('is-warning');
            $transcript.trigger('focus');
        }

        function clearRecording(clearTranscript) {
            if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                mediaRecorder.onstop = null;
                mediaRecorder.stop();
            }
            stopTimer();
            releaseStream();
            mediaRecorder = null;
            chunks = [];
            recordingBlob = null;
            recordingStartedAt = 0;
            revokePreviewUrl();
            $preview.prop('hidden', true).removeAttr('src');
            $timer.text('00:00');
            $stopButton.prop('disabled', true);
            $retakeButton.prop('hidden', true);
            $deleteButton.prop('hidden', true);
            $retainAudio.prop('checked', false).prop('disabled', true);
            $recordingSource.val('manual');
            if (clearTranscript) {
                $transcript.val('').trigger('input');
            }
        }

        function setPreview(blob) {
            revokePreviewUrl();
            previewUrl = URL.createObjectURL(blob);
            $preview.attr('src', previewUrl).prop('hidden', false);
        }

        function revokePreviewUrl() {
            if (previewUrl) {
                URL.revokeObjectURL(previewUrl);
                previewUrl = null;
            }
        }

        function releaseStream() {
            if (mediaStream) {
                mediaStream.getTracks().forEach(function (track) { track.stop(); });
                mediaStream = null;
            }
        }

        function updateTimer() {
            var elapsed = Math.min(maximumSeconds, (Date.now() - recordingStartedAt) / 1000);
            var seconds = Math.floor(elapsed);
            $timer.text(String(Math.floor(seconds / 60)).padStart(2, '0') + ':' + String(seconds % 60).padStart(2, '0'));
            if (elapsed >= maximumSeconds) {
                stopRecording();
            }
        }

        function stopTimer() {
            if (timerId) {
                window.clearInterval(timerId);
                timerId = null;
            }
        }

        function getRecorderOptions() {
            var types = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/mp4'];
            for (var index = 0; index < types.length; index++) {
                if (MediaRecorder.isTypeSupported(types[index])) {
                    return {mimeType: types[index], audioBitsPerSecond: 64000};
                }
            }
            return null;
        }

        function buildFileName(mimeType) {
            var extensions = {'audio/ogg': 'ogg', 'audio/mp4': 'm4a', 'audio/wav': 'wav', 'audio/mpeg': 'mp3'};
            return 'speaking-recording.' + (extensions[String(mimeType).split(';')[0]] || 'webm');
        }

        function getCsrfParam() {
            return window.yii && yii.getCsrfParam ? yii.getCsrfParam() : '_csrf-frontend';
        }

        function getCsrfToken() {
            return window.yii && yii.getCsrfToken ? yii.getCsrfToken() : '';
        }

        function showError(message) {
            $error.prop('hidden', false).text(message || $form.data('submit-error-message'));
        }
    });
})(jQuery);

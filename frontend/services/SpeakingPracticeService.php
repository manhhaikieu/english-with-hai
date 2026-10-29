<?php

namespace frontend\services;

use common\components\AiApiClient;
use common\exceptions\AiApiException;
use common\models\Course;
use common\models\SkillActivity;
use common\models\SkillAttempt;
use common\models\SkillProgress;
use common\models\SpeakingAudio;
use common\models\UserCourse;
use DomainException;
use frontend\models\form\SpeakingTranscriptionForm;
use RuntimeException;
use Throwable;
use Yii;
use yii\helpers\FileHelper;
use yii\web\UploadedFile;

/**
 * Handles microphone transcription, transcript-based evaluation, and opt-in audio retention.
 */
class SpeakingPracticeService
{
    /**
     * @param $userId
     * @param $courseId
     * @param $level
     * @param $topic
     * @param $activityType
     * @return \common\models\SkillActivity
     */
    public function generateActivity($userId, $courseId, $level, $topic, $activityType)
    {
        if (!in_array($level, SkillActivity::getLevels(), true)) {
            throw new DomainException(Yii::t('app', 'Unsupported practice level.'));
        }
        if (!in_array($activityType, SkillActivity::getSpeakingActivityTypes(), true)) {
            throw new DomainException(Yii::t('app', 'Unsupported speaking mode.'));
        }
        $course = $this->findEnrolledCourse($userId, $courseId);

        return (new SkillActivityGenerationService())->generate(
            $course,
            SkillActivity::SKILL_SPEAKING,
            $level,
            $topic,
            [
                'speaking_mode' => $activityType,
                'target_seconds_min' => 30,
                'target_seconds_max' => SkillActivity::SPEAKING_RECORDING_MAX_SECONDS,
            ],
            $activityType
        );
    }

    /**
     * @param                       $userId
     * @param                       $courseId
     * @param                       $activityId
     * @param \yii\web\UploadedFile $audio
     * @param                       $mimeType
     * @param                       $durationSeconds
     * @return array
     * @throws \yii\base\InvalidConfigException
     */
    public function transcribe(
        $userId,
        $courseId,
        $activityId,
        UploadedFile $audio,
        $mimeType,
        $durationSeconds
    ) {
        $this->findEnrolledCourse($userId, $courseId);
        $this->findSpeakingActivity($courseId, $activityId);
        $normalizedMime = $this->normalizeMimeType($mimeType);

        try {
            /** @var AiApiClient $client */
            $client = Yii::$app->get('aiApi');
            $result = $client->post('/api/v1/speaking/transcribe', [
                'audio_base64'   => base64_encode((string)file_get_contents($audio->tempName)),
                'mime_type'      => $normalizedMime,
                'language'       => 'en-US',
                'duration_seconds' => round((float)$durationSeconds, 2),
            ]);
            $transcript = trim((string)($result['data']['transcript'] ?? ''));
            if ($transcript === '') {
                throw new AiApiException('The speech-to-text service returned an empty transcript.');
            }
            return [
                'available'  => true,
                'transcript' => mb_substr($transcript, 0, SkillActivity::SPEAKING_TRANSCRIPT_MAX_LENGTH, 'UTF-8'),
                'metadata'   => (array)($result['metadata'] ?? []),
            ];
        } catch (AiApiException $exception) {
            Yii::warning([
                'speakingTranscriptionUnavailable' => $exception->getErrorCode(),
                'activityId' => $activityId,
            ], __METHOD__);
            return [
                'available'  => false,
                'transcript' => '',
                'metadata'   => [],
            ];
        }
    }

    /**
     * @param                            $userId
     * @param                            $courseId
     * @param                            $activityId
     * @param                            $transcript
     * @param                            $recordingDurationSeconds
     * @param                            $durationSeconds
     * @param                            $recordingSource
     * @param                            $retainAudio
     * @param \yii\web\UploadedFile|null $recordingAudio
     * @return array
     * @throws \Throwable
     * @throws \yii\base\InvalidConfigException
     */
    public function evaluate(
        $userId,
        $courseId,
        $activityId,
        $transcript,
        $recordingDurationSeconds,
        $durationSeconds,
        $recordingSource,
        $retainAudio,
        UploadedFile $recordingAudio = null
    ) {
        $this->findEnrolledCourse($userId, $courseId);
        $activity = $this->findSpeakingActivity($courseId, $activityId);
        $content = $this->decodeContent($activity);
        $transcript = trim((string)$transcript);
        $targetSeconds = max(10, min(180, (int)($content['target_seconds'] ?? 30)));
        $evaluationDuration = $recordingSource === 'manual'
            ? $this->estimateManualDuration($transcript, (string)$activity->level)
            : max(0.1, (float)$recordingDurationSeconds);
        $metadata = [];

        try {
            /** @var AiApiClient $client */
            $client = Yii::$app->get('aiApi');
            $response = $client->post('/api/v1/speaking/evaluate', [
                'activity_type'  => (string)$activity->activity_type,
                'level'          => (string)$activity->level,
                'prompt'         => (string)($content['prompt'] ?? $content['source_text'] ?? ''),
                'reference_text' => (string)($content['source_text'] ?? ''),
                'transcript'     => $transcript,
                'duration_seconds' => round($evaluationDuration, 2),
                'target_seconds' => $targetSeconds,
                'locale'         => Yii::$app->language === 'en-US' ? 'en-US' : 'vi-VN',
            ]);
            $evaluation = $this->normalizeEvaluation((array)$response['data'], $transcript);
            $metadata = (array)($response['metadata'] ?? []);
            $metadata['source'] = 'ai';
        } catch (AiApiException $exception) {
            Yii::warning([
                'speakingEvaluationUnavailable' => $exception->getErrorCode(),
                'activityId' => $activityId,
            ], __METHOD__);
            $evaluation = $this->buildUnavailableEvaluation($transcript, $evaluationDuration);
            $metadata = [
                'source' => 'transcript_only_fallback',
                'error_code' => $exception->getErrorCode(),
            ];
        }
        $metadata['recording_source'] = $recordingSource;
        $metadata['duration_source'] = $recordingSource === 'manual' ? 'estimated' : 'recorded';
        $metadata['audio_retained'] = (bool)$retainAudio;

        $storedPath = null;
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $attempt = new SkillAttempt([
                'user_id'          => $userId,
                'course_id'        => $courseId,
                'activity_id'      => (int)$activity->id,
                'skill'            => SkillActivity::SKILL_SPEAKING,
                'activity_type'    => (string)$activity->activity_type,
                'level'            => (string)$activity->level,
                'answer_json'      => $this->encodeJson([
                    'transcript' => $transcript,
                    'recording_duration_seconds' => round((float)$recordingDurationSeconds, 2),
                    'evaluation_duration_seconds' => round($evaluationDuration, 2),
                    'recording_source' => $recordingSource,
                ]),
                'score'            => $evaluation['evaluationAvailable'] ? (int)$evaluation['score'] : null,
                'feedback_json'    => $this->encodeJson($evaluation),
                'ai_metadata_json' => $this->encodeJson($metadata),
                'duration_seconds' => max(0, min(SkillAttempt::MAX_DURATION_SECONDS, (int)$durationSeconds)),
                'completed_at'     => $evaluation['evaluationAvailable'] ? time() : null,
            ]);
            if (!$attempt->save()) {
                Yii::error(['speakingAttemptErrors' => $attempt->getErrors()], __METHOD__);
                throw new RuntimeException(Yii::t('app', 'Unable to save the speaking attempt.'));
            }

            $audio = null;
            if ($retainAudio && $recordingAudio !== null) {
                [$audio, $storedPath] = $this->storeAudio(
                    $attempt,
                    $recordingAudio,
                    $recordingDurationSeconds
                );
                $evaluation['audioId'] = (int)$audio->id;
            }
            $progress = $this->updateProgress($userId, $courseId, $activity, $evaluation);
            $transaction->commit();
        } catch (Throwable $exception) {
            $transaction->rollBack();
            if ($storedPath !== null && is_file($storedPath)) {
                @unlink($storedPath);
            }
            throw $exception;
        }

        $evaluation['attemptId'] = (int)$attempt->id;
        $evaluation['transcript'] = $transcript;
        $evaluation['progress'] = [
            'attemptCount' => (int)$progress->attempt_count,
            'completedCount' => (int)$progress->completed_count,
            'lastScore' => $progress->last_score === null ? null : (int)$progress->last_score,
        ];
        return $evaluation;
    }

    /**
     * @param $userId
     * @param $courseId
     * @param $activityId
     * @return mixed|null
     */
    public function getLatestAttemptResult($userId, $courseId, $activityId)
    {
        $attempt = SkillAttempt::find()
            ->where([
                'user_id' => $userId,
                'course_id' => $courseId,
                'activity_id' => $activityId,
                'skill' => SkillActivity::SKILL_SPEAKING,
            ])
            ->orderBy(['id' => SORT_DESC])
            ->one();
        if ($attempt === null || !$attempt->feedback_json) {
            return null;
        }
        $result = json_decode($attempt->feedback_json, true);
        $answer = json_decode($attempt->answer_json, true);
        if (!is_array($result) || !is_array($answer)) {
            return null;
        }
        $audio = SpeakingAudio::findOne(['attempt_id' => $attempt->id]);
        $result['attemptId'] = (int)$attempt->id;
        $result['transcript'] = (string)($answer['transcript'] ?? '');
        $result['audioId'] = $audio === null ? null : (int)$audio->id;
        return $result;
    }

    /**
     * @param $userId
     * @param $courseId
     * @param $activityId
     * @param $audioId
     * @return array
     */
    public function resolveAudio($userId, $courseId, $activityId, $audioId)
    {
        $this->findEnrolledCourse($userId, $courseId);
        $audio = SpeakingAudio::find()
            ->alias('audio')
            ->innerJoin(['attempt' => SkillAttempt::tableName()], '[[attempt]].[[id]] = [[audio]].[[attempt_id]]')
            ->where([
                'audio.id' => $audioId,
                'attempt.user_id' => $userId,
                'attempt.course_id' => $courseId,
                'attempt.activity_id' => $activityId,
                'attempt.skill' => SkillActivity::SKILL_SPEAKING,
            ])
            ->one();
        if ($audio === null) {
            throw new DomainException(Yii::t('app', 'Speaking recording not found.'));
        }
        $storagePath = $this->getStoragePath();
        $fileName = basename((string)$audio->file_path);
        $path = $storagePath . DIRECTORY_SEPARATOR . $fileName;
        if (!is_file($path) || !is_readable($path)) {
            throw new DomainException(Yii::t('app', 'Speaking recording not found.'));
        }
        return ['audio' => $audio, 'path' => $path];
    }

    /**
     * @param array $data
     * @param       $transcript
     * @return array
     */
    public function normalizeEvaluation(array $data, $transcript)
    {
        $scores = is_array($data['scores'] ?? null) ? $data['scores'] : [];
        $fluency = is_array($data['fluency_proxy'] ?? null) ? $data['fluency_proxy'] : [];
        $score = max(0, min(100, (int)($data['score'] ?? 0)));
        return [
            'evaluationAvailable' => true,
            'score' => $score,
            'scoreClass' => $score >= 80 ? 'is-strong' : ($score >= 60 ? 'is-medium' : 'is-low'),
            'status' => $score >= 80
                ? Yii::t('app', 'Confident response')
                : ($score >= 60 ? Yii::t('app', 'Good speaking practice') : Yii::t('app', 'Keep practicing')),
            'message' => Yii::t('app', 'This feedback evaluates your confirmed transcript and timing metadata.'),
            'rubric' => [
                ['label' => Yii::t('app', 'Content'), 'score' => max(0, min(40, (int)($scores['content'] ?? 0))), 'maximum' => 40],
                ['label' => Yii::t('app', 'Grammar'), 'score' => max(0, min(25, (int)($scores['grammar'] ?? 0))), 'maximum' => 25],
                ['label' => Yii::t('app', 'Vocabulary'), 'score' => max(0, min(20, (int)($scores['vocabulary'] ?? 0))), 'maximum' => 20],
                ['label' => Yii::t('app', 'Fluency proxy'), 'score' => max(0, min(15, (int)($fluency['score'] ?? 0))), 'maximum' => 15],
            ],
            'fluency' => [
                'wordsPerMinute' => max(0, (int)($fluency['words_per_minute'] ?? 0)),
                'wordCount' => max(0, (int)($fluency['word_count'] ?? $this->countWords($transcript))),
                'fillerCount' => max(0, (int)($fluency['filler_count'] ?? 0)),
                'durationSeconds' => max(0, (float)($fluency['duration_seconds'] ?? 0)),
            ],
            'strengths' => $this->normalizeFeedback($data['strengths'] ?? []),
            'improvements' => $this->normalizeFeedback($data['improvements'] ?? []),
        ];
    }

    /**
     * @param $transcript
     * @param $durationSeconds
     * @return array
     */
    private function buildUnavailableEvaluation($transcript, $durationSeconds)
    {
        return [
            'evaluationAvailable' => false,
            'score' => null,
            'scoreClass' => 'is-pending',
            'status' => Yii::t('app', 'Transcript saved'),
            'message' => Yii::t('app', 'AI feedback is temporarily unavailable. Your confirmed transcript has been saved so you can review it later.'),
            'rubric' => [],
            'fluency' => [
                'wordsPerMinute' => (int)round($this->countWords($transcript) * 60 / max(1, (float)$durationSeconds)),
                'wordCount' => $this->countWords($transcript),
                'fillerCount' => 0,
                'durationSeconds' => (float)$durationSeconds,
            ],
            'strengths' => [],
            'improvements' => [],
        ];
    }

    /**
     * @param $items
     * @return array
     */
    private function normalizeFeedback($items)
    {
        $result = [];
        foreach ((array)$items as $item) {
            if (!is_array($item) || trim((string)($item['message'] ?? '')) === '') {
                continue;
            }
            $result[] = [
                'category' => (string)($item['category'] ?? 'content'),
                'message' => trim((string)$item['message']),
            ];
        }
        return $result;
    }

    /**
     * @param \common\models\SkillAttempt $attempt
     * @param \yii\web\UploadedFile       $upload
     * @param                             $durationSeconds
     * @return array
     * @throws \yii\base\Exception
     * @throws \yii\db\Exception
     */
    private function storeAudio(SkillAttempt $attempt, UploadedFile $upload, $durationSeconds)
    {
        $mimeType = $this->detectMimeType($upload->tempName);
        $extensionMap = [
            'audio/webm' => 'webm', 'video/webm' => 'webm', 'audio/ogg' => 'ogg',
            'application/ogg' => 'ogg', 'audio/mp4' => 'm4a', 'video/mp4' => 'm4a',
            'audio/wav' => 'wav', 'audio/x-wav' => 'wav', 'audio/mpeg' => 'mp3',
        ];
        if (!isset($extensionMap[$mimeType])) {
            throw new DomainException(Yii::t('app', 'This recording format is not supported.'));
        }
        $storagePath = $this->getStoragePath();
        FileHelper::createDirectory($storagePath, 0775, true);
        $fileName = Yii::$app->security->generateRandomString(40) . '.' . $extensionMap[$mimeType];
        $path = $storagePath . DIRECTORY_SEPARATOR . $fileName;
        if (!copy($upload->tempName, $path)) {
            throw new RuntimeException(Yii::t('app', 'Unable to store the speaking recording.'));
        }
        @chmod($path, 0640);

        $audio = new SpeakingAudio([
            'attempt_id' => (int)$attempt->id,
            'file_path' => $fileName,
            'mime_type' => $this->normalizeMimeType($mimeType),
            'file_size' => (int)filesize($path),
            'duration_seconds' => max(1, min(SkillActivity::SPEAKING_RECORDING_MAX_SECONDS, (int)round($durationSeconds))),
        ]);
        if (!$audio->save()) {
            @unlink($path);
            Yii::error(['speakingAudioErrors' => $audio->getErrors()], __METHOD__);
            throw new RuntimeException(Yii::t('app', 'Unable to save the speaking recording metadata.'));
        }
        return [$audio, $path];
    }

    /**
     * @param                              $userId
     * @param                              $courseId
     * @param \common\models\SkillActivity $activity
     * @param array                        $evaluation
     * @return \common\models\SkillProgress
     * @throws \yii\db\Exception
     */
    private function updateProgress($userId, $courseId, SkillActivity $activity, array $evaluation)
    {
        $context = [
            'user_id' => $userId,
            'course_id' => $courseId,
            'skill' => SkillActivity::SKILL_SPEAKING,
            'level' => (string)$activity->level,
            'activity_type' => (string)$activity->activity_type,
        ];
        $progress = SkillProgress::findOne($context) ?: new SkillProgress($context);
        $query = SkillAttempt::find()->where($context);
        $progress->current_activity_id = (int)$activity->id;
        $progress->attempt_count = (int)$query->count();
        $progress->completed_count = (int)(clone $query)
            ->select(['activity_id'])
            ->andWhere(['not', ['completed_at' => null]])
            ->distinct()
            ->count();
        if ($evaluation['evaluationAvailable']) {
            $progress->last_score = (int)$evaluation['score'];
        }
        $progress->last_practiced_at = time();
        if (!$progress->save()) {
            Yii::error(['speakingProgressErrors' => $progress->getErrors()], __METHOD__);
            throw new RuntimeException(Yii::t('app', 'Unable to save skill progress. Please try again.'));
        }
        return $progress;
    }

    /**
     * @param $courseId
     * @param $activityId
     * @return array|\common\models\SkillActivity|\yii\db\ActiveRecord|\yii\db\T
     */
    private function findSpeakingActivity($courseId, $activityId)
    {
        $activity = SkillActivity::find()
            ->where([
                'id' => $activityId,
                'skill' => SkillActivity::SKILL_SPEAKING,
                'status' => SkillActivity::STATUS_ACTIVE,
            ])
            ->andWhere(['or', ['course_id' => null], ['course_id' => $courseId]])
            ->one();
        if ($activity === null) {
            throw new DomainException(Yii::t('app', 'Speaking activity not found.'));
        }
        return $activity;
    }

    /**
     * @param $userId
     * @param $courseId
     * @return array|\common\models\Course|\yii\db\ActiveRecord|\yii\db\T
     */
    private function findEnrolledCourse($userId, $courseId)
    {
        $course = Course::find()
            ->alias('course')
            ->innerJoin(['enrollment' => UserCourse::tableName()], '[[enrollment]].[[course_id]] = [[course]].[[id]]')
            ->where(['course.id' => $courseId, 'enrollment.user_id' => $userId])
            ->one();
        if ($course === null) {
            throw new DomainException(Yii::t('app', 'You must enroll in the course before learning.'));
        }
        return $course;
    }

    /**
     * @param \common\models\SkillActivity $activity
     * @return array
     */
    private function decodeContent(SkillActivity $activity)
    {
        $content = json_decode($activity->content_json, true);
        if (!is_array($content)) {
            throw new DomainException(Yii::t('app', 'Practice activity content is invalid.'));
        }
        return $content;
    }

    /**
     * @return false|string
     */
    private function getStoragePath()
    {
        $config = Yii::$app->params['speakingAudio'] ?? [];
        return Yii::getAlias((string)($config['storagePath'] ?? '@storage/private/speaking-audio'));
    }

    /**
     * @param $path
     * @return string
     */
    private function detectMimeType($path)
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        return strtolower((string)$finfo->file($path));
    }

    /**
     * @param $mimeType
     * @return string
     */
    private function normalizeMimeType($mimeType)
    {
        $mimeType = strtolower(trim((string)$mimeType));
        $map = ['video/webm' => 'audio/webm', 'application/ogg' => 'audio/ogg', 'video/mp4' => 'audio/mp4'];
        return $map[$mimeType] ?? $mimeType;
    }

    /**
     * @param $text
     * @return int
     */
    private function countWords($text)
    {
        preg_match_all("/[a-z]+(?:['’-][a-z]+)?/iu", (string)$text, $matches);
        return count($matches[0]);
    }

    /**
     * @param $transcript
     * @param $level
     * @return mixed
     */
    private function estimateManualDuration($transcript, $level)
    {
        $targetWpm = [
            'A1' => 70,
            'A2' => 85,
            'B1' => 100,
            'B2' => 115,
            'C1' => 130,
            'C2' => 145,
        ];
        return max(1.0, $this->countWords($transcript) * 60 / ($targetWpm[$level] ?? 100));
    }

    /**
     * @param $value
     * @return string
     */
    private function encodeJson($value)
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException(Yii::t('app', 'Unable to encode speaking practice data.'));
        }
        return $json;
    }
}

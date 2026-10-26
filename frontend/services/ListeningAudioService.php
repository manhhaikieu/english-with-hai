<?php

namespace frontend\services;

use common\components\AiApiClient;
use common\models\Course;
use common\models\AiModelSetting;
use common\models\SkillActivity;
use common\models\SpeechAudioCache;
use common\models\SpeechAudioUsage;
use common\models\UserCourse;
use DomainException;
use RuntimeException;
use Yii;
use yii\helpers\FileHelper;

/**
 * Generates, caches, authorizes, and resolves private listening audio files.
 */
class ListeningAudioService
{
    private const DEFAULT_LANGUAGE = 'en-US';
    private const DEFAULT_MODEL = 'gemini-3.8-flash-lite-tts';
    private const DEFAULT_VOICE = 'Kore';

    /**
     * @param int   $userId
     * @param int   $courseId
     * @param int   $activityId
     * @param float $speechRate
     * @return SpeechAudioCache
     */
    public function prepareAudio($userId, $courseId, $activityId, $speechRate)
    {
        $this->findEnrolledCourse($userId, $courseId);
        $activity   = $this->findListeningActivity($courseId, $activityId);
        $transcript = $this->getTranscript($activity);
        $speechRate = $this->normalizeSpeechRate($speechRate);
        $model      = AiModelSetting::getValue(
            AiModelSetting::TTS_MODEL,
            $this->getConfigValue('model', self::DEFAULT_MODEL)
        );
        $voice      = $this->getConfigValue('voice', self::DEFAULT_VOICE);
        $language   = $this->getConfigValue('language', self::DEFAULT_LANGUAGE);
        $contentHash = $this->createContentHash(
            $transcript,
            $voice,
            $speechRate,
            $model
        );

        $cachedAudio = SpeechAudioCache::findOne(['content_hash' => $contentHash]);
        if ($cachedAudio !== null && $this->isUsable($cachedAudio)) {
            $this->registerUsage($cachedAudio, (int)$activity->id);
            return $cachedAudio;
        }

        $cachedAudio = $this->generateWithLock(
            $cachedAudio,
            $contentHash,
            $transcript,
            $language,
            $speechRate,
            $model,
            $voice
        );
        $this->registerUsage($cachedAudio, (int)$activity->id);

        return $cachedAudio;
    }

    /**
     * Resolves a cached file only when it belongs to the requested listening activity.
     *
     * @param int $userId
     * @param int $courseId
     * @param int $activityId
     * @param int $audioId
     * @return array
     */
    public function resolveAudio($userId, $courseId, $activityId, $audioId)
    {
        $this->findEnrolledCourse($userId, $courseId);
        $activity   = $this->findListeningActivity($courseId, $activityId);
        $audio      = SpeechAudioCache::findOne($audioId);
        if ($audio === null) {
            throw new DomainException(Yii::t('app', 'The listening audio was not found.'));
        }

        $expectedHash = $this->createContentHash(
            $this->getTranscript($activity),
            (string)$audio->voice,
            (float)$audio->speech_rate,
            (string)$audio->model
        );
        if (!hash_equals((string)$audio->content_hash, $expectedHash) || !$this->isUsable($audio)) {
            throw new DomainException(Yii::t('app', 'The listening audio was not found.'));
        }
        $this->registerUsage($audio, (int)$activity->id);

        return [
            'audio' => $audio,
            'path'  => $this->getAbsolutePath($audio),
        ];
    }

    /**
     * @param SpeechAudioCache|null $cachedAudio
     * @param string $contentHash
     * @param string $transcript
     * @param string $language
     * @param float $speechRate
     * @param string $model
     * @param string $voice
     * @return SpeechAudioCache
     */
    private function generateWithLock(
        $cachedAudio,
        $contentHash,
        $transcript,
        $language,
        $speechRate,
        $model,
        $voice
    ) {
        $storagePath = $this->getStoragePath();
        FileHelper::createDirectory($storagePath, 0775, true);
        $lockPath = $storagePath . DIRECTORY_SEPARATOR . $contentHash . '.lock';
        $lock     = fopen($lockPath, 'c');
        if ($lock === false || !flock($lock, LOCK_EX)) {
            if (is_resource($lock)) {
                fclose($lock);
            }
            throw new RuntimeException(Yii::t('app', 'Unable to prepare the listening audio cache.'));
        }

        try {
            $cachedAudio = SpeechAudioCache::findOne(['content_hash' => $contentHash]);
            if ($cachedAudio !== null && $this->isUsable($cachedAudio)) {
                return $cachedAudio;
            }

            /** @var AiApiClient $client */
            $client = Yii::$app->get('aiApi');
            $result = $client->post('/api/v1/listening/speech', [
                'transcript'  => $transcript,
                'language'    => $language,
                'speech_rate' => $speechRate,
            ]);
            $data     = $result['data'] ?? null;
            $metadata = $result['metadata'] ?? null;
            if (!is_array($data) || !is_array($metadata)) {
                throw new RuntimeException(Yii::t('app', 'The AI service returned invalid audio data.'));
            }

            $actualModel = trim((string)($metadata['model'] ?? ''));
            $actualVoice = trim((string)($data['voice'] ?? ''));
            if ($actualModel !== $model || $actualVoice !== $voice) {
                throw new RuntimeException(Yii::t(
                    'app',
                    'The configured listening voice does not match the AI service.'
                ));
            }

            $mimeType = $this->normalizeMimeType($data['mime_type'] ?? '');
            $extension = $this->getExtension($mimeType);
            $audioData = base64_decode((string)($data['audio_base64'] ?? ''), true);
            $maxBytes  = max(1024, (int)$this->getConfigValue('maxFileSize', 20 * 1024 * 1024));
            if ($audioData === false || strlen($audioData) < 44 || strlen($audioData) > $maxBytes) {
                throw new RuntimeException(Yii::t('app', 'The AI service returned invalid audio data.'));
            }

            $fileName = $contentHash . '.' . $extension;
            $filePath = $storagePath . DIRECTORY_SEPARATOR . $fileName;
            $tempPath = tempnam($storagePath, 'speech-');
            if ($tempPath === false
                || file_put_contents($tempPath, $audioData, LOCK_EX) !== strlen($audioData)
                || !rename($tempPath, $filePath)
            ) {
                if ($tempPath !== false && is_file($tempPath)) {
                    @unlink($tempPath);
                }
                throw new RuntimeException(Yii::t('app', 'Unable to save the listening audio file.'));
            }

            $oldPath     = $cachedAudio === null ? null : $this->getAbsolutePath($cachedAudio);
            $cachedAudio = $cachedAudio ?: new SpeechAudioCache();
            $cachedAudio->setAttributes([
                'content_hash' => $contentHash,
                'file_path'    => $fileName,
                'mime_type'    => $mimeType,
                'file_size'    => strlen($audioData),
                'model'        => $model,
                'voice'        => $voice,
                'speech_rate'  => $speechRate,
                'language'     => $language,
                'last_accessed_at' => time(),
            ]);
            if (!$cachedAudio->save()) {
                @unlink($filePath);
                Yii::error(['speechAudioCacheErrors' => $cachedAudio->getErrors()], __METHOD__);
                throw new RuntimeException(Yii::t('app', 'Unable to save the listening audio cache.'));
            }
            if ($oldPath !== null && $oldPath !== $filePath && is_file($oldPath)) {
                @unlink($oldPath);
            }

            return $cachedAudio;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
            @unlink($lockPath);
        }
    }

    /**
     * @param SpeechAudioCache $audio
     * @return bool
     */
    private function isUsable(SpeechAudioCache $audio)
    {
        $path = $this->getAbsolutePath($audio);

        return is_file($path)
            && is_readable($path)
            && filesize($path) === (int)$audio->file_size
            && (int)$audio->file_size >= 44;
    }

    /**
     * @param SpeechAudioCache $audio
     * @return string
     */
    private function getAbsolutePath(SpeechAudioCache $audio)
    {
        $fileName = (string)$audio->file_path;
        if ($fileName === ''
            || basename($fileName) !== $fileName
            || !preg_match('/^[a-f0-9]{64}\.(wav|mp3|ogg)$/', $fileName)
        ) {
            throw new RuntimeException(Yii::t('app', 'The listening audio path is invalid.'));
        }

        $path = $this->getStoragePath() . DIRECTORY_SEPARATOR . $fileName;
        if (!is_file($path)) {
            $this->moveLegacyFile($fileName, $path);
        }

        return $path;
    }

    /**
     * @return string
     */
    private function getStoragePath()
    {
        $path = $this->getConfigValue('storagePath', '@frontend/runtime/listening-audio');

        return Yii::getAlias($path);
    }

    /**
     * Moves a cache file created before persistent storage was introduced.
     *
     * @param string $fileName
     * @param string $destination
     * @return void
     */
    private function moveLegacyFile($fileName, $destination)
    {
        $legacyPath = $this->getConfigValue(
            'legacyStoragePath',
            '@frontend/runtime/listening-audio'
        );
        $legacyPath = Yii::getAlias($legacyPath) . DIRECTORY_SEPARATOR . $fileName;
        if (!is_file($legacyPath) || !is_readable($legacyPath)) {
            return;
        }

        FileHelper::createDirectory(dirname($destination), 0775, true);
        if (@rename($legacyPath, $destination)) {
            return;
        }
        if (!@copy($legacyPath, $destination)) {
            throw new RuntimeException(Yii::t('app', 'Unable to move the listening audio to persistent storage.'));
        }
        @unlink($legacyPath);
    }

    /**
     * Records both cache access and the activity reference used by cleanup.
     *
     * @param SpeechAudioCache $audio
     * @param int $activityId
     * @return void
     */
    private function registerUsage(SpeechAudioCache $audio, $activityId)
    {
        $now = time();
        SpeechAudioCache::updateAll(
            ['last_accessed_at' => $now],
            ['id' => (int)$audio->id]
        );
        $audio->last_accessed_at = $now;

        Yii::$app->db->createCommand()->upsert(
            SpeechAudioUsage::tableName(),
            [
                'audio_id'     => (int)$audio->id,
                'activity_id'  => (int)$activityId,
                'last_used_at' => $now,
                'created_at'   => $now,
                'updated_at'   => $now,
            ],
            [
                'last_used_at' => $now,
                'updated_at'   => $now,
            ]
        )->execute();
    }

    /**
     * @param string $transcript
     * @param string $voice
     * @param float $speechRate
     * @param string $model
     * @return string
     */
    private function createContentHash($transcript, $voice, $speechRate, $model)
    {
        return hash('sha256', implode("\n", [
            trim((string)$transcript),
            trim((string)$voice),
            number_format((float)$speechRate, 2, '.', ''),
            trim((string)$model),
        ]));
    }

    /**
     * @param mixed $mimeType
     * @return string
     */
    private function normalizeMimeType($mimeType)
    {
        $mimeType = strtolower(trim(explode(';', (string)$mimeType)[0]));
        if (!isset($this->getMimeExtensions()[$mimeType])) {
            throw new RuntimeException(Yii::t('app', 'The AI service returned an unsupported audio format.'));
        }

        return $mimeType;
    }

    /**
     * @param string $mimeType
     * @return string
     */
    private function getExtension($mimeType)
    {
        return $this->getMimeExtensions()[$mimeType];
    }

    /**
     * @return string[]
     */
    private function getMimeExtensions()
    {
        return [
            'audio/wav'  => 'wav',
            'audio/x-wav' => 'wav',
            'audio/mpeg' => 'mp3',
            'audio/ogg'  => 'ogg',
        ];
    }

    /**
     * @param mixed $speechRate
     * @return float
     */
    private function normalizeSpeechRate($speechRate)
    {
        if (!is_numeric($speechRate)) {
            throw new DomainException(Yii::t('app', 'Invalid listening playback speed.'));
        }
        $speechRate = round((float)$speechRate, 2);
        if ($speechRate < 0.5 || $speechRate > 1.5) {
            throw new DomainException(Yii::t('app', 'Invalid listening playback speed.'));
        }

        return $speechRate;
    }

    /**
     * @param SkillActivity $activity
     * @return string
     */
    private function getTranscript(SkillActivity $activity)
    {
        $content    = json_decode($activity->content_json, true);
        $transcript = is_array($content) ? trim((string)($content['transcript'] ?? '')) : '';
        if ($transcript === '') {
            throw new DomainException(Yii::t('app', 'This listening activity has no valid transcript.'));
        }

        return $transcript;
    }

    /**
     * @param int $courseId
     * @param int $activityId
     * @return SkillActivity
     */
    private function findListeningActivity($courseId, $activityId)
    {
        $activity = SkillActivity::find()
            ->where([
                'id'     => $activityId,
                'skill'  => SkillActivity::SKILL_LISTENING,
                'status' => SkillActivity::STATUS_ACTIVE,
            ])
            ->andWhere([
                'or',
                ['course_id' => null],
                ['course_id' => $courseId],
            ])
            ->one();
        if ($activity === null) {
            throw new DomainException(Yii::t('app', 'Practice activity not found.'));
        }

        return $activity;
    }

    /**
     * @param int $userId
     * @param int $courseId
     * @return Course
     */
    private function findEnrolledCourse($userId, $courseId)
    {
        $course = Course::find()
            ->alias('course')
            ->innerJoin(
                ['enrollment' => UserCourse::tableName()],
                '[[enrollment]].[[course_id]] = [[course]].[[id]]'
            )
            ->where(['course.id' => $courseId, 'enrollment.user_id' => $userId])
            ->one();
        if ($course === null) {
            throw new DomainException(Yii::t('app', 'You must enroll in the course before learning.'));
        }

        return $course;
    }

    /**
     * @param string $key
     * @param mixed $defaultValue
     * @return mixed
     */
    private function getConfigValue($key, $defaultValue)
    {
        $config = Yii::$app->params['listeningAudio'] ?? [];

        return isset($config[$key]) && $config[$key] !== '' ? $config[$key] : $defaultValue;
    }
}

<?php

namespace frontend\tests\_support\controllers;

use common\models\Course;
use common\models\SkillActivity;
use common\models\SkillAttempt;
use common\models\SpeechAudioCache;
use common\models\SpeechAudioUsage;
use common\models\SpeakingAudio;
use common\models\User;
use common\models\UserCourse;
use RuntimeException;
use Yii;
use yii\helpers\FileHelper;
use yii\web\Controller;
use yii\web\NotFoundHttpException;

/**
 * Local-only browser test setup. This controller is registered only by test.php.
 */
class BrowserTestController extends Controller
{
    private const USERNAME = 'e2e_listening_user';

    /**
     * Creates deterministic test state, signs in, and opens the real listening page.
     *
     * @return \yii\web\Response
     */
    public function actionListening()
    {
        $activity = SkillActivity::find()
            ->where([
                'skill'  => SkillActivity::SKILL_LISTENING,
                'level'  => 'A1',
                'status' => SkillActivity::STATUS_ACTIVE,
                'source' => SkillActivity::SOURCE_SEED,
            ])
            ->orderBy(['id' => SORT_ASC])
            ->one();
        if ($activity === null) {
            throw new NotFoundHttpException('The listening E2E fixture requires the Day 1 seed activity.');
        }

        $course = $activity->course_id === null
            ? Course::find()->orderBy(['id' => SORT_ASC])->one()
            : Course::findOne((int)$activity->course_id);
        if ($course === null) {
            throw new NotFoundHttpException('The listening E2E fixture requires one course.');
        }

        $user = $this->getOrCreateUser();
        $enrollment = UserCourse::findOne([
            'user_id'   => (int)$user->id,
            'course_id' => (int)$course->id,
        ]);
        if ($enrollment === null) {
            $enrollment = new UserCourse([
                'user_id'   => (int)$user->id,
                'course_id' => (int)$course->id,
            ]);
            if (!$enrollment->save()) {
                throw new RuntimeException('Unable to create the listening E2E enrollment.');
            }
        }

        $this->prepareAudioFixture($activity);
        Yii::$app->user->login($user);

        return $this->redirect([
            '/practice/skill',
            'course_id'   => (int)$course->id,
            'skill'       => SkillActivity::SKILL_LISTENING,
            'level'       => 'A1',
            'activity_id' => (int)$activity->id,
        ]);
    }

    /**
     * Creates deterministic Writing state and opens sentence or paragraph mode.
     *
     * @param string $mode
     * @return \yii\web\Response
     */
    public function actionWriting($mode = 'paragraph')
    {
        $activityType = $mode === 'sentence'
            ? SkillActivity::TYPE_WRITING_SENTENCE
            : SkillActivity::TYPE_WRITING_PARAGRAPH;
        $activity = SkillActivity::find()
            ->where([
                'skill' => SkillActivity::SKILL_WRITING,
                'activity_type' => $activityType,
                'level' => 'A1',
                'status' => SkillActivity::STATUS_ACTIVE,
            ])
            ->orderBy(['id' => SORT_ASC])
            ->one();
        if ($activity === null) {
            throw new NotFoundHttpException('The Writing E2E fixture requires the Day 1 and Day 4 seed activities.');
        }

        $course = $activity->course_id === null
            ? Course::find()->orderBy(['id' => SORT_ASC])->one()
            : Course::findOne((int)$activity->course_id);
        if ($course === null) {
            throw new NotFoundHttpException('The Writing E2E fixture requires one course.');
        }

        $user = $this->getOrCreateUser();
        $enrollment = UserCourse::findOne([
            'user_id' => (int)$user->id,
            'course_id' => (int)$course->id,
        ]);
        if ($enrollment === null) {
            $enrollment = new UserCourse([
                'user_id' => (int)$user->id,
                'course_id' => (int)$course->id,
            ]);
            if (!$enrollment->save()) {
                throw new RuntimeException('Unable to create the Writing E2E enrollment.');
            }
        }

        Yii::$app->user->login($user);
        return $this->redirect([
            '/practice/skill',
            'course_id' => (int)$course->id,
            'skill' => SkillActivity::SKILL_WRITING,
            'level' => 'A1',
            'activity_id' => (int)$activity->id,
        ]);
    }

    /**
     * Creates deterministic Speaking state and opens the real learner page.
     *
     * @return \yii\web\Response
     */
    public function actionSpeaking()
    {
        $activity = SkillActivity::find()
            ->where([
                'skill' => SkillActivity::SKILL_SPEAKING,
                'level' => 'A1',
                'status' => SkillActivity::STATUS_ACTIVE,
            ])
            ->orderBy(['id' => SORT_ASC])
            ->one();
        if ($activity === null) {
            throw new NotFoundHttpException('The Speaking E2E fixture requires the Day 1 seed activity.');
        }
        $course = $activity->course_id === null
            ? Course::find()->orderBy(['id' => SORT_ASC])->one()
            : Course::findOne((int)$activity->course_id);
        if ($course === null) {
            throw new NotFoundHttpException('The Speaking E2E fixture requires one course.');
        }
        $user = $this->getOrCreateUser();
        $enrollment = UserCourse::findOne([
            'user_id' => (int)$user->id,
            'course_id' => (int)$course->id,
        ]);
        if ($enrollment === null) {
            $enrollment = new UserCourse([
                'user_id' => (int)$user->id,
                'course_id' => (int)$course->id,
            ]);
            if (!$enrollment->save()) {
                throw new RuntimeException('Unable to create the Speaking E2E enrollment.');
            }
        }

        Yii::$app->user->login($user);
        return $this->redirect([
            '/practice/skill',
            'course_id' => (int)$course->id,
            'skill' => SkillActivity::SKILL_SPEAKING,
            'level' => 'A1',
            'activity_id' => (int)$activity->id,
        ]);
    }

    /**
     * Deletes the dedicated E2E user and its cascaded learning records.
     *
     * @return string
     */
    public function actionCleanup()
    {
        Yii::$app->user->logout();
        $user = User::findOne(['username' => self::USERNAME]);
        if ($user !== null) {
            $audios = SpeakingAudio::find()
                ->alias('audio')
                ->innerJoin(['attempt' => SkillAttempt::tableName()], '[[attempt]].[[id]] = [[audio]].[[attempt_id]]')
                ->where(['attempt.user_id' => (int)$user->id])
                ->all();
            $storagePath = Yii::getAlias((string)(Yii::$app->params['speakingAudio']['storagePath']
                ?? '@frontend/runtime/tests/speaking-audio'));
            foreach ($audios as $audio) {
                $path = $storagePath . DIRECTORY_SEPARATOR . basename((string)$audio->file_path);
                if (is_file($path)) {
                    @unlink($path);
                }
            }
            $user->delete();
        }

        return 'ok';
    }

    /**
     * @return User
     */
    private function getOrCreateUser()
    {
        $user = User::findOne(['username' => self::USERNAME]);
        if ($user !== null) {
            return $user;
        }

        $user = new User([
            'username' => self::USERNAME,
            'email'    => 'e2e-listening@englishwithhai.test',
            'status'   => User::STATUS_ACTIVE,
        ]);
        $user->setPassword(Yii::$app->security->generateRandomString(32));
        $user->generateAuthKey();
        if (!$user->save()) {
            throw new RuntimeException('Unable to create the listening E2E user.');
        }

        return $user;
    }

    /**
     * @param SkillActivity $activity
     * @return void
     */
    private function prepareAudioFixture(SkillActivity $activity)
    {
        $content = json_decode((string)$activity->content_json, true);
        $transcript = is_array($content) ? trim((string)($content['transcript'] ?? '')) : '';
        if ($transcript === '') {
            throw new RuntimeException('The listening E2E activity has no transcript.');
        }

        $config = Yii::$app->params['listeningAudio'] ?? [];
        $model = (string)($config['model'] ?? 'gemini-3.8-flash-lite-tts');
        $voice = (string)($config['voice'] ?? 'Kore');
        $language = (string)($config['language'] ?? 'en-US');
        $speechRate = 1.0;
        $contentHash = hash('sha256', implode("\n", [
            $transcript,
            $voice,
            number_format($speechRate, 2, '.', ''),
            $model,
        ]));
        $fileName = $contentHash . '.wav';
        $storagePath = Yii::getAlias((string)($config['storagePath'] ?? '@storage/private/listening-audio'));
        $destination = $storagePath . DIRECTORY_SEPARATOR . $fileName;
        $fixture = Yii::getAlias('@frontend/tests/_data/listening-sample.wav');
        FileHelper::createDirectory($storagePath, 0775, true);
        if (!is_file($destination) && !copy($fixture, $destination)) {
            throw new RuntimeException('Unable to copy the listening browser fixture.');
        }

        $now = time();
        $audio = SpeechAudioCache::findOne(['content_hash' => $contentHash]);
        if ($audio === null) {
            $audio = new SpeechAudioCache();
        }
        $audio->setAttributes([
            'content_hash'     => $contentHash,
            'file_path'        => $fileName,
            'mime_type'        => 'audio/wav',
            'file_size'        => filesize($destination),
            'model'            => $model,
            'voice'            => $voice,
            'speech_rate'      => $speechRate,
            'language'         => $language,
            'last_accessed_at' => $now,
        ]);
        if (!$audio->save()) {
            throw new RuntimeException('Unable to save the listening E2E audio cache.');
        }

        Yii::$app->db->createCommand()->upsert(
            SpeechAudioUsage::tableName(),
            [
                'audio_id'     => (int)$audio->id,
                'activity_id'  => (int)$activity->id,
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
}

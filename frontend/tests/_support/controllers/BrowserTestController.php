<?php

namespace frontend\tests\_support\controllers;

use common\models\Course;
use common\models\LearnerError;
use common\models\LearnerSkillProfile;
use common\models\ReviewItem;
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
    private const FOREIGN_USERNAME = 'e2e_dashboard_foreign';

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
     * Creates deterministic personalization data and opens the learner dashboard.
     */
    public function actionDashboard()
    {
        $course = Course::find()->orderBy(['id' => SORT_ASC])->one();
        if ($course === null) {
            throw new NotFoundHttpException('The learner dashboard fixture requires one course.');
        }
        $activities = [];
        foreach ([SkillActivity::SKILL_READING, SkillActivity::SKILL_LISTENING, SkillActivity::SKILL_WRITING] as $skill) {
            $activity = SkillActivity::find()
                ->where(['skill' => $skill, 'level' => 'A1', 'status' => SkillActivity::STATUS_ACTIVE])
                ->andWhere(['or', ['course_id' => null], ['course_id' => (int)$course->id]])
                ->orderBy(['course_id' => SORT_DESC, 'id' => SORT_ASC])
                ->one();
            if ($activity === null) {
                throw new NotFoundHttpException('The learner dashboard fixture requires the Day 1 skill seeds.');
            }
            $activities[$skill] = $activity;
        }

        $user = $this->getOrCreateUser();
        $this->ensureEnrollment($user, $course);
        ReviewItem::deleteAll(['user_id' => (int)$user->id]);
        LearnerSkillProfile::deleteAll(['user_id' => (int)$user->id]);
        LearnerError::deleteAll(['user_id' => (int)$user->id]);
        SkillAttempt::deleteAll(['user_id' => (int)$user->id]);

        $now = time();
        $readingAttempt = $this->createDashboardAttempt($user, $course, $activities[SkillActivity::SKILL_READING], 42, $now - 300);
        $this->createDashboardAttempt($user, $course, $activities[SkillActivity::SKILL_LISTENING], 84, $now - 200);
        $writingAttempt = $this->createDashboardAttempt($user, $course, $activities[SkillActivity::SKILL_WRITING], 64, $now - 100);
        $error = new LearnerError([
            'user_id' => (int)$user->id,
            'course_id' => (int)$course->id,
            'skill' => SkillActivity::SKILL_WRITING,
            'level' => 'A1',
            'error_code' => 'grammar.subject_verb_agreement',
            'category' => 'Grammar',
            'message' => 'Check subject–verb agreement.',
            'sample_text' => 'She go to work.',
            'correction' => 'She goes to work.',
            'occurrence_count' => 3,
            'last_attempt_id' => (int)$writingAttempt->id,
            'first_seen_at' => $now - 200,
            'last_seen_at' => $now - 100,
        ]);
        if (!$error->save()) {
            throw new RuntimeException('Unable to create the learner error fixture.');
        }
        $vocabularyError = new LearnerError([
            'user_id' => (int)$user->id,
            'course_id' => (int)$course->id,
            'skill' => SkillActivity::SKILL_WRITING,
            'level' => 'A1',
            'error_code' => 'vocabulary.general',
            'category' => 'vocabulary',
            'message' => 'Review or add these words: glass.',
            'sample_text' => '',
            'correction' => '',
            'occurrence_count' => 2,
            'last_attempt_id' => (int)$writingAttempt->id,
            'first_seen_at' => $now - 200,
            'last_seen_at' => $now - 100,
        ]);
        if (!$vocabularyError->save()) {
            throw new RuntimeException('Unable to create the vocabulary error fixture.');
        }

        $foreignUser = User::findOne(['username' => self::FOREIGN_USERNAME]);
        if ($foreignUser === null) {
            $foreignUser = new User(['username' => self::FOREIGN_USERNAME, 'email' => 'e2e-foreign@englishwithhai.test', 'status' => User::STATUS_ACTIVE]);
            $foreignUser->setPassword(Yii::$app->security->generateRandomString(32));
            $foreignUser->generateAuthKey();
            if (!$foreignUser->save()) {
                throw new RuntimeException('Unable to create the foreign learner fixture.');
            }
        }
        $this->ensureEnrollment($foreignUser, $course);
        SkillAttempt::deleteAll(['user_id' => (int)$foreignUser->id]);
        $this->createDashboardAttempt($foreignUser, $course, $activities[SkillActivity::SKILL_READING], 91, $now - 50);

        Yii::$app->session->set('dashboard_foreign_attempt_id', (int)SkillAttempt::find()
            ->select('id')->where(['user_id' => (int)$foreignUser->id])->orderBy(['id' => SORT_DESC])->scalar());
        Yii::$app->user->login($user);
        return $this->redirect(['/site/index', 'course_id' => (int)$course->id]);
    }

    public function actionForeignAttempt()
    {
        $id = (int)Yii::$app->session->get('dashboard_foreign_attempt_id');
        return $this->redirect(['/practice/attempt', 'id' => $id]);
    }

    /**
     * Signs in the deterministic learner and opens the Vocabulary Battle lobby.
     *
     * @return \yii\web\Response
     */
    public function actionBattle()
    {
        $user = $this->getOrCreateUser();
        Yii::$app->user->login($user);
        return $this->redirect(['/vocab-battle/index']);
    }

    /**
     * Deletes the dedicated E2E user and its cascaded learning records.
     *
     * @return string
     */
    public function actionCleanup()
    {
        Yii::$app->user->logout();
        foreach ([self::USERNAME, self::FOREIGN_USERNAME] as $username) {
            $user = User::findOne(['username' => $username]);
            if ($user === null) {
                continue;
            }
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

    private function ensureEnrollment(User $user, Course $course)
    {
        $enrollment = UserCourse::findOne(['user_id' => (int)$user->id, 'course_id' => (int)$course->id]);
        if ($enrollment === null) {
            $enrollment = new UserCourse(['user_id' => (int)$user->id, 'course_id' => (int)$course->id]);
            if (!$enrollment->save()) {
                throw new RuntimeException('Unable to create the learner dashboard enrollment.');
            }
        }
    }

    private function createDashboardAttempt(User $user, Course $course, SkillActivity $activity, $score, $createdAt)
    {
        $attempt = new SkillAttempt([
            'user_id' => (int)$user->id,
            'course_id' => (int)$course->id,
            'activity_id' => (int)$activity->id,
            'skill' => (string)$activity->skill,
            'activity_type' => (string)$activity->activity_type,
            'level' => (string)$activity->level,
            'answer_json' => json_encode(['fixture_answer' => $activity->skill . ' answer']),
            'score' => (int)$score,
            'feedback_json' => json_encode(['score' => (int)$score, 'summary' => 'Dashboard fixture feedback']),
            'ai_metadata_json' => json_encode(['source' => 'e2e_fixture']),
            'duration_seconds' => 30,
            'completed_at' => (int)$createdAt,
            'created_at' => (int)$createdAt,
            'updated_at' => (int)$createdAt,
        ]);
        if (!$attempt->save(false)) {
            throw new RuntimeException('Unable to create the learner dashboard attempt.');
        }
        return $attempt;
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

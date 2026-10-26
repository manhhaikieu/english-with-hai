<?php

namespace backend\tests\_support\controllers;

use common\models\Course;
use common\models\AdminAuditLog;
use common\models\AiUsageLog;
use common\models\SkillActivity;
use common\models\SkillAttempt;
use common\models\User;
use RuntimeException;
use Yii;
use yii\helpers\FileHelper;
use yii\web\Controller;

/**
 * Local-only admin browser fixture. Registered exclusively in backend test config.
 */
class BrowserTestController extends Controller
{
    private const USERNAME = 'e2e_admin_dashboard';
    private const LEARNER_USERNAME = 'e2e_admin_avatar_learner';
    private const AVATAR_FILENAME = 'e2e-admin-avatar.png';
    private const AI_REQUEST_ID = 'e2e-admin-ai-usage';
    private const AI_SYSTEM_REQUEST_ID = 'e2e-admin-ai-system-check';
    private const CONTENT_ACTIVITY_TITLE = 'E2E Admin Content Activity';

    public function actionDashboard()
    {
        $this->cleanupContentFixture();
        $admin = User::findOne(['username' => self::USERNAME]);
        if ($admin === null) {
            $admin = new User([
                'username' => self::USERNAME,
                'email' => 'e2e-admin-dashboard@example.test',
                'status' => User::STATUS_ACTIVE,
                'is_admin' => true,
            ]);
            $admin->setPassword(Yii::$app->security->generateRandomString(32));
            $admin->generateAuthKey();
            if (!$admin->save()) {
                throw new RuntimeException('Unable to create the admin dashboard browser fixture.');
            }
        }

        AiUsageLog::deleteAll(['request_id' => [self::AI_REQUEST_ID, self::AI_SYSTEM_REQUEST_ID]]);
        $usage = new AiUsageLog([
            'request_id' => self::AI_REQUEST_ID,
            'user_id' => (int)$admin->id,
            'endpoint' => '/api/v1/writing/evaluate',
            'method' => 'POST',
            'skill' => 'writing',
            'provider' => 'gemini',
            'model' => 'fixture-model',
            'input_tokens' => 120,
            'output_tokens' => 40,
            'thinking_tokens' => 5,
            'cached_tokens' => 20,
            'total_tokens' => 165,
            'latency_ms' => 420,
            'status' => 'success',
            'http_status' => 200,
            'attempt_count' => 1,
            'created_at' => time(),
        ]);
        if (!$usage->save()) {
            throw new RuntimeException('Unable to create the admin AI usage fixture.');
        }
        $systemCheck = new AiUsageLog([
            'request_id' => self::AI_SYSTEM_REQUEST_ID,
            'user_id' => (int)$admin->id,
            'endpoint' => '/api/v1/system/capabilities',
            'method' => 'GET',
            'skill' => null,
            'latency_ms' => 3,
            'status' => 'success',
            'http_status' => 200,
            'attempt_count' => 1,
            'created_at' => time(),
        ]);
        if (!$systemCheck->save()) {
            throw new RuntimeException('Unable to create the admin AI system-check fixture.');
        }

        $learner = User::findOne(['username' => self::LEARNER_USERNAME]);
        if ($learner === null) {
            $learner = new User([
                'username' => self::LEARNER_USERNAME,
                'email' => 'e2e-admin-avatar-learner@example.test',
                'status' => User::STATUS_ACTIVE,
            ]);
            $learner->setPassword(Yii::$app->security->generateRandomString(32));
            $learner->generateAuthKey();
        }

        $avatarDirectory = Yii::getAlias('@frontend/web/uploads/avatars');
        FileHelper::createDirectory($avatarDirectory);
        $avatarPath = $avatarDirectory . DIRECTORY_SEPARATOR . self::AVATAR_FILENAME;
        file_put_contents(
            $avatarPath,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true)
        );
        $learner->avatar = '/uploads/avatars/' . self::AVATAR_FILENAME;
        if (!$learner->save()) {
            throw new RuntimeException('Unable to create the admin avatar learner fixture.');
        }

        SkillAttempt::deleteAll(['user_id' => (int)$learner->id]);
        $activity = SkillActivity::find()->orderBy(['id' => SORT_ASC])->one();
        $course = $activity === null || $activity->course_id === null
            ? Course::find()->orderBy(['id' => SORT_ASC])->one()
            : Course::findOne((int)$activity->course_id);
        if ($activity === null || $course === null) {
            throw new RuntimeException('The admin avatar fixture requires one course and skill activity.');
        }
        $attempt = new SkillAttempt([
            'user_id' => (int)$learner->id,
            'course_id' => (int)$course->id,
            'activity_id' => (int)$activity->id,
            'skill' => $activity->skill,
            'activity_type' => $activity->activity_type,
            'level' => $activity->level,
            'answer_json' => '{}',
            'score' => 88,
            'duration_seconds' => 30,
            'completed_at' => time(),
        ]);
        if (!$attempt->save()) {
            throw new RuntimeException('Unable to create the admin avatar attempt fixture.');
        }

        Yii::$app->user->login($admin);

        return $this->redirect(['/site/index']);
    }

    public function actionCleanup()
    {
        Yii::$app->user->logout();
        AiUsageLog::deleteAll(['request_id' => [self::AI_REQUEST_ID, self::AI_SYSTEM_REQUEST_ID]]);
        $this->cleanupContentFixture();
        $learner = User::findOne(['username' => self::LEARNER_USERNAME]);
        if ($learner !== null) {
            SkillAttempt::deleteAll(['user_id' => (int)$learner->id]);
        }
        User::deleteAll(['username' => [self::USERNAME, self::LEARNER_USERNAME]]);
        $avatarPath = Yii::getAlias('@frontend/web/uploads/avatars/') . self::AVATAR_FILENAME;
        if (is_file($avatarPath)) {
            unlink($avatarPath);
        }

        return $this->asJson(['success' => true]);
    }

    private function cleanupContentFixture()
    {
        $activityIds = SkillActivity::find()
            ->select('id')
            ->where(['like', 'content_json', self::CONTENT_ACTIVITY_TITLE])
            ->column();
        if ($activityIds) {
            AdminAuditLog::deleteAll(['entity_type' => 'skill_activity', 'entity_id' => $activityIds]);
            SkillActivity::deleteAll(['id' => $activityIds]);
        }
    }
}

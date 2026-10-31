<?php

namespace frontend\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use common\models\Course;
use common\models\ReviewLog;
use common\models\Word;
use common\models\UserCourse;
use common\models\UserWordProgress;

/**
 * LessonController handles the vocabulary review session and SRS updates.
 */
class LessonController extends Controller
{
    /** @var string Use the shared current site header instead of the legacy application layout. */
    public $layout = 'site';

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'actions' => ['index', 'review'],
                        'allow'   => true,
                        'roles'   => ['@'], // Only logged-in users can learn
                    ],
                ],
            ],
            'verbs'  => [
                'class'   => VerbFilter::class,
                'actions' => [
                    'review' => ['post'],
                ],
            ],
        ];
    }

    /**
     * Renders the interactive Flashcard review page.
     * Displays words that are due for review or new words.
     *
     * @return string
     */
    public function actionIndex($course_id = null, $all_due = null)
    {
        $isGlobalDueSession = false;
        if ($all_due !== null && $all_due !== '') {
            $isGlobalDueSession = filter_var($all_due, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isGlobalDueSession === null) {
                throw new BadRequestHttpException(Yii::t('app', 'Invalid review session.'));
            }
        }

        if ($isGlobalDueSession) {
            return $this->renderGlobalDueSession();
        }

        if ($course_id === null) {
            return $this->redirect(['course/index']);
        }

        $courseId = filter_var($course_id, FILTER_VALIDATE_INT);
        if ($courseId === false) {
            throw new BadRequestHttpException(Yii::t('app', 'Invalid course ID.'));
        }

        $course = Course::findOne($courseId);
        if (!$course) {
            throw new NotFoundHttpException(Yii::t('app', 'Course not found.'));
        }

        $userId = Yii::$app->user->id;
        $this->ensureEnrollment($userId, $courseId);
        $now = time();

        $sessionQuery = Word::find()
                            ->innerJoin('{{%course_word}}', '{{%word}}.id = {{%course_word}}.word_id')
                            ->leftJoin('{{%user_word_progress}}',
                                '{{%word}}.id = {{%user_word_progress}}.word_id AND {{%user_word_progress}}.user_id = :user_id AND {{%user_word_progress}}.course_id = :course_id',
                                [':user_id' => $userId, ':course_id' => $courseId])
                            ->where(['{{%course_word}}.course_id' => $courseId]);

        // A review session contains every due word shown on the dashboard.
        // New words are never mixed into an active review queue.
        $words = (clone $sessionQuery)
            ->andWhere(['not', ['{{%user_word_progress}}.id' => null]])
            ->andWhere(['<=', '{{%user_word_progress}}.next_review_at', $now])
            ->orderBy([
                '{{%user_word_progress}}.next_review_at' => SORT_ASC,
                '{{%word}}.id' => SORT_ASC,
            ])
            ->all();

        // When the learner is fully caught up, start a separate batch of new words.
        $isNewWordSession = false;
        if (empty($words)) {
            $isNewWordSession = true;
            $words = (clone $sessionQuery)
                ->andWhere(['{{%user_word_progress}}.id' => null])
                ->orderBy(['{{%word}}.id' => SORT_ASC])
                ->limit(15)
                ->all();
        }

        $unseenWordCount = (int)(clone $sessionQuery)
            ->andWhere(['{{%user_word_progress}}.id' => null])
            ->count();
        $remainingNewWordCount = max(
            0,
            $unseenWordCount - ($isNewWordSession ? count($words) : 0)
        );

        $progressLevels = [];
        if (!empty($words)) {
            $progressLevels = UserWordProgress::find()
                                              ->select(['level', 'word_id'])
                                              ->where([
                                                  'user_id'   => $userId,
                                                  'course_id' => $courseId,
                                                  'word_id'   => array_map(static function (Word $word) {
                                                      return $word->id;
                                                  }, $words),
                                              ])
                                              ->indexBy('word_id')
                                              ->column();
        }

        $sessionCourseIds = [];
        $sessionLevels = [];
        foreach ($words as $index => $word) {
            $sessionCourseIds[$index] = $courseId;
            $sessionLevels[$index] = isset($progressLevels[$word->id])
                ? (int)$progressLevels[$word->id]
                : 1;
        }

        return $this->render('index', [
            'words'                 => $words,
            'course'                => $course,
            'sessionCourseIds'      => $sessionCourseIds,
            'sessionLevels'         => $sessionLevels,
            'remainingNewWordCount' => $remainingNewWordCount,
            'isGlobalDueSession'    => false,
        ]);
    }

    /**
     * Builds one Golden Time session from due words across all enrolled courses.
     *
     * @return string
     */
    private function renderGlobalDueSession()
    {
        $userId = (int)Yii::$app->user->id;
        $courseIds = UserCourse::find()
            ->select('course_id')
            ->where(['user_id' => $userId])
            ->column();

        $progressRows = [];
        if ($courseIds) {
            $progressRows = UserWordProgress::find()
                ->with('word')
                ->where([
                    'user_id' => $userId,
                    'course_id' => $courseIds,
                ])
                ->andWhere(['<=', 'next_review_at', time()])
                ->orderBy([
                    'next_review_at' => SORT_ASC,
                    'id' => SORT_ASC,
                ])
                ->all();
        }

        $words = [];
        $sessionCourseIds = [];
        $sessionLevels = [];
        foreach ($progressRows as $progress) {
            if (!$progress->word) {
                continue;
            }
            $words[] = $progress->word;
            $sessionCourseIds[] = (int)$progress->course_id;
            $sessionLevels[] = (int)$progress->level;
        }

        return $this->render('index', [
            'words' => $words,
            'course' => null,
            'sessionCourseIds' => $sessionCourseIds,
            'sessionLevels' => $sessionLevels,
            'remainingNewWordCount' => 0,
            'isGlobalDueSession' => true,
        ]);
    }

    /**
     * Handles the learning progress update after a card is answered.
     * Accessible only via POST and returns JSON.
     *
     * @return array
     * @throws NotFoundHttpException if word not found
     */
    public function actionReview()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        $wordId        = filter_var(Yii::$app->request->post('word_id'), FILTER_VALIDATE_INT);
        $courseId      = filter_var(Yii::$app->request->post('course_id'), FILTER_VALIDATE_INT);
        $correctValue  = (string)Yii::$app->request->post('is_correct', '');
        $fastValue     = (string)Yii::$app->request->post('is_fast', '');
        $responseValue = Yii::$app->request->post('response_ms');

        if ($wordId === false || $courseId === false || !in_array($correctValue, ['0', '1'],
                true) || !in_array($fastValue, ['0', '1'], true)) {
            throw new BadRequestHttpException(Yii::t('app', 'Invalid review result data.'));
        }

        $isCorrect  = $correctValue === '1';
        $responseMs = null;
        if ($responseValue !== null && $responseValue !== '') {
            $responseMs = filter_var($responseValue, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0, 'max_range' => 300000],
            ]);
            if ($responseMs === false) {
                throw new BadRequestHttpException(Yii::t('app', 'Invalid response time.'));
            }
        }
        $isFast = $responseMs !== null ? $responseMs <= 10000 : $fastValue === '1';

        $course = Course::findOne($courseId);
        if (!$course) {
            throw new NotFoundHttpException(Yii::t('app', 'Course not found.'));
        }

        $userId = Yii::$app->user->id;
        $this->ensureEnrollment($userId, $courseId);

        $word = Word::find()
                    ->innerJoin('{{%course_word}}', '{{%course_word}}.word_id = {{%word}}.id')
                    ->where([
                        '{{%word}}.id'               => $wordId,
                        '{{%course_word}}.course_id' => $courseId,
                    ])
                    ->one();
        if (!$word) {
            throw new NotFoundHttpException(Yii::t('app', 'The word does not belong to this course.'));
        }

        // Find or create progress record
        $progress = UserWordProgress::findOne(['user_id' => $userId, 'word_id' => $wordId, 'course_id' => $courseId]);
        if ($progress && $progress->next_review_at !== null && $progress->next_review_at > time()) {
            Yii::$app->response->statusCode = 409;
            return [
                'success'        => false,
                'message'        => Yii::t('app', 'This word is not due for review yet.'),
                'next_review_at' => $progress->next_review_at,
            ];
        }

        if (!$progress) {
            $progress                 = new UserWordProgress();
            $progress->user_id        = $userId;
            $progress->word_id        = $wordId;
            $progress->course_id      = $courseId;
            $progress->level          = 1; // Default starting level
            $progress->memory_stability = \common\components\SrsService::INITIAL_STABILITY_DAYS;
            $progress->ease_factor    = 2.5;
            $progress->interval_days  = 0;
            $progress->correct_streak = 0;
            $progress->lapse_count    = 0;
        }

        $oldLevel = $progress->level;

        // Use the SrsService component to calculate next scheduling details
        /** @var \common\components\SrsService $srsService */
        $srsService = Yii::$app->srs;
        $reviewedAt = time();
        $srsData    = $srsService->calculateNextReview(
            $oldLevel,
            (float)$progress->memory_stability,
            $isCorrect,
            $responseMs,
            (int)$progress->correct_streak,
            $reviewedAt,
            (int)$progress->lapse_count,
            $isFast
        );

        // Update progress details
        $progress->level            = $srsData['level'];
        $progress->last_reviewed_at = $reviewedAt;
        $progress->next_review_at   = $srsData['next_review_at'];
        $progress->memory_stability = $srsData['memory_stability'];
        $progress->interval_days    = $srsData['interval_days'];
        $progress->correct_streak   = $srsData['correct_streak'];
        if (!$isCorrect) {
            $progress->lapse_count = (int)$progress->lapse_count + 1;
        }

        // Log to history log
        $progress->appendHistory($isCorrect, $oldLevel, $progress->level, $progress->next_review_at);

        $transaction = Yii::$app->db->beginTransaction();
        try {
            if (!$progress->save()) {
                throw new \RuntimeException(Yii::t('app', 'Unable to save progress: {errors}', [
                    'errors' => json_encode($progress->getErrors(), JSON_UNESCAPED_UNICODE),
                ]));
            }

            $reviewLog = new ReviewLog([
                'user_id'      => $userId,
                'word_id'      => $wordId,
                'course_id'    => $courseId,
                'is_correct'   => $isCorrect,
                'response_ms'  => $responseMs,
                'level_before' => $oldLevel,
                'level_after'  => $progress->level,
                'reviewed_at'  => $progress->last_reviewed_at,
            ]);
            if (!$reviewLog->save()) {
                throw new \RuntimeException(Yii::t('app', 'Unable to save review history: {errors}', [
                    'errors' => json_encode($reviewLog->getErrors(), JSON_UNESCAPED_UNICODE),
                ]));
            }

            $transaction->commit();

            return [
                'success'              => true,
                'word_id'              => $wordId,
                'old_level'            => $oldLevel,
                'new_level'            => $progress->level,
                'next_review_at'       => $progress->next_review_at,
                'next_review_readable' => Yii::$app->formatter->asDatetime($progress->next_review_at),
                'message'              => $isCorrect
                    ? ($isFast
                        ? Yii::t('app', 'Excellent! You remembered quickly, so your level increased!')
                        : Yii::t('app', 'Correct! Try to respond a little faster next time.'))
                    : Yii::t('app', 'Keep going! Review this word more carefully.'),
            ];
        } catch (\Throwable $e) {
            $transaction->rollBack();
            Yii::error($e, __METHOD__);
        }

        Yii::$app->response->statusCode = 500;
        return [
            'success' => false,
            'message' => Yii::t('app', 'Unable to save learning progress. Please try again.'),
        ];
    }

    private function ensureEnrollment(int $userId, int $courseId): void
    {
        $isEnrolled = UserCourse::find()
                                ->where(['user_id' => $userId, 'course_id' => $courseId])
                                ->exists();

        if (!$isEnrolled) {
            throw new ForbiddenHttpException(Yii::t('app', 'You must enroll in the course before learning.'));
        }
    }
}

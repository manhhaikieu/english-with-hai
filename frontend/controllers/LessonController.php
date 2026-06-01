<?php

namespace frontend\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Response;
use yii\web\NotFoundHttpException;
use common\models\Word;
use common\models\UserWordProgress;

/**
 * LessonController handles the vocabulary review session and SRS updates.
 */
class LessonController extends Controller
{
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
                        'allow' => true,
                        'roles' => ['@'], // Only logged-in users can learn
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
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
    public function actionIndex($course_id = null)
    {
        if ($course_id === null) {
            return $this->redirect(['course/index']);
        }

        $course = \common\models\Course::findOne($course_id);
        if (!$course) {
            throw new NotFoundHttpException('Khóa học không tồn tại.');
        }

        $userId = Yii::$app->user->id;
        $now = time();

        // Get words that:
        // 1. Belong to this course
        // 2. Have never been learned by this user (no progress record yet)
        // 3. OR are due for review (next_review_at <= current timestamp AND level < 5)
        $words = Word::find()
            ->innerJoin('{{%course_word}}', '{{%word}}.id = {{%course_word}}.word_id')
            ->leftJoin('user_word_progress', '{{%word}}.id = {{%user_word_progress}}.word_id AND {{%user_word_progress}}.user_id = :user_id AND {{%user_word_progress}}.course_id = :course_id', [':user_id' => $userId, ':course_id' => $course_id])
            ->where(['{{%course_word}}.course_id' => $course_id])
            ->andWhere(['or',
                ['{{%user_word_progress}}.id' => null],
                ['and',
                    ['<=', '{{%user_word_progress}}.next_review_at', $now],
                    ['<', '{{%user_word_progress}}.level', 5]
                ]
            ])
            ->limit(15) // Limit words per session to prevent mental fatigue
            ->all();

        return $this->render('index', [
            'words' => $words,
            'course' => $course,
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

        $wordId = Yii::$app->request->post('word_id');
        $courseId = Yii::$app->request->post('course_id');
        $isCorrect = (bool) Yii::$app->request->post('is_correct');
        $isFast = (bool) Yii::$app->request->post('is_fast', true);

        if (!$wordId || !$courseId) {
            return [
                'success' => false,
                'message' => 'Missing word ID or course ID parameter.',
            ];
        }

        $word = Word::findOne($wordId);
        if (!$word) {
            throw new NotFoundHttpException('Word not found.');
        }

        $userId = Yii::$app->user->id;

        // Find or create progress record
        $progress = UserWordProgress::findOne(['user_id' => $userId, 'word_id' => $wordId, 'course_id' => $courseId]);
        if (!$progress) {
            $progress = new UserWordProgress();
            $progress->user_id = $userId;
            $progress->word_id = $wordId;
            $progress->course_id = $courseId;
            $progress->level = 1; // Default starting level
        }

        $oldLevel = $progress->level;

        // Use the SrsService component to calculate next scheduling details
        /** @var \common\components\SrsService $srsService */
        $srsService = Yii::$app->srs;
        $srsData = $srsService->calculateNextReview($oldLevel, $isCorrect, $isFast);

        // Update progress details
        $progress->level = $srsData['level'];
        $progress->last_reviewed_at = time();
        $progress->next_review_at = $srsData['next_review_at'];
        
        // Log to history log
        $progress->appendHistory($isCorrect, $oldLevel, $progress->level, $progress->next_review_at);

        if ($progress->save()) {
            return [
                'success' => true,
                'word_id' => $wordId,
                'old_level' => $oldLevel,
                'new_level' => $progress->level,
                'next_review_at' => $progress->next_review_at,
                'next_review_readable' => Yii::$app->formatter->asDatetime($progress->next_review_at),
                'message' => $isCorrect 
                    ? ($isFast ? 'Tuyệt vời! Bạn thuộc rất nhanh, cấp độ tăng!' : 'Nhớ đúng rồi! Nhưng hãy cố gắng phản xạ nhanh hơn nhé.') 
                    : 'Đừng nản chí! Ôn lại kỹ hơn từ này nhé.',
            ];
        }

        return [
            'success' => false,
            'errors' => $progress->getErrors(),
            'message' => 'Failed to save learning progress.',
        ];
    }
}

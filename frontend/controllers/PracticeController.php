<?php

namespace frontend\controllers;

use DomainException;
use frontend\models\form\ReadingAttemptForm;
use frontend\models\form\ReadingGenerationForm;
use frontend\models\form\SkillLevelPreferenceForm;
use frontend\models\form\SkillProgressForm;
use frontend\services\ReadingPracticeService;
use frontend\services\SkillPracticeService;
use Throwable;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\Response;

class PracticeController extends Controller
{
    public $layout = 'mochi_layout';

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
                        'actions' => [
                            'index',
                            'skill',
                            'select-level',
                            'ajax-save-progress',
                            'ajax-evaluate-reading',
                            'generate-reading',
                        ],
                        'allow'   => true,
                        'roles'   => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'select-level'       => ['POST'],
                    'ajax-save-progress' => ['POST'],
                    'ajax-evaluate-reading' => ['POST'],
                    'generate-reading'      => ['POST'],
                ],
            ],
        ];
    }

    /**
     * Saves the selected level before opening the requested skill.
     *
     * @return Response
     * @throws BadRequestHttpException
     */
    public function actionSelectLevel()
    {
        $model = new SkillLevelPreferenceForm();
        $model->load(Yii::$app->request->post());
        if (!$model->validate()) {
            throw new BadRequestHttpException($model->getFirstErrorMessage());
        }

        try {
            (new SkillPracticeService())->savePreferredLevel(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (string)$model->skill,
                (string)$model->level
            );
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }

        return $this->redirect([
            '/practice/skill',
            'course_id' => (int)$model->course_id,
            'skill'     => (string)$model->skill,
            'level'     => (string)$model->level,
        ]);
    }

    /**
     * @param int|null $course_id
     * @return string
     * @throws BadRequestHttpException
     */
    public function actionIndex($course_id = null)
    {
        $courseId = $course_id === null
            ? null
            : $this->validateId($course_id, Yii::t('app', 'Invalid course ID.'));

        try {
            $data = (new SkillPracticeService())->getDashboardData(
                (int)Yii::$app->user->id,
                $courseId
            );
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }

        return $this->render('index', $data);
    }

    /**
     * @param string $skill
     * @param int|null $course_id
     * @param string $level
     * @param int|null $activity_id
     * @param string|null $topic
     * @return string|Response
     * @throws BadRequestHttpException
     */
    public function actionSkill(
        $skill,
        $course_id = null,
        $level = 'A1',
        $activity_id = null,
        $topic = null
    )
    {
        $service = new SkillPracticeService();
        $userId  = (int)Yii::$app->user->id;

        if ($course_id === null) {
            $defaultCourseId = $service->findDefaultCourseId($userId);
            if ($defaultCourseId === null) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'Choose a course before starting skill practice.'));
                return $this->redirect(['/course/index']);
            }

            return $this->redirect([
                '/practice/skill',
                'skill'     => $skill,
                'course_id' => $defaultCourseId,
                'level'     => $level,
            ]);
        }

        $courseId  = $this->validateId($course_id, Yii::t('app', 'Invalid course ID.'));
        $activityId = $activity_id === null
            ? null
            : $this->validateId($activity_id, Yii::t('app', 'Invalid practice activity.'));
        $topic = trim((string)$topic);
        if (mb_strlen($topic, 'UTF-8') > 100) {
            throw new BadRequestHttpException(Yii::t('app', 'Invalid reading topic.'));
        }

        try {
            $data = $service->getSkillData(
                $userId,
                $courseId,
                (string)$skill,
                strtoupper((string)$level),
                $activityId,
                $topic
            );
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }

        if ((string)$skill === 'reading') {
            $data['readingAttemptModel'] = new ReadingAttemptForm([
                'course_id'   => $courseId,
                'activity_id' => $data['activity'] === null ? null : (int)$data['activity']->id,
            ]);
            $data['readingGenerationModel'] = new ReadingGenerationForm([
                'course_id' => $courseId,
                'level'     => strtoupper((string)$level),
            ]);
        }

        return $this->render('skill', $data);
    }

    /**
     * @return array
     */
    public function actionAjaxSaveProgress()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = new SkillProgressForm();
        $model->load(Yii::$app->request->post());

        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            return [
                'result'  => false,
                'message' => $model->getFirstErrorMessage(),
            ];
        }

        try {
            (new SkillPracticeService())->savePosition(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (string)$model->skill,
                (int)$model->activity_id
            );
        } catch (DomainException $exception) {
            Yii::$app->response->statusCode = 422;
            return [
                'result'  => false,
                'message' => $exception->getMessage(),
            ];
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->response->statusCode = 500;
            return [
                'result'  => false,
                'message' => Yii::t('app', 'Unable to save skill progress. Please try again.'),
            ];
        }

        return ['result' => true];
    }

    /**
     * Scores one reading submission and persists its attempt and progress.
     *
     * @return array
     */
    public function actionAjaxEvaluateReading()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model = new ReadingAttemptForm();
        $model->load(Yii::$app->request->post());

        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            return [
                'result'  => false,
                'message' => $model->getFirstErrorMessage(),
            ];
        }

        try {
            $evaluation = (new ReadingPracticeService())->evaluate(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (int)$model->activity_id,
                (array)$model->answers,
                (int)$model->duration_seconds
            );
        } catch (DomainException $exception) {
            Yii::$app->response->statusCode = 422;
            return [
                'result'  => false,
                'message' => $exception->getMessage(),
            ];
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->response->statusCode = 500;
            return [
                'result'  => false,
                'message' => Yii::t('app', 'Unable to evaluate the reading activity. Please try again.'),
            ];
        }

        return [
            'result'     => true,
            'evaluation' => $evaluation,
            'html'       => $this->renderPartial('_reading_result', [
                'result' => $evaluation,
            ]),
        ];
    }

    /**
     * Generates and caches a new reading activity for a requested topic.
     *
     * @return Response
     * @throws BadRequestHttpException
     */
    public function actionGenerateReading()
    {
        $model = new ReadingGenerationForm();
        $model->load(Yii::$app->request->post());
        if (!$model->validate()) {
            throw new BadRequestHttpException($model->getFirstErrorMessage());
        }

        try {
            $activity = (new ReadingPracticeService())->generateActivity(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (string)$model->level,
                (string)$model->topic
            );
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        } catch (Throwable $exception) {
            Yii::error($exception, __METHOD__);
            Yii::$app->session->setFlash(
                'error',
                Yii::t('app', 'Unable to generate a reading activity right now. Please try again.')
            );
            return $this->redirect([
                '/practice/skill',
                'course_id' => (int)$model->course_id,
                'skill'     => 'reading',
                'level'     => (string)$model->level,
            ]);
        }

        Yii::$app->session->setFlash('success', Yii::t('app', 'A new reading activity is ready.'));
        return $this->redirect([
            '/practice/skill',
            'course_id'   => (int)$model->course_id,
            'skill'       => 'reading',
            'level'       => (string)$model->level,
            'activity_id' => (int)$activity->id,
        ]);
    }

    /**
     * @param mixed $value
     * @param string $message
     * @return int
     * @throws BadRequestHttpException
     */
    private function validateId($value, $message)
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new BadRequestHttpException($message);
        }

        return (int)$id;
    }
}

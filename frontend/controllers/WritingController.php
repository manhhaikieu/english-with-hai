<?php

namespace frontend\controllers;

use common\models\Course;
use DomainException;
use frontend\models\form\WritingEvaluationForm;
use frontend\models\form\WritingProgressForm;
use frontend\services\WritingPracticeService;
use Throwable;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

class WritingController extends Controller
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
                        'actions' => ['index', 'ajax-evaluate', 'ajax-save-progress'],
                        'allow'   => true,
                        'roles'   => ['@'],
                    ],
                ],
            ],
            'verbs'  => [
                'class'   => VerbFilter::class,
                'actions' => [
                    'ajax-evaluate' => ['POST'],
                    'ajax-save-progress' => ['POST'],
                ],
            ],
        ];
    }

    /**
     * @param $course_id
     * @return string
     * @throws \yii\web\BadRequestHttpException
     * @throws \yii\web\ForbiddenHttpException
     * @throws \yii\web\NotFoundHttpException
     */
    public function actionIndex($course_id = null)
    {
        $userId  = (int)Yii::$app->user->id;
        $service = new WritingPracticeService();

        if ($course_id === null) {
            $defaultCourseId = $service->findDefaultCourseId($userId);
            if ($defaultCourseId === null) {
                Yii::$app->session->setFlash('info', Yii::t('app', 'No writing exercises yet'));
                return $this->redirect(['/course/index']);
            }

            return $this->redirect(['/writing/index', 'course_id' => $defaultCourseId]);
        }

        $courseId = $this->validateId($course_id, Yii::t('app', 'Invalid course ID.'));
        $course   = $this->findCourse($courseId);

        if (!$service->isEnrolled($userId, $courseId)) {
            throw new ForbiddenHttpException(Yii::t('app', 'You must enroll in the course before learning.'));
        }

        return $this->render('index', array_merge(
            ['course' => $course],
            $service->getCourseData($userId, $courseId)
        ));
    }

    /**
     * @return array
     */
    public function actionAjaxEvaluate()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model                      = new WritingEvaluationForm();
        $model->load(Yii::$app->request->post());

        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            return [
                'result'  => false,
                'message' => $model->getFirstErrorMessage(),
            ];
        }

        try {
            $data = (new WritingPracticeService())->evaluate(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (int)$model->word_id,
                $model->answer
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
                'message' => Yii::t('app', 'Unable to save your writing result. Please try again.'),
            ];
        }

        return [
            'result' => true,
            'data'   => $data,
        ];
    }

    /**
     * @return array
     */
    public function actionAjaxSaveProgress()
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $model                      = new WritingProgressForm();
        $model->load(Yii::$app->request->post());

        if (!$model->validate()) {
            Yii::$app->response->statusCode = 422;
            return [
                'result'  => false,
                'message' => $model->getFirstErrorMessage(),
            ];
        }

        try {
            (new WritingPracticeService())->savePosition(
                (int)Yii::$app->user->id,
                (int)$model->course_id,
                (int)$model->word_id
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
                'message' => Yii::t('app', 'Unable to save writing progress. Please try again.'),
            ];
        }

        return ['result' => true];
    }

    /**
     * @param int $id
     * @return Course
     * @throws NotFoundHttpException
     */
    protected function findCourse($id)
    {
        $model = Course::findOne($id);
        if ($model !== null) {
            return $model;
        }

        throw new NotFoundHttpException(Yii::t('app', 'Course not found.'));
    }

    /**
     * @param        $value
     * @param string $message
     * @return int
     * @throws \yii\web\BadRequestHttpException
     */
    private function validateId($value, string $message): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new BadRequestHttpException($message);
        }

        return (int)$id;
    }
}

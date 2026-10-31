<?php

namespace frontend\controllers;

use common\components\CourseImageStorage;
use common\models\CourseInviteCode;
use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;
use yii\helpers\FileHelper;
use common\models\Course;
use common\models\UserCourse;

/**
 * CourseController handles displaying the available English courses.
 */
class CourseController extends Controller
{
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
                        'actions' => ['index', 'image'],
                        'allow' => true,
                    ],
                    [
                        'actions' => ['enroll', 'enrolled'],
                        'allow' => true,
                        'roles' => ['@'], // Only logged-in users can enroll
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'enroll' => ['post'],
                    'image' => ['GET', 'HEAD'],
                ],
            ],
        ];
    }

    /**
     * Renders the course selection catalog dashboard.
     * 
     * @return string
     */
    public function actionIndex($category = null)
    {
        $allCourses = Course::find()->all();
        $courses = [];
        $enrolledCourseIds = [];

        if (!Yii::$app->user->isGuest) {
            $enrolledCourseIds = UserCourse::find()
                ->select('course_id')
                ->where(['user_id' => Yii::$app->user->id])
                ->column();
        }
        
        foreach ($allCourses as $c) {
            if ($category === null || $c->getCategory() === $category) {
                $courses[] = $c;
            }
        }

        return $this->render('index', [
            'courses' => $courses,
            'activeCategory' => $category,
            'enrolledCourseIds' => array_map('intval', $enrolledCourseIds),
        ]);
    }

    /**
     * Public image endpoint used by learner-facing course cards.
     */
    public function actionImage($key)
    {
        $path = (new CourseImageStorage())->resolve($key);
        if ($path === null) {
            throw new NotFoundHttpException(Yii::t('app', 'The requested image does not exist.'));
        }

        Yii::$app->response->headers->set('Cache-Control', 'public, max-age=31536000, immutable');
        return Yii::$app->response->sendFile($path, basename($path), [
            'mimeType' => FileHelper::getMimeType($path),
            'inline'   => true,
        ]);
    }

    /**
     * Displays courses the user is enrolled in.
     * @return string
     */
    public function actionEnrolled()
    {
        $userId = Yii::$app->user->id;
        
        $enrolledCourseIds = UserCourse::find()
            ->select('course_id')
            ->where(['user_id' => $userId])
            ->column();
            
        $courses = Course::find()->where(['id' => $enrolledCourseIds])->all();

        return $this->render('index', [
            'courses' => $courses,
            'activeCategory' => 'Enrolled Courses',
            'enrolledCourseIds' => array_map('intval', $enrolledCourseIds),
        ]);
    }



    /**
     * Enrolls the current user into the course.
     * @param int $id
     * @return mixed
     */
    public function actionEnroll($id)
    {
        $course = Course::findOne($id);
        if (!$course) {
            throw new NotFoundHttpException(Yii::t('app', 'Course not found.'));
        }

        $userId = Yii::$app->user->id;
        
        $enrollment = UserCourse::findOne(['user_id' => $userId, 'course_id' => $id]);
        if ($enrollment) {
            Yii::$app->session->setFlash('info', Yii::t('app', 'You are already enrolled in this course.'));
            return $this->redirect(['/course/enrolled']);
        }

        $inviteCode = null;
        if ($course->requiresEnrollmentCode()) {
            $code       = trim((string) Yii::$app->request->post('enrollment_code', ''));
            $inviteCode = CourseInviteCode::findUsableForCourse((int)$course->id, $code);
            if ($inviteCode === null) {
                Yii::$app->session->setFlash(
                    'courseEnrollmentError',
                    Yii::t('app', 'The enrollment code is incorrect, expired, or no longer available.')
                );
                Yii::$app->session->setFlash('courseEnrollmentPrompt', (int)$course->id);
                return $this->redirect(['/course/index', '#' => 'explore-courses']);
            }
        }

        $enrollment = new UserCourse();
        $enrollment->user_id        = $userId;
        $enrollment->course_id      = $id;
        $enrollment->invite_code_id = $inviteCode ? $inviteCode->id : null;

        $transaction = Yii::$app->db->beginTransaction();
        try {
            if (!$enrollment->save()) {
                throw new \RuntimeException('Unable to save course enrollment.');
            }
            if ($inviteCode !== null) {
                $updated = CourseInviteCode::updateAllCounters(['usage_count' => 1], [
                    'and',
                    ['id' => $inviteCode->id, 'is_active' => true],
                    ['or', ['expires_at' => null], ['>=', 'expires_at', time()]],
                    ['or', ['max_uses' => null], ['>', 'max_uses', new \yii\db\Expression('[[usage_count]]')]],
                ]);
                if ($updated !== 1) {
                    throw new \RuntimeException('The enrollment code usage limit was reached.');
                }
            }
            $transaction->commit();
        } catch (\Throwable $exception) {
            $transaction->rollBack();
            Yii::error(['enrollmentErrors' => $enrollment->getErrors()], __METHOD__);
            Yii::$app->session->setFlash('error', Yii::t('app', 'Unable to enroll in the course. Please try again.'));
            return $this->redirect(['/course/index']);
        }

        Yii::$app->session->setFlash('success', Yii::t('app', 'You have enrolled in the course successfully!'));
        return $this->redirect(['/course/enrolled']);
    }
}

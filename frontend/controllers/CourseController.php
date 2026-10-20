<?php

namespace frontend\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\NotFoundHttpException;
use common\models\Course;
use common\models\UserCourse;

/**
 * CourseController handles displaying the available English courses.
 */
class CourseController extends Controller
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
                        'actions' => ['index'],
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

        $code = trim((string) Yii::$app->request->post('enrollment_code', ''));
        if (!$course->validateEnrollmentCode($code)) {
            Yii::$app->session->setFlash('error', Yii::t('app', 'The course enrollment code is incorrect.'));
            return $this->redirect(['/course/index']);
        }

        $enrollment = new UserCourse();
        $enrollment->user_id = $userId;
        $enrollment->course_id = $id;

        if (!$enrollment->save()) {
            Yii::error(['enrollmentErrors' => $enrollment->getErrors()], __METHOD__);
            Yii::$app->session->setFlash('error', Yii::t('app', 'Unable to enroll in the course. Please try again.'));
            return $this->redirect(['/course/index']);
        }

        Yii::$app->session->setFlash('success', Yii::t('app', 'You have enrolled in the course successfully!'));
        return $this->redirect(['/course/enrolled']);
    }
}

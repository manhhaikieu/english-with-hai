<?php

namespace frontend\controllers;

use Yii;
use yii\web\Controller;
use yii\filters\AccessControl;
use common\models\Course;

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
                        'actions' => ['index', 'view'],
                        'allow' => true,
                    ],
                    [
                        'actions' => ['enroll'],
                        'allow' => true,
                        'roles' => ['@'], // Only logged-in users can enroll
                    ],
                ],
            ],
        ];
    }

    /**
     * Renders the course selection catalog dashboard.
     * 
     * @return string
     */
    public function actionIndex()
    {
        $courses = Course::find()->all();

        return $this->render('index', [
            'courses' => $courses,
        ]);
    }

    /**
     * Displays a single Course model for registration.
     * @param int $id
     * @return mixed
     * @throws \yii\web\NotFoundHttpException if the model cannot be found
     */
    public function actionView($id)
    {
        $course = Course::findOne($id);
        if (!$course) {
            throw new \yii\web\NotFoundHttpException('The requested course does not exist.');
        }
        
        $isEnrolled = \common\models\UserCourse::find()
            ->where(['user_id' => Yii::$app->user->id, 'course_id' => $id])
            ->exists();

        return $this->render('view', [
            'course' => $course,
            'isEnrolled' => $isEnrolled,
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
            throw new \yii\web\NotFoundHttpException('The requested course does not exist.');
        }

        $userId = Yii::$app->user->id;
        
        $enrollment = \common\models\UserCourse::findOne(['user_id' => $userId, 'course_id' => $id]);
        if (!$enrollment) {
            $enrollment = new \common\models\UserCourse();
            $enrollment->user_id = $userId;
            $enrollment->course_id = $id;
            $enrollment->save();
        }

        Yii::$app->session->setFlash('success', 'Bạn đã đăng ký khóa học thành công!');
        return $this->redirect(['/lesson/index', 'course_id' => $id]);
    }
}

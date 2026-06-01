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
        
        foreach ($allCourses as $c) {
            if ($category === null || $c->getCategory() === $category) {
                $courses[] = $c;
            }
        }

        return $this->render('index', [
            'courses' => $courses,
            'activeCategory' => $category,
        ]);
    }

    /**
     * Displays courses the user is enrolled in.
     * @return string
     */
    public function actionEnrolled()
    {
        $userId = Yii::$app->user->id;
        
        $enrolledCourseIds = \common\models\UserCourse::find()
            ->select('course_id')
            ->where(['user_id' => $userId])
            ->column();
            
        $courses = Course::find()->where(['id' => $enrolledCourseIds])->all();

        return $this->render('index', [
            'courses' => $courses,
            'activeCategory' => 'Khóa học đã đăng ký',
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
        return $this->redirect(['/course/enrolled']);
    }
}

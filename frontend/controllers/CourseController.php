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
                        'roles' => ['@'], // Only logged-in users can select courses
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
}

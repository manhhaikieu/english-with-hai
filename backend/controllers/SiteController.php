<?php

namespace backend\controllers;

use common\models\LoginForm;
use Yii;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\web\Controller;
use yii\web\Response;
use common\models\User;
use common\models\Course;
use common\models\Word;
use common\models\UserCourse;

/**
 * Site controller
 */
class SiteController extends Controller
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
                        'actions' => ['error'],
                        'allow'   => true,
                    ],
                    [
                        'actions' => ['login'],
                        'allow'   => true,
                        'roles'   => ['?'],
                    ],
                    [
                        'actions'       => ['logout', 'index'],
                        'allow'         => true,
                        'roles'         => ['@'],
                        'matchCallback' => static function () {
                            return !Yii::$app->user->isGuest
                                   && Yii::$app->user->identity->isAdmin();
                        },
                    ],
                ],
            ],
            'verbs'  => [
                'class'   => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                ],
            ],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function actions()
    {
        return [
            'error' => [
                'class' => \yii\web\ErrorAction::class,
            ],
        ];
    }

    /**
     * Displays homepage.
     *
     * @return string
     */
    public function actionIndex()
    {
        $totalUsers       = User::find()->count();
        $totalCourses     = Course::find()->count();
        $totalWords       = Word::find()->count();
        $totalEnrollments = UserCourse::find()->count();

        return $this->render('index', [
            'totalUsers'       => $totalUsers,
            'totalCourses'     => $totalCourses,
            'totalWords'       => $totalWords,
            'totalEnrollments' => $totalEnrollments,
        ]);
    }

    /**
     * Login action.
     *
     * @return string|Response
     */
    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $this->layout = 'blank';

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            if (Yii::$app->user->identity->isAdmin()) {
                return $this->goBack();
            }

            Yii::$app->user->logout();
            $model->addError(
                'password',
                Yii::t('app', 'This account does not have administrator privileges.')
            );
        }

        $model->password = '';

        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logout action.
     *
     * @return Response
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }
}

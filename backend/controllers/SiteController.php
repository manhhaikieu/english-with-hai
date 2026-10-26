<?php

namespace backend\controllers;

use common\components\LanguageSelector;
use common\models\LoginForm;
use Yii;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\Cookie;
use yii\web\Controller;
use yii\web\Response;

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
                        'actions' => ['error', 'language'],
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
                    'language' => ['post'],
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
        return $this->render('index', [
            'dashboard' => Yii::$app->adminDashboard->getDashboardData(),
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

    /**
     * Stores the shared interface language and returns to the current admin page.
     */
    public function actionLanguage()
    {
        $language = (string)Yii::$app->request->post('language', '');
        if (!in_array($language, LanguageSelector::SUPPORTED_LANGUAGES, true)) {
            throw new BadRequestHttpException(Yii::t('app', 'Unsupported language.'));
        }

        Yii::$app->response->cookies->add(new Cookie([
            'name' => LanguageSelector::COOKIE_NAME,
            'value' => $language,
            'expire' => time() + 365 * 86400,
            'httpOnly' => true,
            'secure' => YII_ENV_PROD,
            'sameSite' => Cookie::SAME_SITE_LAX,
        ]));
        Yii::$app->language = $language;

        $returnUrl = (string)Yii::$app->request->post('returnUrl', Yii::$app->homeUrl);
        if (!Url::isRelative($returnUrl)) {
            $returnUrl = Yii::$app->homeUrl;
        }

        return $this->redirect($returnUrl);
    }
}

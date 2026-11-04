<?php

namespace backend\controllers;

use backend\models\BrandLogoUploadForm;
use common\components\BrandLogoStorage;
use common\components\LanguageSelector;
use common\models\AdminAuditLog;
use common\models\LoginForm;
use common\models\User;
use Yii;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use yii\helpers\FileHelper;
use yii\helpers\Url;
use yii\web\BadRequestHttpException;
use yii\web\Cookie;
use yii\web\Controller;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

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
                        'actions' => ['error', 'language', 'logo'],
                        'allow'   => true,
                    ],
                    [
                        'actions' => ['login'],
                        'allow'   => true,
                        'roles'   => ['?'],
                    ],
                    [
                        'actions'       => ['logout', 'index', 'avatar', 'update-logo'],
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
                    'update-logo' => ['post'],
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
     * Serves a learner avatar stored by the frontend profile form.
     *
     * Keeping this behind the admin access rule prevents the backend from
     * exposing arbitrary files while still allowing the dashboard to display
     * uploads that live under the frontend document root.
     *
     * @param int $id
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionAvatar($id)
    {
        $user = User::findOne((int)$id);
        $avatar = $user === null ? '' : trim((string)$user->avatar);

        if (!preg_match('#^/uploads/avatars/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)$#i', $avatar)) {
            throw new NotFoundHttpException(Yii::t('app', 'Avatar not found.'));
        }

        $path = Yii::getAlias('@frontend/web') . $avatar;
        if (!is_file($path)) {
            throw new NotFoundHttpException(Yii::t('app', 'Avatar not found.'));
        }

        Yii::$app->response->headers->set('Cache-Control', 'private, max-age=3600');

        return Yii::$app->response->sendFile($path, basename($path), [
            'inline' => true,
            'mimeType' => FileHelper::getMimeType($path),
        ]);
    }

    /**
     * Serves the current brand logo from storage outside the public web root.
     *
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionLogo()
    {
        $logo = (new BrandLogoStorage())->current();
        if ($logo === null) {
            throw new NotFoundHttpException(Yii::t('app', 'Brand logo not found.'));
        }

        Yii::$app->response->headers->set('Cache-Control', 'private, max-age=86400');

        return Yii::$app->response->sendFile($logo['path'], $logo['key'], [
            'inline' => true,
            'mimeType' => FileHelper::getMimeType($logo['path']),
        ]);
    }

    /**
     * Replaces the shared brand logo used by the admin sidebar.
     *
     * @return Response
     */
    public function actionUpdateLogo()
    {
        $model = new BrandLogoUploadForm();
        $model->logo = UploadedFile::getInstance($model, 'logo');
        $storedLogo = null;

        if ($model->validate()) {
            $storedLogo = (new BrandLogoStorage())->store($model->logo);
        }

        if ($storedLogo !== null) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Brand logo updated.'));
            AdminAuditLog::recordSafely('brand_logo_update', 'site_branding', 0, [
                'file' => $storedLogo['key'],
            ]);
        } else {
            $message = $model->getFirstError('logo') ?: Yii::t('app', 'Unable to update brand logo.');
            Yii::$app->session->setFlash('error', $message);
        }

        $returnUrl = (string)Yii::$app->request->post('returnUrl', Yii::$app->homeUrl);
        if (!Url::isRelative($returnUrl)) {
            $returnUrl = Yii::$app->homeUrl;
        }

        return $this->redirect($returnUrl);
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

        $brandLogo = (new BrandLogoStorage())->current();

        return $this->render('login', [
            'model' => $model,
            'brandLogoUrl' => $brandLogo === null
                ? ''
                : Url::to(['/site/logo', 'v' => $brandLogo['key']]),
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

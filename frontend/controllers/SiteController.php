<?php

namespace frontend\controllers;

use frontend\models\ResendVerificationEmailForm;
use frontend\models\VerifyEmailForm;
use Yii;
use yii\base\InvalidArgumentException;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use common\models\LoginForm;
use common\models\SkillActivity;
use common\models\Word;
use common\components\BrandLogoStorage;
use frontend\models\PasswordResetRequestForm;
use frontend\models\ResetPasswordForm;
use frontend\models\SignupForm;
use frontend\models\ContactForm;
use frontend\models\DashboardViewModel;
use frontend\models\ProfileForm;
use common\components\LanguageSelector;
use frontend\services\LearnerDashboardService;
use frontend\services\SkillPracticeService;
use DomainException;
use Throwable;
use yii\helpers\Url;
use yii\helpers\FileHelper;
use yii\web\Cookie;
use yii\web\NotFoundHttpException;
use yii\web\Response;
use yii\web\UploadedFile;

/**
 * Site controller
 */
class SiteController extends Controller
{
    /**@return array{access: array{class: \class-string, only: array{0: string, 1: string, 2: string}, rules: array{0: array{actions: array{0: string}, allow: true, roles: array{0: string}}, 1: array{actions: array{0: string, 1: string}, allow: true, roles: array{0: string}}}}, verbs: array{class: \class-string, actions: array{logout: array{0: string}, update-profile: array{0: string}}}}
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'only' => ['logout', 'signup', 'update-profile'],
                'rules' => [
                    [
                        'actions' => ['signup'],
                        'allow' => true,
                        'roles' => ['?'],
                    ],
                    [
                        'actions' => ['logout', 'update-profile'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => [
                    'logout' => ['post'],
                    'update-profile' => ['post'],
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
            'captcha' => [
                'class' => \yii\captcha\CaptchaAction::class,
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    /**
     * @return string
     */
    public function actionIndex($course_id = null, $level = null)
    {
        $this->layout = 'mochi_layout';
        
        if (Yii::$app->user->isGuest) {
            return $this->render('landing');
        }

        $courseId = null;
        if ($course_id !== null && $course_id !== '') {
            $validatedCourseId = filter_var($course_id, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);
            if ($validatedCourseId === false) {
                throw new BadRequestHttpException(Yii::t('app', 'Invalid course ID.'));
            }
            $courseId = (int)$validatedCourseId;
        }

        $userId = (int)Yii::$app->user->id;
        $dashboard = new DashboardViewModel($userId);
        try {
            $practiceData = (new SkillPracticeService())->getDashboardData($userId, $courseId);
        } catch (DomainException $exception) {
            throw new BadRequestHttpException($exception->getMessage());
        }

        $selectedLevel = $level === null || $level === '' ? 'A1' : strtoupper(trim((string)$level));
        if (!in_array($selectedLevel, SkillActivity::getLevels(), true)) {
            throw new BadRequestHttpException(Yii::t('app', 'Unsupported practice level.'));
        }

        $personalizationService = new LearnerDashboardService();
        if ($practiceData['selectedCourse'] === null) {
            $personalization = $personalizationService->getEmptyDashboardData();
        } else {
            try {
                $personalization = $personalizationService->getDashboardData(
                    $userId,
                    (int)$practiceData['selectedCourse']->id,
                    $selectedLevel
                );
            } catch (Throwable $exception) {
                Yii::error($exception, __METHOD__);
                $personalization = $personalizationService->getEmptyDashboardData(
                    $practiceData['selectedCourse'],
                    Yii::t('app', 'Your learning insights are temporarily unavailable. You can still continue practicing.')
                );
            }
        }

        return $this->render('index', array_merge($dashboard->getViewData(), [
            'selectedCourse' => $practiceData['selectedCourse'],
            'selectedLevel' => $selectedLevel,
            'levelOptions' => $practiceData['levelOptions'],
            'personalization' => $personalization,
        ]));
    }

    /**
     * @return \yii\web\Response
     * @throws \yii\web\BadRequestHttpException
     */
    public function actionLanguage()
    {
        $language = (string) Yii::$app->request->post('language', '');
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

        $returnUrl = (string) Yii::$app->request->post('returnUrl', Yii::$app->homeUrl);
        if (!Url::isRelative($returnUrl)) {
            $returnUrl = Yii::$app->homeUrl;
        }

        return $this->redirect($returnUrl);
    }

    /**
     * Serves the shared brand logo from storage outside the public web root.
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

        Yii::$app->response->headers->set('Cache-Control', 'public, max-age=86400');

        return Yii::$app->response->sendFile($logo['path'], $logo['key'], [
            'inline' => true,
            'mimeType' => FileHelper::getMimeType($logo['path']),
        ]);
    }

    /**
     * Serves the founder portrait from managed storage outside the web root.
     *
     * @return Response
     * @throws NotFoundHttpException
     */
    public function actionFounderPhoto()
    {
        $config = Yii::$app->params['founder'] ?? [];
        $path = Yii::getAlias((string)($config['photoPath'] ?? ''), false);
        $mimeType = $path === false || !is_file($path) ? null : FileHelper::getMimeType($path);

        if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new NotFoundHttpException(Yii::t('app', 'Founder photo not found.'));
        }

        Yii::$app->response->headers->set('Cache-Control', 'public, max-age=86400');

        return Yii::$app->response->sendFile($path, basename($path), [
            'inline' => true,
            'mimeType' => $mimeType,
        ]);
    }

    /**
     * Updates user profile
     *
     * @return mixed
     */
    public function actionUpdateProfile()
    {
        $user = Yii::$app->user->identity;
        $model = new ProfileForm($user);
        $model->load(Yii::$app->request->post());
        $model->avatar = UploadedFile::getInstance($model, 'avatar');

        if ($model->save()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Profile updated successfully.'));
        } else {
            $message = implode(' ', $model->getFirstErrors());
            Yii::$app->session->setFlash('error', $message ?: Yii::t('app', 'Update failed. Please check your information.'));
        }

        return $this->redirect(Yii::$app->request->referrer ?: Yii::$app->homeUrl);
    }

    /**
     * Logs in a user.
     *
     * @return mixed
     */
    public function actionLogin()
    {
        $this->layout = 'mochi_layout';
        
        if (!Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) {
            return $this->goBack();
        }

        $model->password = '';

        return $this->render('login', [
            'model' => $model,
        ]);
    }

    /**
     * Logs out the current user.
     *
     * @return mixed
     */
    public function actionLogout()
    {
        Yii::$app->user->logout();

        return $this->goHome();
    }

    /**
     * Displays contact page.
     *
     * @return mixed
     */
    public function actionContact()
    {
        $this->layout = 'mochi_layout';

        $model = new ContactForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->sendEmail(Yii::$app->params['adminEmail'])) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Thank you for contacting us. We will respond to you as soon as possible.'));
            } else {
                Yii::$app->session->setFlash('error', Yii::t('app', 'There was an error sending your message.'));
            }

            return $this->refresh();
        }

        return $this->render('contact', [
            'model' => $model,
        ]);
    }

    /**
     * Displays about page.
     *
     * @return mixed
     */
    public function actionAbout()
    {
        $this->layout = 'mochi_layout';

        try {
            $wordCount = (int)Word::find()->count();
            $activityCount = (int)SkillActivity::find()
                ->andWhere(['status' => SkillActivity::STATUS_ACTIVE])
                ->count();
        } catch (Throwable $exception) {
            Yii::warning($exception, __METHOD__);
            $wordCount = 0;
            $activityCount = 0;
        }

        return $this->render('about', [
            'wordCount' => $wordCount,
            'activityCount' => $activityCount,
        ]);
    }

    /**
     * Signs user up.
     *
     * @return mixed
     */
    public function actionSignup()
    {
        $this->layout = 'mochi_layout';
        
        $model = new SignupForm();
        if ($model->load(Yii::$app->request->post()) && $model->signup()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Registration successful. Please check your email to verify your account.'));
            return $this->goHome();
        }

        return $this->render('signup', [
            'model' => $model,
        ]);
    }

    /**
     * Requests password reset.
     *
     * @return mixed
     */
    public function actionRequestPasswordReset()
    {
        $model = new PasswordResetRequestForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->sendEmail()) {
                Yii::$app->session->setFlash('success', 'Check your email for further instructions.');

                return $this->goHome();
            }

            Yii::$app->session->setFlash('error', 'Sorry, we are unable to reset password for the provided email address.');
        }

        return $this->render('requestPasswordResetToken', [
            'model' => $model,
        ]);
    }

    /**
     * Resets password.
     *
     * @param string $token
     * @return mixed
     * @throws BadRequestHttpException
     */
    public function actionResetPassword($token)
    {
        try {
            $model = new ResetPasswordForm($token);
        } catch (InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }

        if ($model->load(Yii::$app->request->post()) && $model->validate() && $model->resetPassword()) {
            Yii::$app->session->setFlash('success', 'New password saved.');

            return $this->goHome();
        }

        return $this->render('resetPassword', [
            'model' => $model,
        ]);
    }

    /**
     * Verify email address
     *
     * @param string $token
     * @throws BadRequestHttpException
     * @return yii\web\Response
     */
    public function actionVerifyEmail($token)
    {
        try {
            $model = new VerifyEmailForm($token);
        } catch (InvalidArgumentException $e) {
            throw new BadRequestHttpException($e->getMessage());
        }
        if ($model->verifyEmail()) {
            Yii::$app->session->setFlash('success', Yii::t('app', 'Your email has been verified!'));
            return $this->goHome();
        }

        Yii::$app->session->setFlash('error', 'Sorry, we are unable to verify your account with provided token.');
        return $this->goHome();
    }

    /**
     * Resend verification email
     *
     * @return mixed
     */
    public function actionResendVerificationEmail()
    {
        $model = new ResendVerificationEmailForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->sendEmail()) {
                Yii::$app->session->setFlash('success', Yii::t('app', 'Please check your email to continue.'));
                return $this->goHome();
            }
            Yii::$app->session->setFlash('error', 'Sorry, we are unable to resend verification email for the provided email address.');
        }

        return $this->render('resendVerificationEmail', [
            'model' => $model
        ]);
    }
}

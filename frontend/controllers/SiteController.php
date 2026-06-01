<?php

namespace frontend\controllers;

use frontend\models\ResendVerificationEmailForm;
use frontend\models\VerifyEmailForm;
use Yii;
use yii\base\InvalidArgumentException;
use yii\web\BadRequestHttpException;
use yii\web\Controller;
use yii\web\UploadedFile;
use yii\filters\VerbFilter;
use yii\filters\AccessControl;
use common\models\LoginForm;
use frontend\models\PasswordResetRequestForm;
use frontend\models\ResetPasswordForm;
use frontend\models\SignupForm;
use frontend\models\ContactForm;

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
                'only' => ['logout', 'signup'],
                'rules' => [
                    [
                        'actions' => ['signup'],
                        'allow' => true,
                        'roles' => ['?'],
                    ],
                    [
                        'actions' => ['logout'],
                        'allow' => true,
                        'roles' => ['@'],
                    ],
                ],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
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
            'captcha' => [
                'class' => \yii\captcha\CaptchaAction::class,
                'fixedVerifyCode' => YII_ENV_TEST ? 'testme' : null,
            ],
        ];
    }

    public function actionIndex()
    {
        $this->layout = 'mochi_layout';
        
        if (Yii::$app->user->isGuest) {
            return $this->render('landing');
        }

        $userId = Yii::$app->user->id;
        
        // Find if user has a learning course
        $learningCourseIds = \common\models\UserCourse::find()
            ->select('course_id')
            ->where(['user_id' => $userId])
            ->column();

        $learningCourses = \common\models\Course::find()
            ->where(['id' => $learningCourseIds])
            ->all();

        $courseStats = [];
        foreach ($learningCourses as $course) {
            $stats = [];
            for ($i = 1; $i <= 5; $i++) {
                $count = \common\models\UserWordProgress::find()
                    ->innerJoin('{{%course_word}}', '{{%user_word_progress}}.word_id = {{%course_word}}.word_id')
                    ->where([
                        '{{%user_word_progress}}.user_id' => $userId, 
                        '{{%user_word_progress}}.level' => $i,
                        '{{%course_word}}.course_id' => $course->id
                    ])
                    ->count();
                $stats[$i] = (int)$count;
            }
            
            $dueCount = \common\models\UserWordProgress::find()
                ->innerJoin('{{%course_word}}', '{{%user_word_progress}}.word_id = {{%course_word}}.word_id')
                ->where([
                    '{{%user_word_progress}}.user_id' => $userId, 
                    '{{%course_word}}.course_id' => $course->id
                ])
                ->andWhere(['<=', '{{%user_word_progress}}.next_review_at', time()])
                ->count();
                
            $courseStats[$course->id] = [
                'course' => $course,
                'levels' => $stats,
                'dueCount' => (int)$dueCount
            ];
        }

        // Calculate total learned words and streak
        $totalLearnedWords = \common\models\UserWordProgress::find()
            ->where(['user_id' => $userId])
            ->count();
        
        $streakDays = 0; // TODO: Implement streak logic

        return $this->render('index', [
            'courseStats' => $courseStats,
            'totalLearnedWords' => (int)$totalLearnedWords,
            'streakDays' => $streakDays,
        ]);
    }

    /**
     * Updates user profile
     *
     * @return mixed
     */
    public function actionUpdateProfile()
    {
        if (Yii::$app->user->isGuest) {
            return $this->goHome();
        }

        $user = Yii::$app->user->identity;
        $request = Yii::$app->request;

        if ($request->isPost) {
            $user->username = $request->post('username', $user->username);
            $user->email = $request->post('email', $user->email);
            $user->phone = $request->post('phone', $user->phone);
            
            $password = $request->post('password');
            if (!empty($password)) {
                $user->setPassword($password);
                $user->generateAuthKey();
            }

            $avatarFile = UploadedFile::getInstanceByName('avatar');
            if ($avatarFile) {
                $uploadDir = Yii::getAlias('@frontend/web/uploads/avatars');
                if (!is_dir($uploadDir)) {
                    \yii\helpers\FileHelper::createDirectory($uploadDir);
                }
                $fileName = $user->id . '_' . time() . '.' . $avatarFile->extension;
                if ($avatarFile->saveAs($uploadDir . '/' . $fileName)) {
                    $user->avatar = '/uploads/avatars/' . $fileName;
                }
            }

            if ($user->save()) {
                Yii::$app->session->setFlash('success', 'Đã cập nhật thông tin thành công.');
            } else {
                Yii::$app->session->setFlash('error', 'Cập nhật thất bại. Vui lòng kiểm tra lại thông tin.');
            }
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
        $model = new ContactForm();
        if ($model->load(Yii::$app->request->post()) && $model->validate()) {
            if ($model->sendEmail(Yii::$app->params['adminEmail'])) {
                Yii::$app->session->setFlash('success', 'Thank you for contacting us. We will respond to you as soon as possible.');
            } else {
                Yii::$app->session->setFlash('error', 'There was an error sending your message.');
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
        return $this->render('about');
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
            Yii::$app->session->setFlash('success', 'Thank you for registration. Please check your inbox for verification email.');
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
            Yii::$app->session->setFlash('success', 'Your email has been confirmed!');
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
                Yii::$app->session->setFlash('success', 'Check your email for further instructions.');
                return $this->goHome();
            }
            Yii::$app->session->setFlash('error', 'Sorry, we are unable to resend verification email for the provided email address.');
        }

        return $this->render('resendVerificationEmail', [
            'model' => $model
        ]);
    }
}

<?php

namespace backend\tests\_support\controllers;

use common\models\User;
use RuntimeException;
use Yii;
use yii\web\Controller;

/**
 * Local-only admin browser fixture. Registered exclusively in backend test config.
 */
class BrowserTestController extends Controller
{
    private const USERNAME = 'e2e_admin_dashboard';

    public function actionDashboard()
    {
        $admin = User::findOne(['username' => self::USERNAME]);
        if ($admin === null) {
            $admin = new User([
                'username' => self::USERNAME,
                'email' => 'e2e-admin-dashboard@example.test',
                'status' => User::STATUS_ACTIVE,
                'is_admin' => true,
            ]);
            $admin->setPassword(Yii::$app->security->generateRandomString(32));
            $admin->generateAuthKey();
            if (!$admin->save()) {
                throw new RuntimeException('Unable to create the admin dashboard browser fixture.');
            }
        }

        Yii::$app->user->login($admin);

        return $this->redirect(['/site/index']);
    }

    public function actionCleanup()
    {
        Yii::$app->user->logout();
        User::deleteAll(['username' => self::USERNAME]);

        return $this->asJson(['success' => true]);
    }
}

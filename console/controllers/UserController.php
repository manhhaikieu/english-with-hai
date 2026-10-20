<?php

namespace console\controllers;

use common\models\User;
use yii\console\Controller;
use yii\console\ExitCode;
use yii\helpers\Console;

class UserController extends Controller
{
    /**
     * @param string $username
     * @return int
     */
    public function actionGrantAdmin(string $username): int
    {
        return $this->setAdmin($username, true);
    }

    /**
     * @param string $username
     * @return int
     */
    public function actionRevokeAdmin(string $username): int
    {
        return $this->setAdmin($username, false);
    }

    /**
     * @param string $username
     * @param bool   $isAdmin
     * @return int
     * @throws \yii\db\Exception
     */
    private function setAdmin(string $username, bool $isAdmin): int
    {
        $user = User::findOne(['username' => $username]);
        if (!$user) {
            $this->stderr(Yii::t('app', 'User not found: {username}', ['username' => $username]) . PHP_EOL, Console::FG_RED);
            return ExitCode::DATAERR;
        }

        $user->is_admin = $isAdmin;
        if (!$user->save(false, ['is_admin', 'updated_at'])) {
            $this->stderr(Yii::t('app', 'Unable to update administrator privileges.') . PHP_EOL, Console::FG_RED);
            return ExitCode::SOFTWARE;
        }

        $message = $isAdmin
            ? Yii::t('app', 'Administrator privileges granted to {username}.', ['username' => $username])
            : Yii::t('app', 'Administrator privileges revoked from {username}.', ['username' => $username]);
        $this->stdout($message . PHP_EOL, Console::FG_GREEN);
        return ExitCode::OK;
    }
}

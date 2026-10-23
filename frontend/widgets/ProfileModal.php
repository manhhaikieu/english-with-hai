<?php

namespace frontend\widgets;

use frontend\models\ProfileForm;
use Yii;
use yii\base\Widget;

/**
 * Renders the authenticated user's profile form modal.
 */
class ProfileModal extends Widget
{
    /**
     * {@inheritdoc}
     */
    public function run()
    {
        if (Yii::$app->user->isGuest) {
            return '';
        }

        $user = Yii::$app->user->identity;

        return $this->render('profile-modal', [
            'model' => new ProfileForm($user),
            'user' => $user,
        ]);
    }
}

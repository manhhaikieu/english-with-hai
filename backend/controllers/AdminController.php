<?php

namespace backend\controllers;

use yii\filters\AccessControl;
use yii\web\Controller;

/**
 * Base controller for every administration endpoint.
 */
abstract class AdminController extends Controller
{
    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return array_merge(parent::behaviors(), [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow' => true,
                        'roles' => ['@'],
                        'matchCallback' => static function () {
                            return !\Yii::$app->user->isGuest
                                && \Yii::$app->user->identity->isAdmin();
                        },
                    ],
                ],
            ],
        ]);
    }
}

<?php

namespace backend\controllers;

use common\models\SkillAttempt;
use yii\data\ActiveDataProvider;

/**
 * Read-only operational list of learner attempts.
 */
class SkillAttemptController extends AdminController
{
    /**
     * @return string
     */
    public function actionIndex()
    {
        $query = SkillAttempt::find()->with(['user', 'course'])->orderBy([
            'created_at' => SORT_DESC,
            'id'         => SORT_DESC,
        ]);
        $skill = (string)$this->request->get('skill', '');
        if ($skill !== '') {
            $query->andWhere(['skill' => $skill]);
        }

        return $this->render('index', [
            'dataProvider' => new ActiveDataProvider([
                'query' => $query,
                'pagination' => ['pageSize' => 30],
            ]),
        ]);
    }
}

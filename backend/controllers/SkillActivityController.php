<?php

namespace backend\controllers;

use common\models\SkillActivity;
use yii\data\ActiveDataProvider;

/**
 * Read-only activity inventory used by dashboard drill-down links.
 */
class SkillActivityController extends AdminController
{
    /**
     * @return string
     */
    public function actionIndex()
    {
        $query = SkillActivity::find()->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
        $skill = (string)$this->request->get('skill', '');
        if ($skill !== '') {
            $query->andWhere(['skill' => $skill]);
        }

        return $this->render('index', [
            'dataProvider' => new ActiveDataProvider([
                'query'      => $query,
                'pagination' => ['pageSize' => 30],
            ]),
        ]);
    }
}

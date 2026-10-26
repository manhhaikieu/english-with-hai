<?php

namespace backend\models;

use common\models\SkillProgress;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class SkillProgressSearch extends SkillProgress
{
    public $learner;

    /**
     * @inheritDoc
     */
    public function rules()
    {
        return [
            [['user_id', 'course_id'], 'integer'],
            [['skill', 'level', 'activity_type', 'learner'], 'safe'],
        ];
    }

    /**
     * @inheritDoc
     */
    public function scenarios()
    {
        return Model::scenarios();
    }

    /**
     * @param array $params
     * @param       $userId
     * @return \yii\data\ActiveDataProvider
     */
    public function search(array $params, $userId = null)
    {
        $query = SkillProgress::find()
            ->alias('progress')
            ->joinWith(['user learner', 'course course'])
            ->with(['currentActivity']);
        if ($userId !== null) {
            $query->andWhere(['progress.user_id' => (int)$userId]);
        }

        $provider = new ActiveDataProvider([
            'query' => $query,
            'pagination' => ['pageSize' => 20],
            'sort' => [
                'defaultOrder' => ['updated_at' => SORT_DESC, 'id' => SORT_DESC],
                'attributes' => [
                    'id'              => ['asc' => ['progress.id' => SORT_ASC], 'desc' => ['progress.id' => SORT_DESC]],
                    'skill'           => [
                        'asc'  => ['progress.skill' => SORT_ASC],
                        'desc' => ['progress.skill' => SORT_DESC],
                    ],
                    'level'           => [
                        'asc'  => ['progress.level' => SORT_ASC],
                        'desc' => ['progress.level' => SORT_DESC],
                    ],
                    'attempt_count'   => [
                        'asc'  => ['progress.attempt_count' => SORT_ASC],
                        'desc' => ['progress.attempt_count' => SORT_DESC],
                    ],
                    'completed_count' => ['asc'  => ['progress.completed_count' => SORT_ASC],
                                          'desc' => ['progress.completed_count' => SORT_DESC],
                    ],
                    'last_score'      => ['asc'  => ['progress.last_score' => SORT_ASC],
                                          'desc' => ['progress.last_score' => SORT_DESC],
                    ],
                    'updated_at'      => ['asc'  => ['progress.updated_at' => SORT_ASC],
                                          'desc' => ['progress.updated_at' => SORT_DESC],
                    ],
                ],
            ],
        ]);
        $this->load($params);
        if (!$this->validate()) {
            $query->where('0=1');
            return $provider;
        }
        $query->andFilterWhere([
            'progress.user_id' => $this->user_id,
            'progress.course_id' => $this->course_id,
            'progress.skill' => $this->skill,
            'progress.level' => $this->level,
            'progress.activity_type' => $this->activity_type,
        ])->andFilterWhere(['like', 'learner.username', $this->learner]);
        return $provider;
    }
}

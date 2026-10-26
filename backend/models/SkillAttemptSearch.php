<?php

namespace backend\models;

use common\models\SkillAttempt;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class SkillAttemptSearch extends SkillAttempt
{
    public $learner;
    public $date_from;
    public $date_to;
    public $min_score;
    public $max_score;

    /**
     * @inheritDoc
     */
    public function rules()
    {
        return [
            [['user_id', 'course_id', 'activity_id', 'min_score', 'max_score'], 'integer'],
            [['skill', 'level', 'learner', 'date_from', 'date_to'], 'safe'],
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
        $query = SkillAttempt::find()
                             ->alias('attempt')
                             ->joinWith(['user learner', 'course course'])
                             ->with(['activity']);
        if ($userId !== null) {
            $query->andWhere(['attempt.user_id' => (int)$userId]);
        }

        $provider = new ActiveDataProvider([
            'query'      => $query,
            'pagination' => ['pageSize' => 20],
            'sort'       => [
                'defaultOrder' => ['created_at' => SORT_DESC, 'id' => SORT_DESC],
                'attributes'   => [
                    'id'         => ['asc' => ['attempt.id' => SORT_ASC], 'desc' => ['attempt.id' => SORT_DESC]],
                    'skill'      => ['asc' => ['attempt.skill' => SORT_ASC], 'desc' => ['attempt.skill' => SORT_DESC]],
                    'level'      => ['asc' => ['attempt.level' => SORT_ASC], 'desc' => ['attempt.level' => SORT_DESC]],
                    'score'      => ['asc' => ['attempt.score' => SORT_ASC], 'desc' => ['attempt.score' => SORT_DESC]],
                    'created_at' => ['asc'  => ['attempt.created_at' => SORT_ASC],
                                     'desc' => ['attempt.created_at' => SORT_DESC],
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
            'attempt.user_id'     => $this->user_id,
            'attempt.course_id'   => $this->course_id,
            'attempt.activity_id' => $this->activity_id,
            'attempt.skill'       => $this->skill,
            'attempt.level'       => $this->level,
        ])->andFilterWhere(['like', 'learner.username', $this->learner]);
        if ($this->min_score !== null && $this->min_score !== '') {
            $query->andWhere(['>=', 'attempt.score', (int)$this->min_score]);
        }
        if ($this->max_score !== null && $this->max_score !== '') {
            $query->andWhere(['<=', 'attempt.score', (int)$this->max_score]);
        }
        if ($this->date_from) {
            $timestamp = strtotime($this->date_from . ' 00:00:00');
            if ($timestamp !== false) {
                $query->andWhere(['>=', 'attempt.created_at', $timestamp]);
            }
        }
        if ($this->date_to) {
            $timestamp = strtotime($this->date_to . ' 23:59:59');
            if ($timestamp !== false) {
                $query->andWhere(['<=', 'attempt.created_at', $timestamp]);
            }
        }
        return $provider;
    }
}

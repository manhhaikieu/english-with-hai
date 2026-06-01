<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\UserWordProgress;

/**
 * UserWordProgressSearch represents the model behind the search form of `common\models\UserWordProgress`.
 */
class UserWordProgressSearch extends UserWordProgress
{
    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'user_id', 'word_id', 'level', 'last_reviewed_at', 'next_review_at'], 'integer'],
            [['history'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function scenarios()
    {
        // bypass scenarios() implementation in the parent class
        return Model::scenarios();
    }

    /**
     * Creates data provider instance with search query applied
     *
     * @param array $params
     * @param string|null $formName Form name to be used into `->load()` method.
     *
     * @return ActiveDataProvider
     */
    public function search($params, $formName = null)
    {
        $query = UserWordProgress::find();

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query' => $query,
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'id' => $this->id,
            'user_id' => $this->user_id,
            'word_id' => $this->word_id,
            'level' => $this->level,
            'last_reviewed_at' => $this->last_reviewed_at,
            'next_review_at' => $this->next_review_at,
        ]);

        $query->andFilterWhere(['like', 'history', $this->history]);

        return $dataProvider;
    }
}

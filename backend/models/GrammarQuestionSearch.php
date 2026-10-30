<?php

namespace backend\models;

use common\models\GrammarQuestion;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class GrammarQuestionSearch extends GrammarQuestion
{
    /**
     * @inheritDoc
     */
    public function rules()
    {
        return [[['topic_id', 'type', 'scope', 'approval_status', 'status', 'prompt'], 'safe']];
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
     * @return \yii\data\ActiveDataProvider
     */
    public function search(array $params)
    {
        $query    = GrammarQuestion::find()->with(['topic', 'lesson'])->orderBy(['id' => SORT_DESC]);
        $provider = new ActiveDataProvider(['query' => $query, 'pagination' => ['pageSize' => 20]]);
        $this->load($params);
        if (!$this->validate()) {
            $query->where('0=1');
            return $provider;
        }
        $query->andFilterWhere([
            'topic_id'        => $this->topic_id,
            'type'            => $this->type,
            'scope'           => $this->scope,
            'approval_status' => $this->approval_status,
            'status'          => $this->status,
        ])->andFilterWhere(['like', 'prompt', $this->prompt]);
        return $provider;
    }
}

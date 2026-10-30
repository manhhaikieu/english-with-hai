<?php

namespace backend\models;

use common\models\GrammarTopic;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class GrammarTopicSearch extends GrammarTopic
{
    /**
     * @inheritDoc
     */
    public function rules()
    {
        return [[['category_vi', 'status', 'name_vi', 'name_en'], 'safe']];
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
        $query = GrammarTopic::find()->with('lessons')->orderBy([
            'category_vi' => SORT_ASC,
            'sort_order'  => SORT_ASC,
        ]);
        $provider = new ActiveDataProvider(['query' => $query, 'pagination' => ['pageSize' => 20]]);
        $this->load($params);
        if (!$this->validate()) {
            $query->where('0=1');
            return $provider;
        }
        $query->andFilterWhere(['category_vi' => $this->category_vi, 'status' => $this->status])
              ->andFilterWhere(['or', ['like', 'name_vi', $this->name_vi], ['like', 'name_en', $this->name_vi]]);
        return $provider;
    }
}

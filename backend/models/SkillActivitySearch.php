<?php

namespace backend\models;

use common\models\SkillActivity;
use common\models\ContentTopic;
use yii\base\Model;
use yii\data\ActiveDataProvider;

class SkillActivitySearch extends SkillActivity
{
    public $title;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'course_id'], 'integer'],
            [['skill', 'activity_type', 'level', 'topic', 'source', 'status', 'title'], 'safe'],
        ];
    }

    /**
     * {@inheritdoc}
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
        $query    = SkillActivity::find()->with(['course', 'contentTopic'])->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
        $provider = new ActiveDataProvider([
            'query'      => $query,
            'pagination' => ['pageSize' => 10],
            'sort'       => ['defaultOrder' => ['created_at' => SORT_DESC]],
        ]);
        $this->load($params);
        if (!$this->validate()) {
            $query->where('0=1');
            return $provider;
        }

        $query->andFilterWhere([
            'id'            => $this->id,
            'course_id'     => $this->course_id,
            'skill'         => $this->skill,
            'activity_type' => $this->activity_type,
            'level'         => $this->level,
            'source'        => $this->source,
            'status'        => $this->status,
        ]);
        if (trim((string)$this->topic) !== '') {
            $topicId = ContentTopic::resolveId($this->topic);
            $query->andWhere(['topic_id' => $topicId ?: -1]);
        }
        $searchTerm = trim((string)$this->title);
        if ($searchTerm !== '') {
            $titleCondition = ['like', 'content_json', $searchTerm];
            $query->andWhere(ctype_digit($searchTerm)
                ? ['or', ['id' => (int)$searchTerm], $titleCondition]
                : $titleCondition);
        }
        return $provider;
    }
}

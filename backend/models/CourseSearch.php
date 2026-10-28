<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Course;

/**
 * CourseSearch represents the model behind the search form of `common\models\Course`.
 */
class CourseSearch extends Course
{
    /** @var string Free-text query used by the course directory. */
    public $query;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'created_at', 'updated_at'], 'integer'],
            [['title', 'description', 'image', 'query'], 'safe'],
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
        $query = Course::find()->alias('course');

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query'      => $query,
            'pagination' => ['pageSize' => 10],
            'sort'       => [
                'defaultOrder' => ['id' => SORT_ASC],
                'attributes'   => [
                    'id'         => [
                        'asc'  => ['course.id' => SORT_ASC],
                        'desc' => ['course.id' => SORT_DESC],
                    ],
                    'title'      => [
                        'asc'  => ['course.title' => SORT_ASC],
                        'desc' => ['course.title' => SORT_DESC],
                    ],
                    'created_at' => [
                        'asc'  => ['course.created_at' => SORT_ASC],
                        'desc' => ['course.created_at' => SORT_DESC],
                    ],
                ],
            ],
        ]);

        $this->load($params, $formName);

        if (!$this->validate()) {
            // uncomment the following line if you do not want to return any records when validation fails
            // $query->where('0=1');
            return $dataProvider;
        }

        // grid filtering conditions
        $query->andFilterWhere([
            'course.id'         => $this->id,
            'course.created_at' => $this->created_at,
            'course.updated_at' => $this->updated_at,
        ]);

        $query->andFilterWhere(['like', 'course.title', $this->title])
              ->andFilterWhere(['like', 'course.description', $this->description])
              ->andFilterWhere(['like', 'course.image', $this->image]);

        $term = trim((string)$this->query);
        if ($term !== '') {
            $conditions = [
                'or',
                ['like', 'course.title', $term],
                ['like', 'course.title_en', $term],
                ['like', 'course.description', $term],
                ['like', 'course.description_en', $term],
            ];
            if (ctype_digit($term)) {
                $conditions[] = ['course.id' => (int)$term];
            }
            $query->andWhere($conditions);
        }

        return $dataProvider;
    }
}

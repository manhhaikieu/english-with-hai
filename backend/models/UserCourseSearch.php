<?php

namespace backend\models;

use yii\base\Model;
use yii\data\ActiveDataProvider;
use common\models\Course;
use common\models\UserCourse;

/**
 * UserCourseSearch represents the model behind the search form of `common\models\UserCourse`.
 */
class UserCourseSearch extends UserCourse
{
    public $query;
    public $access_source;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'user_id', 'course_id', 'created_at', 'updated_at'], 'integer'],
            ['query', 'string', 'max' => 160],
            ['access_source', 'in', 'range' => ['free', 'code'], 'skipOnEmpty' => true],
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
        $query = UserCourse::find()->alias('enrollment')
                           ->joinWith(['user user', 'course course']);

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query'      => $query,
            'pagination' => ['pageSize' => 15],
            'sort'       => [
                'defaultOrder' => ['created_at' => SORT_DESC, 'id' => SORT_DESC],
                'attributes'   => [
                    'id'         => ['asc' => ['enrollment.id' => SORT_ASC], 'desc' => ['enrollment.id' => SORT_DESC]],
                    'user_id'    => ['asc' => ['user.username' => SORT_ASC], 'desc' => ['user.username' => SORT_DESC]],
                    'course_id'  => ['asc' => ['course.title' => SORT_ASC], 'desc' => ['course.title' => SORT_DESC]],
                    'created_at' => [
                        'asc'  => ['enrollment.created_at' => SORT_ASC],
                        'desc' => ['enrollment.created_at' => SORT_DESC],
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
            'enrollment.id'         => $this->id,
            'enrollment.user_id'    => $this->user_id,
            'enrollment.course_id'  => $this->course_id,
            'enrollment.created_at' => $this->created_at,
            'enrollment.updated_at' => $this->updated_at,
        ]);

        $term = trim((string)$this->query);
        if ($term !== '') {
            $conditions = [
                'or',
                ['like', 'user.username', $term],
                ['like', 'user.email', $term],
                ['like', 'course.title', $term],
                ['like', 'course.title_en', $term],
            ];
            if (ctype_digit($term)) {
                $conditions[] = ['enrollment.id' => (int)$term];
                $conditions[] = ['enrollment.user_id' => (int)$term];
            }
            $query->andWhere($conditions);
        }
        if ($this->access_source === 'code') {
            $query->andWhere(['not', ['enrollment.invite_code_id' => null]]);
        } elseif ($this->access_source === 'free') {
            $query->andWhere(['enrollment.invite_code_id' => null]);
        }

        return $dataProvider;
    }

    /**
     * @return int[]
     */
    public function getSummaryCounts()
    {
        $startOfDay = strtotime('today');
        return [
            'total'    => (int)UserCourse::find()->count(),
            'today'    => (int)UserCourse::find()->andWhere(['>=', 'created_at', $startOfDay])->count(),
            'learners' => (int)UserCourse::find()->select('user_id')->distinct()->count(),
            'courses'  => (int)UserCourse::find()->select('course_id')->distinct()->count(),
        ];
    }

    /**
     * @return array
     */
    public function getCourseOptions()
    {
        return Course::find()->select(['title', 'id'])->orderBy(['title' => SORT_ASC])->indexBy('id')->column();
    }
}

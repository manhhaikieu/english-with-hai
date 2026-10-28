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
    public $query;
    public $review_status;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['id', 'user_id', 'word_id', 'course_id', 'level', 'last_reviewed_at', 'next_review_at'], 'integer'],
            [['history', 'query', 'review_status'], 'safe'],
            ['review_status', 'in', 'range' => ['', 'due', 'upcoming', 'new', 'mastered']],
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
        $query = UserWordProgress::find()
            ->alias('progress')
            ->joinWith(['user user', 'word word', 'course course']);

        // add conditions that should always apply here

        $dataProvider = new ActiveDataProvider([
            'query'      => $query,
            'pagination' => ['pageSize' => 20, 'pageSizeLimit' => [10, 100]],
            'sort'       => [
                'defaultOrder' => ['next_review_at' => SORT_ASC, 'id' => SORT_DESC],
                'attributes'   => [
                    'id'               => ['asc'  => ['progress.id' => SORT_ASC],
                                           'desc' => ['progress.id' => SORT_DESC],
                    ],
                    'level'            => ['asc'  => ['progress.level' => SORT_ASC],
                                           'desc' => ['progress.level' => SORT_DESC],
                    ],
                    'last_reviewed_at' => ['asc'  => ['progress.last_reviewed_at' => SORT_ASC],
                                           'desc' => ['progress.last_reviewed_at' => SORT_DESC],
                    ],
                    'next_review_at'   => ['asc'  => ['progress.next_review_at' => SORT_ASC],
                                           'desc' => ['progress.next_review_at' => SORT_DESC],
                    ],
                    'word'             => ['asc' => ['word.word' => SORT_ASC], 'desc' => ['word.word' => SORT_DESC]],
                    'learner'          => ['asc'  => ['user.username' => SORT_ASC],
                                           'desc' => ['user.username' => SORT_DESC],
                    ],
                    'course'           => ['asc'  => ['course.title' => SORT_ASC],
                                           'desc' => ['course.title' => SORT_DESC],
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
            'progress.id'               => $this->id,
            'progress.user_id'          => $this->user_id,
            'progress.word_id'          => $this->word_id,
            'progress.course_id'        => $this->course_id,
            'progress.level'            => $this->level,
            'progress.last_reviewed_at' => $this->last_reviewed_at,
            'progress.next_review_at'   => $this->next_review_at,
        ]);

        $query->andFilterWhere(['like', 'progress.history', $this->history]);

        $term = trim((string)$this->query);
        if ($term !== '') {
            $query->andWhere(['or',
                ctype_digit($term) ? ['progress.id' => (int)$term] : ['progress.id' => -1],
                ['like', 'user.username', $term],
                ['like', 'user.email', $term],
                ['like', 'word.word', $term],
                ['like', 'course.title', $term],
            ]);
        }

        $now = time();
        if ($this->review_status === 'due') {
            $query->andWhere(['and', ['not', ['progress.next_review_at' => null]], ['<=', 'progress.next_review_at', $now]]);
        } elseif ($this->review_status === 'upcoming') {
            $query->andWhere(['>', 'progress.next_review_at', $now]);
        } elseif ($this->review_status === 'new') {
            $query->andWhere(['progress.last_reviewed_at' => null]);
        } elseif ($this->review_status === 'mastered') {
            $query->andWhere(['progress.level' => 5]);
        }

        return $dataProvider;
    }

    /**
     * @return int[]
     */
    public function getSummaryCounts(): array
    {
        $now = time();
        return [
            'total' => (int)UserWordProgress::find()->count(),
            'learners' => (int)UserWordProgress::find()->select('user_id')->distinct()->count(),
            'due' => (int)UserWordProgress::find()->where(['and', ['not', ['next_review_at' => null]], ['<=', 'next_review_at', $now]])->count(),
            'mastered' => (int)UserWordProgress::find()->where(['level' => 5])->count(),
        ];
    }

    /**
     * @return array
     */
    public function getCourseOptions(): array
    {
        return \common\models\Course::find()
            ->select(['title', 'id'])
            ->orderBy(['title' => SORT_ASC])
            ->indexBy('id')
            ->column();
    }
}
